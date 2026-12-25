@extends('layouts.admin')
@section('title', 'Impor Produk')
@section('page-title', 'Impor Produk Excel')
@section('content')
<div class="card"><div class="card-body">
<p><strong>Mode: buat produk baru saja.</strong> SKU wajib unik dan berupa teks (format Text untuk mempertahankan nol di depan). SKU yang sudah ada atau duplikat dalam file ditolak; produk lama tidak diperbarui.</p>
<p>Hanya .xlsx, maksimal 2 MB, 1000 baris data, satu sheet. Gunakan header persis sesuai template. Semua baris divalidasi sebelum disimpan; satu kesalahan membatalkan seluruh impor.</p>
<p>Kolom: name (wajib, maks. 200), sku (wajib, maks. 50), price (angka nonnegatif, titik desimal maks. 2 digit), stock (wajib 0), unit (wajib, maks. 20), category_id (ID kategori yang ada atau kosong), description (opsional, maks. 10000), is_active (1 atau 0).</p>
<p>Stok awal wajib 0 agar tidak melewati pencatatan stok gudang. Tambahkan stok melalui penerimaan barang/stok opname. Impor ini tidak membuat varian, kategori, gambar, atau mutasi stok. Kelola varian dan gambar secara terpisah.</p>
<a class="btn btn-success mb-3" href="{{ route('admin.products.import.template') }}">Unduh Template XLSX</a>
<a class="btn btn-secondary mb-3" href="{{ route('admin.categories.index') }}">Lihat Kategori / ID melalui Ekspor Excel</a>
@if($errors->any())
<div class="alert alert-danger" role="alert"><strong>Impor dibatalkan. Tidak ada produk disimpan.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<form method="POST" action="{{ route('admin.products.import.store') }}" enctype="multipart/form-data">
@csrf
<div class="form-group"><label for="file">File produk (.xlsx)</label><input class="form-control" id="file" name="file" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required></div>
<button class="btn btn-primary" type="submit">Impor Produk Baru</button>
<a class="btn btn-secondary" href="{{ route('admin.products.index') }}">Kembali</a>
</form></div></div>
@endsection
