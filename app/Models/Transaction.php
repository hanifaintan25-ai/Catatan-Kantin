<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    public const IN = 'pemasukan';

    public const OUT = 'pengeluaran';

    /** Kategori pengeluaran => contoh isi (ditampilkan di form). */
    public const CATEGORIES = [
        'Bahan Baku' => 'Beras, telur, santan, bumbu, ayam',
        'Operasional' => 'Gas, listrik, air, transportasi',
        'Kemasan' => 'Plastik, kertas nasi, kantong, kotak makanan',
        'Lainnya' => 'Pengeluaran di luar kategori lain',
    ];

    protected $fillable = ['date', 'type', 'category', 'description', 'amount', 'note'];

    protected $casts = ['amount' => 'integer'];

    /** Kolom `date` sengaja disimpan sebagai string Y-m-d; $transaction->tanggal memberi objek Carbon. */
    protected function tanggal(): Attribute
    {
        return Attribute::get(fn () => Carbon::parse($this->attributes['date']));
    }

    public function isIncome(): bool
    {
        return $this->type === self::IN;
    }

    public function scopeInRange(Builder $q, string $from, string $to): Builder
    {
        return $q->whereBetween('date', [$from, $to]);
    }

    /** Filter halaman Transaksi: q, type, category, period (all | YYYY-MM). */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        $period = $f['period'] ?? 'all';
        if ($period !== 'all') {
            $q->inRange($period.'-01', Carbon::parse($period.'-01')->endOfMonth()->toDateString());
        }
        if (($f['type'] ?? 'all') !== 'all') {
            $q->where('type', $f['type']);
        }
        if (($f['category'] ?? 'all') !== 'all') {
            $q->where('category', $f['category']);
        }
        if (($f['q'] ?? '') !== '') {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $f['q']).'%';
            $q->where(function (Builder $w) use ($term) {
                $w->where('description', 'like', $term)->orWhere('note', 'like', $term);
            });
        }

        return $q;
    }
}
