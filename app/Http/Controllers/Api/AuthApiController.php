<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthApiController extends Controller
{
    public function login(Request $request)
    {
        // Anti-bot honeypot check
        if ($request->filled('_hp_security_check')) {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan tidak valid.',
            ], 422);
        }

        $throttleKey = Str::transliterate(Str::lower($request->input('email', 'guest')) . '|' . $request->ip());

        // Anti brute-force: max 5 failed attempts per minute
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            Log::warning('API Login rate limit exceeded', [
                'email' => $request->input('email'),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik.",
                'retry_after' => $seconds,
            ], 429);
        }

        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            Log::notice('API Failed login attempt', [
                'email' => $validated['email'],
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi yang Anda masukkan salah.',
            ], 401);
        }

        RateLimiter::clear($throttleKey);

        $deviceName = $validated['device_name'] ?? 'Android APK';
        $token = $user->createToken($deviceName, [$user->role])->plainTextToken;

        Log::info('API Login successful', [
            'user_id' => $user->id,
            'role' => $user->role,
            'device' => $deviceName,
            'ip' => $request->ip(),
        ]);

        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone' => $user->phone,
            ],
            'settings' => [
                'driver_rate_per_km' => $ratePerKm,
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone' => $user->phone,
            ],
            'settings' => [
                'driver_rate_per_km' => $ratePerKm,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }
}
