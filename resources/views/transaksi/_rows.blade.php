@php
    $showCat = $showCat ?? false;
    $showActions = $showActions ?? false;
@endphp
{{-- Tabel untuk layar lebar --}}
<div class="tbl-wrap desktop-only">
    <table class="tbl">
        <thead>
            <tr>
                <th>Tanggal</th><th>Keterangan</th><th>Jenis</th>
                @if ($showCat)<th>Kategori</th>@endif
                <th class="num">Jumlah</th>
                @if ($showActions)<th class="act"><span class="sr">Aksi</span></th>@endif
            </tr>
        </thead>
        <tbody>
        @foreach ($items as $t)
            <tr>
                <td class="date" title="{{ $t->tanggal->translatedFormat('j F Y') }}">{{ $t->tanggal->translatedFormat('j M') }}</td>
                <td><span class="desc">{{ $t->description }}</span>@if ($t->note)<span class="note">{{ $t->note }}</span>@endif</td>
                <td>@include('partials.badge', ['type' => $t->type])</td>
                @if ($showCat)<td>{{ $t->category ?? '—' }}</td>@endif
                <td class="num amt {{ $t->type }}">{{ $t->isIncome() ? '+' : '−' }}{{ rupiah($t->amount) }}</td>
                @if ($showActions)<td class="act">@include('transaksi._menu', ['t' => $t])</td>@endif
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

{{-- Daftar kartu untuk layar HP --}}
<ul class="tx-list">
    @foreach ($items as $t)
        <li class="tx-item">
            <div class="tx-main">
                <span><span class="desc">{{ $t->description }}</span>@if ($t->note)<span class="note">{{ $t->note }}</span>@endif</span>
                <span class="amt {{ $t->type }}">{{ $t->isIncome() ? '+' : '−' }}{{ rupiah($t->amount) }}</span>
            </div>
            <div class="tx-meta">
                <span>{{ $t->tanggal->translatedFormat('j M') }}</span>
                @include('partials.badge', ['type' => $t->type])
                @if ($showCat && $t->category)<span class="pill">{{ $t->category }}</span>@endif
                @if ($showActions)@include('transaksi._menu', ['t' => $t])@endif
            </div>
        </li>
    @endforeach
</ul>
