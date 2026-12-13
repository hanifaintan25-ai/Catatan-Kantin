<?php

if (! function_exists('rupiah')) {
    /** 4500000 => "Rp4.500.000" (negatif: "−Rp50.000") */
    function rupiah(int|float $n): string
    {
        $n = (int) round($n);

        return ($n < 0 ? '−' : '').'Rp'.number_format(abs($n), 0, ',', '.');
    }
}

if (! function_exists('rupiah_short')) {
    /** 4500000 => "Rp4,5 jt", 800000 => "Rp800 rb" */
    function rupiah_short(int|float $n): string
    {
        $a = abs($n);
        $sign = $n < 0 ? '−' : '';

        if ($a >= 1_000_000) {
            $v = rtrim(rtrim(number_format($a / 1_000_000, 1, ',', '.'), '0'), ',');

            return $sign.'Rp'.$v.' jt';
        }
        if ($a >= 1_000) {
            return $sign.'Rp'.round($a / 1_000).' rb';
        }

        return $sign.'Rp'.(int) $a;
    }
}

if (! function_exists('change_percent')) {
    /** Persentase perubahan. null jika periode pembanding bernilai 0 (hindari pembagian nol). */
    function change_percent(int|float $current, int|float $previous): ?float
    {
        if ($previous == 0) {
            return null;
        }

        return (($current - $previous) / abs($previous)) * 100;
    }
}

if (! function_exists('percent_text')) {
    /** 18.42 => "18,4%" ; 100.0 => "100%" */
    function percent_text(float $v): string
    {
        return rtrim(rtrim(number_format(abs($v), 1, ',', '.'), '0'), ',').'%';
    }
}
