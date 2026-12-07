@php
    $totals = \App\Support\DriverFinance::batchTotals($orders, $driver);
@endphp
{!! Form::open(['url' => route('drivers.cashed-orders', $driver->id), 'method' => 'post', 'id' => 'cashed-orders-form']) !!}
@csrf

@if ($orders->count() > 0)
    <div class="row m-b-15">
        <div class="col-md-3">
            <div class="card-box widget-user" style="background-color: #f5f5f5;">
                <div class="text-center">
                    <h3 class="text-info m-0">{{ number_format($totals['cash_amount'], 2) }}</h3>
                    <h5 class="m-t-5 m-b-0">نقدي</h5>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-box widget-user" style="background-color: #f5f5f5;">
                <div class="text-center">
                    <h3 class="text-info m-0">{{ number_format($totals['network_amount'], 2) }}</h3>
                    <h5 class="m-t-5 m-b-0">شبكة</h5>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-box widget-user" style="background-color: #f5f5f5;">
                <div class="text-center">
                    <h3 class="text-info m-0">{{ number_format($totals['total_amount'], 2) }}</h3>
                    <h5 class="m-t-5 m-b-0">الإجمالي (COD)</h5>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-box widget-user" style="background-color: #f5f5f5;">
                <div class="text-center">
                    <h3 class="text-info m-0">{{ number_format($totals['driver_amount'], 2) }}</h3>
                    <h5 class="m-t-5 m-b-0">عمولة السائق</h5>
                </div>
            </div>
        </div>
    </div>
@endif

<div style="overflow-x: auto; max-height: 60vh;">
    <table class="table table-striped table-bordered">
        <thead>
            <tr>
                <th>
                    #
                    <!-- <input type="checkbox" class="ids" id="checkAllCashed" checked> -->
                </th>
                <th>المستحق للسائق</th>
                <th>اسم المتجر</th>
                <th>رقم تليفون المتجر</th>
                <th>اسم المستلم</th>
                <th>رقم الهاتف</th>
                <th>المدينه</th>
                <th>العنوان بالتفصيل</th>
                <th>عدد القطع بالطرد</th>
                <th>السعر</th>
                @if (showShipmentCost())
                <th>تكلفة الشحن</th>
                @endif
                <th>نقدي</th>
                <th>شبكة</th>
                <th>الإجمالي (COD)</th>
                <th>طريقه الدفع</th>
                <th>الحالة</th>
                <th>رقم المرجع</th>
                <th>رقم التسلسل</th>
                <th>تاريخ االتسليم</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $item)
                @php
                    $cashAmount = \App\Support\DriverFinance::driverCashAmount($item);
                    $networkAmount = \App\Support\DriverFinance::driverNetworkAmount($item);
                    $codAmount = \App\Support\DriverFinance::codOrderAmount($item);
                @endphp
                <tr>
                    <td>
                        {{ $loop->iteration }}
                        <!-- <input type="checkbox" name="ids[]" value="{{ $item->id }}" class="ids cashed-order-id" checked> -->
                    </td>
                    <td>{{ \App\Support\DriverFinance::driverCommission($item, $driver) }}</td>
                    <td>{{ @$item['company']['name'] }}</td>
                    <td>{{ @$item['company']['phone'] }}</td>
                    <td>{{ $item->recipent_name }}</td>
                    <td>{{ $item->phone }}</td>
                    <td>{{ @$item['City']['name'] }}</td>
                    <td>{{ $item->adress_details }}</td>
                    <td>{{ $item->packages_number }}</td>
                    <td>{{ $item->price }}</td>
                    @if (showShipmentCost())
                    <td>{{ \App\Support\DriverFinance::codShipmentCost($item) }}</td>
                    @endif
                    <td>{{ $cashAmount > 0 ? number_format($cashAmount, 2) : '-' }}</td>
                    <td>{{ $networkAmount > 0 ? number_format($networkAmount, 2) : '-' }}</td>
                    <td>{{ $codAmount > 0 ? number_format($codAmount, 2) : '-' }}</td>
                    <td>{{ @$item['PaymentMethod']['name'] }}</td>
                    <td>{{ __('words.'.$item->status) }}</td>
                    <td>{{ $item->refrence_no }}</td>
                    <td>{{ $item->serial }}</td>
                    <td>{{ $item->delivery_date }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="19" class="text-center">لا توجد طلبات للتصفية</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($orders->count() > 0)
    <div class="m-t-15 text-left">
        <!-- <button type="submit" class="btn btn-success" onclick="return confirm('هل تريد تصفية الطلبات المحددة من السائق؟')">
            تصفية الطلبات المحددة
        </button> -->
        <button type="submit" name="collect_all" value="1" class="btn btn-warning" onclick="return confirm('هل تريد تصفية جميع الطلبات غير المصفّاة من السائق؟ ({{ $orders->count() }} طلب)')">
            تصفية جميع الطلبات
        </button>
    </div>
@endif
{!! Form::close() !!}
