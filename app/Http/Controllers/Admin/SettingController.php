<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => Setting::all_()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'default_face_check' => ['required', Rule::in(array_keys(Exam::FACE_MODES))],
            'default_max_warnings' => ['required', 'integer', 'min:1', 'max:20'],
            'default_snapshot_interval' => ['required', 'integer', 'min:10', 'max:3600'],
            'default_photo_retention_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'default_photo_retention_scope' => ['required', Rule::in(['berkala', 'semua'])],
        ]);
        $data['registration_open'] = $request->boolean('registration_open') ? '1' : '0';
        $data['teacher_registration'] = $request->boolean('teacher_registration') ? '1' : '0';
        Setting::put($data);

        return back()->with('ok', __('Pengaturan sistem disimpan.'));
    }
}
