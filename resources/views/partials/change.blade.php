{{-- Persentase perubahan. Jika periode pembanding bernilai 0, persentase TIDAK dihitung (hindari bagi nol). --}}
@php $c = change_percent($cur, $prev); @endphp
@if ($c === null)
    <span class="chip neutral">Belum ada data {{ $suffix }}</span>
@elseif (round($c, 1) == 0)
    <span class="chip neutral">Sama seperti {{ $suffix }}</span>
@else
    @php $up = $c > 0; @endphp
    <span class="chip {{ $up === $goodUp ? 'good' : 'bad' }}"><span aria-hidden="true">{{ $up ? '↑' : '↓' }}</span> {{ percent_text($c) }}<span class="sr"> {{ $up ? 'naik' : 'turun' }}</span> dari {{ $suffix }}</span>
@endif
