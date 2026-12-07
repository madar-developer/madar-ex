@extends('admin.layout.app')
@section('style')

<style>
    .text-muted {
        color: #000 !important;
    }
    .morris-hover.morris-default-style {
    position: absolute;
    }

    .dash-stats-card {
        background: #fff;
        border: 1px solid #e6ecf2;
        border-radius: 6px;
        padding: 10px 12px 6px;
        margin-bottom: 16px;
    }

    .dash-stats-card .dash-stats-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 1px solid #edf1f5;
    }

    .dash-stats-card .dash-stats-head h4 {
        margin: 0;
        color: #1a2857;
        font-size: 14px;
        font-weight: 700;
    }

    .dash-stats-card .dash-stats-count {
        background: #e8f1fb;
        color: #1a2857;
        border-radius: 12px;
        padding: 1px 8px;
        font-size: 11px;
        font-weight: 700;
    }

    .dash-stats-table-wrap {
        max-height: 280px;
        overflow: auto;
    }

    .dash-stats-table {
        width: 100%;
        margin: 0;
        font-size: 12px;
    }

    .dash-stats-table > thead > tr > th,
    .dash-stats-table > tbody > tr > td {
        padding: 5px 6px !important;
        vertical-align: middle !important;
        white-space: nowrap;
        border-color: #edf1f5 !important;
    }

    .dash-stats-table > thead > tr > th {
        background: #f5f8fb;
        color: #4b5563;
        font-weight: 700;
        font-size: 11px;
        position: sticky;
        top: 0;
        z-index: 1;
    }

    .dash-stats-table .name-col {
        white-space: normal;
        font-weight: 700;
        color: #271f22;
        max-width: 140px;
    }

    .dash-stats-table .num {
        text-align: center;
        font-weight: 700;
    }

    .dash-stats-table .num.orders { color: #188ae2; }
    .dash-stats-table .num.processing { color: #f7b84b; }
    .dash-stats-table .num.delivering { color: #3b82f6; }
    .dash-stats-table .num.reschedule { color: #8b5cf6; }
    .dash-stats-table .num.delivered { color: #10c469; }
    .dash-stats-table .num.failed { color: #f1556c; }

    .salla-badge {
        display: inline-block;
        border-radius: 10px;
        padding: 1px 7px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .salla-badge.yes {
        background: #dcfce7;
        color: #166534;
    }

    .salla-badge.no {
        background: #f3f4f6;
        color: #6b7280;
    }

    .dash-stats-empty {
        color: #6b7280;
        text-align: center;
        padding: 18px 8px;
        margin: 0;
        font-size: 12px;
    }
</style>
<script src="{{ asset('/adminto/assets/js/modernizr.min.js')}}"></script>
{{-- .h4{
    color:#000;
} --}}
@endsection
@section('content')
<div class="row flex-row">





    <div class="col-lg-3 col-md-6">
        <div class="card-box" style="background-color: #c2daf4;">


            <h4 class="header-title m-t-0 m-b-30" style="color: #000;">عدد المتاجر والشركات</h4>

            <div class="widget-chart-1">
                <div class="widget-chart-box-1">
                    <i class="fa fa-university" aria-hidden="true"></i>
                </div>
                <div class="widget-detail-1">
                    <h2 class="p-t-10 m-b-0" style="color: #000;"> {{\App\Models\Company::count()}} </h2>
                    <p class="text-muted" style="color: #000; !important">إجمالي عدد الشركات</p>
                </div>
            </div>
        </div>
    </div>



    <div class="col-lg-3 col-md-6">

        <div class="card-box" style="background-color: #c2daf4;">


            <h4 class="header-title m-t-0 m-b-30" style="color: #000;">عدد الطلبات</h4>

            <div class="widget-chart-1">
                <div class="widget-chart-box-1">
                    <i class="fa fa-archive" aria-hidden="true"></i>
                </div>
                <div class="widget-detail-1">
                    <h2 class="p-t-10 m-b-0" style="color: #000;"> {{\App\Models\Order::count()}}</h2>
                    <p class="text-muted"> عدد الطلبات إجمالي </p>
                </div>
            </div>
        </div>
    </div>



    <div class="col-lg-3 col-md-6">
        <div class="card-box" style="background-color: #c2daf4;">


            <h4 class="header-title m-t-0 m-b-30" style="color: #000;">عدد الحولات</h4>

            <div class="widget-chart-1">
                <div class="widget-chart-box-1">
                    <i class="fa fa-usd" aria-hidden="true"></i>
                </div>
                <div class="widget-detail-1">
                    <h2 class="p-t-10 m-b-0" style="color: #000;"> {{\App\Models\Transfer::count()}} </h2>
                    <p class="text-muted"> عدد الحولات إجمالي </p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="card-box" style="background-color: #c2daf4;">


            <h4 class="header-title m-t-0 m-b-30" style="color: #000;">عدد المستخدمين</h4>

            <div class="widget-chart-1">
                <div class="widget-chart-box-1">
                    <i class="fa fa-users" aria-hidden="true"></i>
                </div>
                <div class="widget-detail-1">
                    <h2 class="p-t-10 m-b-0" style="color: #000;"> {{\App\Models\Admin::count()}} </h2>
                    <p class="text-muted"> عدد المستخدمين </p>
                </div>
            </div>
        </div>
    </div>
    <br>
    <br>






</div>
<!-- end row -->

<div class="row flex-row">
    <div class="col-lg-6">
        <div class="dash-stats-card">
            <div class="dash-stats-head">
                <h4>السائقون النشطون اليوم</h4>
                <span class="dash-stats-count">{{ ($activeDriversStats ?? collect())->count() }}</span>
            </div>
            <div class="dash-stats-table-wrap">
                @if(($activeDriversStats ?? collect())->isNotEmpty())
                    <table class="table table-striped table-bordered dash-stats-table">
                        <thead>
                            <tr>
                                <th>السائق</th>
                                <th class="num">الطلبات</th>
                                <th class="num">بالمستودع</th>
                                <th class="num">جاري التوصيل</th>
                                <th class="num">جدولة التوصيل</th>
                                <th class="num">تم التسليم</th>
                                <th class="num">تعذر</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeDriversStats as $driver)
                                <tr>
                                    <td class="name-col">{{ trim(($driver->first_name ?? '').' '.($driver->last_name ?? '')) ?: ('سائق #'.$driver->id) }}</td>
                                    <td class="num orders">{{ $driver->orders_count }}</td>
                                    <td class="num processing">{{ $driver->processing_count }}</td>
                                    <td class="num delivering">{{ $driver->delivering_count }}</td>
                                    <td class="num reschedule">{{ $driver->reschedule_count }}</td>
                                    <td class="num delivered">{{ $driver->delivered_count }}</td>
                                    <td class="num failed">{{ $driver->failed_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="dash-stats-empty">لا يوجد سائقون نشطون اليوم</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="dash-stats-card">
            <div class="dash-stats-head">
                <h4>الشركات النشطة (آخر 30 يومًا)</h4>
                <span class="dash-stats-count">{{ ($companiesStats ?? collect())->count() }}</span>
            </div>
            <div class="dash-stats-table-wrap">
                @if(($companiesStats ?? collect())->isNotEmpty())
                    <table class="table table-striped table-bordered dash-stats-table">
                        <thead>
                            <tr>
                                <th>الشركة</th>
                                <th>سلة</th>
                                <th class="num">الطلبات</th>
                                <th class="num">بالمستودع</th>
                                <th class="num">جاري التوصيل</th>
                                <th class="num">جدولة التسليم</th>
                                <th class="num">تم التسليم</th>
                                <th class="num">تعذر</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($companiesStats as $company)
                                <tr>
                                    <td class="name-col">{{ $company->name }}</td>
                                    <td>
                                        @if(!empty($company->is_salla))
                                            <span class="salla-badge yes">سلة</span>
                                        @else
                                            <span class="salla-badge no">لا</span>
                                        @endif
                                    </td>
                                    <td class="num orders">{{ $company->orders_count }}</td>
                                    <td class="num processing">{{ $company->processing_count }}</td>
                                    <td class="num delivering">{{ $company->delivering_count }}</td>
                                    <td class="num reschedule">{{ $company->reschedule_count }}</td>
                                    <td class="num delivered">{{ $company->delivered_count }}</td>
                                    <td class="num failed">{{ $company->failed_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="dash-stats-empty">لا توجد شركات نشطة خلال آخر 30 يومًا</p>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row flex-row">

    <div class="col-lg-3">
        <div class="card-box">
            <h4 class="header-title m-t-0">المتاجر</h4>
            <div id="morris-bar-example" style="height: 280px;"></div>
        </div>
    </div><!-- end col -->
    <div class="col-lg-3">
        <div class="card-box">
            <h4 class="header-title m-t-0">عدد الطلبات</h4>
            <div id="morris-bar-example2" style="height: 280px;"></div>
        </div>
    </div><!-- end col -->
    <div class="col-lg-3">
        <div class="card-box">
            <h4 class="header-title m-t-0">مبالغ الطلبات</h4>
            <div id="morris-line-example" style="height: 280px;"></div>
        </div>
    </div><!-- end col -->
    <div class="col-lg-3">
        <div class="card-box">

            <h4 class="header-title m-t-0"> الطلبات من حيث الحالات </h4>

            <div class="widget-chart text-center">
                <div id="morris-donut-example" style="height: 245px;"></div>
            </div>
        </div>
    </div><!-- end col -->
</div>
<div class="row flex-row">
    @foreach (\App\Models\OrderStatus::get() as $item)

    <div class="col-lg-3 col-md-6">
        <a href="{{url('/dashboard/orders?status='.$item->key)}}">
        <div class="card-box" style="background-color: {{$item->color}};">


            <h4 class="header-title m-t-0 m-b-30" style="color: #000;"> الطلبات {{$item->name}}</h4>

            <div class="widget-chart-1">
                <div class="widget-chart-box-1">
                    <img src="{{getImage($item->image)}}" alt="" srcset="">
                </div>
                <div class="widget-detail-1">
                    <h2 class="p-t-10 m-b-0" style="color: #000;">
                        {{\App\Models\Order::where('status','=',$item->key)->count()}} </h2>
                        <p class="text-muted"> {{$item->name}} </p>
                    </div>
                </div>
            </div>
        </a>
    </div>
    @endforeach

    <div class="col-lg-3 col-md-6">
        <a href="{{ url('/dashboard/orders?status=new&repeated=1') }}">
            <div class="card-box" style="background-color: #ffe8a1;">
                <h4 class="header-title m-t-0 m-b-30" style="color: #000;">المكررة جديد</h4>
                <div class="widget-chart-1">
                    <div class="widget-chart-box-1">
                        <i class="fa fa-copy" aria-hidden="true"></i>
                    </div>
                    <div class="widget-detail-1">
                        <h2 class="p-t-10 m-b-0" style="color: #000;">
                            {{ \App\Models\Order::where('status', 'new')
                                ->where('is_returned', 0)
                                ->where('refrence_no', 'REGEXP', '-[0-9]+$')
                                ->count() }}
                        </h2>
                        <p class="text-muted">المكررة جديد</p>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-lg-3 col-md-6">
        <a href="{{ route('orders.return-orders', ['status' => 'new']) }}">
            <div class="card-box" style="background-color: #f5c6cb;">
                <h4 class="header-title m-t-0 m-b-30" style="color: #000;">الارجاع جديد</h4>
                <div class="widget-chart-1">
                    <div class="widget-chart-box-1">
                        <i class="fa fa-undo" aria-hidden="true"></i>
                    </div>
                    <div class="widget-detail-1">
                        <h2 class="p-t-10 m-b-0" style="color: #000;">
                            {{ \App\Models\Order::where('status', 'new')
                                ->where('is_returned', 1)
                                ->where('refrence_no', 'REGEXP', '-[0-9]+$')
                                ->count() }}
                        </h2>
                        <p class="text-muted">الارجاع جديد</p>
                    </div>
                </div>
            </div>
        </a>
    </div>

</div>


{{-- table of orders --}}
<div class="row">

    <div class="col-sm-12">
        <div class="card-box text-left">
            <div class="row">

                <div class="col-lg-12">
                    <div class="box-tebal">

                        <div role="tabpanel" class="tab-pane " style="overflow-x: scroll;">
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
                                        <th> اسم المتجر </th>
                                        <th> رقم تليفون المتجر </th>
                                        <th> اسم المستلم </th>
                                        <th> رقم الجوال</th>
                                        <th> المدينه </th>
                                        <th> العنوان بالتفصيل </th>
                                        <th> عدد المنتجات </th>
                                        <th> السعر</th>
                                        <th> طريقه الدفع </th>
                                        {{--  <th>   ملحوظات </th>  --}}
                                        <th> الحالة </th>
                                        <th> رقم الطلب </th>
                                        <th> رقم البوليصة </th>
                                        <th> السائق </th>
                                        <th> السياره </th>
                                        <th> تاريخ الانشاء</th>
                                        <th> العمليات </th>


                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach($orders as $item)

                                    <tr>
                                        <td>
                                            {{$i++}}
                                        </td>
                                        {{--  {!!Form::model($item , ['url' => ['/dashboard/orders/'.$item->id] , 'method'
                                                    => 'PATCH','files'=>true]) !!}
                                                    {!! Form::select("status",OrderStatus($item->status),null,['class'=>"form-control select2", "autocomplete"=> 'off', "onchange" => "$(this).closest('form').submit()"])!!}
                                                    {!!Form::close() !!}  --}}
                                        <td>{{$item->Company->name ?? ''}} </td>
                                        <td>{{$item->Company->phone ?? ''}} </td>
                                        <td>{{$item->recipent_name}} </td>
                                        <td>{{$item->phone}} </td>
                                        <td> {{ $item->City->name ?? '' }}</td>
                                        <td>{{$item->adress_details}} </td>
                                        <td>{{$item->packages_number}} </td>
                                        <td>{{$item->price}}</td>
                                        <td>{{$item->PaymentMethod->name ?? '' }}</td>
                                        {{--  <td>{{$item->notes}}</td> --}}
                                        <td>
                                            {{OrderStatus()[$item->status]}}
                                        </td>
                                        <td>{{$item->refrence_no}}</td>
                                        <td>{{$item->serial}}</td>
                                        <td>{{$item->Driver->first_name ?? ''}} {{$item->Driver->last_name ?? ''}}</td>
                                        <td>{{$item->Driver->Car->name ?? ''}}</td>
                                        <td>{{$item->created_at}}</td>


                                        <td class="btns">

                                            <a href="/dashboard/orders/{{$item->id}}/edit" type="button"
                                                class="btn btn-info   waves-effect waves-light m-b-5 btn-xs"> <i
                                                    class="fa fa-pencil"></i> تعديل </a>
                                            <a href="/dashboard/orders/{{$item->id}}" type="button"
                                                class="btn btn-info   waves-effect waves-light m-b-5 btn-xs"> <i
                                                    class="fa fa-eye"></i> عرض </a>
                                            <a href="/dashboard/order-bill/{{$item->id}}" type="button"
                                                class="btn btn-info   waves-effect waves-light m-b-5 btn-xs"> <i
                                                    class="fa fa-print"></i> طباعه بوليصه الشحن </a>

                                        </td>


                                    </tr>
                                    @endforeach




                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- end col -->
</div>


<!-- end row -->
<div class="row">

    <div class="col-sm-12">
        <div class="card-box text-left">
            <div class="row">

                <div class="col-lg-12">
                    <div class="box-tebal">
                        <div id="map" style="width: 100%; height: 600px;"></div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
{{-- end of table --}}


@endsection
@section('script')
<script>
    var resizefunc = [];
</script>

<script>
    var resizefunc = [];
</script>

<!-- jQuery  -->
<script src="/adminto/assets/js/jquery.min.js"></script>
<script src="/adminto/assets/js/bootstrap-rtl.min.js"></script>
<script src="/adminto/assets/js/detect.js"></script>
<script src="/adminto/assets/js/fastclick.js"></script>
<script src="/adminto/assets/js/jquery.blockUI.js"></script>
<script src="/adminto/assets/js/waves.js"></script>
<script src="/adminto/assets/js/jquery.nicescroll.js"></script>
<script src="/adminto/assets/js/jquery.slimscroll.js"></script>
<script src="/adminto/assets/js/jquery.scrollTo.min.js"></script>

<!-- KNOB JS -->
<!--[if IE]>
    <script type="text/javascript" src="/adminto/assets/plugins/jquery-knob/excanvas.js"></script>
    <![endif]-->
<script src="/adminto/assets/plugins/jquery-knob/jquery.knob.js"></script>

<!--Morris Chart-->
<script src="/adminto/assets/plugins/morris/morris.min.js"></script>
<script src="/adminto/assets/plugins/raphael/raphael-min.js"></script>
<!-- Toastr js -->
<script src="{{ asset('/adminto/assets/plugins/toastr/toastr.min.js')}}"></script>

<!-- adminto/init -->
<script src="/adminto/assets/pages/jquery.adminto/js"></script>

<!-- App js -->
<script src="/adminto/assets/js/jquery.core.js"></script>
<script src="/adminto/assets/js/jquery.app.js"></script>

@if(session()->has('warning'))
<script type="text/javascript">
    toastr["error"]("{{session()->get('warning')}}")

    toastr.options = {
        "closeButton": false,
        "debug": false,
        "newestOnTop": false,
        "progressBar": false,
        "positionClass": "toast-top-right",
        "preventDuplicates": false,
        "onclick": null,
        "showDuration": "500",
        "hideDuration": "1000",
        "timeOut": "5000",
        "extendedTimeOut": "1000",
        "showEasing": "swing",
        "hideEasing": "linear",
        "showMethod": "fadeIn",
        "hideMethod": "fadeOut"
    }
</script>
@endif
    <script>

        /**
        * Theme: Adminto Admin Template
        * Author: Coderthemes
        * Dashboard
        */
        
        !function($) {
            "use strict";
        
            var Dashboard1 = function() {
            	this.$realData = []
            };
        
            //creates Bar chart
            Dashboard1.prototype.createBarChart  = function(element, data, xkey, ykeys, labels, lineColors) {
                Morris.Bar({
                    element: element,
                    data: data,
                    xkey: xkey,
                    ykeys: ykeys,
                    labels: labels,
                    hideHover: 'auto',
                    resize: true, //defaulted to true
                    gridLineColor: '#eeeeee',
                    barSizeRatio: 0.2,
                    barColors: lineColors
                });
            },
        
            //creates line chart
            Dashboard1.prototype.createLineChart = function(element, data, xkey, ykeys, labels, opacity, Pfillcolor, Pstockcolor, lineColors) {
                Morris.Line({
                  element: element,
                  data: data,
                  xkey: xkey,
                  ykeys: ykeys,
                  labels: labels,
                  fillOpacity: opacity,
                  pointFillColors: Pfillcolor,
                  pointStrokeColors: Pstockcolor,
                  behaveLikeLine: true,
                  gridLineColor: '#eef0f2',
                  hideHover: 'auto',
                  resize: true, //defaulted to true
                  pointSize: 0,
                  lineColors: lineColors
                });
            },
        
            //creates Donut chart
            Dashboard1.prototype.createDonutChart = function(element, data, colors) {
                Morris.Donut({
                    element: element,
                    data: data,
                    resize: true, //defaulted to true
                    colors: colors
                });
            },
        
        
            Dashboard1.prototype.init = function() {
        
                //creating bar chart
                var $barData  = JSON.parse('{!! $companies_chart !!}');
                this.createBarChart('morris-bar-example', $barData, 'y', ['a'], ['العدد'], ['#188ae2']);
                //creating bar chart
                var $barData2  = JSON.parse('{!! $orders_chart !!}');
                this.createBarChart('morris-bar-example2', $barData2, 'y', ['a'], ['عدد الطلبات'], ['#188ae2']);
        
                //create line chart
                var $data  = JSON.parse('{!! $payments_chart !!}');
                this.createLineChart('morris-line-example', $data, 'y', ['a','b'], ['العام الحالي','العام الماضي'],['0.9'],['#ffffff'],['#999999'], ['#10c469','#188ae2']);
        
                //create line chart
                //creating donut chart
                var $donutData = [
                        {label: "Download Sales", value: 12},
                        {label: "In-Store Sales", value: 30},
                        {label: "Mail-Order Sales", value: 20}
                    ];
        
                var $donutData  = JSON.parse('{!! $order_statuses_chart !!}');
                var $colorData  = JSON.parse('{!! $order_statuses_colors !!}');
                this.createDonutChart('morris-donut-example', $donutData, $colorData);
            },
            //init
            $.Dashboard1 = new Dashboard1, $.Dashboard1.Constructor = Dashboard1
        }(window.jQuery),
        
        //initializing
        function($) {
            "use strict";
            $.Dashboard1.init();
        }(window.jQuery);
</script>
@if(1)
<script type="text/javascript"
    src="https://maps.google.com/maps/api/js?sensor=false&libraries=places&key={{ getMapsKey() }}&language=ar"> 
</script>
<script type="text/javascript">
    var locations = JSON.parse('{!! $o_list !!}');
    var markers = [];

    var map = new google.maps.Map(document.getElementById('map'), {
        zoom: 10,
        center: new google.maps.LatLng(24.7255553, 47.1027146),
        mapTypeId: google.maps.MapTypeId.ROADMAP
    });

    var infowindow = new google.maps.InfoWindow();

    var marker, i;

    for (i = 0; i < locations.length; i++) {
        marker = new google.maps.Marker({
            position: new google.maps.LatLng(locations[i][1], locations[i][2]),
            icon: "https://developers.google.com/maps/documentation/javascript/examples/full/images/info-i_maps.png",
            map: map
        });
        markers.push(marker);

        google.maps.event.addListener(marker, 'click', (function (marker, i) {
            return function () {
                infowindow.setContent(locations[i][0]);
                infowindow.open(map, marker);
            }
        })(marker, i));
    }
</script>

<script src="https://www.gstatic.com/firebasejs/7.14.2/firebase-app.js"></script>

<script src="https://www.gstatic.com/firebasejs/7.14.2/firebase-auth.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.14.2/firebase-database.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.24.0/firebase-firestore.js"></script>
<!-- TODO: Add SDKs for Firebase products that you want to use
     https://firebase.google.com/docs/web/setup#available-libraries -->
<script src="https://www.gstatic.com/firebasejs/7.14.2/firebase-analytics.js"></script>

<script>
  // Your web app's Firebase configuration

  var firebaseConfig = {
    apiKey: "AIzaSyASV6ryM8d7tfsgxEULmT9j3GIqEM0O7rY",
    authDomain: "madarexpress.firebaseapp.com",
    databaseURL: "https://madarexpress.firebaseio.com",
    projectId: "madarexpress",
    storageBucket: "madarexpress.appspot.com",
    messagingSenderId: "306328789253",
    appId: "1:306328789253:web:c874611b2b87e13bedd76c",
    measurementId: "G-S8PYJ0VE2T"
  };
  // Initialize Firebase
  firebase.initializeApp(firebaseConfig);
  firebase.analytics();
//   var db = firebase.database();
  var db = firebase.firestore();
    // var ref = db.ref("/");
    // ref.on("value", function(snapshot) {
    //     var objOfObjs = snapshot.val().Drivers;
    //     var arrayOfObj = Object.entries(objOfObjs).map((e) => ( { [e[0]]: e[1] } ));
    //     var aarr = [];
    //     var i = 0;
    //     jQuery.each(arrayOfObj, function(key, value ) {
    //     jQuery.each(value, function(key2, value2 ) {
    //         aarr[i++] = [ '#'+key2 + '', value2.lat, value2.long ];

    //     });

    //     });
    //     for(var i=0; i < markers.length; i++){
    //         markers[i].setMap(null);
    //     }
    //     markers = [];
    //     changeMarkers(aarr, map, markers);
    //     console.log(markers);
    // });
    var activeDriverIds = @json($activeDriverIds ?? []);
    var activeDriverStats = @json($activeDriversStatsMap ?? new stdClass);
    var driverMarkersById = {};
    var driverInfoWindow = new google.maps.InfoWindow();

    function activeMapDriverId(doc) {
        if (!activeDriverIds.length) {
            return null;
        }
        var data = doc.data() || {};
        var candidates = [doc.id, data.id];
        for (var c = 0; c < candidates.length; c++) {
            if (candidates[c] === undefined || candidates[c] === null || candidates[c] === '') {
                continue;
            }
            var driverId = parseInt(candidates[c], 10);
            if (activeDriverIds.indexOf(driverId) !== -1) {
                return driverId;
            }
        }
        return null;
    }

    // Prefer the newest point by timestamp; fall back to the last array item
    function latestDriverLocation(locations) {
        if (!locations || !locations.length) {
            return null;
        }
        var best = null;
        var bestTs = -1;
        for (var i = 0; i < locations.length; i++) {
            var point = locations[i];
            if (!point || point.lat === undefined || point.long === undefined) {
                continue;
            }
            var ts = Number(point.timestamp || 0);
            if (!best || ts >= bestTs) {
                best = point;
                bestTs = ts;
            }
        }
        if (!best) {
            return null;
        }
        if (bestTs <= 0 && locations.length > 1) {
            for (var j = locations.length - 1; j >= 0; j--) {
                if (locations[j] && locations[j].lat !== undefined && locations[j].long !== undefined) {
                    return locations[j];
                }
            }
        }
        return best;
    }

    function driverInfoCard(driverId, data) {
        var stats = activeDriverStats[driverId] || {};
        var driverName = stats.name || data.name || ('سائق #' + driverId);
        return `
            <div class="map-menu">
                <div class="d-name"> `+driverName+` </div>
                <div class="flex-wrap">
                    <div class="item">
                        <span class="lbl">طلبات اليوم : </span>
                        <span class="val">`+(stats.orders_count || 0)+`</span>
                    </div>
                    <div class="item">
                        <span class="lbl">بالمستودع : </span>
                        <span class="val">`+(stats.processing_count || 0)+`</span>
                    </div>
                    <div class="item">
                        <span class="lbl">جاري التوصيل : </span>
                        <span class="val">`+(stats.delivering_count || 0)+`</span>
                    </div>
                    <div class="item">
                        <span class="lbl">جدولة التوصيل : </span>
                        <span class="val">`+(stats.reschedule_count || 0)+`</span>
                    </div>
                    <div class="item">
                        <span class="lbl">تم التسليم : </span>
                        <span class="val">`+(stats.delivered_count || 0)+`</span>
                    </div>
                    <div class="item">
                        <span class="lbl">تعذر التسليم  : </span>
                        <span class="val">`+(stats.failed_count || 0)+`</span>
                    </div>
                </div>
            </div>
        `;
    }

    function upsertDriverMarker(driverId, lat, lng, htmlCard) {
        var position = new google.maps.LatLng(Number(lat), Number(lng));
        if (driverMarkersById[driverId]) {
            driverMarkersById[driverId].setPosition(position);
            driverMarkersById[driverId].set('infoHtml', htmlCard);
            return;
        }
        var marker = new google.maps.Marker({
            position: position,
            icon: "https://madarex.sa/Location.png",
            map: map
        });
        marker.set('infoHtml', htmlCard);
        marker.addListener('click', function () {
            driverInfoWindow.setContent(marker.get('infoHtml'));
            driverInfoWindow.open(map, marker);
        });
        driverMarkersById[driverId] = marker;
    }

db.collection("drivers").onSnapshot((querySnapshot) => {
    var byDriverId = {};
    querySnapshot.forEach((doc) => {
        var driverId = activeMapDriverId(doc);
        if (driverId === null) {
            return;
        }
        var data = doc.data() || {};
        var loc = latestDriverLocation(data.locations);
        if (!loc) {
            return;
        }
        var ts = Number(loc.timestamp || 0);
        var preferDocId = String(doc.id) === String(driverId) ? 1 : 0;
        var current = byDriverId[driverId];
        // Keep the freshest location; if timestamps are equal, prefer doc id == driver id
        if (!current || ts > current.ts || (ts === current.ts && preferDocId > current.preferDocId)) {
            byDriverId[driverId] = {
                ts: ts,
                preferDocId: preferDocId,
                lat: loc.lat,
                lng: loc.long,
                html: driverInfoCard(driverId, data)
            };
        }
    });

    var seen = {};
    Object.keys(byDriverId).forEach(function (id) {
        var row = byDriverId[id];
        seen[id] = true;
        upsertDriverMarker(id, row.lat, row.lng, row.html);
    });
    Object.keys(driverMarkersById).forEach(function (id) {
        if (!seen[id]) {
            driverMarkersById[id].setMap(null);
            delete driverMarkersById[id];
        }
    });
});

function changeMarkers(locations,map, markers, icon=''){

    var infowindow = new google.maps.InfoWindow();

    var marker, i;
    if (icon == '') {
        for (i = 0; i < locations.length; i++) {
            marker = new google.maps.Marker({
                position: new google.maps.LatLng(locations[i][1], locations[i][2]),
                icon: "https://madarex.sa/Location.png",
                map: map
            });

            google.maps.event.addListener(marker, 'click', (function (marker, i) {
                return function () {
                    infowindow.setContent(locations[i][0]);
                    infowindow.open(map, marker);
                }
            })(marker, i));
            markers.push(marker);
        }
    } else {
        for (i = 0; i < locations.length; i++) {
        marker = new google.maps.Marker({
            position: new google.maps.LatLng(locations[i][1], locations[i][2]),
            map: map
        });

        google.maps.event.addListener(marker, 'click', (function (marker, i) {
            return function () {
                infowindow.setContent(locations[i][0]);
                infowindow.open(map, marker);
            }
        })(marker, i));
        markers.push(marker);
    }
    }


}
</script>
@endif
@endsection
