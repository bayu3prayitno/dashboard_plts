@extends('layouts.app')

@section('title', 'Manajemen Peringatan - IoT Dashboard')
@section('page-title', 'Manajemen Peringatan')
@section('page-subtitle', 'Monitor dan kelola semua peringatan sistem')

@section('content')
<div class="space-y-6">
    @php
        $filtering = $filters['status'] !== '' || $filters['type'] !== '';
        // flex-auto: lebar tiap dropdown mengikuti isinya ("Threshold Breach" lebih panjang dari "Semua Status")
        $fieldCls = 'relative flex h-10 min-w-0 flex-auto items-center rounded-full border border-line bg-white transition-colors focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/15 sm:flex-initial';
        $selectCls = 'h-full min-w-0 flex-1 cursor-pointer appearance-none truncate bg-transparent pr-7 pl-3 text-[13px] font-medium text-ink outline-none sm:pr-10 sm:pl-2 sm:text-sm';
        $chevronCls = 'pointer-events-none absolute right-2.5 size-3.5 text-muted sm:right-4 sm:size-4';
    @endphp
    <div class="card flex flex-col gap-2 max-sm:bg-transparent max-sm:p-0">
        <div class="flex items-center gap-2 sm:gap-3">
            <form method="GET" action="{{ route('alerts.index') }}" class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
                <label class="{{ $fieldCls }} sm:w-52">
                    <span class="hidden shrink-0 pl-4 text-xs text-muted sm:inline">Status</span>
                    <select name="status" onchange="this.form.submit()" aria-label="Filter status" class="{{ $selectCls }}">
                        <option value="">Semua Status</option>
                        <option value="new" @selected($filters['status'] === 'new')>Baru</option>
                        <option value="acknowledged" @selected($filters['status'] === 'acknowledged')>Ditangani</option>
                        <option value="resolved" @selected($filters['status'] === 'resolved')>Selesai</option>
                    </select>
                    <x-icon name="chevron-down" :size="16" class="{{ $chevronCls }}" />
                </label>
                <label class="{{ $fieldCls }} sm:w-60">
                    <span class="hidden shrink-0 pl-4 text-xs text-muted sm:inline">Tipe</span>
                    <select name="type" onchange="this.form.submit()" aria-label="Filter tipe alert" class="{{ $selectCls }}">
                        <option value="">Semua Tipe</option>
                        <option value="threshold" @selected($filters['type'] === 'threshold')>Threshold Breach</option>
                        <option value="offline" @selected($filters['type'] === 'offline')>Device Offline</option>
                    </select>
                    <x-icon name="chevron-down" :size="16" class="{{ $chevronCls }}" />
                </label>
                @if ($filtering)
                    <a href="{{ route('alerts.index') }}" class="hidden shrink-0 px-2 py-1 text-sm font-medium text-muted underline-offset-4 hover:text-ink hover:underline sm:inline">Reset filter</a>
                @endif
            </form>
            <a href="{{ route('alerts.configuration') }}" title="Konfigurasi Alert" aria-label="Konfigurasi Alert"
               class="btn btn-primary size-10 shrink-0 p-0 md:size-auto md:px-4 md:py-2.5">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path>
                </svg>
                <span class="hidden md:inline">Konfigurasi Alert</span>
            </a>
        </div>
        {{-- HP: tidak ada ruang di baris filter, jadi Reset muncul di bawahnya --}}
        @if ($filtering)
            <a href="{{ route('alerts.index') }}" class="self-end px-1 text-xs font-medium text-muted underline-offset-4 hover:text-ink hover:underline sm:hidden">Reset filter</a>
        @endif
    </div>

    <!-- Alerts Table -->
    @php $stickyCol = 'sticky left-0 z-10 bg-white bg-linear-to-r shadow-[inset_-1px_0_0_var(--color-line)] px-4 sm:px-6'; @endphp
    <div class="card overflow-x-auto p-0">
        <table class="w-full min-w-[760px]">
            <thead class="bg-canvas/60 border-b border-line">
                <tr>
                    <th class="{{ $stickyCol }} from-canvas/60 to-canvas/60 py-3 text-left text-sm font-semibold text-ink whitespace-nowrap">Perangkat</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink whitespace-nowrap">Tipe Alert</th>
                    <th class="min-w-60 px-6 py-3 text-left text-sm font-semibold text-ink whitespace-nowrap">Pesan</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink whitespace-nowrap">Waktu Kejadian</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-ink whitespace-nowrap">Status Penanganan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse($alerts as $alert)
                <tr class="group hover:bg-canvas/60">
                    {{-- HP: nama boleh turun baris agar kolom yang menempel tidak terlalu lebar --}}
                    <td class="{{ $stickyCol }} group-hover:from-canvas/60 group-hover:to-canvas/60 py-4 text-sm text-ink font-semibold md:whitespace-nowrap">
                        {{ $alert->device?->name ?? '-' }}
                        <span class="block text-xs font-normal text-muted">Node {{ $alert->device?->node_id }}</span>
                    </td>
                    <td class="px-6 py-4 text-sm">
                        @if($alert->alert_type === \App\Models\Alert::TYPE_OFFLINE)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium whitespace-nowrap bg-orange-100 text-orange-800">
                                <span class="inline-block w-2 h-2 bg-orange-600 rounded-full mr-2"></span>{{ $alert->typeLabel() }}
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium whitespace-nowrap bg-red-100 text-red-800">
                                <span class="inline-block w-2 h-2 bg-red-600 rounded-full mr-2"></span>{{ $alert->typeLabel() }}
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm text-muted">{{ $alert->message() }}</td>
                    <td class="px-6 py-4 text-sm text-muted whitespace-nowrap">{{ $alert->triggered_at->timezone(\App\Http\Controllers\DashboardController::tz())->format('d M Y H:i') }}</td>
                    <td class="px-6 py-4 text-sm">
                        <select onchange="updateAlertStatus('{{ route('alerts.updateStatus', $alert) }}', this.value)" class="px-3 py-1 border rounded-full text-sm focus:outline-none focus:ring-2 focus:ring-primary/15 focus:border-primary">
                            <option value="new" @selected($alert->status === 'new')>Baru</option>
                            <option value="acknowledged" @selected($alert->status === 'acknowledged')>Ditangani</option>
                            <option value="resolved" @selected($alert->status === 'resolved')>Selesai</option>
                        </select>
                        @if($alert->resolution_note)
                            <span class="block text-xs text-muted mt-1 hidden">{{ $alert->resolution_note }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-8 text-center text-sm text-muted">Tidak ada alert untuk filter ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="flex flex-col sm:flex-row justify-between items-center gap-3 text-sm text-muted">
        <span>Menampilkan {{ $alerts->firstItem() ?? 0 }}–{{ $alerts->lastItem() ?? 0 }} dari {{ $alerts->total() }} alert</span>
        <x-pagination :paginator="$alerts" />
    </div>

    <!-- Summary -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 hidden">
        <div class="bg-red-50 rounded-lg p-4">
            <p class="text-muted text-sm">Alert Baru</p>
            <p class="text-2xl font-bold text-red-600">{{ $counts['new'] }}</p>
        </div>
        <div class="bg-yellow-50 rounded-lg p-4">
            <p class="text-muted text-sm">Sedang Ditangani</p>
            <p class="text-2xl font-bold text-yellow-600">{{ $counts['acknowledged'] }}</p>
        </div>
        <div class="bg-green-50 rounded-lg p-4">
            <p class="text-muted text-sm">Sudah Selesai</p>
            <p class="text-2xl font-bold text-lime-dark">{{ $counts['resolved'] }}</p>
        </div>
    </div>
</div>

<script>
async function updateAlertStatus(url, status) {
    let note = null;
    if (status === 'resolved') {
        note = await confirmDialog({
            title: 'Tandai selesai?',
            message: 'Alert ini akan ditandai sudah selesai.',
            confirmText: 'Ya, selesaikan',
            tone: 'warning',
            input: { label: 'Catatan penyelesaian (opsional)', placeholder: 'Contoh: sensor sudah dikalibrasi ulang' },
        });
        if (note === false) {
            window.location.reload(); // dibatalkan: kembalikan status semula
            return;
        }
    }

    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify({ status: status, resolution_note: note })
    })
    .then(response => response.json())
    .then(data => {
        showToast(data.message, data.success ? 'success' : 'error');
        setTimeout(() => window.location.reload(), 600);
    })
    .catch(() => showToast('Gagal memperbarui status alert.', 'error'));
}
</script>
@endsection
