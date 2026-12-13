@php $c = change_percent($cur, $prev); @endphp
@if ($c === null)
    <span class="chg neutral" title="Belum ada data periode pembanding">—</span>
@elseif (round($c, 1) == 0)
    <span class="chg neutral">0%</span>
@else
    @php $up = $c > 0; @endphp
    <span class="chg {{ $up === $goodUp ? 'good' : 'bad' }}"><span aria-hidden="true">{{ $up ? '↑' : '↓' }}</span> {{ percent_text($c) }}<span class="sr"> {{ $up ? 'naik' : 'turun' }}</span></span>
@endif
