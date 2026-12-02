@extends('admin.reports.pdf.master')
@section('content')
@php
    $financeShipmentCost = \App\Support\DriverFinance::batchShipmentCost($orders);
    $financeNetProfit = $financeShipmentCost - $row->driver_amount;
@endphp
<br>
<br>
<br>
<div class="col-md-6">
    <div class="col-md-12 text-center" style="">
        <h3>  التفاصيل </h3>
      </div>
    <table class="table table-striped" style="  border: 1px solid gray;">
        <thead>

        <tbody>
            <tr style="  border: 1px solid gray;">
                <th scope="row" style="  border: 1px solid gray; color:#000;">اسم السائق</th>
                <td style="  border: 1px solid gray;">{{$driver->first_name}}</td>

            </tr>

            <tr>
                <th scope="row" style="  border: 1px solid gray;  color:#000;"> اسم العائله  </th>
                <td style="  border: 1px solid gray;">{{$driver->last_name}}</td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;"> رقم الجوال</th>
                <td style="  border: 1px solid gray;">{{$driver->phone}}</td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;"> رقم الهويه</th>
                <td style="  border: 1px solid gray;">{{$driver->identical_number}}</td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">  البريد الالكتروني</th>
                <td style="  border: 1px solid gray;">{{$driver->email}}</td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">   الجنسيه</th>
                <td style="  border: 1px solid gray;">{{$driver->nationality}}</td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">   </th>
                <td style="  border: 1px solid gray;"></td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">   نقدي</th>
                <td style="  border: 1px solid gray;">{{ number_format($row->cash_amount, 2) }}</td>
            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">   شبكة</th>
                <td style="  border: 1px solid gray;">{{ number_format($row->network_amount, 2) }}</td>
            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">   الحساب الكلي (COD)</th>
                <td style="  border: 1px solid gray;">{{ number_format($row->total_amount, 2) }}</td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">تكلفة الشحن</th>
                <td style="  border: 1px solid gray;">{{ number_format($financeShipmentCost, 2) }}</td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">حساب السائق ({{ $driver->commission ?? 0 }}%)</th>
                <td style="  border: 1px solid gray;">{{ number_format($row->driver_amount, 2) }}</td>

            </tr>
            <tr>
                <th scope="row" style="  border: 1px solid gray; color:#000;">صافي الربح</th>
                <td style="  border: 1px solid gray;">{{ number_format($financeNetProfit, 2) }}</td>

            </tr>
        </tbody>
    </table>
</div>

<div class="col-md-12">
    <div class="col-md-12 text-center" style="">
        <h3> الطلبات التي تم تحصيلها  </h3>
      </div>
      <table class="table table-striped table-bordered">
        <thead>
            @php
                $i = 1;
            @endphp
            <tr>

                <th>
                    #
                </th>
                {{--  <th>IDs </th>  --}}
                <th>  اسم المتجر </th>
                <th>   رقم تليفون المتجر </th>
                <th>  اسم المستلم </th>
                <th>    رقم الجوال</th>
                <th>   المدينه	   </th>
                <th>   العنوان بالتفصيل	   </th>
                <th>    عدد المنتجات	   </th>
                <th>  السعر</th>
                <th>  تكلفة الشحن</th>
                <th>  عمولة السائق</th>
                <th>  صافي الشحن</th>
                <th>  نقدي</th>
                <th>  شبكة</th>
                <th>  الإجمالي (COD)</th>
                <th>  طريقه الدفع </th>
                {{--  <th>   ملحوظات </th>  --}}
                <th>    الحالة </th>
                <th>    رقم المرجع </th>
                <th>  رقم التسلسل </th>
                <th>    تاريخ الانشاء</th>


            </tr>
        </thead>

        <tbody>
            @foreach($orders as $item)

            <tr>
                <td>
                    {{$i++}}
                </td>
                <td>{{$item->Company->name ?? ''}} </td>
                <td>{{$item->Company->phone ?? ''}} </td>
                <td>{{$item->recipent_name}} </td>
                <td>{{$item->phone}} </td>
                <td> {{ $item->City->name ?? '' }}</td>
                <td>{{$item->adress_details}} </td>
                <td>{{$item->packages_number}} </td>
                <td>{{$item->price}}</td>
                @include('admin.partials.driver-finance-order-cells', ['financeDriver' => $driver])
                <td>{{$item->PaymentMethod->name ?? '' }}</td>
                <td>
                    {{__('words.'.$item->status)}}
                </td>
                <td>{{$item->refrence_no}}</td>
                <td>{{$item->serial}}</td>
                <td>{{$item->created_at}}</td>




            </tr>
            @endforeach




        </tbody>
    </table>
</div>

@endsection
