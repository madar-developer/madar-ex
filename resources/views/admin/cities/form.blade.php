<div class="col-sm-12">
    <div class="card-box text-left">


        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label class=""> الاسم <span>AR</span></label>
                    {!! Form::text("name[ar]",(isset($city))? $city->getTranslation('name', 'ar') :
                    null,['class'=>'form-control', 'placeholder' => ""])!!}
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label class=""> الاسم <span>EN</span></label>
                    {!! Form::text("name[en]",(isset($city))? $city->getTranslation('name', 'en') :
                    null,['class'=>'form-control', 'placeholder' => ""])!!}
                </div>
            </div>

            <div class="col-lg-4">
                <div class="form-group">
                    <label class="">  كود المدينة  :   </label>
                    <div class="">
                        {!! Form::text("city_code",null,['class'=>'form-control', 'placeholder' => 'RDH', 'required' => ''])!!}
                    </div>
                </div>
            </div>
            {{-- <div class="col-lg-4">
                <div class="form-group">
                    <label class="">  تكلفة التوصيل   :   </label>
                    <div class="">
                        {!! Form::select("delivery_cost",null,['class'=>'form-control', 'min' => '1'])!!}
                    </div>
                </div>
            </div> --}}

            <div class="col-lg-4">
                <div class="form-group">
                    <label class="">  تكلفة التوصيل   :   </label>
                    <div class="">
                        {!! Form::select("delivery_cost",UserStatus(),null,['class'=>"form-control select2 ", "autocomplete"=> 'off', 'style' =>"width: 100%; display: inline-block;"])!!}
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
            <div class="form-group">
                    <label class=""> الاب *</label>
                    <div class="">
                        {!! Form::select("parent",CitiesParent(),null,['class'=>"form-control select2", "autocomplete"=> 'off', 'id' => 'banks', 'style' =>"width: 100%; display: inline-block;"])!!}
                    </div>
                </div>


            </div>

            <div class="col-lg-12">
                <div class="form-group">
                    <label>حدود المدينة على الخريطة</label>
                    {!! Form::text('address_display', null, ['class' => 'form-control', 'id' => 'autocomplete', 'placeholder' => 'ابحث عن موقع...']) !!}
                    <p class="help-block text-muted" id="draw-hint">ارسم حدود المدينة: انقر على الخريطة لإضافة نقاط المضلع (ثلاث نقاط على الأقل)، ثم انقر نقراً مزدوجاً أو اضغط «إنهاء الرسم».</p>
                    <div class="m-t-10 m-b-10">
                        <button type="button" class="btn btn-sm btn-primary" id="finish-polygon" disabled>إنهاء الرسم</button>
                        <button type="button" class="btn btn-sm btn-default" id="undo-vertex" disabled>تراجع عن نقطة</button>
                        <button type="button" class="btn btn-sm btn-danger" id="redraw-polygon">إعادة الرسم</button>
                        <button type="button" class="btn btn-sm btn-warning" id="clear-polygon">مسح الحدود</button>
                    </div>
                    <div id="mapCanvas"></div>
                    <input type="hidden" name="coordinates" id="coordinates" value="{{ isset($city) && !empty($city->coordinates) ? e(json_encode($city->coordinates)) : '' }}">
                </div>
            </div>

            <div class="col-lg-12">
                <div class="panel-footer">
                    <div class="clearfix">
                        <div class="col-md-12 col-md-offset-5">
                            <button type="submit" class="btn blue">
                                <i class="fa fa-check"></i>
                                حفظ
                            </button>
                            <a href="{{url('/dashboard/cities')}}" class="btn default cancel-button-panel">
                                <i class="fa fa-times"></i>
                                إلغاء الأمر
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
