{{-- Tambah / ubah transaksi. Pemasukan tidak punya kategori; pengeluaran wajib memilih kategori. --}}
<dialog id="txn-dialog" class="modal" aria-labelledby="txn-title">
    <form method="POST" action="{{ route('transaksi.store') }}" id="txn-form"
          data-store-url="{{ route('transaksi.store') }}"
          data-update-url="{{ route('transaksi.update', '__ID__') }}"
          data-today="{{ today()->toDateString() }}">
        @csrf
        <input type="hidden" name="_method" value="PUT" id="txn-method" disabled>
        <input type="hidden" name="_mode" value="{{ old('_mode', 'create') }}" id="txn-mode">
        <input type="hidden" name="_id" value="{{ old('_id') }}" id="txn-id">

        <div class="modal-head">
            <h2 id="txn-title">Tambah transaksi</h2>
            <button type="button" class="icon-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'x'])</button>
        </div>

        <div class="modal-body">
            <fieldset>
                <legend>Jenis transaksi</legend>
                <div class="type-toggle">
                    <label class="type-opt in"><input type="radio" name="type" value="pemasukan" @checked(old('type', 'pemasukan') === 'pemasukan')><span>@include('partials.icon', ['name' => 'in']) Pemasukan</span></label>
                    <label class="type-opt out"><input type="radio" name="type" value="pengeluaran" @checked(old('type') === 'pengeluaran')><span>@include('partials.icon', ['name' => 'out']) Pengeluaran</span></label>
                </div>
                @error('type')<p class="err">{{ $message }}</p>@enderror
            </fieldset>

            <div class="f-group">
                <label for="txn-date">Tanggal</label>
                <input id="txn-date" name="date" type="date" class="date-narrow" value="{{ old('date', today()->toDateString()) }}" min="{{ \App\Services\FinanceService::MIN_DATE }}" max="{{ today()->toDateString() }}">
                <p class="hint">Bisa memilih tanggal di bulan-bulan sebelumnya untuk mencatat data lama.</p>
                @error('date')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="f-group">
                <label for="txn-desc">Keterangan</label>
                <input id="txn-desc" name="description" type="text" maxlength="80" autocomplete="off" placeholder="Contoh: Penjualan nasi kuning" value="{{ old('description') }}">
                @error('description')<p class="err">{{ $message }}</p>@enderror
            </div>

            <fieldset id="cat-block" @if (old('type', 'pemasukan') !== 'pengeluaran') hidden @endif>
                <legend>Kategori</legend>
                <div class="cat-grid">
                    @foreach (\App\Models\Transaction::CATEGORIES as $name => $hint)
                        <label class="cat-opt"><input type="radio" name="category" value="{{ $name }}" @checked(old('category') === $name)><span><b>{{ $name }}</b><small>{{ $hint }}</small></span></label>
                    @endforeach
                </div>
                @error('category')<p class="err">{{ $message }}</p>@enderror
            </fieldset>

            <div class="f-group">
                <label for="txn-amount">Jumlah</label>
                <div class="money"><span>Rp</span><input id="txn-amount" name="amount" inputmode="numeric" autocomplete="off" placeholder="0" value="{{ old('amount') }}" data-money></div>
                @error('amount')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="f-group">
                <label for="txn-note">Catatan <span class="opt">(opsional)</span></label>
                <textarea id="txn-note" name="note" rows="2" maxlength="200">{{ old('note') }}</textarea>
                @error('note')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="modal-foot">
            <button type="button" class="btn" data-close>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan transaksi</button>
        </div>
    </form>
</dialog>

<dialog id="del-dialog" class="modal" aria-labelledby="del-title">
    <form method="POST" action="#" id="del-form" data-url="{{ route('transaksi.destroy', '__ID__') }}">
        @csrf
        @method('DELETE')
        <div class="modal-head"><h2 id="del-title">Hapus transaksi ini?</h2></div>
        <div class="modal-body">
            <p><strong id="del-label"></strong></p>
            <p class="muted">Total pemasukan, pengeluaran, keuntungan, dan laporan akan dihitung ulang.</p>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn" data-close autofocus>Batal</button>
            <button type="submit" class="btn btn-danger">Hapus transaksi</button>
        </div>
    </form>
</dialog>
