@extends('layouts.app')
@section('title', 'Target Keuntungan')

@section('content')
@php $monthly = $mode === 'bulanan'; @endphp
<header class="page-head">
    <div>
        <h1>Target Keuntungan</h1>
        <p class="sub">Tentukan target dan pantau pencapaiannya</p>
    </div>
    {{-- A. Pilih jenis target --}}
    <div class="seg" role="group" aria-label="Jenis target">
        <a href="{{ route('target.index', ['mode' => 'bulanan']) }}" @if ($monthly) aria-current="true" @endif>Target Bulanan</a>
        <a href="{{ route('target.index', ['mode' => 'harian']) }}" @if (! $monthly) aria-current="true" @endif>Target Harian</a>
    </div>
</header>

{{-- Pilih periode --}}
<section class="card" style="padding:14px 18px;margin-bottom:16px">
    <div class="nav-row">
        @if ($prevUrl)<a class="icon-btn" href="{{ $prevUrl }}" aria-label="{{ $monthly ? 'Bulan sebelumnya' : 'Hari sebelumnya' }}">@include('partials.icon', ['name' => 'left'])</a>
        @else<span class="icon-btn disabled" aria-hidden="true">@include('partials.icon', ['name' => 'left'])</span>@endif
        <strong>{{ $label }}</strong>
        @if ($nextUrl)<a class="icon-btn" href="{{ $nextUrl }}" aria-label="{{ $monthly ? 'Bulan berikutnya' : 'Hari berikutnya' }}">@include('partials.icon', ['name' => 'right'])</a>
        @else<span class="icon-btn disabled" aria-hidden="true">@include('partials.icon', ['name' => 'right'])</span>@endif
        @if ($monthly)
            {{-- Lompat ke bulan/tahun yang sudah lewat --}}
            <form method="GET" action="{{ route('target.index') }}" class="nav-row">
                <input type="hidden" name="mode" value="bulanan">
                <label class="sr" for="tgt-bln">Bulan</label>
                <select id="tgt-bln" name="bln" style="width:auto" data-autosubmit>
                    @foreach ($monthNames as $num => $name)
                        <option value="{{ $num }}" @selected($num === $selMonth)>{{ $name }}</option>
                    @endforeach
                </select>
                <label class="sr" for="tgt-thn">Tahun</label>
                <select id="tgt-thn" name="thn" style="width:auto" data-autosubmit>
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($y === $selYear)>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        @else
            <form method="GET" action="{{ route('target.index') }}">
                <input type="hidden" name="mode" value="harian">
                <label class="sr" for="tgt-day">Pilih tanggal</label>
                <input id="tgt-day" type="date" name="tanggal" value="{{ $period }}" min="{{ $minDate }}" max="{{ $maxDate }}" style="width:auto" data-autosubmit>
            </form>
        @endif
    </div>
</section>

{{-- B/C. Target dan informasi pencapaian --}}
<section class="card">
    @if ($info['target'])
        <div class="card-head">
            <h2>Target {{ $monthly ? $label : 'harian' }}</h2>
            <button type="button" class="btn" data-target-set>@include('partials.icon', ['name' => 'edit']) Edit Target</button>
        </div>
        <div class="pct-row"><span class="pct-big">{{ $info['pct'] }}%</span><span class="muted">pencapaian</span></div>
        <div class="progress {{ $info['done'] ? 'done' : '' }}" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, $info['pct']) }}" aria-label="Pencapaian target"><span style="width: {{ min(100, $info['pct']) }}%"></span></div>
        <dl class="kv">
            <div><dt>Target</dt><dd>{{ rupiah($info['target']) }}</dd></div>
            <div><dt>Tercapai</dt><dd>{{ rupiah($info['achieved']) }}</dd></div>
            <div><dt>Sisa</dt><dd>{{ rupiah($info['remaining']) }}</dd></div>
        </dl>
        @if ($info['done'])
            <p class="status good">Target tercapai. Kelebihan {{ rupiah($info['achieved'] - $info['target']) }}.</p>
        @elseif ($isPast)
            <p class="status">Target periode ini belum tercapai.</p>
        @elseif ($hint)
            <p class="status">{{ $hint }}</p>
        @endif
    @else
        <div class="empty">
            <h3>Belum ada target untuk {{ $label }}</h3>
            <p>Target setiap {{ $monthly ? 'bulan' : 'hari' }} dibuat sendiri dan tidak otomatis mengikuti periode sebelumnya.@if ($isPast) Periode ini sudah lewat; target tetap bisa diisi untuk melihat apakah dulu tercapai.@endif @if ($info['achieved'] != 0) Keuntungan pada periode ini: {{ rupiah($info['achieved']) }}.@endif</p>
            <button type="button" class="btn btn-primary" data-target-set>Atur Target</button>
        </div>
    @endif
</section>

{{-- Riwayat target: target setiap periode tetap tersimpan --}}
<section class="card section-gap">
    <div class="card-head"><h2>Riwayat target {{ $monthly ? 'bulanan' : 'harian' }}</h2></div>
    @if ($history->isEmpty())
        <div class="empty"><p>Belum ada target yang dibuat.</p></div>
    @else
        <div class="tbl-wrap">
            <table class="tbl">
                <thead><tr><th>{{ $monthly ? 'Bulan' : 'Tanggal' }}</th><th class="num">Target</th><th class="num">Tercapai</th><th class="num">Pencapaian</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($history as $h)
                    <tr class="{{ $h['period'] === $period ? 'hl' : '' }}">
                        <td>{{ $h['label'] }}</td>
                        <td class="num">{{ rupiah($h['info']['target']) }}</td>
                        <td class="num">{{ rupiah($h['info']['achieved']) }}</td>
                        <td class="num">{{ $h['info']['pct'] }}%</td>
                        <td>
                            @switch ($h['state'])
                                @case('tercapai')<span class="chip good">Tercapai</span>@break
                                @case('belum')<span class="chip bad">Belum tercapai</span>@break
                                @case('berjalan')<span class="chip neutral">Berjalan</span>@break
                                @default<span class="chip neutral">Belum dimulai</span>
                            @endswitch
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<dialog id="target-dialog" class="modal" aria-labelledby="target-title">
    <form method="POST" action="{{ route('target.store') }}">
        @csrf
        <input type="hidden" name="type" value="{{ $mode }}">
        <input type="hidden" name="period" value="{{ $period }}">
        <div class="modal-head">
            <h2 id="target-title">{{ $info['target'] ? 'Edit' : 'Atur' }} target {{ $monthly ? 'bulanan' : 'harian' }}</h2>
            <button type="button" class="icon-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'x'])</button>
        </div>
        <div class="modal-body">
            <p class="muted">{{ $label }}</p>
            <div class="f-group">
                <label for="target-amount">Target keuntungan</label>
                <div class="money"><span>Rp</span><input id="target-amount" name="amount" inputmode="numeric" autocomplete="off" placeholder="0" value="{{ old('amount', $info['target']) }}" data-money></div>
                <p class="hint">{{ $formHint }}</p>
                @error('amount')<p class="err">{{ $message }}</p>@enderror
                @error('period')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn" data-close>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan target</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
@if (($errors->has('amount') || $errors->has('period')) && old('type'))
<script>document.getElementById('target-dialog').showModal();</script>
@endif
@endpush
