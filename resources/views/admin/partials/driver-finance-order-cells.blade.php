@php
    $financeDriver = $financeDriver ?? ($item->Driver ?? null);
    $shipmentCost = \App\Support\DriverFinance::shipmentCost($item);
    $driverCommission = \App\Support\DriverFinance::driverCommission($item, $financeDriver);
    $shipmentNet = \App\Support\DriverFinance::shipmentNet($item, $financeDriver);
    $cashAmount = \App\Support\DriverFinance::driverCashAmount($item);
    $networkAmount = \App\Support\DriverFinance::driverNetworkAmount($item);
    $codAmount = \App\Support\DriverFinance::codOrderAmount($item);
@endphp
@if (showShipmentCost())
<td>{{ number_format($shipmentCost, 2) }}</td>
@endif
<td>{{ number_format($driverCommission, 2) }}</td>
<td>{{ number_format($shipmentNet, 2) }}</td>
<td>{{ $cashAmount > 0 ? number_format($cashAmount, 2) : '-' }}</td>
<td>{{ $networkAmount > 0 ? number_format($networkAmount, 2) : '-' }}</td>
<td>{{ $codAmount > 0 ? number_format($codAmount, 2) : '-' }}</td>
