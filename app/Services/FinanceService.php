<?php

namespace App\Services;

use App\Models\Target;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Semua perhitungan keuangan ada di sini supaya Dashboard, Laporan, dan Target
 * memakai angka yang sama (satu sumber: tabel transactions).
 */
class FinanceService
{
    /** Batas bawah tanggal/bulan yang diterima (mencegah salah ketik tahun, mis. 0026). */
    public const MIN_DATE = '2000-01-01';

    public const MIN_MONTH = '2000-01';

    /** Target boleh disiapkan paling jauh sampai bulan depan. */
    public static function maxTargetMonth(): string
    {
        return now()->startOfMonth()->addMonth()->format('Y-m');
    }

    /** Target harian boleh disiapkan paling jauh 31 hari ke depan. */
    public static function maxTargetDate(): string
    {
        return today()->addDays(31)->toDateString();
    }

    /** @return array{income:int,expense:int,profit:int} */
    public function totals(string $from, string $to): array
    {
        $rows = Transaction::query()
            ->inRange($from, $to)
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $in = (int) ($rows[Transaction::IN] ?? 0);
        $out = (int) ($rows[Transaction::OUT] ?? 0);

        return ['income' => $in, 'expense' => $out, 'profit' => $in - $out];
    }

    /** @return array{0:string,1:string} awal & akhir bulan dari "YYYY-MM" */
    public function monthRange(string $ym): array
    {
        return [$ym.'-01', Carbon::parse($ym.'-01')->endOfMonth()->toDateString()];
    }

    public function monthTotals(string $ym): array
    {
        return $this->totals(...$this->monthRange($ym));
    }

    /** Data grafik Dashboard: n bulan yang berakhir di $endMonth (default: bulan berjalan). */
    public function monthlySeries(?string $endMonth = null, int $n = 6): array
    {
        $end = $endMonth !== null ? Carbon::parse($endMonth.'-01')->startOfMonth() : now()->startOfMonth();
        $series = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $m = $end->copy()->subMonths($i);
            $t = $this->monthTotals($m->format('Y-m'));
            $series[] = [
                'key' => $m->format('Y-m'),
                'label' => $m->translatedFormat('M'),
                'full' => $m->translatedFormat('F Y'),
                'income' => $t['income'],
                'expense' => $t['expense'],
                'profit' => $t['profit'],
            ];
        }

        return $series;
    }

    /** Bulan yang bisa dipilih di filter: dari transaksi tertua sampai bulan berjalan (terbaru dulu). */
    public function availableMonths(): array
    {
        $now = now()->startOfMonth();
        $min = Transaction::min('date');
        $max = Transaction::max('date');
        $start = $min ? Carbon::parse($min)->startOfMonth() : $now->copy();
        $end = $max ? Carbon::parse($max)->startOfMonth() : $now->copy();
        if ($end->lt($now)) {
            $end = $now->copy();
        }

        $out = [];
        for ($m = $end->copy(); $m->gte($start); $m->subMonth()) {
            $out[] = ['key' => $m->format('Y-m'), 'label' => $m->translatedFormat('F Y')];
        }

        return $out;
    }

    /** Total pengeluaran per kategori (semua kategori selalu ada, walau 0). */
    public function categoryTotals(string $from, string $to): array
    {
        $rows = Transaction::query()
            ->inRange($from, $to)
            ->where('type', Transaction::OUT)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $out = [];
        foreach (array_keys(Transaction::CATEGORIES) as $name) {
            $out[$name] = (int) ($rows[$name] ?? 0);
        }

        return $out;
    }

    /** Kartu analisis di halaman Laporan Keuangan. */
    public function analysis(string $from, string $to): array
    {
        $days = DB::table('transactions')
            ->whereBetween('date', [$from, $to])
            ->selectRaw("date,
                SUM(CASE WHEN type = 'pemasukan' THEN amount ELSE 0 END) AS inc,
                SUM(CASE WHEN type = 'pengeluaran' THEN amount ELSE 0 END) AS exp")
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $bestProfit = null;
        $bestIncome = null;
        foreach ($days as $d) {
            $profit = (int) $d->inc - (int) $d->exp;
            if ($bestProfit === null || $profit > $bestProfit['amount']) {
                $bestProfit = ['date' => Carbon::parse($d->date), 'amount' => $profit];
            }
            if ((int) $d->inc > 0 && ($bestIncome === null || (int) $d->inc > $bestIncome['amount'])) {
                $bestIncome = ['date' => Carbon::parse($d->date), 'amount' => (int) $d->inc];
            }
        }
        if ($bestProfit !== null && $bestProfit['amount'] <= 0) {
            $bestProfit = null; // belum ada hari yang untung
        }

        $maxExpense = Transaction::query()
            ->inRange($from, $to)
            ->where('type', Transaction::OUT)
            ->orderByDesc('amount')
            ->orderBy('date')
            ->first();

        $cats = $this->categoryTotals($from, $to);
        $totalExpense = array_sum($cats);
        $topCategory = null;
        foreach ($cats as $name => $amount) {
            if ($amount > 0 && ($topCategory === null || $amount > $topCategory['amount'])) {
                $topCategory = [
                    'name' => $name,
                    'amount' => $amount,
                    'share' => (int) round($amount / $totalExpense * 100),
                ];
            }
        }

        return [
            'bestProfit' => $bestProfit,
            'bestIncome' => $bestIncome,
            'maxExpense' => $maxExpense ? [
                'date' => $maxExpense->tanggal,
                'description' => $maxExpense->description,
                'amount' => $maxExpense->amount,
            ] : null,
            'topCategory' => $topCategory,
        ];
    }

    /**
     * Progres target. 'target' bernilai null jika target periode itu belum dibuat.
     *
     * @param  string  $type    bulanan | harian
     * @param  string  $period  YYYY-MM atau YYYY-MM-DD
     */
    public function targetProgress(string $type, string $period): array
    {
        $target = Target::query()->where('type', $type)->where('period', $period)->value('amount');
        [$from, $to] = $type === Target::MONTHLY ? $this->monthRange($period) : [$period, $period];
        $achieved = $this->totals($from, $to)['profit'];

        if (! $target) {
            return ['target' => null, 'achieved' => $achieved, 'remaining' => 0, 'raw' => 0, 'pct' => 0, 'done' => false];
        }

        $raw = $achieved / $target * 100;

        return [
            'target' => (int) $target,
            'achieved' => $achieved,
            'remaining' => max(0, $target - $achieved),
            'raw' => $raw,
            'pct' => max(0, (int) round($raw)),
            'done' => $raw >= 100,
        ];
    }

    /**
     * Periode laporan + periode pembanding. Mode: hari | minggu | bulan.
     * Untuk mode bulan, $month (YYYY-MM) boleh bulan lalu; default bulan berjalan.
     */
    public function reportRanges(string $mode, ?string $month = null): array
    {
        $today = today();

        if ($mode === 'hari') {
            $c = [$today->copy(), $today->copy()];
            $p = [$today->copy()->subDay(), $today->copy()->subDay()];
            $labels = ['Hari ini', 'Kemarin'];
        } elseif ($mode === 'minggu') {
            $start = $today->copy()->startOfWeek(Carbon::MONDAY);
            $c = [$start->copy(), $start->copy()->addDays(6)];
            $p = [$start->copy()->subDays(7), $start->copy()->subDay()];
            $labels = ['Minggu ini', 'Minggu lalu'];
        } else {
            $start = Carbon::parse(($month ?? $today->format('Y-m')).'-01')->startOfMonth();
            $prevStart = $start->copy()->subMonth();
            $c = [$start->copy(), $start->copy()->endOfMonth()];
            $p = [$prevStart->copy(), $prevStart->copy()->endOfMonth()];
            // Beda tahun (mis. Januari vs Desember) -> sertakan tahun di judul kolom.
            $fmt = $start->year === $prevStart->year ? 'F' : 'F Y';
            $labels = [$start->translatedFormat($fmt), $prevStart->translatedFormat($fmt)];
        }

        $make = fn (array $r, string $label) => [
            'from' => $r[0]->toDateString(),
            'to' => $r[1]->toDateString(),
            'label' => $label,
            'text' => $this->rangeLabel($r[0], $r[1]),
        ];

        return ['cur' => $make($c, $labels[0]), 'prev' => $make($p, $labels[1])];
    }

    public function rangeLabel(Carbon $a, Carbon $b): string
    {
        if ($a->isSameDay($b)) {
            return $a->translatedFormat('j F Y');
        }
        if ($a->isSameMonth($b)) {
            return $a->day.'–'.$b->day.' '.$a->translatedFormat('F Y');
        }

        return $a->translatedFormat('j M').' – '.$b->translatedFormat('j M Y');
    }

    /** Semua data halaman Laporan Keuangan (dan PDF-nya). */
    public function report(string $mode, ?string $month = null): array
    {
        $r = $this->reportRanges($mode, $month);
        $cats = $this->categoryTotals($r['cur']['from'], $r['cur']['to']);

        return [
            'mode' => $mode,
            'month' => $mode === 'bulan' ? substr($r['cur']['from'], 0, 7) : null,
            'cur' => $r['cur'],
            'prev' => $r['prev'],
            'curTotals' => $this->totals($r['cur']['from'], $r['cur']['to']),
            'prevTotals' => $this->totals($r['prev']['from'], $r['prev']['to']),
            'categories' => $cats,
            'totalExpense' => array_sum($cats),
            'analysis' => $this->analysis($r['cur']['from'], $r['cur']['to']),
            'hasData' => Transaction::query()->inRange($r['cur']['from'], $r['cur']['to'])->exists(),
        ];
    }

    public static function validMonth(?string $v): ?string
    {
        return $v !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v) ? $v : null;
    }

    public static function validDate(?string $v): ?string
    {
        if ($v === null || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : null;
    }
}
