@extends('layouts.app')

@section('title', 'Manajemen Perangkat - IoT Dashboard')
@section('page-title', 'Manajemen Perangkat')
@section('page-subtitle', 'Kelola semua node sensor dan perangkat monitoring')

@section('content')
<div class="space-y-6">
    <!-- Action Bar -->
    {{-- Mobile: tombol ikon cari + Tambah; form pencarian muncul saat ikon dipencet
         (langsung terbuka bila sedang ada filter). sm ke atas: form selalu tampil. --}}
    @php $filtering = request('search') || request('status'); @endphp
    <form method="GET" action="{{ route('devices.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex gap-2 sm:contents">
            <button type="button" id="device-search-toggle" onclick="toggleDeviceSearch()"
                    aria-controls="device-search" aria-expanded="{{ $filtering ? 'true' : 'false' }}" aria-label="Cari perangkat"
                    class="relative grid size-10 shrink-0 place-items-center rounded-full border border-line bg-white text-ink transition-colors hover:bg-canvas sm:hidden">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                @if($filtering)
                    <span class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-lime ring-2 ring-canvas" aria-hidden="true"></span>
                @endif
            </button>
            <a href="{{ route('devices.create') }}" class="btn btn-primary flex flex-1 items-center justify-center gap-2 sm:order-last sm:flex-none">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Tambah Perangkat
            </a>
        </div>
        <div id="device-search" class="{{ $filtering ? 'flex' : 'hidden' }} flex-col gap-3 sm:flex sm:flex-row sm:flex-wrap sm:items-center">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama/lokasi/node ID..."
                   class="w-full min-w-0 px-4 py-2 rounded-full border border-line bg-white outline-none focus:ring-2 focus:ring-primary/15 focus:border-primary sm:w-72">
            <div class="flex gap-2 sm:gap-3">
                <select name="status" onchange="this.form.submit()"
                        class="min-w-0 flex-1 px-4 py-2 rounded-full border border-line bg-white outline-none focus:ring-2 focus:ring-primary/15 focus:border-primary sm:flex-none">
                    <option value="">Semua Status</option>
                    <option value="online" @selected(request('status') === 'online')>Online</option>
                    <option value="offline" @selected(request('status') === 'offline')>Offline</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
                <button type="submit" class="btn btn-outline flex shrink-0 items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    Cari
                </button>
                @if($filtering)
                    <a href="{{ route('devices.index') }}" class="btn btn-outline shrink-0 text-muted">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <!-- Mobile: daftar kartu (tabel 7 kolom tidak muat di layar sempit) -->
    <div class="space-y-3 md:hidden">
        @forelse($devices as $device)
            <div class="card p-4">
                <div class="flex items-start justify-between gap-3">
                    <a href="{{ route('devices.show', $device) }}" class="min-w-0">
                        <p class="truncate font-semibold text-ink">{{ $device->name }}</p>
                        <p class="font-mono text-xs text-muted">DEVICE_{{ str_pad($device->node_id, 3, '0', STR_PAD_LEFT) }}</p>
                    </a>
                    <div class="flex shrink-0 items-center gap-1">
                        <x-status-badge :status="$device->status()" />
                        @include('dashboard.devices._actions', ['device' => $device])
                    </div>
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 border-t border-line pt-3 text-sm">
                    <div class="min-w-0">
                        <dt class="text-xs text-muted">Lokasi</dt>
                        <dd class="truncate text-ink">{{ $device->location }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-muted">Gateway</dt>
                        <dd class="truncate text-ink">{{ $device->gateway?->name ?? '-' }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-xs text-muted">Update Terakhir</dt>
                        <dd class="text-ink">{{ $device->last_seen_at?->diffForHumans() ?? 'Belum ada data' }}</dd>
                    </div>
                </dl>
            </div>
        @empty
            <div class="card p-6 text-center text-sm text-muted">Belum ada perangkat terdaftar.</div>
        @endforelse
    </div>

    <!-- Devices Table (tablet ke atas; bisa digeser bila kolom tidak muat) -->
    <div class="card hidden overflow-x-auto p-0 md:block">
        <table class="w-full min-w-[860px]">
            <thead class="bg-canvas/60 border-b border-line">
                <tr>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink">ID Perangkat</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink">Nama Perangkat</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink">Lokasi</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink">Gateway</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink">Status</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink">Update Terakhir</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse($devices as $device)
                @php $status = $device->status(); @endphp
                <tr class="hover:bg-canvas/60">
                    <td class="px-6 py-4 text-sm text-ink font-mono">DEVICE_{{ str_pad($device->node_id, 3, '0', STR_PAD_LEFT) }}</td>
                    <td class="px-6 py-4 text-sm text-ink">{{ $device->name }}</td>
                    <td class="px-6 py-4 text-sm text-muted">{{ $device->location }}</td>
                    <td class="px-6 py-4 text-sm text-muted">{{ $device->gateway?->name ?? '-' }}</td>
                    <td class="px-6 py-4 text-sm">
                        @if($status === 'online')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-primary-soft text-lime-dark">
                                <span class="inline-block w-2 h-2 bg-green-600 rounded-full mr-2 animate-pulse"></span>
                                Online
                            </span>
                        @elseif($status === 'offline')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                <span class="inline-block w-2 h-2 bg-red-600 rounded-full mr-2"></span>
                                Offline
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-canvas text-ink">
                                <span class="inline-block w-2 h-2 bg-muted rounded-full mr-2"></span>
                                Nonaktif
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm text-muted">{{ $device->last_seen_at?->diffForHumans() ?? 'Belum ada data' }}</td>
                    <td class="px-6 py-4 text-sm">
                        @include('dashboard.devices._actions', ['device' => $device])
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-4 text-center text-sm text-muted">Belum ada perangkat terdaftar.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="flex flex-col items-center gap-3 text-sm text-muted sm:flex-row sm:justify-between">
        <span>Menampilkan {{ $devices->count() }} dari {{ $devices->total() }} perangkat</span>
        <x-pagination :paginator="$devices" />
    </div>
</div>
@endsection

@push('scripts')
<script>
// Mobile: buka/tutup form pencarian dari tombol ikon cari
function toggleDeviceSearch() {
    const panel = document.getElementById('device-search');
    const show = panel.classList.contains('hidden');
    panel.classList.toggle('hidden', !show);
    panel.classList.toggle('flex', show);
    document.getElementById('device-search-toggle').setAttribute('aria-expanded', show ? 'true' : 'false');
    if (show) panel.querySelector('input[name="search"]')?.focus();
}

(() => {
    let openPanel = null;

    const close = () => {
        if (!openPanel) return;
        openPanel.classList.add('hidden');
        openPanel.previousElementSibling?.setAttribute('aria-expanded', 'false');
        openPanel = null;
    };

    const open = (toggle, panel) => {
        close();
        panel.classList.remove('hidden');
        const r = toggle.getBoundingClientRect();
        const w = panel.offsetWidth, h = panel.offsetHeight;
        const top = r.bottom + 4 + h > window.innerHeight ? r.top - h - 4 : r.bottom + 4;
        panel.style.top = `${Math.max(8, top)}px`;
        panel.style.left = `${Math.max(8, r.right - w)}px`;
        toggle.setAttribute('aria-expanded', 'true');
        openPanel = panel;
    };

    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-action-toggle]');
        if (toggle) {
            const panel = toggle.nextElementSibling;
            panel === openPanel ? close() : open(toggle, panel);
            return;
        }
        if (e.target.closest('[data-action-panel] [role="menuitem"]') || !e.target.closest('[data-action-panel]')) close();
    });
    document.addEventListener('keydown', (e) => e.key === 'Escape' && close());
    window.addEventListener('scroll', close, true);
    window.addEventListener('resize', close);
})();
</script>
@endpush
