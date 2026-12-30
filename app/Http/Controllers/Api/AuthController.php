<?php

namespace App\Http\Controllers\Api;

use App\Http\Middleware\PeriodeAktif;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Http\Controllers\Api\BaseController as BaseController;

class AuthController extends BaseController
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors(), 400);
        }

        // Sama dengan login web: maksimal 5 kali gagal per menit untuk tiap email + IP.
        $kunci = 'login-api:' . Str::transliterate(Str::lower($request->email)) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return $this->sendError('Terlalu banyak percobaan login. Coba lagi dalam ' . RateLimiter::availableIn($kunci) . ' detik.', ['error' => 'Too many attempts'], 429);
        }

        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            RateLimiter::clear($kunci);
            $user = Auth::user();
            if ($user->role === 'ADMIN' && ! $user->bolehMasuk()) {
                Auth::logout();

                return $this->sendError(PeriodeAktif::pesan($user), ['error' => 'Periode berakhir'], 403);
            }
            $token = $user->createToken('YourAppTokenName')->accessToken;

            $response = [
                'token' => $token,
                'id' => $user->id,
                'role' => $user->role,
                'email' => $user->email,
            ];

            return $this->sendResponse($response, 'User login successfully.');
        } else {
            RateLimiter::hit($kunci);

            return $this->sendError('Unauthorised.', ['error' => 'Unauthorised']);
        }
    }
}
