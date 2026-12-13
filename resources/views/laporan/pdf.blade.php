<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Keuangan</title>
<style>
    @@page { margin: 26px 30px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1a1a1a; }
    h1 { font-size: 20px; margin: 2px 0 2px; }
    h2 { font-size: 13px; margin: 20px 0 6px; }
    .biz { font-weight: bold; color: #5a4400; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 5px 7px; border-bottom: 1px solid #e3e3e3; text-align: left; }
    th { background: #f4f4ef; }
    .r { text-align: right; white-space: nowrap; }
    .foot { margin-top: 18px; color: #666; font-size: 10px; }
</style>
</head>
<body>
    <div class="biz">{{ $business }}</div>
    <h1>Laporan Keuangan</h1>
    <div>Periode: {{ $cur['text'] }}</div>

    <h2>Ringkasan</h2>
    <table>
        <tr><td>Total pemasukan</td><td class="r">{{ rupiah($curTotals['income']) }}</td></tr>
        <tr><td>Total pengeluaran</td><td class="r">{{ rupiah($curTotals['expense']) }}</td></tr>
        <tr><td><strong>Total keuntungan</strong></td><td class="r"><strong>{{ rupiah($curTotals['profit']) }}</strong></td></tr>
    </table>

    <h2>Perbandingan dengan periode sebelumnya ({{ $prev['text'] }})</h2>
    <table>
        <thead><tr><th></th><th class="r">{{ $cur['label'] }}</th><th class="r">{{ $prev['label'] }}</th><th class="r">Perubahan</th></tr></thead>
        <tbody>
        @foreach ([['Pemasukan', 'income'], ['Pengeluaran', 'expense'], ['Keuntungan', 'profit']] as [$name, $key])
            @php $c = change_percent($curTotals[$key], $prevTotals[$key]); @endphp
            <tr>
                <td>{{ $name }}</td>
                <td class="r">{{ rupiah($curTotals[$key]) }}</td>
                <td class="r">{{ rupiah($prevTotals[$key]) }}</td>
                <td class="r">{{ $c === null ? '—' : ($c > 0 ? '↑ ' : '↓ ').percent_text($c) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h2>Pengeluaran berdasarkan kategori</h2>
    <table>
        @foreach ($categories as $name => $amount)
            <tr><td>{{ $name }}</td><td class="r">{{ rupiah($amount) }}</td></tr>
        @endforeach
        <tr><td><strong>Total</strong></td><td class="r"><strong>{{ rupiah($totalExpense) }}</strong></td></tr>
    </table>

    <h2>Detail transaksi</h2>
    <table>
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Jenis</th><th>Kategori</th><th class="r">Jumlah</th></tr></thead>
        <tbody>
        @forelse ($transactions as $t)
            <tr>
                <td>{{ $t->tanggal->translatedFormat('j M') }}</td>
                <td>{{ $t->description }}</td>
                <td>{{ $t->isIncome() ? 'Pemasukan' : 'Pengeluaran' }}</td>
                <td>{{ $t->category ?? '—' }}</td>
                <td class="r">{{ rupiah($t->amount) }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Tidak ada transaksi pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    <p class="foot">Dibuat pada {{ $printedAt }}</p>
</body>
</html>
