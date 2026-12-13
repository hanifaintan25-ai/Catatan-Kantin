<?php

namespace Database\Seeders;

use App\Models\Target;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Data contoh relatif terhadap tanggal hari ini: 5 bulan lalu + bulan berjalan.
 * PERHATIAN: menghapus semua transaksi & target yang ada.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        Transaction::query()->delete();
        Target::query()->delete();

        $today = today();
        $thisMonth = $today->copy()->startOfMonth();

        // [bulan lalu ke-n => [total pemasukan, total pengeluaran]]
        $plans = [5 => [2600000, 2200000], 4 => [3100000, 2500000], 3 => [2900000, 2400000], 2 => [3400000, 2700000], 1 => [3800000, 3000000]];
        foreach ($plans as $ago => [$income, $expense]) {
            $this->pastMonth($thisMonth->copy()->subMonths($ago), $income, $expense);
        }
        $this->currentMonth($thisMonth, $today);

        // Target: tiap periode berdiri sendiri.
        $targets = [
            Target::MONTHLY => [
                $thisMonth->copy()->subMonths(4)->format('Y-m') => 500000,
                $thisMonth->copy()->subMonths(3)->format('Y-m') => 600000,
                $thisMonth->copy()->subMonths(2)->format('Y-m') => 600000,
                $thisMonth->copy()->subMonths(1)->format('Y-m') => 750000,
                $thisMonth->format('Y-m') => 2000000,
            ],
            Target::DAILY => [$today->toDateString() => 250000],
        ];
        foreach ($targets as $type => $rows) {
            foreach ($rows as $period => $amount) {
                Target::create(['type' => $type, 'period' => $period, 'amount' => $amount]);
            }
        }
    }

    private function add(Carbon $date, string $type, string $desc, ?string $cat, int $amount): void
    {
        Transaction::create([
            'date' => $date->toDateString(), 'type' => $type, 'description' => $desc,
            'category' => $cat, 'amount' => $amount,
        ]);
    }

    /** Membagi $total ke beberapa bagian (kelipatan 5.000) sesuai bobot; bagian terakhir menyesuaikan sisa. */
    private function spread(int $total, array $weights): array
    {
        $sum = array_sum($weights);
        $out = array_map(fn ($w) => (int) (round($total * $w / $sum / 5000) * 5000), $weights);
        $out[count($out) - 1] += $total - array_sum($out);

        return $out;
    }

    private function pastMonth(Carbon $m, int $income, int $expense): void
    {
        $inc = $this->spread($income, [1, .95, 1.1, .9, 1.05, 1]);
        foreach ([3, 8, 12, 17, 22, 27] as $i => $d) {
            $this->add($m->copy()->day($d), Transaction::IN, 'Penjualan nasi kuning', null, $inc[$i]);
        }

        $bahan = (int) (round($expense * .53 / 5000) * 5000);
        $ops = (int) (round($expense * .25 / 5000) * 5000);
        $kemasan = (int) (round($expense * .15 / 5000) * 5000);
        $lain = $expense - $bahan - $ops - $kemasan;

        $groups = [
            ['Bahan Baku', $bahan, [1.2, .8, 1.1, .9, 1], [2, 6, 11, 16, 24], ['Beli beras', 'Beli telur', 'Beli ayam', 'Beli santan dan bumbu', 'Beli sayur dan tempe']],
            ['Operasional', $ops, [1.4, .5, .6], [5, 14, 20], ['Bayar listrik', 'Beli gas 3 kg', 'Ongkos belanja']],
            ['Kemasan', $kemasan, [1, .8, 1.2], [7, 15, 25], ['Beli kertas nasi', 'Beli plastik', 'Beli kotak makanan']],
            ['Lainnya', $lain, [1], [9], ['Iuran kebersihan sekolah']],
        ];
        foreach ($groups as [$cat, $total, $weights, $days, $names]) {
            $parts = $this->spread($total, $weights);
            foreach ($days as $i => $d) {
                $this->add($m->copy()->day($d), Transaction::OUT, $names[$i], $cat, $parts[$i]);
            }
        }
    }

    private function currentMonth(Carbon $start, Carbon $today): void
    {
        $sales = [220, 230, 210, 240, 190, 200, 200, 230, 220, 240, 180, 400, 170, 190, 230, 240, 210, 250, 200, 250];
        $spend = [
            3 => ['Beli telur 2 papan', 'Bahan Baku', 120], 5 => ['Beli beras 25 kg', 'Bahan Baku', 300],
            8 => ['Beli ayam', 'Bahan Baku', 150], 4 => ['Bayar listrik', 'Operasional', 250],
            7 => ['Beli gas 3 kg', 'Operasional', 25], 9 => ['Beli kotak makanan', 'Kemasan', 120],
            12 => ['Beli ayam dan telur', 'Bahan Baku', 180], 15 => ['Beli plastik', 'Kemasan', 35],
            16 => ['Beli bawang dan bumbu', 'Bahan Baku', 110], 19 => ['Beli gas 3 kg', 'Operasional', 25],
            20 => ['Beli beras', 'Bahan Baku', 80],
        ];
        for ($d = 1; $d <= $today->day; $d++) {
            $date = $start->copy()->day($d);
            $this->add($date, Transaction::IN, 'Penjualan nasi kuning', null, $sales[($d - 1) % count($sales)] * 1000);
            if (isset($spend[$d])) {
                [$name, $cat, $k] = $spend[$d];
                $this->add($date, Transaction::OUT, $name, $cat, $k * 1000);
            }
        }
    }
}
