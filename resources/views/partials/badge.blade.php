<span class="badge {{ $type }}">@include('partials.icon', ['name' => $type === 'pemasukan' ? 'in' : 'out', 'size' => 14]){{ $type === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran' }}</span>
