<?php
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use App\Exceptions\SallaApiException;
use App\Models\Order;
use App\Models\City;
use App\Models\OrderStatus;
use App\Models\SallaToken;
use App\Http\Controllers\SallaAuthController;
use App\Http\Controllers\SallaOrderController;
use App\Services\Salla\SallaAuthService;
use App\Services\Salla\SallaOrderService;
// use App\Http\Controllers\SallaAuthController;
Route::get('/fix-orders-salla', function (SallaAuthService $service) {
    $order = Order::where('order_source', 'salla')->whereNull('city_name')->latest()->first();
    $payload = json_decode($order->order_payload); 
    $city_id = null;
    $city_name = "";
    try{
        $city_name = data_get($payload, 'shipping.address.city','-');
        $city = City::where('name', 'like', "%$city_name%")->first();
        if($city){
            $city_id = $city->id;
        }
        
    }catch(\Exception $e){}
    $order->city_id = $city_id;
    $order->city_name = $city_name;
    // $order->payment_method_id = 4;
    // if($payload->payment_method == 'cod'){
    //     $order->payment_method_id = 1;
    // }
    // $order->city_id = 2;
    // $order->price = $payload->amounts->total->amount;
    $order->save();
    return $order;
});
Route::get('/salla/callback', [SallaAuthController::class, 'callback']);
Route::get('/connect-salla', function (SallaAuthService $service) {
    return redirect(
        $service->getAuthorizationUrl(
            state: uniqid(),
            scopes: ['offline_access', 'orders.read_write']
        )
    );
});
Route::get('/test-salla-create-order', function (SallaOrderService $service) {
    $payload = [
        'customer' => [
            'id' => 1209983424,
            'name' => 'new name',
            'mobile' => '+966566666666',
            'email' => 'test@example.com',
        ],
        'receiver' => [
            'name' => 'i am the one',
            'country_code' => 'SA',
            'phone' => '966566666666',
            'email' => 'test@example.com',
            'notify' => false,
        ],
        'delivery_method' => 'shipping',
        'branch_id' => 203948803,
        'courier_id' => 1433878184,
        'ship_to' => [
            'country' => 1473353380,
            'city' => 1939592358,
            'district' => 674989864,
            'block' => 'Apt. 836',
            'street_number' => '8230',
            'address' => '24453 Rosalinda Well',
            'address_line' => 'West',
            'postal_code' => '51434',
        ],
        'payment' => [
            'status' => 'paid',
            'method' => 'bank',
            'store_bank_id' => 234234,
            'receipt_image_path' => 'url',
            'accepted_methods' => ['bank', 'credit_card'],
        ],
        'products' => [
            [
                'identifier_type' => 'id',
                'identifier' => 892907448,
                'quantity' => 1,
            ],
        ],
    ];

    try {
        return response()->json($service->create($payload));
    } catch (SallaApiException $e) {
        Log::error('Salla create order failed', [
            'status_code' => $e->getCode(),
            'response' => $e->responseData,
        ]);

        return response()->json([
            'ok' => false,
            'message' => $e->getMessage(),
            'status_code' => $e->getCode(),
            'salla_error' => $e->responseData,
        ], $e->getCode() > 0 ? $e->getCode() : 422);
    }
});
// create a new webhook for salla and log request data to log file
Route::get('/webhook/salla', function(Request $request){
   Log::info('Salla Webhook received', $request->all());
    return response()->json(['message' => 'Webhook received'], 200);
});
Route::post('/webhook/salla', function(Request $request, SallaAuthService $sallaAuthService){
    $payload = $request->all();

    Log::info('Salla Webhook received', $payload);

    $event = data_get($payload, 'event');

    if ($event === 'app.installed') {
        return response()->json(['message' => 'Webhook received'], 200);
    }

    if ($event === 'app.store.authorize') {
        try {
            $sallaAuthService->handleStoreAuthorize($payload);
        } catch (Throwable $e) {
            Log::error('Salla app.store.authorize failed', [
                'message' => $e->getMessage(),
                'merchant' => data_get($payload, 'merchant'),
            ]);
        }

        return response()->json(['message' => 'Webhook received'], 200);
    }

    $sallaOrderId = data_get($payload, 'data.id');
    if (empty($sallaOrderId)) {
        return response()->json(['message' => 'Webhook received'], 200);
    }
    $merchantId = data_get($payload, 'merchant');
    $companyId = null;
    if (!empty($merchantId)) {
        $companyId = SallaToken::where('merchant_id', (int) $merchantId)
            ->whereNotNull('company_id')
            ->latest('id')
            ->value('company_id');
    }

    $order = Order::where('refrence_no', (string) $sallaOrderId)->first();
    $incomingStatusName = data_get($payload, 'data.status.name')
        ?? data_get($payload, 'data.status.slug')
        ?? data_get($payload, 'event');

    if (!$order) {
        $order = Order::create([
            'refrence_no' => (string) $sallaOrderId,
            'recipent_name' => data_get($payload, 'data.customer.full_name', 'Salla Customer'),
            'phone' => (string) data_get($payload, 'data.customer.mobile', ''),
            'adress_details' => data_get($payload, 'data.shipping.address.shipping_address'),
            'notes' => data_get($payload, 'event'),
            'price' => (int) data_get($payload, 'data.amounts.total.amount', 0),
            'status' => 'new',
            'order_source' => 'salla',
            'source_status' => $incomingStatusName,
            'company_id' => $companyId,
        ]);

        $serialBase = str_replace(' ', '', date('Y m') . $order->id);
        $order->update([
            'serial' => 'mx-' . $serialBase,
            'serial_no' => (int) $serialBase,
        ]);

        $statusData = OrderStatus::where('key', 'new')->first();
        if ($statusData) {
            $order->OrderLog()->create([
                'status' => 'new',
                'details' => $statusData->details,
            ]);
        }
    } else {
        $updateData = [
            'order_source' => 'salla',
            'source_status' => $incomingStatusName,
        ];
        if (empty($order->company_id) && !empty($companyId)) {
            $updateData['company_id'] = $companyId;
        }
        $order->update($updateData);
    }

    return response()->json(['message' => 'Webhook received'], 200);
});

Route::post('/salla/orders/bulk-change-status', [SallaOrderController::class, 'bulkChangeStatus']);
Route::post('/salla/orders/assign-users', [SallaOrderController::class, 'assignUsers']);
Route::post('/salla/orders/{orderId}/status', [SallaOrderController::class, 'updateSingleStatus']);
Route::get('/salla/auth/test', [SallaAuthController::class, 'testCredentials']);
Route::prefix('salla/orders')->group(function () {
    Route::get('/', [SallaOrderController::class, 'index']);
    Route::post('/', [SallaOrderController::class, 'create']);
    Route::get('/{orderId}', [SallaOrderController::class, 'show']);
    Route::put('/{orderId}', [SallaOrderController::class, 'update']);
    Route::post('/actions', [SallaOrderController::class, 'actions']);
    Route::post('/create-order', [SallaOrderController::class, 'createOrder']);
    Route::post('/create-shipment', [SallaOrderController::class, 'createShipment']);
    Route::post('/update-shipment', [SallaOrderController::class, 'updateShipment']);
    Route::get('/{orderId}/pdf', [SallaOrderController::class, 'downloadPdf'])->name('salla.orders.pdf');
    Route::post('/{orderId}/status', [SallaOrderController::class, 'updateStatus']);
    Route::post('/order-cancel', [SallaOrderController::class, 'cancel']);
});
Route::get('/cache', function(){
    Artisan::call('cache:clear');
    Artisan::call('config:cache');
    Artisan::call('migrate');
});
// Route::get('/adelfes', function () {
//     return sendMadarxWebhook(798, 'delivered', 'mx-20250749772', '2025-08-04 00:00:00', 'Package delivered to customer successfully'  );
// });
Route::get('/', function () {
    return view('welcome');
});
Route::get('/privacy', function () {
    return view('privacy');
});
Route::get('/privecy.php', function () {
    // $orders = \App\Models\Order::whereNull('delivery_date')->where('status','delivered')->limit(500)->get();
    // foreach($orders as $order){
    //     $delivey_date = $order->OrderLog()->where('status', 'delivered')->first();
    //     if($delivey_date){
    //         $order->delivery_date = $delivey_date->created_at->toDateString();
    //         $order->save();
    //     }
        
    // }
    // return $orders = \App\Models\Order::whereNull('delivery_date')->where('status','delivered')->count();
    return view('privacy');
});
Route::get('/docs', function () {
    return view('docs');
});
Route::post('post_form','HomeController@PostForm');
Route::get('get-order-status/{id}','HomeController@getOrderStatus')->where('id', '.*');
Route::get('get-order-status-ch','HomeController@getOrderStatusCh');
// Auth::routes();
Route::get('/home', 'HomeController@index')->name('home');
Route::get('/register', 'HomeController@Register')->name('company-register');
Route::post('/register', 'HomeController@RegisterPost');
                Route::get('/driver-finance-collect2/{id}', 'Admin\PdfController@driverFinanceCollectPdf')->name('driver-finance-collect.pdf2');
/*===============================================
|                  admin                        |
===============================================*/
Route::group(['namespace' =>'Admin'], function() {
    Route::get('/admin/login','AuthController@loginForm')->name('login');
    Route::post('/admin/login','AuthController@login');
    Route::get('/dashboard/city-id', 'CityController@GetStatusByAjex');
    
    Route::group(['prefix' => 'dashboard', 'middleware' => 'auth:admin'], function() {
        Route::get('show-invoice','HomeController@shoeInvoice');
        Route::post('/logout', 'AuthController@logout')->name('logout');
        Route::get('/', 'HomeController@index');
        Route::delete('/file-delete/{id}', 'HomeController@FDestroy')->name('files.destroy');
        Route::get('/order-bill/{id}','OrderController@bill');
        Route::resource('/contact_us', 'ContactUsController');
        Route::resource('/users', 'UserController');
        Route::resource('/shops', 'ShopController');
        Route::get('/companies-archived', 'CompanyController@archived')->name('companies.archived');
        Route::patch('/companies/{id}/restore', 'CompanyController@restore')->name('companies.restore');
        Route::get('/companies/{company}/orders-export', 'CompanyController@exportCompanyOrdersShipments')->name('companies.orders-export');
        Route::resource('/companies', 'CompanyController');
        Route::post('/companies-files/{id}', 'CompanyController@files')->name('companies-files');
        Route::post('/companies-pricelist/{id}', 'CompanyController@pricelist')->name('companies-pricelist');
        Route::resource('/company-addresses', 'CompanyAddressController');
        Route::resource('/company-cache-types', 'CompanyCacheTypeController');
        Route::resource('/carmaintaince', 'CarMaintenanceController');
        Route::get('/orders/region-map', 'OrderController@ordersRegionMap')->name('orders.region-map');
        Route::resource('/region-areas', 'RegionAreaController')->except(['show']);
        Route::get('/orders/return-orders', 'OrderController@returnOrders')->name('orders.return-orders');
        Route::resource('/orders', 'OrderController');
        Route::post('/orders/{order}/return-to-merchant', 'OrderController@returnToMerchant')->name('orders.return-to-merchant');
        Route::get('/orders-charts', 'OrderController@charts')->name('orders-charts');
        Route::get('/orders-invoice/{id}', 'OrderController@invoice')->name('orders-invoice');
        Route::post('/orders-invoice/{id}', 'OrderController@invoicePost');
        Route::post('/orders-ajax', 'OrderController@UAll')->name('orders-ajax');
        Route::post('/orders-export-pdf', 'PdfController@exportSelectedOrdersPdf')->name('orders.export-pdf');
        Route::get('/orders-import', 'ExportExcelController@ordersImportPage')->name('orders.import-page');
        Route::get('/orders-import-template', 'ExportExcelController@downloadOrdersTemplate')->name('orders.import-template');
        Route::get('/orders-import-cities-reference', 'ExportExcelController@downloadCitiesReference')->name('orders.import-cities-reference');
        Route::post('/orders-excel', 'ExportExcelController@Import')->name('orders.import-excel');
        Route::resource('/cars', 'CarController');
        Route::resource('/sliders', 'SliderController');
        Route::resource('/partners', 'PartnerController');
        Route::resource('/worktimes', 'WorkTimeController');
        Route::resource('/attendance-geofences', 'AttendanceGeofenceController');
        Route::get('/attendance-records', 'AttendanceRecordController@index')->name('attendance-records.index');
        Route::get('/attendance-records/export-excel', 'AttendanceRecordController@exportExcel')->name('attendance-records.export-excel');
        Route::get('/attendance-records/export-pdf', 'AttendanceRecordController@exportPdf')->name('attendance-records.export-pdf');
        Route::resource('/circulars', 'CircularController');
        Route::get('/circular-sends', 'CircularSendController@index')->name('circular-sends.index');
        Route::get('/circular-sends/{id}', 'CircularSendController@show')->name('circular-sends.show');
        Route::resource('/drivers', 'DriverController');
        Route::get('/drivers-charts', 'DriverController@charts')->name('drivers-charts');
        Route::get('/driver-finance-orders/{id}', 'DriverController@DFOrders');
        Route::get('/driver-finance-recalculate/{id}', 'DriverFinanceController@recalculate')->name('driver-finance.recalculate');
        Route::resource('/driver-prices', 'DriverPriceController');
        Route::post('/drivers-files/{id}', 'DriverController@files')->name('drivers-files');
        // Route::resource('/driver-finances', 'DriverFinanceController');
        // Route::resource('/branch-finances', 'BranchFinanceController');
        Route::resource('/driver-finances', 'DriverFinanceController');
        Route::resource('/branch-finances', 'BranchFinanceController');
        Route::get('/branch-finances-r-t-m', 'BranchFinanceController@RTM')->name('branch-finance-r-t-m');
        Route::post('/branch-finances-r-t-m', 'BranchFinanceController@RTMPost');
        //
        // Route::get('/drivers-collect-orders/{id}', 'DriverController@CollectOrders')->name('drivers.collect-orders');
        Route::post('/drivers-collect-orders/{id}', 'DriverController@CollectOrders')->name('drivers.collect-orders');
        Route::get('/drivers-cashed-orders-form/{id}', 'DriverController@CashedOrdersForm')->name('drivers.cashed-orders-form');
        Route::get('/drivers-finances-form/{id}', 'DriverController@DriverFinancesForm')->name('drivers.finances-form');
        Route::post('/drivers-cashed-orders/{id}', 'DriverController@CashedOrders')->name('drivers.cashed-orders');
        Route::resource('/cars', 'CarController');
        Route::resource('/invoices', 'InvoiceController');
        Route::post('/invoices-transfer', 'InvoiceController@Transfer')->name('invoices-transfer');
        Route::resource('/mail', 'MailController');
        Route::resource('/transfers', 'TransferController');
        Route::get('/transfers-recalculate/{id}', 'TransferController@recalculate')->name('transfers.recalculate');
        Route::get('/transfer-report/{id}', 'PdfController@transferPdf')->name('transfers.report');
        Route::resource('/admins', 'AdminController');
        Route::get('/noti-count', 'AdminController@notiCount')->name('noti-count');
        Route::get('/show_invoices', 'TransferController@showInvoices');
        Route::get('/tranfer-invoices/{id}', 'TransferController@transferInvoices');
        Route::resource('/cities', 'CityController');
        Route::resource('/city-groups', 'CityGroupController');
        Route::resource('/payment-methods', 'PaymentMethodController');
        Route::resource('/avaliable-methods', 'AvailableMethodController');
        Route::resource('/order-status', 'OrderStatusController');
        Route::resource('/discounts', 'DiscountController');
        Route::resource('/event-discounts', 'EventDiscountController');
        Route::resource('/blogs', 'BlogController');
        Route::resource('/pricelists', 'PriceListController');
        Route::resource('/branches', 'BranchController');
        Route::resource('/transactions', 'TransactionController');
        Route::resource('/trips', 'TripController');
        Route::resource('/payments', 'PaymentController');
        Route::resource('/products', 'ProductController');
        Route::resource('/sliders', 'SliderController');
        Route::resource('/notifications', 'NotificationController')->only(['index', 'store']);
        Route::resource('/message-templates', 'MessageTemplateController')->except(['show']);
        Route::get('/dev/salla', 'SallaDevController@index');
        Route::post('/dev/salla/status', 'SallaDevController@updateStatus');
        Route::post('/dev/salla/info', 'SallaDevController@orderInfo');
        Route::get('/notification-templates/sync', 'NotificationTemplateController@sync')->name('notification-templates.sync');
        Route::resource('/notification-templates', 'NotificationTemplateController')->only(['index', 'edit', 'update']);

        Route::group(['prefix' => 'reports'], function() {
            Route::get('/orders', 'ReportController@ordersGet');
            Route::post('/orders', 'ReportController@ordersPost');
            Route::get('/companies', 'CompanyExController@companiesGet');
            Route::post('/companies', 'CompanyExController@companiesPost');
            Route::get('/drivers', 'DriverExController@driversGet');
            Route::post('/drivers', 'DriverExController@driversPost');
            // Route::get('companies', 'ExportExcelController@index');
            // Route::get('companies', 'ExportExcelController@excel')->name('export_excel.excel');
            Route::group(['prefix' => 'pdf'], function() {
                Route::get('/company/{id}', 'PdfController@companyPdf')->name('company.pdf');
                Route::get('/company-finance/{id}', 'PdfController@companyFinancePdf')->name('company-finance.pdf');
                Route::get('/order/{id}', 'PdfController@orderPdf')->name('order.pdf');
                Route::get('/invoice/{id}', 'PdfController@invoicePdf')->name('invoice.pdf');
                Route::get('/driver/{id}', 'PdfController@driverPdf')->name('driver.pdf');
                Route::get('/driver-finance/{id}', 'PdfController@driverFinancePdf')->name('driver-finance.pdf');
                Route::get('/driver-finance-collect/{id}', 'PdfController@driverFinanceCollectPdf')->name('driver-finance-collect.pdf');
                Route::get('/driver-finance-collect-excel/{id}', 'DriverController@driverFinanceCollectExcel')->name('driver-finance-collect.excel');
            });
        });
        Route::group(['prefix' => 'statistics'], function() {
            Route::get('orders-company', "StatisticsController@OrdersCompany");
        });
        Route::group(['prefix' => 'settings'], function() {
            Route::get('/site', 'SettingController@index');
            Route::post('/site', 'SettingController@store');
            Route::get('/admins', 'SettingsController@AdminGet');
            Route::post('/admins', 'SettingsController@AdminPost');
            Route::get('/admins-edit/{id?}', 'SettingsController@AdminEdit');
            Route::post('/admins-edit/{id?}', 'SettingsController@AdminUpdate');
            Route::post('/admins-update/{id}', 'SettingsController@AdminUpdate');
            Route::delete('/admins-delete/{id}', 'SettingsController@AdminDelete');
            Route::get('/regions', 'SettingsController@RegionGet');
            Route::post('/regions', 'SettingsController@RegionPost');
            Route::post('/regions-update/{id}', 'SettingsController@RegionUpdate');
            Route::delete('/regions-delete/{id}', 'SettingsController@RegionDelete');
            Route::get('/car-types', 'SettingsController@CarTypeGet');
            Route::post('/car-types', 'SettingsController@CarTypePost');
            Route::post('/car-types-update/{id}', 'SettingsController@CarTypeUpdate');
            Route::delete('/car-types-delete/{id}', 'SettingsController@CarTypeDelete');
            Route::get('/bustypes', 'SettingsController@BusTypeGet');
            Route::post('/bustypes', 'SettingsController@BusTypePost');
            Route::post('/bustypes-update/{id}', 'SettingsController@BusTypeUpdate');
            Route::delete('/bustypes-delete/{id}', 'SettingsController@BusTypeDelete');
            Route::get('/colors', 'SettingsController@ColorGet');
            Route::post('/colors', 'SettingsController@ColorPost');
            Route::post('/colors-update/{id}', 'SettingsController@ColorUpdate');
            Route::delete('/colors-delete/{id}', 'SettingsController@ColorDelete');
            Route::get('/years', 'SettingsController@YearGet');
            Route::post('/years', 'SettingsController@YearPost');
            Route::post('/years-update/{id}', 'SettingsController@YearUpdate');
            Route::delete('/years-delete/{id}', 'SettingsController@YearDelete');

            Route::get('/models', 'SettingsController@ModelsGet');
            Route::post('/models', 'SettingsController@ModelsPost');
            Route::post('/models-update/{id}', 'SettingsController@ModelsUpdate');
            Route::delete('/models-delete/{id}', 'SettingsController@ModelsDelete');
            // ***********************************************************************
            Route::get('/missions', 'SettingsController@MissionsGet');
            Route::post('/missions', 'SettingsController@MissionsPost');
            Route::post('/missions-update/{id}', 'SettingsController@MissionsUpdate');
            Route::delete('/missions-delete/{id}', 'SettingsController@ModelsDelete');
            // ********************************************************************
            Route::get('/categories', 'SettingsController@CategoriesGet');
            Route::post('/categories', 'SettingsController@CategoriesPost');
            Route::post('/categories-update/{id}', 'SettingsController@CategoriesUpdate');
            Route::delete('/categories-delete/{id}', 'SettingsController@CategoriesDelete');

            Route::get('/price-lists', 'SettingsController@PriceListGet');
            Route::post('/price-lists', 'SettingsController@PriceListPost');
            Route::post('/price-lists-update/{id}', 'SettingsController@PriceListUpdate');
            Route::delete('/price-lists-delete/{id}', 'SettingsController@PriceListDelete');
            Route::get('/permissions', 'SettingsController@PermissionGet');
            Route::post('/permissions', 'SettingsController@PermissionPost');
            Route::post('/permissions-update/{id}', 'SettingsController@PermissionUpdate');
            Route::delete('/permissions-delete/{id}', 'SettingsController@PermissionDelete');
            Route::delete('/user-permissions-delete/{id}', 'SettingsController@PermissionDeleteUser');
            Route::post('/user-role', 'SettingsController@UserRole');
        });
    });
});
Route::group(['prefix' => 'company', 'namespace' => 'Admin', 'middleware' => 'auth:company'], function() {
    Route::get('/', 'CompanyHomeController@index');
    Route::get('/connect-salla', [SallaAuthController::class, 'companyConnect'])->name('company.connect-salla');
    Route::get('/company-orders/return-orders', 'CompanyOrderController@returnOrders')->name('company-orders.return-orders');
    Route::resource('/company-orders', 'CompanyOrderController');
    Route::post('/company-orders/{order}/return-to-merchant', 'CompanyOrderController@returnToMerchant')->name('company-orders.return-to-merchant');
    Route::get('/order-pdf/{id}', 'CompanyOrderController@orderPdf')->name('company.order.pdf');
    Route::get('/order-bill/{id}','CompanyOrderController@bill');
    Route::get('/noti-count-com', 'CompanyOrderController@notiCount')->name('noti-count-company');
    Route::post('/company-orders-excel', 'ExportExcelController@CompanyImport');
    Route::get('/profile', 'CompanyProfileController@profile')->name('company-profile');
    Route::resource('/company-company-addresses', 'CCompanyAddressController');
    Route::resource('/request-drivers', 'CompanyRequestDriverController');
    Route::resource('/company-company-cache-types', 'CompanyCacheTypeController');
    Route::resource('/company-invoices', 'CompanyInvoiceController');
    Route::resource('/company-transfers', 'CompanyTransferController');
    Route::get('/transfer-report/{id}', 'PdfController@transferPdf')->name('company-transfers.report');
    Route::get('/tranfer-invoices/{id}', 'CompanyTransferController@transferInvoices');
    Route::get('/company-finance', 'PdfController@CcompanyFinancePdf')->name('company.company-finance.pdf');
    /////////////////////////// pdf
    Route::group(['prefix' => 'pdf'], function() {
        Route::get('/company-invoices/{id}', 'PdfCompanyController@invoicePdf')->name('company-invoices.pdf');
        Route::get('/company-transfers/{id}', 'PdfCompanyController@transferPdf')->name('company-transfers.pdf');
    });
    /////////////////////////
    Route::group(['prefix' => 'settings'], function() {
        Route::get('/admins-edit', 'CompanySettingsController@AdminEdit');
        Route::post('/admins-edit', 'CompanySettingsController@AdminUpdate');
    });
});

/*===============================================
|                 admin                         |
===============================================*/
