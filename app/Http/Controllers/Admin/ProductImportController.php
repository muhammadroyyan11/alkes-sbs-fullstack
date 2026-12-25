<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\AdminExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use ZipArchive;

class ProductImportController extends Controller
{
    public const HEADERS = ['name','sku','price','stock','unit','category_id','description','is_active'];

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        return view('admin.products.import');
    }

    public function template(Request $request)
    {
        $this->authorizeAdmin($request);
        return AdminExcel::rows(fn() => [], self::HEADERS, 'template-import-produk');
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        $request->validate(['file'=>'required|file|max:2048|mimes:xlsx']);
        $file = $request->file('file');
        if (strtolower($file->getClientOriginalExtension()) !== 'xlsx') {
            throw ValidationException::withMessages(['file'=>'Hanya file .xlsx yang diperbolehkan.']);
        }
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages(['file'=>'File XLSX tidak valid.']);
        }
        try {
            $size = 0;
            if ($zip->numFiles > 200) throw new \RuntimeException;
            for ($i=0; $i<$zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                $size += $entry['size'];
                if ($size > 20*1024*1024) throw new \RuntimeException;
            }
            if ($zip->locateName('xl/workbook.xml') === false) throw new \RuntimeException;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file'=>'Arsip XLSX tidak valid atau melebihi batas aman (200 entri / 20 MB terurai).']);
        } finally { $zip->close(); }

        $reader = new Reader;
        $rows = []; $errors = []; $seen = [];
        try {
            $reader->open($file->getRealPath());
            $sheets = 0;
            foreach ($reader->getSheetIterator() as $sheet) {
                if (++$sheets > 1) throw ValidationException::withMessages(['file'=>'Gunakan tepat satu sheet.']);
                $number = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    $number++;
                    if ($number > 1001) throw ValidationException::withMessages(['file'=>'Maksimal 1000 baris data.']);
                    $values = $row->toArray();
                    if ($number === 1) {
                        if ($values !== self::HEADERS) throw ValidationException::withMessages(['file'=>'Header wajib sesuai template dan urutannya.']);
                        continue;
                    }
                    if (!array_filter($values, fn($v)=>$v !== null && $v !== '')) continue;
                    if (count($values)>count(self::HEADERS)) {
                        $errors['row_'.$number] = "Baris {$number}: kolom berlebih."; continue;
                    }
                    $data = array_combine(self::HEADERS, array_pad($values, count(self::HEADERS), null));
                    foreach ($data as &$value) { if (is_string($value)) $value = trim($value); if ($value === '') $value = null; } unset($value);
                    $validator = Validator::make($data, [
                        'name'=>'required|string|max:200',
                        'sku'=>'required|string|max:50|unique:products,sku',
                        'price'=>['required','numeric','min:0','max:9999999999999.99','regex:/^\d+(\.\d{1,2})?$/'],
                        'stock'=>'required|integer|in:0',
                        'unit'=>'required|string|max:20',
                        'category_id'=>'nullable|integer|exists:categories,id',
                        'description'=>'nullable|string|max:10000',
                        'is_active'=>'required|boolean',
                    ]);
                    $key = is_string($data['sku']) ? mb_strtolower($data['sku']) : '';
                    if ($key !== '' && isset($seen[$key])) $validator->after(fn($v)=>$v->errors()->add('sku','SKU duplikat dalam file.'));
                    $seen[$key] = true;
                    if ($validator->fails()) $errors['row_'.$number] = "Baris {$number}: ".implode(' ', $validator->errors()->all());
                    else $rows[] = $data;
                }
            }
        } catch (ValidationException $e) { throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file'=>'File XLSX rusak atau berisi tipe sel yang tidak didukung.']);
        } finally { $reader->close(); }
        if ($errors) throw ValidationException::withMessages($errors);
        if (!$rows) throw ValidationException::withMessages(['file'=>'File tidak memiliki baris produk.']);
        try {
            DB::transaction(function () use ($rows) {
                foreach ($rows as $data) Product::create($data);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            throw ValidationException::withMessages(['file'=>'Impor dibatalkan seluruhnya: konflik SKU atau data berubah. Periksa file lalu ulangi.']);
        }
        return redirect()->route('admin.products.index')->with('success', count($rows).' produk berhasil diimpor.');
    }
}
