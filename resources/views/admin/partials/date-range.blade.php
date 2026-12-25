<form method="get" class="card card-body" style="display:flex;gap:10px;flex-wrap:wrap;">
 @foreach(request()->except(['date_from','date_to','page']) as $key=>$value)
  @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
 @endforeach
 <label>Dari <input type="date" name="date_from" value="{{ request('date_from') }}"></label>
 <label>Sampai <input type="date" name="date_to" value="{{ request('date_to') }}"></label>
 <button class="btn btn-primary">Filter tanggal</button>
 <a href="{{ url()->current() }}" class="btn btn-secondary">Reset</a>
 <small>Zona waktu aplikasi. {{ request()->routeIs('admin.orders.report') ? 'ONLINE: tanggal dibuat; POS: tanggal penjualan.' : 'Tanggal dibuat. Ringkasan operasional/antrean tetap global.' }}</small>
 @foreach($errors->all() as $error)<p class="text-danger">{{ $error }}</p>@endforeach
</form>
