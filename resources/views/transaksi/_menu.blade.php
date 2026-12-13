@php
    $payload = [
        'id' => $t->id,
        'date' => $t->tanggal->toDateString(),
        'type' => $t->type,
        'category' => $t->category,
        'description' => $t->description,
        'amount' => $t->amount,
        'note' => $t->note,
    ];
@endphp
<details class="rowmenu">
    <summary aria-label="Aksi untuk {{ $t->description }}">@include('partials.icon', ['name' => 'more'])</summary>
    <div class="menu">
        <button type="button" data-txn-edit="{{ json_encode($payload) }}">@include('partials.icon', ['name' => 'edit']) Ubah</button>
        <button type="button" class="danger" data-txn-delete data-id="{{ $t->id }}" data-label="{{ $t->description }}, {{ rupiah($t->amount) }} pada {{ $t->tanggal->translatedFormat('j F Y') }}">@include('partials.icon', ['name' => 'trash']) Hapus</button>
    </div>
</details>
