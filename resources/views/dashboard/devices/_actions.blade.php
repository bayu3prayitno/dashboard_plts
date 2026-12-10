{{-- Menu aksi (titik tiga) satu perangkat; dipakai di tabel desktop dan kartu mobile. --}}
<div class="action-menu">
    <button type="button" data-action-toggle aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $device->name }}"
            class="p-1.5 rounded-full text-muted hover:bg-canvas hover:text-ink focus:outline-none focus:ring-2 focus:ring-primary/15">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
            <circle cx="12" cy="5" r="1.75"></circle>
            <circle cx="12" cy="12" r="1.75"></circle>
            <circle cx="12" cy="19" r="1.75"></circle>
        </svg>
    </button>
    <div data-action-panel role="menu"
         class="hidden fixed z-50 w-40 py-1 bg-white border border-line rounded-xl shadow-lg">
        <a href="{{ route('devices.show', $device) }}" role="menuitem" class="block px-4 py-2 text-sm text-ink hover:bg-canvas">Lihat</a>
        <a href="{{ route('devices.edit', $device) }}" role="menuitem" class="block px-4 py-2 text-sm text-ink hover:bg-canvas">Edit</a>
        @if($device->is_active)
            <button type="button" role="menuitem" disabled title="Nonaktifkan perangkat terlebih dahulu" class="block w-full text-left px-4 py-2 text-sm text-gray-400 cursor-not-allowed">Hapus</button>
        @else
            <button type="button" role="menuitem" onclick="deleteResource(@js(route('devices.delete', $device)), { title: 'Hapus perangkat?', confirmText: @js('Perangkat '.$device->name.' beserta seluruh riwayatnya akan dihapus permanen.') })" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">Hapus</button>
        @endif
    </div>
</div>
