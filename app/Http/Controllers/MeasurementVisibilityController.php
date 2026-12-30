<?php

namespace App\Http\Controllers;

use App\Models\Measurement;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MeasurementVisibilityController extends Controller
{
    private const ACCESS_KEY_FILE = 'measurement-access.key';

    private const SESSION_KEY = 'measurement_visibility_access';

    public function show(Request $request): Response
    {
        $unlocked = $this->isUnlocked($request);
        $visibleFrom = $unlocked ? Measurement::visibleFrom() : '';

        return response()->view('dashboard.settings.measurement-visibility', [
            'unlocked' => $unlocked,
            'visibleFrom' => $visibleFrom === '' ? '' : CarbonImmutable::parse($visibleFrom, 'UTC')
                ->timezone(Measurement::VISIBILITY_TIMEZONE)->format('Y-m-d\TH:i'),
        ])->withHeaders(['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $key = $this->accessKey($request);
        $data = $request->validate(['password' => ['required', 'string', 'max:128']]);
        $attemptKey = 'measurement-visibility:'.$request->user()->getAuthIdentifier();

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            throw ValidationException::withMessages(['password' => 'Terlalu banyak percobaan. Coba lagi dalam satu menit.']);
        }

        $matches = Hash::isHashed($key)
            ? Hash::check($data['password'], $key)
            : hash_equals($key, $data['password']);

        if (! $matches) {
            RateLimiter::hit($attemptKey);

            throw ValidationException::withMessages(['password' => 'Kode developer salah.']);
        }

        RateLimiter::clear($attemptKey);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $this->accessToken($request, $key));

        return redirect()->route('settings.measurementVisibility');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($this->isUnlocked($request), 404);

        $data = $request->validate([
            'visible_from' => ['present', 'nullable', 'date_format:Y-m-d\TH:i'],
        ], [
            'visible_from.date_format' => 'Masukkan tanggal dan jam WIB yang valid.',
        ]);

        $from = isset($data['visible_from']) ? str_replace('T', ' ', $data['visible_from']) : 'off';
        File::replace(Storage::disk('local')->path(Measurement::VISIBLE_FROM_FILE), $from.PHP_EOL);

        return redirect()->route('settings.measurementVisibility')->with('success', 'Batas waktu disimpan.');
    }

    private function accessKey(Request $request): string
    {
        abort_unless($request->user()?->is_active, 404);

        $disk = Storage::disk('developer');
        abort_unless($disk->exists(self::ACCESS_KEY_FILE), 404);

        $key = trim($disk->get(self::ACCESS_KEY_FILE));
        abort_if($key === '', 404);

        return $key;
    }

    private function isUnlocked(Request $request): bool
    {
        return hash_equals(
            $this->accessToken($request, $this->accessKey($request)),
            (string) $request->session()->get(self::SESSION_KEY, ''),
        );
    }

    private function accessToken(Request $request, string $key): string
    {
        return hash_hmac('sha256', (string) $request->user()->getAuthIdentifier(), $key);
    }
}
