@extends('layouts.app')
@section('title', 'Transaksi')

@section('content')
<header class="page-head">
    <div>
        <h1>Transaksi</h1>
        <p class="sub">Kelola pemasukan dan pengeluaran usaha</p>
    </div>
    <button type="button" class="btn btn-primary" data-txn-create data-date="{{ $defaultDate }}">@include('partials.icon', ['name' => 'plus']) Tambah Transaksi</button>
</header>

{{-- A. Ringkasan kecil (mengikuti periode & filter yang aktif) --}}
<section class="grid-3" aria-label="Ringkasan transaksi">
    <article class="card mini in"><p class="lbl">Pemasukan</p><p class="val">{{ rupiah($summary['income']) }}</p></article>
    <article class="card mini out"><p class="lbl">Pengeluaran</p><p class="val">{{ rupiah($summary['expense']) }}</p></article>
    <article class="card mini profit"><p class="lbl">Keuntungan</p><p class="val">{{ rupiah($summary['profit']) }}</p></article>
</section>
<p class="scope">{{ $scopeText }}</p>

{{-- B & C. Search dan filter (Jenis, Kategori, Periode per bulan) --}}
<form method="GET" action="{{ route('transaksi.index') }}" class="card filters" aria-label="Cari dan filter transaksi">
    <label class="search">
        <span class="sr">Cari transaksi</span>
        @include('partials.icon', ['name' => 'search'])
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari transaksi..." autocomplete="off" data-search>
    </label>
    <div class="filter-row">
        <div class="field-inline">
            <span class="lbl" id="lbl-jenis">Jenis</span>
            <div class="seg" role="group" aria-labelledby="lbl-jenis">
                <button type="submit" name="type" value="all" aria-pressed="{{ $filters['type'] === 'all' ? 'true' : 'false' }}">Semua</button>
                <button type="submit" name="type" value="pemasukan" aria-pressed="{{ $filters['type'] === 'pemasukan' ? 'true' : 'false' }}">Pemasukan</button>
                <button type="submit" name="type" value="pengeluaran" aria-pressed="{{ $filters['type'] === 'pengeluaran' ? 'true' : 'false' }}">Pengeluaran</button>
            </div>
        </div>
        <label class="field-inline">
            <span class="lbl">Kategori</span>
            <select name="category" data-autosubmit @disabled($filters['type'] === 'pemasukan')>
                <option value="all">Semua kategori</option>
                @foreach (array_keys(\App\Models\Transaction::CATEGORIES) as $c)
                    <option value="{{ $c }}" @selected($filters['category'] === $c)>{{ $c }}</option>
                @endforeach
            </select>
        </label>
        <label class="field-inline">
            <span class="lbl">Periode</span>
            <select name="period" data-autosubmit>
                <option value="all" @selected($filters['period'] === 'all')>Semua periode</option>
                @foreach ($months as $m)
                    <option value="{{ $m['key'] }}" @selected($filters['period'] === $m['key'])>{{ $m['label'] }}</option>
                @endforeach
            </select>
        </label>
    </div>
</form>

{{-- D. Riwayat transaksi --}}
<section class="card" aria-label="Riwayat transaksi">
    @if (! $hasAny)
        <div class="empty">
            <h3>Belum ada transaksi</h3>
            <p>Catat penjualan atau belanja pertama untuk mulai melihat keuangan usaha.</p>
            <button type="button" class="btn btn-primary" data-txn-create data-date="{{ $defaultDate }}">@include('partials.icon', ['name' => 'plus']) Tambah Transaksi</button>
        </div>
    @elseif ($transactions->isEmpty())
        <div class="empty">
            <h3>Tidak ada transaksi yang cocok</h3>
            <p>Coba kata kunci lain atau ubah filter.</p>
            <a class="btn" href="{{ route('transaksi.index', ['period' => $filters['period']]) }}">Reset filter</a>
        </div>
    @else
        <div class="card-head"><h2>Riwayat transaksi</h2><span class="muted small">{{ $transactions->total() }} transaksi</span></div>
        @include('transaksi._rows', ['items' => $transactions, 'showCat' => true, 'showActions' => true])
        <div class="pager">
            <span>Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} dari {{ $transactions->total() }}</span>
            <div class="pg">
                @if ($transactions->onFirstPage())<span class="btn btn-sm disabled">Sebelumnya</span>@else<a class="btn btn-sm" href="{{ $transactions->previousPageUrl() }}">Sebelumnya</a>@endif
                <span>{{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</span>
                @if ($transactions->hasMorePages())<a class="btn btn-sm" href="{{ $transactions->nextPageUrl() }}">Berikutnya</a>@else<span class="btn btn-sm disabled">Berikutnya</span>@endif
            </div>
        </div>
    @endif
</section>

@include('transaksi._form')
@endsection

@push('scripts')
@if ($errors->any() && old('_mode'))
<script>openTransactionForm({ mode: @json(old('_mode')), id: @json(old('_id')), keep: true });</script>
@endif
@endpush
