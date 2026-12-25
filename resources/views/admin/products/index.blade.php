@extends('layouts.admin')

@section('title', 'Produk')
@section('page-title', 'Produk')

@section('content')
<div class="mb-3"><a class="btn btn-success" href="{{ route('admin.products.export', request()->query()) }}">Ekspor Excel (.xlsx)</a></div>
@if(auth()->user()->role === 'admin')
<div class="mb-3"><a class="btn btn-primary" href="{{ route('admin.products.import') }}">Impor Excel (.xlsx)</a></div>
@endif
<div class="card">
    <div class="card-header">
        <h5>Daftar Produk</h5>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Tambah Produk
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="datatable" class="dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>SKU</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$('#datatable').DataTable({
    processing: true,
    serverSide: true,
    ajax: '{{ route("admin.products.datatable") }}',
    columns: [
        { data: 'DT_RowIndex', orderable: false, searchable: false },
        { data: 'name' },
        { data: 'sku' },
        { data: 'category' },
        { data: 'price_fmt' },
        { data: 'stock_badge' },
        { data: 'status_badge' },
        { data: 'actions', orderable: false, searchable: false }
    ],
    language: dtLang
});
</script>
@endpush
