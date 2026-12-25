@extends('layouts.admin')
@section('title','Laporan Gabungan')
@section('page-title','Laporan Gabungan Online / POS')
@section('content')
@include('admin.partials.date-range')
<form method="get">
 <input type="hidden" name="date_from" value="{{ request('date_from') }}">
 <input type="hidden" name="date_to" value="{{ request('date_to') }}">
 <select name="channel"><option value="">Semua channel</option><option value="online" @selected(request('channel')==='online')>ONLINE</option><option value="pos" @selected(request('channel')==='pos')>POS</option></select>
 <button class="btn btn-primary">Filter channel</button>
 <a class="btn btn-success" href="{{ route('admin.orders.report.export',request()->query()) }}">Ekspor Excel (.xlsx)</a>
</form>
<div class="card card-body">
 <p>{{ $summary->transactions }} transaksi | Total diakui: Rp {{ number_format($summary->revenue,0,',','.') }}</p>
 <p>Satu baris per transaksi, kunci unik channel + ID. ONLINE: tanggal dibuat; POS: sold_at. Total diakui hanya ONLINE lunas bukan batal/refund dan POS completed. Total online termasuk ongkir/biaya admin; ini bukan laba atau laporan arus kas tanggal bayar. Semua status tetap terlihat, transaksi tidak sah bernilai diakui 0. Log stok/item tidak dijumlah ulang.</p>
 <div class="table-responsive"><table class="dt-table"><thead><tr><th>Channel / ID</th><th>Referensi</th><th>Tanggal</th><th>Status</th><th>Pembayaran</th><th>Total</th><th>Diakui</th></tr></thead><tbody>
 @foreach($rows as $row)<tr><td>{{ $row->channel }} / {{ $row->id }}</td><td><a href="{{ $row->channel==='ONLINE' ? route('admin.orders.show',$row->id) : route('admin.pos.sales.show',$row->id) }}">{{ $row->reference }}</a></td><td>{{ $row->transaction_at }}</td><td>{{ $row->status }}</td><td>{{ $row->payment_status }}</td><td>{{ $row->total }}</td><td>{{ $row->recognized_total }}</td></tr>@endforeach
 </tbody></table></div>{{ $rows->links() }}
</div>
@endsection
