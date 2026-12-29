<?php

namespace App\Services;

use App\Models\City;
use App\Models\Company;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverOrderListService
{
    public function __construct(protected CityBoundaryService $cityBoundary)
    {
    }

    public function baseQuery(Driver $driver)
    {
        return $driver->Order()->where('status', '<>', 'returned')->where('collected', '<>', 1);
    }

    public function applyFilters($orders, Request $request, bool $includeCity = true, bool $includeStatus = true)
    {
        if ($includeStatus && $request->filled('status')) {
            $orders->where('status', $request->get('status'));
        }

        if ($request->filled('region_area_num')) {
            $orders->where('region_area_num', $request->get('region_area_num'));
        }

        if ($includeCity && $request->filled('city_id')) {
            $orders->where('city_id', $request->get('city_id'));
        }

        if ($request->filled('date')) {
            $orders->whereDate('created_at', \Carbon\Carbon::parse($request->get('date')));
        }

        return $orders;
    }

    public function applyLocationSort($orders, Driver $driver, Request $request)
    {
        if ((string) $request->get('order_by_sort') === '1') {
            return $orders
                ->orderByRaw('CASE WHEN orders.driver_sort IS NULL THEN 1 ELSE 0 END')
                ->orderBy('orders.driver_sort', 'asc')
                ->latest('orders.id');
        }

        if ((string) $request->get('order_by_location') === '1'
            && $driver->last_latitude !== null
            && $driver->last_longitude !== null
        ) {
            $lat = (float) $driver->last_latitude;
            $lng = (float) $driver->last_longitude;

            return $orders
                ->select('orders.*')
                ->selectRaw(
                    '(6371000 * acos(LEAST(1, GREATEST(-1,
                        cos(radians(?)) * cos(radians(orders.latitude)) * cos(radians(orders.longitude) - radians(?))
                        + sin(radians(?)) * sin(radians(orders.latitude))
                    )))) as distance',
                    [$lat, $lng, $lat]
                )
                ->orderByRaw('CASE WHEN orders.latitude IS NULL OR orders.longitude IS NULL OR orders.latitude = 0 OR orders.longitude = 0 THEN 1 ELSE 0 END')
                ->orderBy('distance');
        }

        return $orders->latest();
    }

    /**
     * Cities that currently have this driver's orders, nearest first when location is known.
     */
    public function nearestCities(Driver $driver, Request $request, ?callable $extraFilter = null): array
    {
        $query = $this->baseQuery($driver);
        $this->applyFilters($query, $request, false);

        if ($extraFilter) {
            $extraFilter($query);
        }

        $rows = $query
            ->whereNotNull('city_id')
            ->where('city_id', '<>', 0)
            ->select(
                'city_id',
                DB::raw('count(*) as orders_count'),
                DB::raw('AVG(CASE WHEN latitude IS NOT NULL AND longitude IS NOT NULL AND latitude != 0 AND longitude != 0 THEN latitude END) as avg_lat'),
                DB::raw('AVG(CASE WHEN latitude IS NOT NULL AND longitude IS NOT NULL AND latitude != 0 AND longitude != 0 THEN longitude END) as avg_lng')
            )
            ->groupBy('city_id')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $cities = City::whereIn('id', $rows->pluck('city_id'))->get()->keyBy('id');
        $hasLocation = $driver->last_latitude !== null && $driver->last_longitude !== null;
        $lat = $hasLocation ? (float) $driver->last_latitude : null;
        $lng = $hasLocation ? (float) $driver->last_longitude : null;

        $result = [];
        foreach ($rows as $row) {
            $city = $cities->get($row->city_id);
            if (! $city) {
                continue;
            }

            $distance = null;
            $isCurrent = false;
            if ($hasLocation) {
                $distance = $this->cityBoundary->distanceToCity(
                    $lat,
                    $lng,
                    $city->coordinates ?? [],
                    $city->latitude,
                    $city->longitude,
                    $row->avg_lat,
                    $row->avg_lng
                );
                $isCurrent = $distance === 0.0;
            }

            $result[] = [
                'id' => (int) $city->id,
                'name' => $city->name,
                'city_code' => $city->city_code,
                'parent_id' => (int) $city->parent,
                'orders_count' => (int) $row->orders_count,
                'latitude' => $city->latitude !== null ? (float) $city->latitude : ($row->avg_lat !== null ? (float) $row->avg_lat : null),
                'longitude' => $city->longitude !== null ? (float) $city->longitude : ($row->avg_lng !== null ? (float) $row->avg_lng : null),
                'distance' => $distance !== null ? round($distance, 1) : null,
                'is_current' => $isCurrent,
            ];
        }

        usort($result, function ($a, $b) use ($hasLocation) {
            if ($hasLocation) {
                $aDist = $a['distance'] ?? PHP_FLOAT_MAX;
                $bDist = $b['distance'] ?? PHP_FLOAT_MAX;
                if ($aDist === $bDist) {
                    return $b['orders_count'] <=> $a['orders_count'];
                }

                return $aDist <=> $bDist;
            }

            return $b['orders_count'] <=> $a['orders_count'];
        });

        return $result;
    }

    /**
     * All in-delivery (at_office) orders for this driver with code and coordinates.
     */
    public function deliveryLocations(Driver $driver): array
    {
        $orders = $this->baseQuery($driver)
            ->where('status', 'at_office')
            ->toBase()
            ->select(
                'id',
                'serial',
                'latitude',
                'longitude',
                'recipent_name',
                'adress_details',
                'refrence_no',
                'company_id',
                'order_source',
                'order_payload'
            )
            ->latest('id')
            ->get();

        if ($orders->isEmpty()) {
            return [];
        }

        $companies = Company::whereIn('id', $orders->pluck('company_id')->filter()->unique())
            ->pluck('name', 'id');

        $nationalAddresses = [];
        $missing = [];
        foreach ($orders as $order) {
            $nationalAddress = $this->nationalAddressFromPayload($order->order_payload);
            if ($nationalAddress !== null) {
                $nationalAddresses[$order->id] = $nationalAddress;
            } elseif ($order->order_source === 'salla') {
                $missing[] = $order->id;
            }
        }

        if ($missing) {
            $logs = DB::table('salla_order_logs')
                ->whereIn('order_id', $missing)
                ->where('payload', 'like', '%short_address%')
                ->orderByDesc('id')
                ->select('order_id', 'payload')
                ->cursor();

            foreach ($logs as $log) {
                if (isset($nationalAddresses[$log->order_id])) {
                    continue;
                }

                $nationalAddress = $this->nationalAddressFromPayload($log->payload);
                if ($nationalAddress !== null) {
                    $nationalAddresses[$log->order_id] = $nationalAddress;
                }
            }
        }

        return $orders
            ->map(function ($order) use ($companies, $nationalAddresses) {
                return [
                    'id'  => $order->id,
                    'recipent_name' => $order->recipent_name,
                    'code' => $order->serial,
                    'refrence_no' => $order->refrence_no,
                    'company_name' => $companies[$order->company_id] ?? null,
                    'adress_details' => $order->adress_details,
                    'national_address' => $nationalAddresses[$order->id]
                        ?? $this->nationalAddressFromText($order->adress_details),
                    'lat' => $order->latitude !== null ? (string) $order->latitude : null,
                    'long' => $order->longitude !== null ? (string) $order->longitude : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Recipient Saudi short national address from a stored Salla payload.
     */
    protected function nationalAddressFromPayload($payload): ?string
    {
        if (is_string($payload)) {
            $payload = json_decode($payload, true);
        }

        if (! is_array($payload)) {
            return null;
        }

        $sources = [
            $payload,
            data_get($payload, 'data'),
            data_get($payload, 'order'),
            data_get($payload, 'response'),
            data_get($payload, 'response.data'),
            data_get($payload, 'response.order'),
        ];

        $paths = [
            'shipments.0.ship_to.short_address',
            'shipping.address.short_address',
            'ship_to.short_address',
            'shipment.ship_to.short_address',
            'address.short_address',
        ];

        foreach ($sources as $source) {
            if (! is_array($source)) {
                continue;
            }

            foreach ($paths as $path) {
                $value = data_get($source, $path);
                if (is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
        }

        return null;
    }

    /**
     * Saudi short national address written inside the address text (e.g. RRQB4073).
     */
    protected function nationalAddressFromText($address): ?string
    {
        if (is_string($address) && preg_match('/(?<![A-Za-z0-9])[A-Za-z]{4}\d{4}(?![A-Za-z0-9])/', $address, $matches)) {
            return strtoupper($matches[0]);
        }

        return null;
    }
}
