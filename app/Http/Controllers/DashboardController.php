<?php

namespace App\Http\Controllers;

use App\Models\Target;
use App\Models\Transaction;
use App\Services\FinanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        $months = $finance->availableMonths();
        $month = $request->query('month');
        // Hanya bulan yang ada di daftar (data historis termasuk) yang diterima.
        if (! in_array($month, array_column($months, 'key'), true)) {
            $month = now()->format('Y-m');
        }
        $prevMonth = Carbon::parse($month.'-01')->subMonth()->format('Y-m');
        [$from, $to] = $finance->monthRange($month);

        // Grafik 6 bulan yang berakhir di bulan terpilih, jadi bulan-bulan lalu ikut terbaca.
        $series = $finance->monthlySeries($month, 6);
        $selected = collect($series)->search(fn ($s) => $s['key'] === $month);

        return view('dashboard', [
            'month' => $month,
            'monthLabel' => Carbon::parse($month.'-01')->translatedFormat('F Y'),
            'months' => $months,
            'cur' => $finance->totals($from, $to),
            'prev' => $finance->monthTotals($prevMonth),
            'series' => $series,
            'selectedIndex' => $selected === false ? null : $selected,
            'target' => $finance->targetProgress(Target::MONTHLY, $month),
            'recent' => Transaction::query()->inRange($from, $to)
                ->orderByDesc('date')->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
