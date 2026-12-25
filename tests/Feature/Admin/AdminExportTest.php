<?php
namespace Tests\Feature\Admin;
use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminExportTest extends TestCase
{
 use RefreshDatabase;
 public function test_products_export_is_safe_and_complete(): void {
  Product::create(['name'=>'=EVIL()', 'sku'=>'SAFE', 'price'=>100, 'stock'=>2]);
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  $response=$this->get('/admin/products/export')->assertOk();
  $data=$response->streamedContent();
  $this->assertSame('PK',substr($data,0,2));
  $file=tempnam(sys_get_temp_dir(),'xlsx'); file_put_contents($file,$data);
  $zip=new \ZipArchive; $zip->open($file);
  $xml=$zip->getFromName('xl/worksheets/sheet1.xml');
  $this->assertStringContainsString('=EVIL()', $xml);
  $this->assertStringNotContainsString('<f>', $xml);
  $this->assertStringContainsString('category.name', $xml);
  $zip->close(); unlink($file);
 }
 public function test_date_ranges_validate_and_filter_orders_and_stock_logs(): void {
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  foreach (['orders','stock-logs'] as $menu) {
   $this->getJson('/admin/'.$menu.'/datatable?date_from=bad')->assertUnprocessable();
   $this->getJson('/admin/'.$menu.'/export?date_from=2026-10-20&date_to=2026-10-01')->assertUnprocessable();
  }
  $u=auth()->user();
  foreach (['2026-10-01 23:59:59','2026-10-02 00:00:00'] as $i=>$date) {
   \App\Models\Order::create(['order_number'=>'DATE-'.$i,'user_id'=>$u->id,'status'=>'completed','payment_status'=>'paid','subtotal'=>10,'total'=>10,'shipping_address'=>'Test'])->forceFill(['created_at'=>$date])->save();
  }
  $params='?date_from=2026-10-01&date_to=2026-10-01';
  $this->getJson('/admin/orders/datatable'.$params)->assertOk()->assertJsonPath('recordsFiltered',1);
  $data=$this->get('/admin/orders/export'.$params)->assertOk()->streamedContent();
  $f=tempnam(sys_get_temp_dir(),'xlsx'); file_put_contents($f,$data); $z=new \ZipArchive; $z->open($f);
  $xml=$z->getFromName('xl/worksheets/sheet1.xml');
  $this->assertStringContainsString('DATE-0',$xml); $this->assertStringNotContainsString('DATE-1',$xml); $z->close(); unlink($f);
 }
 public function test_pos_export_is_native_excel_and_dates_are_validated(): void {
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  $this->getJson('/admin/pos/sales?date_from=no')->assertUnprocessable();
  $this->getJson('/admin/pos/sales/export?date_from=2026-10-20&date_to=2026-10-01')->assertUnprocessable();
  $r=$this->get('/admin/pos/sales/export')->assertOk();
  $this->assertSame('PK',substr($r->streamedContent(),0,2));
 }
 public function test_unified_report_keeps_channels_and_excludes_invalid_revenue(): void {
  $u=User::factory()->create(['role'=>'admin']); $this->actingAs($u);
  foreach (['completed','cancelled','refunded'] as $status) {
   \App\Models\Order::create(['order_number'=>'WEB-'.$status,'user_id'=>$u->id,'status'=>$status,'payment_status'=>'paid','subtotal'=>100,'total'=>120,'shipping_address'=>'Test']);
  }
  foreach (['completed','cancelled'] as $status) {
   \App\Models\PosSale::create(['invoice'=>'POS-'.$status,'user_id'=>$u->id,'status'=>$status,'subtotal'=>50,'discount'=>0,'total'=>50,'paid_amount'=>50,'change_amount'=>0,'payment_method'=>'cash','sold_at'=>now()]);
  }
  $this->get('/admin/orders/report')->assertOk()->assertViewHas('summary',fn($s)=>(int)$s->transactions===5 && (float)$s->revenue===170.0)->assertSee('ONLINE')->assertSee('POS');
  $r=$this->get('/admin/orders/report/export')->assertOk(); $this->assertSame('PK',substr($r->streamedContent(),0,2));
  $this->get('/admin/orders/report?channel=pos')->assertOk()->assertViewHas('rows',fn($rows)=>$rows->total()===2);
  $this->actingAs(User::factory()->create(['role'=>'gudang']))->get('/admin/orders/report')->assertForbidden();
 }
 public function test_stock_log_dates_include_end_of_day_and_keep_status(): void {
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  $p=Product::create(['name'=>'Stock date','sku'=>'SD','price'=>1,'stock'=>2]);
  $stock=\App\Models\Stock::create(['product_id'=>$p->id,'quantity'=>2]);
  foreach (['2026-10-01 00:00:00','2026-10-01 23:59:59','2026-10-02 00:00:00'] as $date) {
   \App\Models\StockMutation::create(['stock_id'=>$stock->id,'type'=>'in','status'=>'completed','quantity'=>1])->forceFill(['created_at'=>$date])->save();
  }
  $this->getJson('/admin/stock-logs/datatable?date_from=2026-10-01&date_to=2026-10-01')->assertOk()->assertJsonPath('recordsFiltered',2);
  $this->getJson('/admin/stock-logs/datatable?date_from=2026-10-01&date_to=2026-10-01&type=out')->assertOk()->assertJsonPath('recordsFiltered',0);
  $r=$this->get('/admin/stock-logs/export?date_from=2026-10-01&date_to=2026-10-01')->assertOk();
  $f=tempnam(sys_get_temp_dir(),'xlsx'); file_put_contents($f,$r->streamedContent()); $z=new \ZipArchive; $z->open($f); $xml=$z->getFromName('xl/worksheets/sheet1.xml');
  $this->assertStringContainsString('2026-10-01 23:59:59',$xml); $this->assertStringNotContainsString('2026-10-02',$xml); $z->close(); unlink($f);
 }
 public function test_operational_export_is_allowed_but_warehouse_cannot_export_orders(): void {
  $this->actingAs(User::factory()->create(['role'=>'operasional']));
  $this->get('/admin/orders/export')->assertOk();
  $this->get('/admin/orders/report')->assertOk();
  $this->get('/admin/users/export')->assertForbidden();
  $this->actingAs(User::factory()->create(['role'=>'gudang']));
  $this->get('/admin/orders/export')->assertForbidden();
  $this->get('/admin/stock-logs/export')->assertOk();
 }
 public function test_all_list_exports_are_available_and_protected(): void {
  $menus=['categories','variants','stocks','stock-opnames','users','suppliers','purchase-orders','purchase-receives','stock-logs','orders'];
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  foreach ($menus as $menu) {
   $r=$this->get('/admin/'.$menu.'/export')->assertOk();
   $this->assertNotEmpty($r->streamedContent());
   $this->get('/admin/'.$menu)->assertOk()->assertSee('/admin/'.$menu.'/export',false);
  }
  $this->actingAs(User::factory()->create(['role'=>'customer']));
  foreach ($menus as $menu) $this->get('/admin/'.$menu.'/export')->assertForbidden();
 }
}
