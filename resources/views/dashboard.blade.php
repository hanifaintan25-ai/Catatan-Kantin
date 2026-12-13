@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<header class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="sub">Ringkasan keuangan usaha, {{ $monthLabel }}</p>
    </div>
    <form method="GET" action="{{ route('dashboard') }}">
        <label class="period">
            @include('partials.icon', ['name' => 'cal'])
            <span class="sr">Periode</span>
            <select name="month" data-autosubmit>
                @foreach ($months as $m)
                    <option value="{{ $m['key'] }}" @selected($m['key'] === $month)>{{ $m['label'] }}</option>
                @endforeach
            </select>
        </label>
    </form>
</header>

{{-- A. Tiga kartu keuangan utama --}}
<section class="grid-3" aria-label="Ringkasan bulan ini">
    <article class="card stat">
        <p class="stat-label">Total Pemasukan</p>
        <p class="stat-val">{{ rupiah($cur['income']) }}</p>
        <p class="stat-chg">@include('partials.change', ['cur' => $cur['income'], 'prev' => $prev['income'], 'goodUp' => true, 'suffix' => 'bulan lalu'])</p>
    </article>
    <article class="card stat">
        <p class="stat-label">Total Pengeluaran</p>
        <p class="stat-val">{{ rupiah($cur['expense']) }}</p>
        <p class="stat-chg">@include('partials.change', ['cur' => $cur['expense'], 'prev' => $prev['expense'], 'goodUp' => false, 'suffix' => 'bulan lalu'])</p>
    </article>
    <article class="card stat hero">
        <p class="stat-label">Total Keuntungan</p>
        <p class="stat-val">{{ rupiah($cur['profit']) }}</p>
        <p class="stat-chg">@include('partials.change', ['cur' => $cur['profit'], 'prev' => $prev['profit'], 'goodUp' => true, 'suffix' => 'bulan lalu'])</p>
    </article>
</section>

{{-- B. Grafik: HANYA ada di Dashboard --}}
<section class="grid-2 section-gap" aria-label="Grafik keuangan">
    <article class="card">
        <div class="card-head">
            <div><h2>Pemasukan vs Pengeluaran</h2><p class="muted small">{{ $series[0]['full'] }} – {{ $series[5]['full'] }}</p></div>
            <div class="legend"><span><i class="sw in"></i>Pemasukan</span><span><i class="sw out"></i>Pengeluaran</span></div>
        </div>
        <div class="chart"><canvas id="chart-bar" role="img" aria-label="Grafik batang pemasukan dan pengeluaran per bulan"></canvas></div>
    </article>
    <article class="card">
        <div class="card-head">
            <div><h2>Perkembangan Keuntungan</h2><p class="muted small">{{ $series[0]['full'] }} – {{ $series[5]['full'] }}</p></div>
        </div>
        <div class="chart"><canvas id="chart-line" role="img" aria-label="Grafik garis perkembangan keuntungan per bulan"></canvas></div>
    </article>
</section>

<section class="grid-lower section-gap">
    {{-- C. Target keuntungan --}}
    <article class="card">
        <div class="card-head">
            <h2>Target keuntungan</h2>
            <a class="btn btn-sm {{ $target['target'] ? '' : 'btn-primary' }}" href="{{ route('target.index', ['mode' => 'bulanan', 'bulan' => $month]) }}">Atur Target</a>
        </div>
        @if ($target['target'])
            <div class="pct-row"><span class="pct-big">{{ $target['pct'] }}%</span><span class="muted">dari target {{ $monthLabel }}</span></div>
            <div class="progress {{ $target['done'] ? 'done' : '' }}" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, $target['pct']) }}" aria-label="Pencapaian target"><span style="width: {{ min(100, $target['pct']) }}%"></span></div>
            <dl class="kv">
                <div><dt>Target</dt><dd>{{ rupiah($target['target']) }}</dd></div>
                <div><dt>Tercapai</dt><dd>{{ rupiah($target['achieved']) }}</dd></div>
                <div><dt>Sisa target</dt><dd>{{ rupiah($target['remaining']) }}</dd></div>
            </dl>
        @else
            <div class="empty"><h3>Belum ada target</h3><p>Tentukan target keuntungan untuk {{ $monthLabel }} agar pencapaiannya terlihat di sini.</p></div>
        @endif
    </article>

    {{-- D. Transaksi terbaru --}}
    <article class="card">
        <div class="card-head">
            <h2>Transaksi terbaru</h2>
            <a class="btn btn-sm" href="{{ route('transaksi.index', ['period' => $month]) }}">Lihat Semua</a>
        </div>
        @if ($recent->isNotEmpty())
            @include('transaksi._rows', ['items' => $recent, 'showCat' => false, 'showActions' => false])
        @else
            <div class="empty"><h3>Belum ada transaksi</h3><p>Transaksi yang dicatat pada {{ $monthLabel }} akan muncul di sini.</p></div>
        @endif
    </article>
</section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
    var data = @json($series);
    var sel = @json($selectedIndex);
    var css = getComputedStyle(document.documentElement);
    var v = function (n) { return css.getPropertyValue(n).trim(); };
    var rp = function (n) { return (n < 0 ? '−' : '') + 'Rp' + Math.abs(Math.round(n)).toLocaleString('id-ID'); };
    var compact = function (n) {
        var a = Math.abs(n), g = n < 0 ? '−' : '';
        if (a >= 1e6) return g + (Math.round(a / 1e5) / 10).toString().replace('.', ',') + ' jt';
        if (a >= 1e3) return g + Math.round(a / 1e3) + ' rb';
        return String(n);
    };
    Chart.defaults.font.family = "'Figtree', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = v('--muted');
    var labels = data.map(function (d) { return d.label; });
    var yAxis = { ticks: { callback: compact }, grid: { color: v('--border') }, border: { display: false } };
    var xAxis = { grid: { display: false }, border: { color: v('--border-strong') } };

    new Chart(document.getElementById('chart-bar'), {
        type: 'bar',
        data: { labels: labels, datasets: [
            { label: 'Pemasukan', data: data.map(function (d) { return d.income; }), backgroundColor: v('--in-bar'), borderRadius: 4, maxBarThickness: 24 },
            { label: 'Pengeluaran', data: data.map(function (d) { return d.expense; }), backgroundColor: v('--out-bar'), borderRadius: 4, maxBarThickness: 24 }
        ] },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: {
                callbacks: { title: function (i) { return data[i[0].dataIndex].full; }, label: function (c) { return c.dataset.label + ': ' + rp(c.parsed.y); } }
            } },
            scales: { x: xAxis, y: Object.assign({ beginAtZero: true }, yAxis) }
        }
    });

    var gold = v('--gold-strong');
    var valueLabels = { id: 'valueLabels', afterDatasetsDraw: function (chart) {
        var ctx = chart.ctx; ctx.save(); ctx.fillStyle = v('--text'); ctx.font = "600 12px 'Figtree', sans-serif"; ctx.textAlign = 'center';
        chart.getDatasetMeta(0).data.forEach(function (pt, i) { ctx.fillText(compact(data[i].profit), pt.x, pt.y - 12); });
        ctx.restore();
    } };
    new Chart(document.getElementById('chart-line'), {
        type: 'line',
        data: { labels: labels, datasets: [{
            label: 'Keuntungan', data: data.map(function (d) { return d.profit; }),
            borderColor: gold, backgroundColor: gold + '1f', fill: true, tension: 0, borderWidth: 2.6,
            pointBackgroundColor: data.map(function (_, i) { return i === sel ? gold : v('--surface'); }),
            pointBorderColor: gold, pointBorderWidth: 2.4,
            pointRadius: data.map(function (_, i) { return i === sel ? 6 : 4; })
        }] },
        options: {
            responsive: true, maintainAspectRatio: false, layout: { padding: { top: 22 } },
            plugins: { legend: { display: false }, tooltip: {
                callbacks: { title: function (i) { return data[i[0].dataIndex].full; }, label: function (c) { return 'Keuntungan: ' + rp(c.parsed.y); } }
            } },
            scales: { x: xAxis, y: yAxis }
        },
        plugins: [valueLabels]
    });
})();
</script>
@endpush
