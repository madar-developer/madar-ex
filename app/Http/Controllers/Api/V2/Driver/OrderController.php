<?php

namespace App\Http\Controllers\Api\V2\Driver;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\OrderResource;
use App\Http\Resources\Api\InvoicesResource;
use App\Http\Resources\Api\InvoiceResource;
use App\Http\Resources\Api\StatusResource;
use App\Models\Admin;
use Auth;
use App\Models\Driver;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\PaymentMethod;
use App\Models\Term;
use App\Notifications\GeneralNotification;
use App\Jobs\SendMadarxWebhookJob;
use App\Jobs\SendCompanyWebhookJob;
use App\Services\DriverLocationService;
use App\Support\OrderStatusSms;
use Carbon\Carbon;

class OrderController extends Controller
{
    protected function updateDriverLastActivity(Driver $driver): void
    {
        $driver->last_activity = Carbon::now();
        $driver->save();
    }

    /**
     * If request has lat + long (body or query), persist driver GPS.
     */
    protected function updateDriverLocationFromRequest(Driver $driver, Request $request): void
    {
        $lat = $request->input('lat');
        $long = $request->input('long', $request->input('lng'));

        if ($lat === null || $lat === '' || $long === null || $long === '') {
            return;
        }

        app(DriverLocationService::class)->update(
            $driver,
            (float) $lat,
            (float) $long
        );
    }

    protected function orderStatusChangedMessage(Order $order, string $statusKey): string
    {
        return notificationMessage('order.status_changed', [
            'order_id' => $order->id,
            'status' => trans('words.'.$statusKey),
        ]);
    }

    protected function orderOutForDeliverySms(Order $order): string
    {
        return notificationMessage('order.sms.out_for_delivery', [
            'recipient_name' => $order->recipent_name,
            'serial' => $order->refrence_no ?: $order->serial,
            'company_name' => $order->Company->name ?? '',
        ]);
    }

    protected function createDeliveryInvoice(Order $order, string $status): void
    {
        if ($order->city_id == $order->Company->city_id) {
            $city_cost = $order->Company->inside_price ?? 0;
        } else {
            $city_cost = $order->Company->outside_price ?? 0;
        }

        $cost = 0;
        if ($order->payment_method_id == '1') {
            $cost = $order->Company->c_o_d_cost ?? 0;
        }

        if ($status === 'returned') {
            $cost = 0;
            $city_cost = $order->Company->return_cost ?? 0;
        }

        $madar_price = $city_cost + $cost;

        $order->Invoice()->create([
            'total_price' => $order->price,
            'company_price' => $order->price - $madar_price,
            'madar_price' => $madar_price,
            'driver_cost' => \App\Support\DriverFinance::driverCommission($order),
            'active' => 0,
        ]);
    }

    protected function orderImagePayload($file): array
    {
        return [
            'id' => $file->id,
            'url' => getImage($file->name),
        ];
    }

    protected function storeOrderImage(Order $order, $source, ?string $groupId = null)
    {
        $originalName = null;
        if (is_object($source) && method_exists($source, 'getClientOriginalName')) {
            $name = uploadImage($source);
            $originalName = $source->getClientOriginalName();
        } elseif (is_string($source) && (strpos($source, 'data:image') === 0 || strlen($source) > 200)) {
            $name = uploadImageBase64($source);
        } elseif (is_string($source) && $source !== '') {
            $name = $source;
        } else {
            return null;
        }

        return $order->Files()->create([
            'name' => $name,
            'original_name' => $originalName,
            'type' => 'image',
            'group_id' => $groupId,
        ]);
    }

    protected function requestImageIds(Request $request): array
    {
        $ids = $request->input('images_ids', []);
        if (is_string($ids)) {
            $decoded = json_decode($ids, true);
            $ids = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $ids);
        }
        if (! is_array($ids)) {
            $ids = [$ids];
        }

        return array_values(array_filter(array_map('intval', $ids)));
    }

    protected function linkOrderImagesToStatus(Order $order, Request $request, ?string $status): void
    {
        $ids = $this->requestImageIds($request);
        if (empty($ids) || ! $status) {
            return;
        }

        $files = $order->Files()->whereIn('id', $ids)->get();
        if ($files->isEmpty()) {
            return;
        }

        $groupIds = $files->pluck('group_id')->filter()->unique()->values();
        $query = $order->Files()->where(function ($q) use ($ids, $groupIds) {
            $q->whereIn('id', $ids);
            if ($groupIds->isNotEmpty()) {
                $q->orWhereIn('group_id', $groupIds);
            }
        });
        $query->update(['status' => $status]);
    }

    public function index()
    {
        $driver = Auth::guard('api-driver')->user();
        $this->updateDriverLocationFromRequest($driver, request());
        $orders = $driver->Order()->with('Files')->where('status', '<>', 'returned')->where('collected','<>', 1);
        if (Request()->has('status') && Request()->get('status') != '') {
            $orders = $orders->where('status', Request()->get('status') );
        }
        if (Request()->has('region_area_num') && Request()->get('region_area_num') != '') {
            $orders = $orders->where('region_area_num', Request()->get('region_area_num'));
        }
        if (Request()->has('date') && Request()->get('date') != '') {
            $orders = $orders->whereDate('created_at', Carbon::parse(Request()->get('date')) );
        }
        
        if (Request()->has('keywords') && Request()->get('keywords') != '') {
            $orders = $orders->where('refrence_no', 'like', '%' . Request()->get('keywords') . '%')
            ->orWhere('address_details', 'like', '%' . Request()->get('keywords') . '%');
        }

        if ((string) Request()->get('order_by_location') === '1'
            && $driver->last_latitude !== null
            && $driver->last_longitude !== null
        ) {
            $lat = (float) $driver->last_latitude;
            $lng = (float) $driver->last_longitude;
            $orders = $orders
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
        } else {
            $orders = $orders->latest();
        }

        $statusCountsQuery = $driver->Order()->where('status', '<>', 'returned')->where('collected', '<>', 1);
        if (Request()->has('date') && Request()->get('date') != '') {
            $statusCountsQuery = $statusCountsQuery->whereDate('created_at', Carbon::parse(Request()->get('date')));
        }
        if (Request()->has('region_area_num') && Request()->get('region_area_num') != '') {
            $statusCountsQuery = $statusCountsQuery->where('region_area_num', Request()->get('region_area_num'));
        }
        $countsByStatus = $statusCountsQuery
            ->select('status', \DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = OrderStatus::orderBy('sort', 'asc')->get()->map(function ($status) use ($countsByStatus) {
            return [
                'id' => $status->id,
                'key' => $status->key,
                'name' => $status->name,
                'color' => $status->color,
                'count' => (int) ($countsByStatus[$status->key] ?? 0),
            ];
        })->values();

        $orders = $orders->paginate(20);
        $orders->data = OrderResource::collection($orders);
        return Response()->json([
                'data' => [
                    'status_counts' => $statusCounts,
                    'orders' => $orders
                ],
                'message' => 'success',
                'code' => getMsgCode('success')
        ]);
    }
    public function searchOrders(Request $request)
    {
        $driver = Auth::guard('api-driver')->user();
        $orders = $driver->Order()->with('Files')->where('status', '<>', 'returned')->where('collected','<>', 1)->where('refrence_no', $request->get('refrence_no'));
        if (Request()->has('status') && Request()->get('status') != '') {
            $orders = $orders->where('status', Request()->get('status') );
        }
        if (Request()->has('date') && Request()->get('date') != '') {
            $orders = $orders->whereDate('created_at', Carbon::parse(Request()->get('date')) );
        }
        $orders = $orders->paginate(20);
        $orders->data = OrderResource::collection($orders);
        if(!$request->has('refrence_no') || $request->get('refrence_no') == ''){
            $orders = [];
        }
        return Response()->json([
                'data' => [
                    'orders' => $orders
                ],
                'message' => 'success',
                'code' => getMsgCode('success')
        ]);
    }
    public function show(Request $request, $id)
    {
        $driver = Auth::guard('api-driver')->user();
        $this->updateDriverLocationFromRequest($driver, $request);
        $order = Order::with('Files')->where('id', $id)->orWhere('serial', $id)->first();
        if (!$order) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }
        $levels = Order::getLevels($order->status);
        $order = new OrderResource($order);
        $statuses = OrderStatus::whereIn('key', $levels)->select('id', 'key', 'name')->get();
        $statuses = StatusResource::collection($statuses);
        return Response()->json([
                'data' => [
                    'order' => $order,
                    'statuses' => $statuses,
                ],
                'message' => 'success',
                'code' => getMsgCode('success')
        ]);
    }
    public function accept(Request $request)
    {
        $driver = auth('api-driver')->user();
        $this->updateDriverLocationFromRequest($driver, $request);
        $data = [];
        $data['status_id'] = OrderStatus::where('key', 'accepted')->first()->id;
        $data['status'] = OrderStatus::where('key', 'accepted')->first()->key;
        $order = Order::find($request->order_id);
        if (!$order) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }
        $order->update($data);
        $this->updateDriverLastActivity($driver);

        $order = new OrderResource($order);

        return Response()->json([
            'data'          => [
                'order'  => $order,
            ],
            'message'       => 'success',
            'code'          => getMsgCode('success'),
        ]);
    }

    public function refuse(Request $request)
    {
        $driver = auth('api-driver')->user();
        $this->updateDriverLocationFromRequest($driver, $request);
        $data = [];
        $order = Order::find($request->order_id);
        if (!$order) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }
        $order->driver_id = null;
        $order->save();
        $this->updateDriverLastActivity($driver);

        $order = new OrderResource($order);
        return Response()->json([
            'data'          => [
                'order'  => $order,
            ],
            'message'       => 'success',
            'code'          => getMsgCode('success'),
        ]);
    }

    public function uploadImages(Request $request)
    {
        $driver = auth('api-driver')->user();
        $order = Order::where('id', $request->order_id)->orWhere('serial', $request->order_id)->first();
        if (!$order) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }

        $stored = [];
        $files = [];
        $groupId = (string) \Illuminate\Support\Str::uuid();
        if ($request->hasFile('images')) {
            $uploaded = $request->file('images');
            $files = is_array($uploaded) ? $uploaded : [$uploaded];
        }
        if ($request->hasFile('image')) {
            $files[] = $request->file('image');
        }
        foreach ($files as $file) {
            if ($file && ($row = $this->storeOrderImage($order, $file, $groupId))) {
                $stored[] = $this->orderImagePayload($row);
            }
        }

        $stringImages = [];
        if (!$request->hasFile('images') && $request->has('images') && is_array($request->get('images'))) {
            $stringImages = $request->get('images');
        }
        if (!$request->hasFile('image') && $request->filled('image') && is_string($request->get('image'))) {
            $stringImages[] = $request->get('image');
        }
        foreach ($stringImages as $image) {
            if ($image && ($row = $this->storeOrderImage($order, $image, $groupId))) {
                $stored[] = $this->orderImagePayload($row);
            }
        }

        if (empty($stored)) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('validation.required', ['attribute' => 'images']),
                'code' => getMsgCode('validationErrors')
            ]);
        }

        $this->updateDriverLastActivity($driver);
        $order->load('Files');

        return Response()->json([
            'data' => [
                'images' => $stored,
                'order' => new OrderResource($order),
            ],
            'message' => 'success',
            'code' => getMsgCode('success'),
        ]);
    }

    public function changestatus(Request $request)
    {
        $driver = auth('api-driver')->user();
        $this->updateDriverLocationFromRequest($driver, $request);
        $data = [];
        $order = Order::where('id',$request->order_id)->orWhere('serial',$request->order_id)->where('status','<>', 'delivered')->first();
        $Order = $order;
        if (!$order) {
            $order = Order::where('serial', $request->order_id)->where('status','<>', 'delivered')->first();
        }
        if (!$order) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }
        $status = $request->get('status');
        // $data['price'] = ;
        // $data['commission'] = ;
        $status_data = OrderStatus::where('key', $status)->first();
        $data['status_id'] = $status_data->id;
        $data['status'] = $status;
        if ($request->has('notes')) {
            $data['notes'] = $request->get('notes');
        }
        // if request has latitude and longitude, update the order latitude and longitude and log this in order log
        if ($request->has('latitude') && $request->has('longitude')) {
            $data['latitude'] = $request->get('latitude');
            $data['longitude'] = $request->get('longitude');
            $order->OrderLog()->create([
                'status' => 'location_updated',
                'details' => 'Location updated to ' . $request->get('latitude') . ', ' . $request->get('longitude'),
            ]);
            $order->update(['latitude' => $request->get('latitude'), 'longitude' => $request->get('longitude')]);
        }
        if ($request->has('signature')) {
            $data['signature'] = $request->get('signature');
        }
        if ($request->has('cash_type')) {
            $data['cash_type'] = $request->get('cash_type');
        }
        // if ($request->get('status') == 'at_office') {
            $data['driver_id'] = $driver->id;
        // }
        // ******************************************************
        if ($request->has('delivery_date')) {
            $data['delivery_date'] = Carbon::parse($request->get('delivery_date'));
            $rr = $Order->OrderLog()->latest()->first();
            if ($rr && $rr->status == 'reschedule') {
                $rr->details = $rr->details . ' (' .$request->delivery_date. ') ';
                $rr->added_by_type = 'driver';
                $rr->added_by_id = $driver->id;
                $rr->save();
            }
        }
        if ($request->has('status') && $request->get('status') != 'new' && $request->get('status') != $Order->status) {
            if ($request->get('status') == 'delivered') {
                $Order->update(['delivery_date' => Carbon::now()]);
                // fire update status on merchant side - dispatch to job
                $company = $Order->Company()->first();
                if($company && $company->id == 663){
                    $orderRef = (strpos($Order->refrence_no, '-') !== false) ? $Order->refrence_no_repeated : $Order->refrence_no;
                    SendMadarxWebhookJob::dispatch(
                        $orderRef,
                        'delivered',
                        $Order->serial,
                        Carbon::now()->format('Y-m-d H:i:s'),
                        'Package delivered to customer successfully'
                    ); // Run after HTTP response is sent
                }
                // fire update status on merchant side end
            }
            // webhook start - dispatch to job
            $company = $Order->Company()->first();
            if($company && $company->notify_url)
            {
                SendCompanyWebhookJob::dispatch(
                    $company->notify_url,
                    $Order->refrence_no,
                    $request->get('status')
                ); // Run after HTTP response is sent
            }
            // webhook end
            // signature
            if($request->get('status') == 'delivered' && $request->has('signature'))
            {
                $order->signature = $request->get('signature');
                $order->save();
            }
            // signature
            $log_data = [
                'status'        => $request->get('status'),
                'added_by_type' => 'driver',
                'added_by_id'   => $driver->id,
                'details'       => $status_data->details
                // 'details' =>  trans('words.'.$request->get('status')) . ' , ' . $request->get('notes')
            ];
            if ($request->has('deliver_failed_id')) {
                $log_data['reason'] = $request->get('deliver_failed_id');
                $log_data['details'] = $log_data['details'] . ' (' . @Term::find($request->get('deliver_failed_id'))->description . ')';
            }
            $Order->OrderLog()->create($log_data);
            if ($request->has('delivery_date')) {
                $data['delivery_date'] = Carbon::parse($request->get('delivery_date'));
                $rr = $Order->OrderLog()->latest()->first();
                if ($rr && $rr->status == 'reschedule') {
                    $rr->details = $rr->details . ' (' .$request->delivery_date. ') ';
                    $rr->save();
                }
            }
            $admin = Admin::first();
            $message = $this->orderStatusChangedMessage($Order, $request->get('status'));
            if($admin)
            {
                $admin->notify(new GeneralNotification($message, '/dashboard/orders/'.$Order->id ) );
            }
            if($Order->Company()->first())
            {
                $Order->Company()->first()->notify(new GeneralNotification($message, '/company/company-orders/'.$Order->id ) );
            }

            if ($request->get('status') == 'init') {
                OrderStatusSms::sendFor($Order, $request->get('status'), true);
                $Order->update(['receive_date' => Carbon::now()]);
            } else {
                OrderStatusSms::sendFor($Order, $request->get('status'));
            }
        }


        //make invoice if status=delivered
        if ($request->has('status') && in_array( $request->get('status') , ['delivered', 'returned'] ) && $request->get('status') != $Order->status) {
            if ($request->get('status') == 'delivered') {
                $Order->update(['delivery_date' => Carbon::now()]);
            }
            $this->createDeliveryInvoice($Order, $request->get('status'));
        }
        // ******************************************************
        $order->update($data);
        $this->linkOrderImagesToStatus($Order, $request, $status);
        $this->updateDriverLastActivity($driver);

        $order->unsetRelation('Files');
        $order = new OrderResource($order);
        return Response()->json([
            'data'          => [
                'order'  => $order,
            ],
            'message'       => 'success',
            'code'          => getMsgCode('success'),
        ]);
    }
    public function changestatus_old(Request $request)
    {
        $driver = auth('api-driver')->user();
        $this->updateDriverLocationFromRequest($driver, $request);
        $data = [];
        $order = Order::where('id',$request->order_id)->orWhere('serial',$request->order_id)->first();
        $Order = $order;
        if (!$order) {
            $order = Order::where('serial', $request->order_id)->first();
        }
        if (!$order) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }
        $status = $request->get('status');
        // $data['price'] = ;
        // $data['commission'] = ;
        $status_data = OrderStatus::where('key', $status)->first();
        $data['status_id'] = $status_data->id;
        $data['status'] = $status;
        if ($request->has('notes')) {
            $data['notes'] = $request->get('notes');
        }

        if ($request->has('signature')) {
            $data['signature'] = $request->get('signature');
        }
        if ($request->has('cash_type')) {
            $data['cash_type'] = $request->get('cash_type');
        }
        // if ($request->get('status') == 'at_office') {
            $data['driver_id'] = $driver->id;
        // }
        // ******************************************************
        if ($request->has('delivery_date')) {
            $data['delivery_date'] = Carbon::parse($request->get('delivery_date'));
            $rr = $Order->OrderLog()->latest()->first();
            if ($rr && $rr->status == 'reschedule') {
                $rr->details = $rr->details . ' (' .$request->delivery_date. ') ';
                $rr->added_by_type = 'driver';
                $rr->added_by_id = $driver->id;
                $rr->save();
            }
        }
        if ($request->has('status') && $request->get('status') != 'new' && $request->get('status') != $Order->status) {
            if ($request->get('status') == 'delivered') {
                $Order->update(['delivery_date' => Carbon::now()]);
                // fire update status on merchant side
                if($Order->Company()->first() && $Order->Company()->first()->id == 663){
                    if (strpos($Order->refrence_no, '-') !== false) {
                        sendMadarxWebhook($Order->refrence_no_repeated, 'delivered', $Order->serial, Carbon::now()->format('Y-m-d H:i:s'), 'Package delivered to customer successfully'  );
                    } else {
                        sendMadarxWebhook($Order->refrence_no, 'delivered', $Order->serial, Carbon::now()->format('Y-m-d H:i:s'), 'Package delivered to customer successfully'  );
                    }
                }
                // fire update status on merchant side end
            }
            // webhook start
            $company = $Order->Company()->first();
            if($company && $company->notify_url)
            {
                SendCompanyWebhookJob::dispatch(
                    $company->notify_url,
                    $Order->refrence_no,
                    $request->get('status')
                );
            }
            // webhook end
            // signature
            if($request->get('status') == 'delivered' && $request->has('signature'))
            {
                $order->signature = $request->get('signature');
                $order->save();
            }
            // signature
            $log_data = [
                'status'        => $request->get('status'),
                'added_by_type' => 'driver',
                'added_by_id'   => $driver->id,
                'details'       => $status_data->details
                // 'details' =>  trans('words.'.$request->get('status')) . ' , ' . $request->get('notes')
            ];
            if ($request->has('deliver_failed_id')) {
                $log_data['reason'] = $request->get('deliver_failed_id');
                $log_data['details'] = $log_data['details'] . ' (' . @Term::find($request->get('deliver_failed_id'))->description . ')';
            }
            $Order->OrderLog()->create($log_data);
            if ($request->has('delivery_date')) {
                $data['delivery_date'] = Carbon::parse($request->get('delivery_date'));
                $rr = $Order->OrderLog()->latest()->first();
                if ($rr && $rr->status == 'reschedule') {
                    $rr->details = $rr->details . ' (' .$request->delivery_date. ') ';
                    $rr->save();
                }
            }
            $admin = Admin::first();
            $message = $this->orderStatusChangedMessage($Order, $request->get('status'));
            if($admin)
            {
                $admin->notify(new GeneralNotification($message, '/dashboard/orders/'.$Order->id ) );
            }
            if($Order->Company()->first())
            {
                $Order->Company()->first()->notify(new GeneralNotification($message, '/company/company-orders/'.$Order->id ) );
            }

            if ($request->get('status') == 'init') {
                OrderStatusSms::sendFor($Order, $request->get('status'), true);
                $Order->update(['receive_date' => Carbon::now()]);
            } else {
                OrderStatusSms::sendFor($Order, $request->get('status'));
            }
        }


        //make invoice if status=delivered
        if ($request->has('status') && in_array( $request->get('status') , ['delivered', 'returned'] ) && $request->get('status') != $Order->status) {
            if ($request->get('status') == 'delivered') {
                $Order->update(['delivery_date' => Carbon::now()]);
            }
            $this->createDeliveryInvoice($Order, $request->get('status'));
        }
        // ******************************************************
        $order->update($data);
        $this->updateDriverLastActivity($driver);

        $order = new OrderResource($order);
        return Response()->json([
            'data'          => [
                'order'  => $order,
            ],
            'message'       => 'success',
            'code'          => getMsgCode('success'),
        ]);
    }
    public function changestatusArr(Request $request)
    {
        $driver = auth('api-driver')->user();
        $this->updateDriverLocationFromRequest($driver, $request);
        $data = [];
        $orders = Order::whereIn('id',$request->order_ids)->orWhereIn('serial',$request->order_ids)->where('status','<>', 'delivered');
        $orders_1 = Order::whereIn('id',$request->order_ids)->orWhereIn('serial',$request->order_ids)->where('status','<>', 'delivered')->get();
        if ($orders->count() == 0) {
            $lst = [];
            foreach( $request->order_ids as $el){
                $lst[] = strtolower($el);
            }
            
            $orders = Order::whereIn('serial', $lst)->where('status','<>', 'delivered');
            $orders_1 = Order::whereIn('serial', $lst)->where('status','<>', 'delivered')->get();
        }
        if ($orders->count() == 0) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }
        $status = $request->get('status');
        $status_data = OrderStatus::where('key', $status)->first();
        // $data['price'] = ;
        // $data['commission'] = ;
        // $data['status_id'] = OrderStatus::where('key', $status)->first()->id;
        $data['status'] = $status;
        if ($request->has('notes')) {
            $data['notes'] = $request->get('notes');
        }
        if ($request->has('signature')) {
            $data['signature'] = $request->get('signature');
        }
        // if ($request->get('status') == 'at_office') {
            $data['driver_id'] = $driver->id;
        // }
        // $orders->update($data);

        foreach ($orders_1 as $Order) {

            // ******************************************************
            if ($request->has('delivery_date')) {
                $data['delivery_date'] = Carbon::parse($request->get('delivery_date'));
                $rr = $Order->OrderLog()->latest()->first();
                if ($rr && $rr->status == 'reschedule') {
                    $rr->details = $rr->details . ' (' .$request->delivery_date. ') ';
                    $rr->save();
                }
            }
            if ($request->has('status') && $request->get('status') != 'new' && $request->get('status') != $Order->status) {
                // webhook start
            if($Order->Company()->first() && $Order->Company()->first()->notify_url)
            {
                /*$ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $Order->Company()->first()->notify_url."refrence_no=$Order->refrence_no&status=$request->get('status')");
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                $output = curl_exec($ch);
                curl_close($ch);*/
                $company = $Order->Company()->first();
                SendCompanyWebhookJob::dispatch(
                    $company->notify_url,
                    $Order->refrence_no,
                    $request->get('status')
                ); // Run after HTTP response is sent

            }
            // webhook end
                $log_data = [
                    'status' => $request->get('status'),
                    'details' => $status_data->details,
                    'added_by_type' => 'driver',
                    'added_by_id' => $driver->id,
                    // 'details' =>  trans('words.'.$request->get('status')) . ' , ' . $request->get('notes')
                ];
                if ($request->has('deliver_failed_id')) {
                    $log_data['reason'] = $request->get('deliver_failed_id');
                    $log_data['details'] = $log_data['details'] . ' (' . @Term::find($request->get('deliver_failed_id'))->description . ')';
                }
                $Order->OrderLog()->create($log_data);
                if ($request->has('delivery_date')) {
                    $data['delivery_date'] = Carbon::parse($request->get('delivery_date'));
                    $rr = $Order->OrderLog()->latest()->first();
                    if ($rr && $rr->status == 'reschedule') {
                        $rr->details = $rr->details . ' (' .$request->delivery_date. ') ';
                        $rr->added_by_type = 'driver';
                        $rr->added_by_id = $driver->id;
                        $rr->save();
                    }
                }
                $admin = Admin::first();
                $message = $this->orderStatusChangedMessage($Order, $request->get('status'));
                if($admin)
                {
                    $admin->notify(new GeneralNotification($message, '/dashboard/orders/'.$Order->id ) );
                }
                if($Order->Company()->first())
                {
                    $Order->Company()->first()->notify(new GeneralNotification($message, '/company/company-orders/'.$Order->id ) );
                }

                if ($request->get('status') == 'init') {
                    OrderStatusSms::sendFor($Order, $request->get('status'), true);
                    $Order->update(['receive_date' => Carbon::now()]);
                } else {
                    OrderStatusSms::sendFor($Order, $request->get('status'));
                }
            }


            //make invoice if status=delivered
            if ($request->has('status') && in_array( $request->get('status') , ['delivered', 'returned'] ) && $request->get('status') != $Order->status) {
                if ($request->get('status') == 'delivered') {
                    $Order->update(['delivery_date' => Carbon::now()]);
                }
                $this->createDeliveryInvoice($Order, $request->get('status'));
            }
            // ******************************************************
        }
        $orders->update($data);
        $this->updateDriverLastActivity($driver);


        $orders =  OrderResource::collection($orders_1);
        return Response()->json([
            'data'          => [
                'orders'  => $orders,
            ],
            'message'       => 'success',
            'code'          => getMsgCode('success'),
        ]);
    }
    public function reschedule(Request $request)
    {
        $driver = auth('api-driver')->user();
        $this->updateDriverLocationFromRequest($driver, $request);
        $data = [];
        $order = Order::where('status','<>', 'delivered')->find($request->order_id);
        if (!$order) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }
        $details = $request->get('details');
        // $data['price'] = ;
        // $data['commission'] = ;
        $status_data = OrderStatus::where('key', 'reschedule')->first();
        $data['status'] = 'reschedule';
        $order->status = 'reschedule';
        $order->save();
        $data['details'] = $details;
        $data['added_by_type'] = 'driver';
        $data['added_by_id'] = $driver->id;
        if ($request->has('date')) {
            $data['details'] = $status_data->details . ' (' .$request->date. ') ';
            $order->update(['delivery_date' => Carbon::parse($request->get('date'))]);
            $admin = Admin::first();
            $message = notificationMessage('order.reschedule', [
                'order_id' => $order->id,
                'status' => trans('words.reschedule'),
            ]);
            if($admin)
            {
                $admin->notify(new GeneralNotification($message, '/dashboard/orders/'.$order->id ) );
            }
            if($order->Company()->first())
            {
                $order->Company()->first()->notify(new GeneralNotification($message, '/company/company-orders/'.$order->id ) );
            }
        }
        $order->OrderLog()->create($data);
        $this->linkOrderImagesToStatus($order, $request, 'reschedule');
        $this->updateDriverLastActivity($driver);


        $order = new OrderResource($order);
        return Response()->json([
            'data'          => [
                'order'  => $order,
            ],
            'message'       => 'success',
            'code'          => getMsgCode('success'),
        ]);
    }
    
    public function NotCollectedStatistics()
    {
        $driver = Auth::guard('api-driver')->user();
        $orders_drivers_not_get_paid = $driver->Order()->whereHas('Invoice', function($q){
                                            $q->where('driver_paied', '0');
                                        })
                                        ->where('status', 'delivered')
                                        ->where('collected', 0)
                                        ->with(['Company','PaymentMethod','City', 'Invoice'])
                                        ->paginate(40);
        $orders_drivers_not_get_paid->data = OrderResource::collection($orders_drivers_not_get_paid);
        
        $not_c = $driver->Order()->whereHas('Invoice', function($q){
                                            $q->where('driver_paied', '0');
                                        })
                                        ->where('status', 'delivered')
                                        ->where('collected', 0);
        return Response()->json([
                'data' => [
                    // 'orders_count' => $driver->Invoice()->where('orders.status', 'delivered')->count(),
                    // 'total_cost' => $driver->Invoice()->where('orders.status', 'delivered')->sum('orders.price'),
                    'orders_count' => $driver->Order()->whereHas('Invoice', function($q){
                                            $q->where('driver_paied', '0');
                                        })
                                        ->where('status', 'delivered')
                                        ->where('collected', 0)->count(),
                    // 'orders_count' => $driver->Order()->where('collected', '0')->where('status', 'delivered')->count(),
                    // 'total_cost' => $driver->Order()->where('collected', '0')->where('status', 'delivered')->sum('orders.price'),
                    'total_cost' => $driver->Order()->whereHas('Invoice', function($q){
                                            $q->where('driver_paied', '0');
                                        })
                                        ->where('status', 'delivered')
                                        ->where('collected', 0)->sum('orders.price'),
                    'total_network' => \App\Support\DriverFinance::sumDriverNetwork((clone $not_c)->with('PaymentMethod')->get()),
                    'total_cash' => \App\Support\DriverFinance::sumDriverCash((clone $not_c)->with('PaymentMethod')->get()), 
                    'orders' => $orders_drivers_not_get_paid
                ],
                'message' => 'success',
                'code' => getMsgCode('success')
        ]);
    }
    
    public function InvoicesStatistics()
    {
        $driver = Auth::guard('api-driver')->user();
        $driver_finances = $driver->DriverFianance()->where('collected_from_driver', 0)->with(['Admin','Driver'])->paginate(40);
        $orders_ids = [];
        $ids = $driver->DriverFianance()->where('collected_from_driver', 0)->pluck('orders');
        foreach($ids as $ls){
            $orders_ids = array_merge($orders_ids, explode(',', $ls));
        }
        $driver_finances->data = InvoicesResource::collection($driver_finances);
        $t_amount = 0;
        foreach($driver->DriverFianance()->where('collected_from_driver', '0')->get() as $e){
            $t_amount += $e->total_amount;
        }
        
        $not_c = $driver->Order()->whereHas('Invoice', function($q){
                                            $q->where('driver_paied', '0');
                                        })
                                        ->where('status', 'delivered')
                                        ->where('collected', 0);
        return Response()->json([
                'data' => [
                    'finance_not_collected_count' => $driver->Invoice()->where('orders.status', 'delivered')->where('orders.collected', 0)->count(),
                    'total_money_network' => \App\Support\DriverFinance::sumDriverNetwork((clone $not_c)->with('PaymentMethod')->get()),
                    'total_money_cash' => \App\Support\DriverFinance::sumDriverCash((clone $not_c)->with('PaymentMethod')->get()), 
                    'orders_count' => $driver->Order()->whereIn('id', $orders_ids)->count(),
                    // 'total_cost' => $driver->DriverFianance()->where('collected_from_driver', '0')->sum('total_amount'),
                    'total_cost' => $t_amount,
                    'invoices' => $driver_finances
                ],
                'message' => 'success',
                'code' => getMsgCode('success')
        ]);
    }
    
    public function InvoiceShow($id)
    {
        $driver = Auth::guard('api-driver')->user();
        $row = $driver->DriverFianance()->find($id);
        $row = new InvoiceResource($row);
        return Response()->json([
                'data' => [
                    'invoice' => $row
                ],
                'message' => 'success',
                'code' => getMsgCode('success')
        ]);
    }
    
    public function changeCashType(Request $request)
    {
        $driver = auth('api-driver')->user();
        $data = [];
        $order = Order::find($request->order_id);
        if (!$order) {
            return Response()->json([
                'data' => [
                ],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound')
            ]);
        }
        $details = $request->get('details');
        // $data['price'] = ;
        // $data['commission'] = ;
        if($request->has('cash_type')  && in_array($request->get('cash_type'), ['network', 'cash', 'network_cash'])){
            $order->cash_type = $request->get('cash_type');
        }
        if( $request->has('cash_amount') && $request->get('cash_amount') != '' ){
            $order->include_delivery_cost = 1;
            $order->cash_amount = $request->get('cash_amount');
        }
        $order->save();
            
        $data['status'] = 'cash_type';
        $data['details'] = $details;
        $data['added_by_type'] = 'driver';
        $data['added_by_id'] = $driver->id;
        $order->OrderLog()->create($data);
        $this->updateDriverLastActivity($driver);


        $order = new OrderResource($order);
        return Response()->json([
            'data'          => [
                'order'  => $order,
            ],
            'message'       => 'success',
            'code'          => getMsgCode('success'),
        ]);
    }

    public function changePaymentMethod(Request $request)
    {
        $driver = auth('api-driver')->user();
        $order = Order::find($request->order_id);
        if (!$order) {
            return Response()->json([
                'data' => [],
                'message' => trans('words.no result'),
                'code' => getMsgCode('notFound'),
            ]);
        }

        $paymentMethodId = $request->get('payment_method_id');
        $paymentMethod = PaymentMethod::find($paymentMethodId);
        if (!$paymentMethod) {
            return Response()->json([
                'data' => [],
                'message' => 'payment method not found',
                'code' => getMsgCode('validationErrors'),
            ]);
        }

        $currentPaymentMethod = $order->PaymentMethod;
        $allowedIds = collect([(int) $order->payment_method_id]);
        if ($currentPaymentMethod) {
            $allowedIds = $allowedIds->merge(
                $currentPaymentMethod->Children()->pluck('id')
            );
            if ((int) $currentPaymentMethod->parent > 0) {
                $allowedIds->push((int) $currentPaymentMethod->parent);
                $allowedIds = $allowedIds->merge(
                    PaymentMethod::where('parent', $currentPaymentMethod->parent)->pluck('id')
                );
            }
        }
        if (!$allowedIds->map(fn ($id) => (int) $id)->contains((int) $paymentMethodId)) {
            return Response()->json([
                'data' => [],
                'message' => 'payment method not allowed for this order',
                'code' => getMsgCode('validationErrors'),
            ]);
        }

        if ($paymentMethod->required_action === 'cod_cash_and_online') {
            if ($request->get('cod_cash_amount') === null || $request->get('cod_cash_amount') === '') {
                return Response()->json([
                    'data' => [],
                    'message' => 'cod_cash_amount is required',
                    'code' => getMsgCode('validationErrors'),
                ]);
            }
            if ($request->get('cod_online_amount') === null || $request->get('cod_online_amount') === '') {
                return Response()->json([
                    'data' => [],
                    'message' => 'cod_online_amount is required',
                    'code' => getMsgCode('validationErrors'),
                ]);
            }
        }

        $order->payment_method_id = $paymentMethod->id;
        if ($request->has('cod_cash_amount') && $request->get('cod_cash_amount') !== '') {
            $order->cod_cash_amount = $request->get('cod_cash_amount');
        }
        if ($request->has('cod_online_amount') && $request->get('cod_online_amount') !== '') {
            $order->cod_online_amount = $request->get('cod_online_amount');
        }
        $order->save();

        $order->OrderLog()->create([
            'status' => 'payment_method',
            'details' => $request->get('details') ?: ('payment method updated to #' . $paymentMethod->id),
            'added_by_type' => 'driver',
            'added_by_id' => $driver->id,
        ]);
        $this->updateDriverLastActivity($driver);

        return Response()->json([
            'data' => [
                'order' => new OrderResource($order->fresh()),
            ],
            'message' => 'success',
            'code' => getMsgCode('success'),
        ]);
    }
    
    
    public function MenuCounts()
    {
        $driver = Auth::guard('api-driver')->user();
        
        $t_amount = 0;
        foreach($driver->DriverFianance()->where('collected_from_driver', '0')->get() as $e){
            $t_amount += $e->total_amount;
        }
        return Response()->json([
                'data' => [
                    'processing_orders_count' => $driver->Order()->where('status', 'at_office' )->count(),
                    'not_collected_orders_count' => $driver->Order()->whereHas('Invoice', function($q){
                                            $q->where('driver_paied', '0');
                                        })
                                        ->where('status', 'delivered')
                                        ->where('collected', 0)->count(),
                    'finance_total_cost' => $t_amount,
                ],
                'message' => 'success',
                'code' => getMsgCode('success')
        ]);
    }
    
}
