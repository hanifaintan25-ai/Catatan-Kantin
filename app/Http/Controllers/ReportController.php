<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\FinanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        return view('laporan.index', $finance->report($this->mode($request), $this->month($request))
            + ['months' => $finance->availableMonths()]);
    }

    public function pdf(Request $request, FinanceService $finance)
    {
        $data = $finance->report($this->mode($request), $this->month($request));
        $data['business'] = config('kantin.business_name');
        $data['printedAt'] = now()->translatedFormat('j F Y');
        $data['transactions'] = Transaction::query()
            ->inRange($data['cur']['from'], $data['cur']['to'])
            ->orderBy('date')->orderBy('id')->get();

        $name = 'laporan-keuangan-'.$data['cur']['from'].'_'.$data['cur']['to'].'.pdf';

        return Pdf::loadView('laporan.pdf', $data)->setPaper('a4')->download($name);
    }

    /** Bulan laporan (mode "bulan"): boleh bulan lalu, tidak boleh bulan depan. */
    private function month(Request $request): ?string
    {
        $m = FinanceService::validMonth($request->query('bulan'));

        return ($m !== null && $m >= FinanceService::MIN_MONTH && $m <= now()->format('Y-m')) ? $m : null;
    }

    private function mode(Request $request): string
    {
        return in_array($request->query('periode'), ['hari', 'minggu', 'bulan'], true) ? $request->query('periode') : 'bulan';
    }
}
