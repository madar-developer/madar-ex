@extends('admin.layout.app')
@section('style')
<style type="text/css">
    #mapCanvas { width: 100%; height: 480px; margin-top: 10px; }
</style>
@endsection
@section('content')
<div class="row">
                {!!Form::model($city , ['url' => ['/dashboard/cities/'.$city->id] , 'method' => 'PATCH','files'=>true, 'id' => 'city-form']) !!}
                @include('admin.cities.form')
                {!!Form::close() !!}
</div>
@endsection
@section('script')
@include('admin.cities.map-script')
@endsection