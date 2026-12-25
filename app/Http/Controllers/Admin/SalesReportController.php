<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\AdminDateRange;
use App\Support\AdminExcel;
class SalesReportController extends Controller
{
 private function query(Request $request) {
  $request->validate(['channel'=>'nullable|in:online,pos']);
  $online=AdminDateRange::apply(DB::table('orders'),$request)->selectRaw("id, 'ONLINE' as channel, order_number as reference, created_at as transaction_at, status, payment_status, subtotal, shipping_cost, admin_fee, total, CASE WHEN payment_status = 'paid' AND status NOT IN ('cancelled','refunded') THEN total ELSE 0 END as recognized_total");
  $pos=AdminDateRange::apply(DB::table('pos_sales'),$request,'sold_at')->selectRaw("id, 'POS' as channel, invoice as reference, sold_at as transaction_at, status, CASE WHEN status = 'completed' THEN 'paid' ELSE 'cancelled' END as payment_status, subtotal, 0 as shipping_cost, 0 as admin_fee, total, CASE WHEN status = 'completed' THEN total ELSE 0 END as recognized_total");
  if ($request->query('channel')==='online') return DB::query()->fromSub($online,'sales');
  if ($request->query('channel')==='pos') return DB::query()->fromSub($pos,'sales');
  return DB::query()->fromSub($online->unionAll($pos),'sales');
 }
 public function index(Request $request) {
  $query=$this->query($request);
  $summary=(clone $query)->selectRaw('COUNT(*) as transactions, COALESCE(SUM(recognized_total),0) as revenue')->first();
  $rows=$query->orderByDesc('transaction_at')->orderBy('channel')->orderByDesc('id')->paginate(25)->withQueryString();
  return view('admin.orders.report',compact('rows','summary'));
 }
 public function export(Request $request) {
  return AdminExcel::download($this->query($request),['channel','id','reference','transaction_at','status','payment_status','subtotal','shipping_cost','admin_fee','total','recognized_total'],'laporan-gabungan');
 }
}
