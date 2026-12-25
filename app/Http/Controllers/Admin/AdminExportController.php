<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\AdminExcel;
class AdminExportController extends Controller
{
 public function categories(\Illuminate\Http\Request $request) {
  return AdminExcel::download(\App\Models\Category::query(),['id', 'name', 'slug', 'is_active'],'categories');
 }
 public function variants(\Illuminate\Http\Request $request) {
  return AdminExcel::download(\App\Models\Variant::with(['product']),['id', 'product_id', 'name', 'sku', 'price', 'stock', 'is_active', 'product.name'],'variants');
 }
 public function stocks(\Illuminate\Http\Request $request) {
  return AdminExcel::download(\App\Models\Stock::with(['product', 'variant', 'warehouse']),['id', 'product_id', 'variant_id', 'warehouse_id', 'quantity', 'product.name', 'variant.name', 'warehouse.name'],'stocks');
 }
 public function stock_opnames(\Illuminate\Http\Request $request) {
  return AdminExcel::download(\App\Models\StockOpname::with(['user']),['id', 'user_id', 'status', 'notes', 'approved_by', 'created_at', 'user.name'],'stock-opnames');
 }
 public function users(\Illuminate\Http\Request $request) {
  return AdminExcel::download(\App\Models\User::query(),['id', 'name', 'email', 'phone', 'role', 'is_active', 'created_at'],'users');
 }
 public function suppliers(\Illuminate\Http\Request $request) {
  return AdminExcel::download(\App\Models\Supplier::query(),['id', 'name', 'contact_person', 'phone', 'email', 'address'],'suppliers');
 }
 public function purchase_orders(\Illuminate\Http\Request $request) {
  return AdminExcel::download(\App\Models\PurchaseOrder::with(['supplier']),['id', 'po_number', 'supplier_id', 'user_id', 'status', 'total', 'notes', 'created_at', 'supplier.name'],'purchase-orders');
 }
 public function purchase_receives(\Illuminate\Http\Request $request) {
  return AdminExcel::download(\App\Models\PurchaseReceive::with(['purchaseOrder']),['id', 'receive_number', 'purchase_order_id', 'user_id', 'status', 'received_at', 'created_at', 'purchaseOrder.po_number'],'purchase-receives');
 }
 public function stock_logs(\Illuminate\Http\Request $request) {
   $query=\App\Support\AdminDateRange::apply(\App\Models\StockMutation::query(),$request);
  if (in_array($request->query('type'),['in','out'],true)) $query->where('type',$request->query('type'));
  if (in_array($request->query('status'),['waiting_for_checkout','completed','cancelled'],true)) $query->where('status',$request->query('status'));
  return AdminExcel::download($query,['id', 'stock_id', 'type', 'status', 'quantity', 'reference_type', 'reference_id', 'note', 'created_by', 'created_at'],'stock-logs');
 }
 public function orders(\Illuminate\Http\Request $request) {
   $query=\App\Support\AdminDateRange::apply(\App\Models\Order::query(),$request);
  app(OrderController::class)->applyFilter($query, $request->query('filter'));
  return AdminExcel::download($query,['id', 'order_number', 'user_id', 'status', 'payment_status', 'payment_method', 'subtotal', 'shipping_cost', 'admin_fee', 'total', 'created_at'],'orders');
 }

 public function products() {
  return AdminExcel::download(Product::with('category'),['id','name','sku','price','stock','unit','is_active','category_id','category.name'],'products');
 }
}
