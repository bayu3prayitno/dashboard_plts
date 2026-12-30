@extends('layouts.app')

@section('title', $unlocked ? 'Batas Tampilan Sensor' : 'Akses Terbatas')
@section('page-title', $unlocked ? 'Batas Tampilan Sensor' : 'Akses Terbatas')

@section('content')
    <section class="card max-w-xl p-6">
        @if ($unlocked)
            <form method="POST" action="{{ route('settings.measurementVisibility.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="visible_from" class="mb-2 block text-sm font-semibold text-ink">Tampilkan Data Sensor Mulai (WIB)</label>
                    <input id="visible_from" type="datetime-local" name="visible_from" value="{{ old('visible_from', $visibleFrom) }}"
                           aria-describedby="visible_from_hint" class="w-full rounded-xl border border-line bg-white px-3 py-2.5 text-sm text-ink">
                    <p id="visible_from_hint" class="mt-1.5 text-xs text-muted">Kosongkan untuk menampilkan seluruh riwayat.</p>
                    @error('visible_from')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        @else
            <form method="POST" action="{{ route('settings.measurementVisibility.unlock') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="developer_password" class="mb-2 block text-sm font-semibold text-ink">Kode Developer</label>
                    <input id="developer_password" type="password" name="password" autocomplete="off" required
                           class="w-full rounded-xl border border-line bg-white px-3 py-2.5 text-sm text-ink">
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn btn-primary">Buka Pengaturan</button>
            </form>
        @endif
    </section>
@endsection
