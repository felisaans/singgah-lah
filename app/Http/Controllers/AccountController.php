<?php

namespace App\Http\Controllers;

use App\Support\Bi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function update(Request $r): JsonResponse
    {
        $name = trim((string) $r->input('name'));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
            return Bi::invalid(['name' => Bi::NAME]);
        }
        $u = $r->user();
        $u->name = $name;
        $u->save();

        return response()->json(['user' => Bi::user($u)]);
    }

    public function password(Request $r): JsonResponse
    {
        $u = $r->user();
        $new = (string) $r->input('password');

        if (! Hash::check((string) $r->input('old'), $u->password)) {
            return Bi::invalid(['old' => Bi::PW_OLD]);
        }
        if (strlen($new) < 8) {
            return Bi::invalid(['password' => Bi::PW_NEW_MIN]);
        }
        if (strlen($new) > 72) {
            return Bi::invalid(['password' => Bi::PW_MAX]);
        }
        $u->password = $new;
        $u->save();
        $r->session()->regenerate();

        return response()->json(['ok' => true, 'csrf' => csrf_token()]);
    }
}
