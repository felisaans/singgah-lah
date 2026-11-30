<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Bi;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(Request $r): JsonResponse
    {
        $name = trim((string) $r->input('name'));
        $email = strtolower(trim((string) $r->input('email')));
        $pw = (string) $r->input('password');

        $err = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
            $err['name'] = Bi::NAME;
        }
        if (! preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $email) || mb_strlen($email) > 191) {
            $err['email'] = Bi::EMAIL_INVALID;
        } elseif (User::where('email', $email)->exists()) {
            $err['email'] = Bi::EMAIL_TAKEN;
        }
        if (strlen($pw) < 8) {
            $err['password'] = Bi::PW_MIN;
        } elseif (strlen($pw) > 72) {
            $err['password'] = Bi::PW_MAX;
        }
        if ($err) {
            return Bi::invalid($err);
        }

        try {
            $u = User::create(['name' => $name, 'email' => $email, 'password' => $pw]); // role selalu 'user'
        } catch (QueryException) {
            return Bi::invalid(['email' => Bi::EMAIL_TAKEN]);
        }

        Auth::login($u);
        $r->session()->regenerate();

        return response()->json(['user' => Bi::user($u), 'csrf' => csrf_token()]);
    }

    public function login(Request $r): JsonResponse
    {
        $email = strtolower(trim((string) $r->input('email')));
        $pw = (string) $r->input('password');

        if (! Auth::attempt(['email' => $email, 'password' => $pw])) {
            return Bi::invalid([], 'generic'); // pesan selalu generik
        }
        $r->session()->regenerate();

        return response()->json(['user' => Bi::user(Auth::user()), 'csrf' => csrf_token()]);
    }

    public function logout(Request $r): JsonResponse
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return response()->json(['ok' => true, 'csrf' => csrf_token()]);
    }
}
