<?php
namespace Tests\Feature\Admin;
use App\Models\{Product, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Writer\XLSX\Writer;
use OpenSpout\Common\Entity\Row;
use Tests\TestCase;
class ProductImportTest extends TestCase
{
 use RefreshDatabase;
 private function upload(array $rows): UploadedFile {
  $path=tempnam(sys_get_temp_dir(),'import'); $writer=new Writer; $writer->openToFile($path);
  $writer->addRow(Row::fromValues(['name','sku','price','stock','unit','category_id','description','is_active']));
  foreach($rows as $row) $writer->addRow(Row::fromValues($row));
  $writer->close(); $file=new UploadedFile($path,'products.xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true);
  $this->beforeApplicationDestroyed(fn()=>@unlink($path)); return $file;
 }
 public function test_rejects_duplicate_skus_and_rolls_back_all_rows(): void {
  Product::create(['name'=>'Original','sku'=>'EXIST','price'=>10,'stock'=>0]);
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  $this->post('/admin/products/import',['file'=>$this->upload([['Valid','NEW',1,0,'pcs',null,null,1],['Duplicate','EXIST',1,0,'pcs',null,null,1]])])->assertSessionHasErrors('row_3');
  $this->assertDatabaseCount('products',1); $this->assertDatabaseHas('products',['sku'=>'EXIST','name'=>'Original']);
 }
 public function test_rejects_nonzero_stock_invalid_category_and_duplicate_rows(): void {
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  $this->post('/admin/products/import',['file'=>$this->upload([['One','DUP',1,4,'pcs',999999,null,1],['Two','dup',1,0,'pcs',null,null,1]])])->assertSessionHasErrors(['row_2','row_3']);
  $this->assertDatabaseCount('products',0);
 }
 public function test_template_and_form_are_admin_only(): void {
  $this->get('/admin/products/import')->assertRedirect();
  foreach(['gudang','operasional','customer'] as $role) {
   $this->actingAs(User::factory()->create(['role'=>$role]));
   $this->get('/admin/products/import')->assertForbidden();
   $this->get('/admin/products/import/template')->assertForbidden();
   $this->post('/admin/products/import')->assertForbidden();
  }
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  $this->get('/admin/products/import')->assertOk()->assertSee('buat produk baru saja');
  $data=$this->get('/admin/products/import/template')->assertOk()->streamedContent();
  $this->assertSame('PK',substr($data,0,2));
  $path=tempnam(sys_get_temp_dir(),'template'); file_put_contents($path,$data);
  $reader=new \OpenSpout\Reader\XLSX\Reader; $reader->open($path);
  foreach($reader->getSheetIterator() as $sheet) foreach($sheet->getRowIterator() as $row) $this->assertSame(['name','sku','price','stock','unit','category_id','description','is_active'],$row->toArray());
  $reader->close(); unlink($path);
 }
 public function test_rejects_csv_empty_corrupt_and_oversized_files(): void {
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  foreach([UploadedFile::fake()->create('products.csv',1,'text/csv'),UploadedFile::fake()->create('bad.xlsx',1),UploadedFile::fake()->create('large.xlsx',2049),$this->upload([])] as $file) {
   $this->post('/admin/products/import',['file'=>$file])->assertSessionHasErrors('file');
  }
  $this->assertDatabaseCount('products',0);
 }
 public function test_rejects_more_than_1000_rows(): void {
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  $rows=[]; for($i=0;$i<1001;$i++) $rows[]=['Name','SKU'.$i,1,0,'pcs',null,null,1];
  $this->post('/admin/products/import',['file'=>$this->upload($rows)])->assertSessionHasErrors('file');
  $this->assertDatabaseCount('products',0);
 }
 public function test_admin_can_create_new_products_from_xlsx(): void {
  $this->actingAs(User::factory()->create(['role'=>'admin']));
  $this->post('/admin/products/import',['file'=>$this->upload([['New','0001',1200.5,0,'pcs',null,'Text',1]])])->assertRedirect(route('admin.products.index'))->assertSessionHas('success');
  $this->assertDatabaseHas('products',['sku'=>'0001','stock'=>0,'price'=>1200.5]);
 }
}
