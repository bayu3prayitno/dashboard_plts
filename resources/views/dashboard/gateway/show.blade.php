@extends('layouts.app')

@use('App\Support\Format')

@section('title', $gateway->name.' - OmahIoT')

@section('content')
    {{-- Judul halaman --}}
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3 px-1">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold break-words sm:text-3xl">{{ $gateway->name }}</h1>
            <p class="mt-1 text-sm text-muted">Status penerima LoRa, koneksi broker MQTT, dan koneksi server.</p>
        </div>
        {{-- HP: tombol selebar layar agar mudah dipencet --}}
        <div class="flex w-full gap-2 sm:w-auto">
            <a href="{{ route('gateway.edit', $gateway) }}" class="btn btn-outline flex-1 bg-white sm:flex-none">
                <x-icon name="pencil" :size="15" /> Ubah identitas
            </a>
            <button type="button" onclick="deleteResource(@js(route('gateway.delete', $gateway)), { title: 'Hapus gateway?', confirmText: @js('Gateway '.$gateway->name.' akan dihapus permanen.'), redirect: @js(route('gateway.index')) })" class="btn btn-outline flex-1 bg-white text-red-600 sm:flex-none">Hapus</button>
        </div>
    </div>

    {{-- Status: 1 kolom di HP, 2 kolom di layar kecil (kartu ke-3 melebar), 3 kolom mulai tablet --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
        <section class="card">
            <div class="flex items-center gap-2 text-sm text-muted"><x-icon name="server" :size="16" /> Broker MQTT</div>
            <div class="mt-3"><x-mqtt-status :status="$gateway->mqtt_status" badge /></div>
            <p class="mt-2 text-xs text-muted">Koneksi subscriber server ke broker</p>
        </section>
        <section class="card">
            <div class="flex items-center gap-2 text-sm text-muted"><x-icon name="globe" :size="16" /> Koneksi Gateway</div>
            <div class="mt-3"><x-status-badge :status="$gateway->internet_status" /></div>
            <p class="mt-2 text-xs text-muted">Ada paket dari node dalam {{ \App\Models\Gateway::connectionTimeoutMinutes() }} menit terakhir (Offline Timeout)</p>
        </section>
        <section class="card sm:col-span-2 md:col-span-1">
            <div class="flex items-center gap-2 text-sm text-muted"><x-icon name="clock" :size="16" /> Komunikasi terakhir</div>
            <p class="mt-3 text-xl font-semibold">{{ Format::relTime($gateway->last_seen_at) }}</p>
            @if($gateway->last_seen_at)
                <p class="mt-2 text-xs text-muted">{{ $gateway->last_seen_at->timezone(\App\Http\Controllers\DashboardController::tz())->translatedFormat('d M Y, H:i') }} {{ \App\Http\Controllers\DashboardController::tz() }}</p>
            @endif
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
        {{-- Identitas --}}
        <section class="card">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Identitas</h2>
            </div>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="shrink-0 text-muted">Nama</dt>
                    <dd class="text-right font-medium break-all">{{ $gateway->name }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="shrink-0 text-muted">Kode Gateway</dt>
                    <dd class="text-right font-medium break-all">{{ $gateway->gateway_code }}</dd>
                </div>
                {{-- Sengaja bentuk blok: bentuk singkat berkurung tidak bisa dicampur dengan bentuk blok di satu file --}}
                @php $topicPrefix = 'vpp/'.$gateway->gateway_code.'/'; @endphp
                <div>
                    <dt class="text-muted">Topic MQTT</dt>
                    <dd class="mt-1.5 flex items-center gap-2 rounded bg-canvas/60 p-2.5">
                        <span class="flex-1 font-mono text-xs break-all">{{ $topicPrefix }}<span class="text-muted">node{node_id}</span></span>
                        <button type="button" onclick="copyTopicPrefix(@js($topicPrefix))" class="shrink-0 rounded p-1 text-muted hover:bg-white hover:text-primary" title="Salin {{ $topicPrefix }}" aria-label="Salin topic MQTT">
                            <x-icon name="copy" :size="15" />
                        </button>
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Node terhubung --}}
        <section class="card xl:col-span-2">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Node Terhubung</h2>
            </div>

            {{-- Nilai sinyal diformat sekali, dipakai daftar mobile dan tabel --}}
            @php
                $nodes = $devices->map(fn ($item) => [
                    'device' => $item['device'],
                    'rssi' => $item['latest']?->rssi !== null ? $item['latest']->rssi.' dBm' : '—',
                    'snr' => $item['latest'] ? Format::num((float) $item['latest']->snr, 1).' dB' : '—',
                    'loss' => $item['latest'] ? Format::num((float) $item['latest']->packet_loss, 1).' %' : '—',
                    'seen' => Format::relTime($item['device']->last_seen_at),
                ]);
            @endphp

            {{-- Mobile: daftar node (tabel 6 kolom tidak muat di layar sempit) --}}
            <ul class="divide-y divide-line md:hidden">
                @forelse ($nodes as $node)
                    <li class="py-3 first:pt-0 last:pb-0">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('devices.show', $node['device']) }}" class="block truncate font-medium hover:text-primary hover:underline">{{ $node['device']->name }}</a>
                                <p class="text-xs text-muted">{{ $node['seen'] }}</p>
                            </div>
                            <x-status-badge :status="$node['device']->status()" class="shrink-0" />
                        </div>
                        <dl class="mt-2 grid grid-cols-3 gap-2 text-sm">
                            @foreach (['RSSI' => 'rssi', 'SNR' => 'snr', 'Packet loss' => 'loss'] as $label => $key)
                                <div class="rounded-lg bg-canvas/60 px-2.5 py-1.5">
                                    <dt class="text-xs text-muted">{{ $label }}</dt>
                                    <dd class="font-medium tabular-nums whitespace-nowrap">{{ $node[$key] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </li>
                @empty
                    <li class="py-4 text-center text-sm text-muted">Belum ada node yang terhubung ke gateway ini.</li>
                @endforelse
            </ul>

            {{-- Tablet ke atas: tabel, bisa digeser bila kolom tidak muat --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-line text-xs text-muted">
                            @foreach (['Node', 'Status', 'RSSI', 'SNR', 'Packet loss', 'Data terakhir'] as $h)
                                <th class="px-3 py-2.5 font-medium whitespace-nowrap">{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($nodes as $node)
                            <tr>
                                <td class="px-3 py-3 align-middle"><a href="{{ route('devices.show', $node['device']) }}" class="font-medium hover:text-primary hover:underline">{{ $node['device']->name }}</a></td>
                                <td class="px-3 py-3 align-middle"><x-status-badge :status="$node['device']->status()" /></td>
                                <td class="px-3 py-3 align-middle tabular-nums whitespace-nowrap">{{ $node['rssi'] }}</td>
                                <td class="px-3 py-3 align-middle tabular-nums whitespace-nowrap">{{ $node['snr'] }}</td>
                                <td class="px-3 py-3 align-middle tabular-nums whitespace-nowrap">{{ $node['loss'] }}</td>
                                <td class="px-3 py-3 align-middle text-xs whitespace-nowrap text-muted">{{ $node['seen'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-4 text-center text-sm text-muted">Belum ada node yang terhubung ke gateway ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

<script>
function copyTopicPrefix(text) {
    navigator.clipboard.writeText(text)
        .then(() => showToast('Topic disalin: ' + text, 'success'))
        .catch(() => showToast('Gagal menyalin. Salin secara manual.', 'error'));
}
</script>
@endsection

