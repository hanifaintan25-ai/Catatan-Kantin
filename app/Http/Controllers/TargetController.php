<?php

namespace App\Http\Controllers;

use App\Models\Target;
use App\Models\Transaction;
use App\Services\FinanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TargetController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        $today = today();
        $mode = $request->query('mode') === Target::DAILY ? Target::DAILY : Target::MONTHLY;
        $maxMonth = FinanceService::maxTargetMonth();
        $maxDate = FinanceService::maxTargetDate();
        $extra = [];

        if ($mode === Target::MONTHLY) {
            $period = $this->monthFromRequest($request) ?? $today->format('Y-m');
            $period = min(max($period, FinanceService::MIN_MONTH), $maxMonth); // bulan lalu boleh, terlalu jauh ke depan tidak
            $date = Carbon::parse($period.'-01');
            $label = $date->translatedFormat('F Y');
            $prevUrl = $period > FinanceService::MIN_MONTH ? route('target.index', ['mode' => $mode, 'bulan' => $date->copy()->subMonth()->format('Y-m')]) : null;
            $nextUrl = $period < $maxMonth ? route('target.index', ['mode' => $mode, 'bulan' => $date->copy()->addMonth()->format('Y-m')]) : null;
            $isCurrent = $period === $today->format('Y-m');

            // Pilihan bulan & tahun untuk lompat langsung ke periode yang sudah lewat.
            $oldest = collect([Transaction::min('date'), Target::query()->where('type', Target::MONTHLY)->min('period')])
                ->filter()->map(fn ($d) => (int) substr($d, 0, 4))->min();
            $minYear = max(min($today->year - 5, $oldest ?? $today->year), (int) substr(FinanceService::MIN_MONTH, 0, 4));
            $extra = [
                'years' => range($minYear, (int) substr($maxMonth, 0, 4)),
                'monthNames' => collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => Carbon::create(2000, $m, 1)->translatedFormat('F')])->all(),
                'selYear' => (int) $date->year,
                'selMonth' => (int) $date->month,
            ];
        } else {
            $period = FinanceService::validDate($request->query('tanggal')) ?? $today->toDateString();
            $period = min(max($period, FinanceService::MIN_DATE), $maxDate);
            $date = Carbon::parse($period);
            $label = $date->translatedFormat('l, j F Y');
            $prevUrl = $period > FinanceService::MIN_DATE ? route('target.index', ['mode' => $mode, 'tanggal' => $date->copy()->subDay()->toDateString()]) : null;
            $nextUrl = $period < $maxDate ? route('target.index', ['mode' => $mode, 'tanggal' => $date->copy()->addDay()->toDateString()]) : null;
            $isCurrent = $period === $today->toDateString();
        }

        // Pencapaian dihitung langsung dari transaksi periode tersebut (termasuk data historis).
        $info = $finance->targetProgress($mode, $period);
        $isPast = $mode === Target::MONTHLY ? $period < $today->format('Y-m') : $period < $today->toDateString();

        $hint = null;
        if ($mode === Target::MONTHLY && $isCurrent && $info['target'] && $info['remaining'] > 0) {
            $left = $today->daysInMonth - $today->day;
            if ($left > 0) {
                $hint = 'Sisa '.$left.' hari. Rata-rata '.rupiah((int) (ceil($info['remaining'] / $left / 1000) * 1000)).' per hari untuk mencapai target.';
            }
        }

        $history = Target::query()->where('type', $mode)->orderByDesc('period')->get()->map(function (Target $t) use ($finance, $mode, $today) {
            $p = $finance->targetProgress($mode, $t->period);
            $now = $mode === Target::MONTHLY ? $today->format('Y-m') : $today->toDateString();
            $state = $t->period > $now ? 'mendatang' : ($t->period === $now ? 'berjalan' : ($p['done'] ? 'tercapai' : 'belum'));

            return [
                'period' => $t->period,
                'label' => $mode === Target::MONTHLY
                    ? Carbon::parse($t->period.'-01')->translatedFormat('F Y')
                    : Carbon::parse($t->period)->translatedFormat('j M Y'),
                'info' => $p,
                'state' => $state,
            ];
        });

        // Petunjuk di form: capaian periode sebelumnya.
        if ($mode === Target::MONTHLY) {
            $pk = $date->copy()->subMonth()->format('Y-m');
            $prevInfo = $finance->targetProgress($mode, $pk);
            $formHint = 'Keuntungan '.$date->copy()->subMonth()->translatedFormat('F Y').': '.rupiah($prevInfo['achieved'])
                .($prevInfo['target'] ? '. Target saat itu: '.rupiah($prevInfo['target']).'.' : '.');
        } else {
            $pd = $date->copy()->subDay();
            $formHint = 'Keuntungan '.$pd->translatedFormat('j M').': '.rupiah($finance->targetProgress($mode, $pd->toDateString())['achieved']).'.';
        }

        return view('target.index', compact('mode', 'period', 'label', 'prevUrl', 'nextUrl', 'info', 'isPast', 'isCurrent', 'hint', 'history', 'formHint', 'maxMonth', 'maxDate') + $extra + ['minDate' => FinanceService::MIN_DATE]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['amount' => preg_replace('/\D/', '', (string) $request->input('amount'))]);

        $data = $request->validate([
            'type' => ['required', Rule::in([Target::MONTHLY, Target::DAILY])],
            // Periode lalu boleh (mengisi target historis); masa depan dibatasi.
            'period' => ['bail', 'required', 'string', function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                if ($request->input('type') === Target::MONTHLY) {
                    if (FinanceService::validMonth($value) === null) {
                        $fail('Bulan tidak valid.');
                    } elseif ($value < FinanceService::MIN_MONTH) {
                        $fail('Bulan terlalu lama. Pilih tahun 2000 atau sesudahnya.');
                    } elseif ($value > FinanceService::maxTargetMonth()) {
                        $fail('Target hanya bisa disiapkan sampai bulan depan.');
                    }
                } else {
                    if (FinanceService::validDate($value) === null) {
                        $fail('Tanggal tidak valid.');
                    } elseif ($value < FinanceService::MIN_DATE) {
                        $fail('Tanggal terlalu lama. Pilih tahun 2000 atau sesudahnya.');
                    } elseif ($value > FinanceService::maxTargetDate()) {
                        $fail('Target harian hanya bisa disiapkan sampai 31 hari ke depan.');
                    }
                }
            }],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ], [
            'amount.required' => 'Isi target lebih dari Rp0.',
            'amount.integer' => 'Target harus berupa angka.',
            'amount.min' => 'Isi target lebih dari Rp0.',
        ]);

        $monthly = $data['type'] === Target::MONTHLY;
        $period = $data['period'];

        // Target tiap periode berdiri sendiri; menyimpan ulang periode yang sama = mengedit.
        Target::updateOrCreate(['type' => $data['type'], 'period' => $period], ['amount' => $data['amount']]);

        $label = $monthly ? Carbon::parse($period.'-01')->translatedFormat('F Y') : Carbon::parse($period)->translatedFormat('j F Y');

        return redirect()
            ->route('target.index', ['mode' => $data['type'], $monthly ? 'bulan' : 'tanggal' => $period])
            ->with('status', 'Target '.$label.' disimpan')
            ->with('status_sub', rupiah((int) $data['amount']));
    }

    /** Bulan dari ?bulan=YYYY-MM atau dari pasangan pilihan ?thn=&bln=. */
    private function monthFromRequest(Request $request): ?string
    {
        if ($request->filled('thn') && $request->filled('bln')) {
            return FinanceService::validMonth(sprintf('%04d-%02d', (int) $request->query('thn'), (int) $request->query('bln')));
        }

        return FinanceService::validMonth($request->query('bulan'));
    }
}
