<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Front;

Route::get('/', [Front\HomeController::class, 'index'])->name('home');
Route::get('/produk', [Front\ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{product:sku}', [Front\ProductController::class, 'show'])->name('products.show');
Route::get('/keranjang', [Front\CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang/{product}', [Front\CartController::class, 'store'])->name('cart.store');
Route::patch('/keranjang', [Front\CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{key}', [Front\CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/checkout', [Front\CheckoutController::class, 'index'])->middleware('auth')->name('checkout.index');
Route::post('/checkout', [Front\CheckoutController::class, 'store'])->middleware('auth')->name('checkout.store');
Route::middleware('auth')->prefix('akun')->name('account.')->group(function(){Route::get('/',[Front\AccountController::class,'index'])->name('index');Route::patch('/',[Front\AccountController::class,'update'])->name('update');Route::post('/alamat',[Front\AddressController::class,'store'])->name('addresses.store');Route::put('/alamat/{address}',[Front\AddressController::class,'update'])->name('addresses.update');Route::delete('/alamat/{address}',[Front\AddressController::class,'destroy'])->name('addresses.destroy');});
Route::middleware('auth')->group(function(){Route::get('/pesanan',[Front\OrderController::class,'index'])->name('orders.index');Route::get('/pesanan/{order}',[Front\OrderController::class,'show'])->name('orders.show');Route::post('/pesanan/{order}/receive',[Front\OrderController::class,'receive'])->name('orders.receive');});
Route::middleware('auth')->prefix('pembayaran')->name('payment.')->group(function () {
    Route::get('/{order}', [Front\PaymentController::class, 'index'])->name('index');
    Route::get('/{order}/selesai', [Front\PaymentController::class, 'finish'])->name('finish');
});
Route::post('/payment/callback', [Front\PaymentController::class, 'callback'])->name('payment.callback');

Route::prefix('api/shipping')->name('shipping.')->group(function () {
    Route::get('/provinces', [Front\ShippingController::class, 'getProvinces'])->name('provinces');
    Route::get('/cities/{provinceId}', [Front\ShippingController::class, 'getCities'])->name('cities');
    Route::post('/cost', [Front\ShippingController::class, 'getCost'])->name('cost');
    Route::post('/quote', [Front\ShippingController::class, 'quote'])->middleware('auth')->name('quote');
});

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware('auth')->name('dashboard');

require __DIR__ . '/auth.php';

// Admin Panel
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('products/import', [Admin\ProductImportController::class, 'index'])->name('products.import');
    Route::get('products/import/template', [Admin\ProductImportController::class, 'template'])->name('products.import.template');
    Route::post('products/import', [Admin\ProductImportController::class, 'store'])->middleware('throttle:10,1')->name('products.import.store');

    Route::get('products/export', [Admin\AdminExportController::class, 'products'])->name('products.export');

    Route::get('categories/export', [Admin\AdminExportController::class, 'categories'])->name('categories.export');
    Route::get('variants/export', [Admin\AdminExportController::class, 'variants'])->name('variants.export');
    Route::get('stocks/export', [Admin\AdminExportController::class, 'stocks'])->name('stocks.export');
    Route::get('stock-opnames/export', [Admin\AdminExportController::class, 'stock_opnames'])->name('stock-opnames.export');
    Route::get('users/export', [Admin\AdminExportController::class, 'users'])->name('users.export');
    Route::get('suppliers/export', [Admin\AdminExportController::class, 'suppliers'])->name('suppliers.export');
    Route::get('purchase-orders/export', [Admin\AdminExportController::class, 'purchase_orders'])->name('purchase-orders.export-list');
    Route::get('purchase-receives/export', [Admin\AdminExportController::class, 'purchase_receives'])->name('purchase-receives.export');
    Route::get('stock-logs/export', [Admin\AdminExportController::class, 'stock_logs'])->name('stock-logs.export');
    Route::get('orders/export', [Admin\AdminExportController::class, 'orders'])->name('orders.export');

    Route::get('orders/report/export', [Admin\SalesReportController::class, 'export'])->name('orders.report.export');
    Route::get('orders/report', [Admin\SalesReportController::class, 'index'])->name('orders.report');

    // ── Datatable endpoints ──
    Route::get('products/datatable', [Admin\ProductController::class, 'datatable'])->name('products.datatable');
    Route::get('variants/datatable', [Admin\VariantController::class, 'datatable'])->name('variants.datatable');
    Route::get('stocks/datatable', [Admin\StockController::class, 'datatable'])->name('stocks.datatable');
    Route::get('stock-opnames/datatable', [Admin\StockOpnameController::class, 'datatable'])->name('stock-opnames.datatable');
    Route::get('users/datatable', [Admin\UserController::class, 'datatable'])->name('users.datatable');
    Route::get('suppliers/datatable', [Admin\SupplierController::class, 'datatable'])->name('suppliers.datatable');
    Route::get('purchase-orders/datatable', [Admin\PurchaseOrderController::class, 'datatable'])->name('purchase-orders.datatable');
    Route::get('purchase-receives/datatable', [Admin\PurchaseReceiveController::class, 'datatable'])->name('purchase-receives.datatable');
    Route::get('orders/datatable', [Admin\OrderController::class, 'datatable'])->name('orders.datatable');
    Route::get('stock-logs/datatable', [Admin\StockLogController::class, 'datatable'])->name('stock-logs.datatable');

    // ── Pesanan (Order Fulfillment) ──
    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/pay', [Admin\OrderController::class, 'markPaid'])->name('orders.pay');
    Route::post('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('orders/{order}/ship', [Admin\OrderController::class, 'ship'])->name('orders.ship');
    Route::post('orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');

    // ── POS (Point of Sale / Kasir) ──
    Route::get('pos', [Admin\PosCashierController::class, 'index'])->name('pos.cashier');
    Route::get('pos/products', [Admin\PosCashierController::class, 'products'])->name('pos.products');
    Route::post('pos/checkout', [Admin\PosCashierController::class, 'checkout'])->name('pos.checkout');
    Route::get('pos/receipt/{posSale}', [Admin\PosCashierController::class, 'receipt'])->name('pos.receipt');
    Route::get('pos/sales/export', [Admin\PosReportController::class, 'export'])->name('pos.sales.export');
    Route::get('pos/sales', [Admin\PosReportController::class, 'index'])->name('pos.sales.index');
    Route::get('pos/sales/{posSale}', [Admin\PosReportController::class, 'show'])->name('pos.sales.show');
    Route::post('pos/sales/{posSale}/cancel', [Admin\PosReportController::class, 'cancel'])->name('pos.sales.cancel');

    // ── Resource routes ──
    Route::resource('products', Admin\ProductController::class)->except(['show']);
    Route::resource('categories', Admin\CategoryController::class)->except(['show']);
    Route::resource('variants', Admin\VariantController::class)->except(['show']);
    Route::resource('users', Admin\UserController::class)->except(['show']);
    Route::resource('suppliers', Admin\SupplierController::class)->except(['show']);

    // ── Stok ──
    Route::get('stocks', [Admin\StockController::class, 'index'])->name('stocks.index');
    Route::get('stocks/{stock}', [Admin\StockController::class, 'show'])->name('stocks.show');

    // ── Log keluar masuk barang ──
    Route::get('stock-logs', [Admin\StockLogController::class, 'index'])->name('stock-logs.index');

    // ── Stok Opname ──
    Route::resource('stock-opnames', Admin\StockOpnameController::class)->except(['edit', 'update', 'destroy']);
    Route::post('stock-opnames/{stockOpname}/count', [Admin\StockOpnameController::class, 'count'])->name('stock-opnames.count');
    Route::post('stock-opnames/{stockOpname}/approve', [Admin\StockOpnameController::class, 'approve'])->name('stock-opnames.approve');
    Route::post('stock-opnames/{stockOpname}/reject', [Admin\StockOpnameController::class, 'reject'])->name('stock-opnames.reject');

    // ── Purchase Order ──
    Route::resource('purchase-orders', Admin\PurchaseOrderController::class)->except(['edit', 'update', 'destroy']);
    Route::post('purchase-orders/{purchaseOrder}/send', [Admin\PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
    Route::post('purchase-orders/{purchaseOrder}/cancel', [Admin\PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
    Route::get('purchase-orders/{purchaseOrder}/print', [Admin\PurchaseOrderController::class, 'print'])->name('purchase-orders.print');
    Route::get('purchase-orders/{purchaseOrder}/export', [Admin\PurchaseOrderController::class, 'export'])->name('purchase-orders.export');

    // ── Purchase Receive ──
    Route::resource('purchase-receives', Admin\PurchaseReceiveController::class)->except(['edit', 'update', 'destroy']);
    Route::post('purchase-receives/{purchaseReceive}/approve', [Admin\PurchaseReceiveController::class, 'approve'])->name('purchase-receives.approve');
    Route::post('purchase-receives/{purchaseReceive}/reject', [Admin\PurchaseReceiveController::class, 'reject'])->name('purchase-receives.reject');

    // ── Website Settings ──
    Route::get('website', [Admin\WebsiteController::class, 'edit'])->name('website.edit');
    Route::put('website', [Admin\WebsiteController::class, 'update'])->name('website.update');
});

// Profile & Password
Route::middleware('auth')->group(function () {
    Route::get('profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [App\Http\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');
});
