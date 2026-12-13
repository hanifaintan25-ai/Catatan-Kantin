<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use App\Services\FinanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        $period = $request->query('period', now()->format('Y-m'));
        if ($period !== 'all' && FinanceService::validMonth($period) === null) {
            $period = now()->format('Y-m');
        }
        $type = in_array($request->query('type'), [Transaction::IN, Transaction::OUT], true) ? $request->query('type') : 'all';
        $category = array_key_exists((string) $request->query('category'), Transaction::CATEGORIES) ? $request->query('category') : 'all';
        if ($type === Transaction::IN) {
            $category = 'all'; // pemasukan tidak punya kategori
        }
        $q = trim((string) $request->query('q', ''));
        $filters = compact('period', 'type', 'category', 'q');

        $base = Transaction::query()->filter($filters);

        $sum = (clone $base)->toBase()->selectRaw("
            COALESCE(SUM(CASE WHEN type = 'pemasukan' THEN amount END), 0) AS income,
            COALESCE(SUM(CASE WHEN type = 'pengeluaran' THEN amount END), 0) AS expense")->first();
        $summary = ['income' => (int) $sum->income, 'expense' => (int) $sum->expense];
        $summary['profit'] = $summary['income'] - $summary['expense'];

        $transactions = $base->orderByDesc('date')->orderByDesc('id')->paginate(10)->withQueryString();

        $periodText = $period === 'all' ? 'Semua periode' : Carbon::parse($period.'-01')->translatedFormat('F Y');
        $isFiltered = $q !== '' || $type !== 'all' || $category !== 'all';

        // Saat melihat bulan yang sudah lewat, form "Tambah" otomatis membuka tanggal di bulan itu.
        $defaultDate = ($period !== 'all' && $period < now()->format('Y-m'))
            ? Carbon::parse($period.'-01')->endOfMonth()->toDateString()
            : today()->toDateString();

        return view('transaksi.index', [
            'defaultDate' => $defaultDate,
            'transactions' => $transactions,
            'summary' => $summary,
            'filters' => $filters,
            'months' => $finance->availableMonths(),
            'scopeText' => $periodText.($isFiltered ? ', sesuai pencarian dan filter' : ''),
            'hasAny' => Transaction::query()->exists(),
        ]);
    }

    public function store(TransactionRequest $request, FinanceService $finance): RedirectResponse
    {
        $transaction = Transaction::create($this->payload($request));

        return $this->saved($transaction, $finance, 'disimpan');
    }

    public function update(TransactionRequest $request, Transaction $transaction, FinanceService $finance): RedirectResponse
    {
        $transaction->update($this->payload($request));

        return $this->saved($transaction, $finance, 'diperbarui');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return back()->with('status', 'Transaksi dihapus')
            ->with('status_sub', 'Total dan laporan sudah dihitung ulang.');
    }

    private function payload(TransactionRequest $request): array
    {
        $data = $request->validated();
        if ($data['type'] !== Transaction::OUT) {
            $data['category'] = null;
        }

        return $data;
    }

    private function saved(Transaction $t, FinanceService $finance, string $verb): RedirectResponse
    {
        $ym = $t->tanggal->format('Y-m');
        $profit = $finance->monthTotals($ym)['profit'];
        $label = ($t->isIncome() ? 'Pemasukan ' : 'Pengeluaran ').rupiah($t->amount).' '.$verb;

        // Buka bulan transaksi tadi supaya langsung terlihat di riwayat.
        return redirect()->route('transaksi.index', ['period' => $ym])
            ->with('status', $label)
            ->with('status_sub', 'Keuntungan '.$t->tanggal->translatedFormat('F Y').' kini '.rupiah($profit));
    }
}
