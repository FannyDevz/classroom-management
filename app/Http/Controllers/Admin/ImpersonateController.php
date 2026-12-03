<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonateController extends Controller
{
    /** Kembali ke akun admin setelah "masuk sebagai". */
    public function leave(Request $request)
    {
        $admin = User::where('role', 'admin')->find($request->session()->pull('impersonator_id'));
        abort_unless($admin, 403);
        Auth::guard('web')->login($admin);
        $request->session()->forget('password_hash_web');

        return redirect()->route('admin.users.index')->with('ok', __('Kembali ke akun admin.'));
    }
}
