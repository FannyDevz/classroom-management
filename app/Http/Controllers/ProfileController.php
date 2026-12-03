<?php

namespace App\Http\Controllers;

use App\Support\Webp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $stats = $user->isGuru()
            ? [__('Kelas') => $user->teachingClassrooms()->count(), __('Siswa (jamak)') => \DB::table('classroom_student')->whereIn('classroom_id', $user->teachingClassrooms()->select('id'))->distinct('student_id')->count('student_id'), __('Ujian') => \App\Models\Exam::whereIn('classroom_id', $user->teachingClassrooms()->select('id'))->count()]
            : [__('Kelas') => $user->joinedClassrooms()->count(), __('Tugas dikumpulkan') => \App\Models\Submission::where('student_id', $user->id)->whereNotNull('submitted_at')->count(), __('Ujian selesai') => \App\Models\ExamAttempt::where('student_id', $user->id)->whereNotNull('submitted_at')->count()];

        return view('profile.show', compact('user', 'stats'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'institution' => ['nullable', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $emailChanged = $data['email'] !== $user->email;
        $user->fill($data);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);
            }

            return redirect()->route('verification.notice')->with('ok', __('Email diganti. Verifikasi alamat baru untuk melanjutkan.'));
        }

        return back()->with('ok', __('Profil disimpan.'));
    }

    public function avatar(Request $request)
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,bmp', 'max:5120']]);
        $user = $request->user();
        $path = Webp::storeSquare($request->file('avatar'), 'avatars/'.$user->id.'-'.Str::random(8).'.webp');
        abort_unless($path, 422, __('Gambar tidak bisa dibaca.'));

        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
        }
        $user->update(['avatar_path' => $path]);

        return back()->with('ok', __('Foto profil diperbarui.'));
    }

    public function removeAvatar(Request $request)
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return back()->with('ok', __('Foto profil dihapus.'));
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);
        $request->user()->update(['password' => $request->input('password')]);
        Auth::logoutOtherDevices($request->input('password'));

        return back()->with('ok', __('Kata sandi diganti. Sesi di perangkat lain sudah dikeluarkan.'));
    }

    public function destroy(Request $request)
    {
        $request->validate(['password_delete' => ['required', 'current_password']], ['password_delete.current_password' => __('Kata sandi salah.')]);
        $user = $request->user();
        Auth::logout();
        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
        }
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('ok', __('Akun dihapus.'));
    }
}
