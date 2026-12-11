<?php

use App\Http\Controllers\LogController;
use App\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::impersonate();

Auth::routes();

Route::get('/bon/{id}/print', 'App\Http\Controllers\Order\OrderController@orderPrint')
    ->middleware('signed')
    ->name('orders.print.shared');

Route::middleware('auth')->group(function () {
    Route::get('/', 'App\Http\Controllers\HomeController@index');
    Route::get('/home', 'App\Http\Controllers\HomeController@index')->name('home');
    Route::get('/config', 'App\Http\Controllers\ConfigController@index')->name('config');
    Route::put('/config/update/{id}', 'App\Http\Controllers\ConfigController@update')->name('config.update');
    Route::post('/config/store/permission_group', 'App\Http\Controllers\ConfigController@storePermissionGroup')->name('config.store.permission_group');
    Route::put('/config/update/permission_group/{id}', 'App\Http\Controllers\ConfigController@updatePermissionGroup')->name('config.update.permission_group');
    Route::post('/config/store/permission', 'App\Http\Controllers\ConfigController@storePermission')->name('config.store.permission');
    Route::put('/config/update/permission/{id}', 'App\Http\Controllers\ConfigController@updatePermission')->name('config.update.permission');
    Route::get('/order-logs', [LogController::class, 'showOrderLogs'])->name('order.logs');
    Route::get('/login-logs', [LogController::class, 'showLoginLogs'])->name('login.logs');
     Route::get('/orders/selesai-besok', 'App\Http\Controllers\Order\OrderController@selesaiBesok')->name('orders.selesai-besok');
	Route::get('/order/merchant-by-payment', '\App\Http\Controllers\Order\OrderController@getPaymentMerchants')->name('order.merchant_by_payment');
	Route::get('/order-products/merchant-by-payment', '\App\Http\Controllers\OrderProduct\OrderProductController@getPaymentMerchants')->name('order-products.merchant_by_payment');
});

Route::group(['prefix'=>'laporan'], function(){
    Route::get('/penjualan', '\App\Http\Controllers\OrderProduct\OrderProductController@index')->name('laporan.penjualan');
    Route::get('/reparasi', '\App\Http\Controllers\Order\OrderController@report')->name('laporan.reparasi');
    Route::get('/ringkasan-pembayaran', '\App\Http\Controllers\SummaryPayment\SummaryPaymentController@getPayments')->name('laporan.ringkasan-pembayaran');
    // Route::get('/selesai-besok', '\App\Http\Controllers\Order\OrderController@selesai_besok')->name('laporan.selesai-besok');
    Route::get('/report-matching','\App\Http\Controllers\ReportMatching\ReportMatchingController@index')->name('laporan.report-matching');
    Route::get('/report-matching-data','\App\Http\Controllers\ReportMatching\ReportMatchingController@data')->name('laporan.report-matching-data');
     Route::get('/order-item-teknisi', 'App\Http\Controllers\OrderItemTeknisi\OrderItemTeknisiController@index')->name('laporan.order-item-teknisi');
     Route::get('/complain-list', 'App\Http\Controllers\Order\OrderController@complainList')->name('laporan.complain-list');
     Route::get('/delivery-list', 'App\Http\Controllers\Order\OrderController@deliveryList')->name('laporan.delivery-list');
     Route::get('/delivery-list-sudah-diambil', 'App\Http\Controllers\Order\OrderController@deliveryListSudahDiambil')->name('laporan.delivery-list-sudah-diambil');

     Route::get('/pengambilan', 'App\Http\Controllers\PengambilanReport\PengambilanReportController@index')->name('laporan.pengambilan');
     Route::get('/pengambilan-data', 'App\Http\Controllers\PengambilanReport\PengambilanReportController@data')->name('laporan.pengambilan-data');
     Route::get('/pengambilan-export-csv', 'App\Http\Controllers\PengambilanReport\PengambilanReportController@exportCsv')->name('laporan.pengambilan-export-csv');
     Route::get('/pengambilan-export-excel', 'App\Http\Controllers\PengambilanReport\PengambilanReportController@exportExcel')->name('laporan.pengambilan-export-excel');

   Route::get('/order-item-teknisi/export', 
        'App\Http\Controllers\OrderItemTeknisi\OrderItemTeknisiController@export'
    )->name('order-item-teknisi.export');

    Route::get('/order-item-teknisi/export-summary', 
        'App\Http\Controllers\OrderItemTeknisi\OrderItemTeknisiController@exportSummary'
    )->name('order-item-teknisi.export-summary');

    Route::get('/order-item-teknisi/import-template',
        'App\Http\Controllers\OrderItemTeknisi\OrderItemTeknisiController@downloadImportTemplate'
    )->middleware('auth')->name('order-item-teknisi.import-template');

    Route::post('/order-item-teknisi/import',
        'App\Http\Controllers\OrderItemTeknisi\OrderItemTeknisiController@import'
    )->middleware('auth')->name('order-item-teknisi.import');

    Route::get('/order-item-teknisi/orders',
        'App\Http\Controllers\OrderItemTeknisi\OrderItemTeknisiController@searchOrders'
    )->middleware('auth')->name('order-item-teknisi.orders.search');

    Route::get('/order-item-teknisi/orders/{order}/items',
        'App\Http\Controllers\OrderItemTeknisi\OrderItemTeknisiController@orderItems'
    )->middleware('auth')->name('order-item-teknisi.orders.items');

    Route::post('/order-item-teknisi/assign',
        'App\Http\Controllers\OrderItemTeknisi\OrderItemTeknisiController@store'
    )->middleware('auth')->name('order-item-teknisi.assign');
});

Route::group(['namespace' => 'App\Http\Controllers\Profile', 'middleware' => 'auth'], function (){
	Route::get('/profile', 'ProfileController@index')->name('profile');
	Route::put('/profile/update/profile/{id}', 'ProfileController@updateProfile')->name('profile.update.profile');
	Route::put('/profile/update/password/{id}', 'ProfileController@updatePassword')->name('profile.update.password');
	Route::put('/profile/update/avatar/{id}', 'ProfileController@updateAvatar')->name('profile.update.avatar');
});

Route::group(['namespace' => 'App\Http\Controllers\Error', 'middleware' => 'auth'], function (){
	Route::get('/unauthorized', 'ErrorController@unauthorized')->name('unauthorized');
});

Route::group(['namespace' => 'App\Http\Controllers\User', 'middleware' => 'auth'], function (){
	//Users
	Route::get('/user', 'UserController@index')->name('user');
	Route::get('/user/create', 'UserController@create')->name('user.create');
	Route::post('/user/store', 'UserController@store')->name('user.store');
	Route::get('/user/edit/{id}', 'UserController@edit')->name('user.edit');
	Route::put('/user/update/{id}', 'UserController@update')->name('user.update');
	Route::get('/user/edit/password/{id}', 'UserController@editPassword')->name('user.edit.password');
	Route::put('/user/update/password/{id}', 'UserController@updatePassword')->name('user.update.password');
	Route::get('/user/show/{id}', 'UserController@show')->name('user.show');
	Route::get('/user/destroy/{id}', 'UserController@destroy')->name('user.destroy');
	// Roles
	Route::get('/role', 'RoleController@index')->name('role');
	Route::get('/role/create', 'RoleController@create')->name('role.create');
	Route::post('/role/store', 'RoleController@store')->name('role.store');
	Route::get('/role/edit/{id}', 'RoleController@edit')->name('role.edit');
	Route::put('/role/update/{id}', 'RoleController@update')->name('role.update');
	Route::get('/role/show/{id}', 'RoleController@show')->name('role.show');
	Route::get('/role/destroy/{id}', 'RoleController@destroy')->name('role.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/whatsapp/devices', 'App\Http\Controllers\WhatsApp\WhatsAppController@index')->name('whatsapp.devices');
    Route::put('/whatsapp/settings', 'App\Http\Controllers\WhatsApp\WhatsAppController@updateSettings')->name('whatsapp.settings.update');
    Route::post('/whatsapp/devices', 'App\Http\Controllers\WhatsApp\WhatsAppController@store')->name('whatsapp.devices.store');
    Route::post('/whatsapp/devices/{device}/connect', 'App\Http\Controllers\WhatsApp\WhatsAppController@connect')->name('whatsapp.devices.connect');
    Route::get('/whatsapp/devices/{device}/status', 'App\Http\Controllers\WhatsApp\WhatsAppController@status')->name('whatsapp.devices.status');
    Route::post('/whatsapp/devices/{device}/disconnect', 'App\Http\Controllers\WhatsApp\WhatsAppController@disconnect')->name('whatsapp.devices.disconnect');
    Route::get('/whatsapp/messages', 'App\Http\Controllers\WhatsApp\WhatsAppController@messages')->name('whatsapp.messages');
    Route::get('/whatsapp-v2/devices', 'App\Http\Controllers\WhatsApp\WhatsAppV2Controller@index')->name('whatsapp-v2.devices');
    Route::put('/whatsapp-v2/settings', 'App\Http\Controllers\WhatsApp\WhatsAppV2Controller@updateSettings')->name('whatsapp-v2.settings.update');
    Route::post('/whatsapp-v2/devices', 'App\Http\Controllers\WhatsApp\WhatsAppV2Controller@store')->name('whatsapp-v2.devices.store');
    Route::post('/whatsapp-v2/devices/{device}/connect', 'App\Http\Controllers\WhatsApp\WhatsAppV2Controller@connect')->name('whatsapp-v2.devices.connect');
    Route::get('/whatsapp-v2/devices/{device}/status', 'App\Http\Controllers\WhatsApp\WhatsAppV2Controller@status')->name('whatsapp-v2.devices.status');
    Route::post('/whatsapp-v2/devices/{device}/disconnect', 'App\Http\Controllers\WhatsApp\WhatsAppV2Controller@disconnect')->name('whatsapp-v2.devices.disconnect');
    Route::delete('/whatsapp-v2/devices/{device}', 'App\Http\Controllers\WhatsApp\WhatsAppV2Controller@destroy')->name('whatsapp-v2.devices.destroy');
    Route::resource('order-products', \App\Http\Controllers\OrderProduct\OrderProductController::class);
    Route::get('/order-products/print/{id}', 'App\Http\Controllers\OrderProduct\OrderProductController@orderPrint')->name('order-products.print');
    Route::get('/orders/item-positions', 'App\Http\Controllers\Order\OrderController@itemPositions')->name('orders.item-positions');
    Route::get('/orders/item-positions/print', 'App\Http\Controllers\Order\OrderController@printItemPositions')->name('orders.item-positions.print');
    Route::get('/orders/items/{item}/print-task', 'App\Http\Controllers\Order\OrderController@printItemTask')->name('orders.items.print-task');
    Route::get('/orders/{order}/print-tasks', 'App\Http\Controllers\Order\OrderController@printOrderTasks')->name('orders.print-tasks');
    Route::post('/orders/{order}/send-whatsapp', 'App\Http\Controllers\Order\OrderController@sendWhatsAppBon')->name('orders.send-whatsapp');
    Route::resource('orders', \App\Http\Controllers\Order\OrderController::class);
    Route::get('/orders/print/{id}', 'App\Http\Controllers\Order\OrderController@orderPrint')->name('orders.print');
    Route::get('/orders/print-all/{id}', 'App\Http\Controllers\Order\OrderController@orderPrintAll')->name('orders.print-all');
    Route::put('/orders/status/{id}', 'App\Http\Controllers\Order\OrderController@setStatus')->name('orders.status');
    Route::put('/orders/lunas/{id}', 'App\Http\Controllers\Order\OrderController@setLunas')->name('orders.lunas');
    Route::put('/orders/complain/{id}','App\Http\Controllers\Order\OrderController@complain')->name('orders.complain');
    Route::get('/orders/get-complain/{id}', 'App\Http\Controllers\Order\OrderController@getComplainId');
    Route::post('/orders/{order}/adjustment', 'App\Http\Controllers\Order\OrderController@storeAdjustment')->name('orders.adjustment.store');
    
   
    Route::delete('/orders/item/photo/', 'App\Http\Controllers\Order\OrderController@destroyItemPhoto')->name('orders.item-photo');
    Route::put('/orders/item/state/{id}', 'App\Http\Controllers\Order\OrderController@updateItemState')->name('orders.item-state');
    Route::resource('customers', \App\Http\Controllers\Customer\CustomerController::class);
    Route::resource('cities', \App\Http\Controllers\City\CityController::class);
    Route::resource('products', \App\Http\Controllers\Product\ProductController::class);
    Route::resource('payments', \App\Http\Controllers\Payment\PaymentController::class);
    Route::resource('payment-methods', \App\Http\Controllers\PaymentMethod\PaymentMethodController::class);
    Route::resource('payment-merchants', \App\Http\Controllers\PaymentMerchant\PaymentMerchantController::class);
    Route::resource('sites', \App\Http\Controllers\Site\SiteController::class);
    Route::get('/search-customers', 'App\Http\Controllers\Customer\CustomerController@searchCustomers')->name('customer.search');
    Route::get('/search-products', 'App\Http\Controllers\Product\ProductController@searchProducts')->name('products.search');
    Route::resource('stock-move', \App\Http\Controllers\StockMove\StockMoveController::class);
    Route::resource('warehouse', \App\Http\Controllers\Warehouse\Warehouse::class);


});


// Route::group(['namespace' => 'App\Http\Controllers\Order'], function(){
// 	//orders
// 	Route::get('/orders', 'OrderController@index')->name('orders.index');
// 	Route::get('/orders/create', 'OrderController@create')->name('orders.create');
// 	Route::post('/orders/store', 'OrderController@store')->name('orders.store');
// 	Route::get('/orders/edit/{id}', 'OrderController@edit')->name('orders.edit');
// 	Route::put('/orders/update/{id}', 'OrderController@d')->name('orders.update');
// 	Route::get('/orders/show/{id}', 'OrderController@show')->name('orders.show');
// 	Route::get('/orders/destroy/{id}', 'OrderController@destroy')->name('orders.destroy');
// });
