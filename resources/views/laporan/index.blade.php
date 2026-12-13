@extends('layouts.app')
@section('title', 'Laporan Keuangan')

@section('content')
@php
    $compare = [
        ['Pemasukan', $curTotals['income'], $prevTotals['income'], true],
        ['Pengeluaran', $curTotals['expense'], $prevTotals['expense'], false],
        ['Keuntungan', $curTotals['profit'], $prevTotals['profit'], true],
    ];
    $anyNull = collect($compare)->contains(fn ($r) => change_percent($r[1], $r[2]) === null);
    $modes = ['hari' => 'Hari Ini', 'minggu' => 'Minggu Ini', 'bulan' => 'Bulan Ini'];
@endphp
<header class="page-head">
    <div>
        <h1>Laporan Keuangan</h1>
        <p class="sub">Ringkasan dan analisis keuangan usaha</p>
    </div>
    <a class="btn btn-primary" href="{{ route('laporan.pdf', ['periode' => $mode, 'bulan' => $mode === 'bulan' ? $month : null]) }}">@include('partials.icon', ['name' => 'dl']) Export PDF</a>
</header>

{{-- A. Filter periode --}}
<section class="card" style="padding:16px 18px">
    <div class="seg" role="group" aria-label="Periode laporan">
        @foreach ($modes as $key => $label)
            <a href="{{ route('laporan.index', ['periode' => $key]) }}" @if ($mode === $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </div>
    @if ($mode === 'bulan')
        {{-- Bulan-bulan lalu (data historis) bisa dilihat di sini --}}
        <form method="GET" action="{{ route('laporan.index') }}" style="margin-top:12px">
            <input type="hidden" name="periode" value="bulan">
            <label class="field-inline" style="max-width:260px">
                <span class="lbl">Pilih bulan</span>
                <select name="bulan" data-autosubmit>
                    @foreach ($months as $m)
                        <option value="{{ $m['key'] }}" @selected($m['key'] === $month)>{{ $m['label'] }}</option>
                    @endforeach
                </select>
            </label>
        </form>
    @endif
    <p class="range-text">Periode: <strong>{{ $cur['text'] }}</strong>. Dibandingkan dengan {{ $prev['text'] }}.</p>
</section>

{{-- B. Ringkasan keuangan --}}
<section class="card statement section-gap" aria-label="Ringkasan keuangan">
    <div class="st-cell in"><p class="st-label">Total Pemasukan</p><p class="st-val">{{ rupiah($curTotals['income']) }}</p></div>
    <span class="st-op" aria-hidden="true">−</span>
    <div class="st-cell out"><p class="st-label">Total Pengeluaran</p><p class="st-val">{{ rupiah($curTotals['expense']) }}</p></div>
    <span class="st-op" aria-hidden="true">=</span>
    <div class="st-cell profit"><p class="st-label">Total Keuntungan</p><p class="st-val">{{ rupiah($curTotals['profit']) }}</p></div>
</section>

{{-- C. Perbandingan periode --}}
<section class="card section-gap">
    <div class="card-head"><h2>Perbandingan periode</h2></div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th><span class="sr">Komponen</span></th><th class="num">{{ $cur['label'] }}</th><th class="num">{{ $prev['label'] }}</th><th class="num">Perubahan</th></tr></thead>
            <tbody>
            @foreach ($compare as [$name, $c, $p, $goodUp])
                <tr>
                    <td>{{ $name }}</td>
                    <td class="num" title="{{ rupiah($c) }}">{{ rupiah_short($c) }}</td>
                    <td class="num" title="{{ rupiah($p) }}">{{ rupiah_short($p) }}</td>
                    <td class="num">@include('partials.change-cell', ['cur' => $c, 'prev' => $p, 'goodUp' => $goodUp])</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if ($anyNull)<p class="note-line">Tanda — berarti periode pembanding belum punya data, jadi persentase tidak dihitung.</p>@endif
</section>

{{-- D. Analisis keuangan (kartu, bukan grafik) --}}
<section class="card section-gap">
    <div class="card-head"><h2>Analisis keuangan</h2></div>
    @if (! $hasData)
        <div class="empty"><h3>Belum ada transaksi</h3><p>Tidak ada transaksi pada periode ini, jadi belum ada yang bisa dianalisis.</p></div>
    @else
        @php $a = $analysis; @endphp
        <div class="grid-4">
            <div class="ana">
                <span class="ana-ic">@include('partials.icon', ['name' => 'star'])</span>
                <span class="ana-label">Keuntungan Tertinggi</span>
                @if ($a['bestProfit'])
                    <span class="ana-value">{{ rupiah($a['bestProfit']['amount']) }}</span>
                    <span class="ana-meta">{{ $a['bestProfit']['date']->translatedFormat('j F') }}, dalam satu hari</span>
                @else
                    <span class="ana-value">—</span><span class="ana-meta">Belum ada hari yang untung</span>
                @endif
            </div>
            <div class="ana">
                <span class="ana-ic">@include('partials.icon', ['name' => 'bag'])</span>
                <span class="ana-label">Pengeluaran Tertinggi</span>
                @if ($a['maxExpense'])
                    <span class="ana-value">{{ rupiah($a['maxExpense']['amount']) }}</span>
                    <span class="ana-meta">{{ $a['maxExpense']['date']->translatedFormat('j F') }}, {{ $a['maxExpense']['description'] }}</span>
                @else
                    <span class="ana-value">—</span><span class="ana-meta">Belum ada pengeluaran</span>
                @endif
            </div>
            <div class="ana">
                <span class="ana-ic">@include('partials.icon', ['name' => 'pie'])</span>
                <span class="ana-label">Kategori Pengeluaran Terbesar</span>
                @if ($a['topCategory'])
                    <span class="ana-value">{{ $a['topCategory']['name'] }}</span>
                    <span class="ana-meta">{{ rupiah($a['topCategory']['amount']) }} ({{ $a['topCategory']['share'] }}% dari pengeluaran)</span>
                @else
                    <span class="ana-value">—</span><span class="ana-meta">Belum ada pengeluaran</span>
                @endif
            </div>
            <div class="ana">
                <span class="ana-ic">@include('partials.icon', ['name' => 'sun'])</span>
                <span class="ana-label">Hari dengan Pemasukan Tertinggi</span>
                @if ($a['bestIncome'])
                    <span class="ana-value">{{ $a['bestIncome']['date']->translatedFormat('j F') }}</span>
                    <span class="ana-meta">{{ rupiah($a['bestIncome']['amount']) }}</span>
                @else
                    <span class="ana-value">—</span><span class="ana-meta">Belum ada pemasukan</span>
                @endif
            </div>
        </div>
    @endif
</section>

{{-- E. Pengeluaran berdasarkan kategori --}}
<section class="card section-gap">
    <div class="card-head"><h2>Pengeluaran berdasarkan kategori</h2></div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th>Kategori</th><th class="num">Jumlah</th><th class="num">Porsi</th></tr></thead>
            <tbody>
            @foreach ($categories as $name => $amount)
                <tr>
                    <td>{{ $name }}</td>
                    <td class="num">{{ rupiah($amount) }}</td>
                    <td class="num muted">{{ $totalExpense > 0 ? round($amount / $totalExpense * 100).'%' : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><td>Total</td><td class="num">{{ rupiah($totalExpense) }}</td><td class="num"></td></tr></tfoot>
        </table>
    </div>
</section>
@endsection
