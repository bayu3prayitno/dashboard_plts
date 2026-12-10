@props(['status', 'badge' => false])

<span {{ $attributes }} data-mqtt-status role="status">
    <span data-mqtt-connected @if ($status !== 'connected') hidden @endif>
        @if ($badge)<x-status-badge status="connected" />@else Terhubung @endif
    </span>
    <span data-mqtt-disconnected @if ($status === 'connected') hidden @endif>
        @if ($badge)<x-status-badge status="disconnected" />@else Terputus @endif
    </span>
</span>

@pushOnce('scripts')
<script>
(() => {
    const indicators = document.querySelectorAll('[data-mqtt-status]');
    let pending = false;

    async function refreshMqttStatus() {
        if (pending || document.hidden) return;
        pending = true;

        try {
            const response = await fetch(@js(route('api.live.mqtt')), {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(3000),
            });
            if (!response.ok) return;

            const { connected } = await response.json();
            if (typeof connected !== 'boolean') return;

            for (const indicator of indicators) {
                indicator.querySelector('[data-mqtt-connected]').hidden = !connected;
                indicator.querySelector('[data-mqtt-disconnected]').hidden = connected;
            }
        } catch {
        } finally {
            pending = false;
        }
    }

    document.addEventListener('visibilitychange', refreshMqttStatus);
    refreshMqttStatus();
    setInterval(refreshMqttStatus, 1000);
})();
</script>
@endPushOnce
