<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProctorEvent;
use App\Support\PhotoCleaner;
use App\Support\StorageStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StorageController extends Controller
{
    public function index()
    {
        return view('admin.storage', [
            'totals' => StorageStats::totals(),
            'photoCount' => ProctorEvent::whereNotNull('image_path')->count(),
            'periodic' => ProctorEvent::whereNotNull('image_path')->where('type', 'berkala')->count(),
            'free' => @disk_free_space(Storage::disk('local')->path('')) ?: null,
        ]);
    }

    /** Bersihkan foto pengawasan seluruh sistem yang lebih lama dari N hari. */
    public function cleanup(Request $request)
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'min:0', 'max:3650'],
            'scope' => ['required', Rule::in(['berkala', 'semua'])],
        ]);
        $n = PhotoCleaner::delete(ProctorEvent::where('created_at', '<=', now()->subDays($data['days'])), $data['scope']);

        return back()->with('ok', __(':n foto dihapus.', ['n' => $n]));
    }

    /** Jalankan jadwal "hapus foto otomatis" sekarang juga. */
    public function runSchedule()
    {
        return back()->with('ok', __('Jadwal dijalankan: :n foto dihapus.', ['n' => PhotoCleaner::runSchedule()]));
    }
}
