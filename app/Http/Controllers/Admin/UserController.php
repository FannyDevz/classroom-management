<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public const ROLES = ['siswa' => 'Siswa', 'guru' => 'Guru', 'admin' => 'Admin'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $users = User::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('institution', 'like', "%{$q}%")))
            ->when(isset(self::ROLES[$request->query('role')]), fn ($w) => $w->where('role', $request->query('role')))
            ->when($request->query('status') === 'nonaktif', fn ($w) => $w->whereNotNull('suspended_at'))
            ->when($request->query('status') === 'aktif', fn ($w) => $w->whereNull('suspended_at'))
            ->when($request->query('status') === 'belum_verifikasi', fn ($w) => $w->whereNull('email_verified_at'))
            ->withCount(['teachingClassrooms', 'joinedClassrooms'])
            ->orderBy($request->query('sort') === 'nama' ? 'name' : 'created_at', $request->query('sort') === 'nama' ? 'asc' : 'desc')
            ->paginate(20)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => self::ROLES, 'counts' => User::selectRaw('role, count(*) n')->groupBy('role')->pluck('n', 'role')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['required', 'string', 'min:8'],
            'institution' => ['nullable', 'string', 'max:150'],
        ]);
        $user = User::create($data);
        if ($request->boolean('verified', true)) {
            $user->forceFill(['email_verified_at' => now()])->save();
        } else {
            rescue(fn () => $user->sendEmailVerificationNotification(), report: true);
        }

        return back()->with('ok', __('Akun :name dibuat.', ['name' => $user->name]));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'institution' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);
        if ($user->is($request->user()) && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => __('Kamu tidak bisa menurunkan peranmu sendiri.')]);
        }
        if ($user->isAdmin() && $data['role'] !== 'admin' && $this->lastAdmin($user)) {
            return back()->withErrors(['role' => __('Minimal harus ada satu admin aktif.')]);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = $request->boolean('verified') ? now() : null;
        }
        $user->save();

        return back()->with('ok', __('Akun :name diperbarui.', ['name' => $user->name]));
    }

    public function toggleSuspend(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('Kamu tidak bisa menonaktifkan akunmu sendiri.')]);
        }
        if (! $user->isSuspended() && $user->isAdmin() && $this->lastAdmin($user)) {
            return back()->withErrors(['user' => __('Minimal harus ada satu admin aktif.')]);
        }
        $user->forceFill(['suspended_at' => $user->isSuspended() ? null : now()])->save();

        return back()->with('ok', $user->isSuspended() ? __('Akun :name dinonaktifkan.', ['name' => $user->name]) : __('Akun :name diaktifkan kembali.', ['name' => $user->name]));
    }

    public function verify(User $user)
    {
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

        return back()->with('ok', __('Email :name ditandai terverifikasi.', ['name' => $user->name]));
    }

    public function sendReset(User $user)
    {
        $status = rescue(fn () => Password::sendResetLink(['email' => $user->email]), Password::RESET_THROTTLED, report: true);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('ok', __('Tautan atur ulang kata sandi dikirim ke :email.', ['email' => $user->email]))
            : back()->withErrors(['user' => __('Gagal mengirim email. Coba lagi beberapa saat lagi.')]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('Kamu tidak bisa menghapus akunmu sendiri.')]);
        }
        if ($user->isAdmin() && $this->lastAdmin($user)) {
            return back()->withErrors(['user' => __('Minimal harus ada satu admin aktif.')]);
        }
        if ($user->teachingClassrooms()->exists()) {
            return back()->withErrors(['user' => __(':name masih mengajar :n kelas. Pindahkan atau hapus kelasnya dulu.', ['name' => $user->name, 'n' => $user->teachingClassrooms()->count()])]);
        }
        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
        }
        $name = $user->name;
        $user->delete();

        return back()->with('ok', __('Akun :name dihapus.', ['name' => $name]));
    }

    /** Masuk sebagai pengguna lain (untuk membantu/mengecek), bisa kembali ke akun admin. */
    public function impersonate(Request $request, User $user)
    {
        if ($user->is($request->user()) || $user->isAdmin()) {
            return back()->withErrors(['user' => __('Tidak bisa masuk sebagai akun admin.')]);
        }
        $adminId = $request->user()->id;
        Auth::guard('web')->login($user);
        $request->session()->put('impersonator_id', $adminId);
        $request->session()->forget('password_hash_web');

        return redirect()->route('dashboard')->with('ok', __('Kamu sekarang masuk sebagai :name.', ['name' => $user->name]));
    }

    private function lastAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')->whereNull('suspended_at')->whereKeyNot($user->id)->exists();
    }
}
