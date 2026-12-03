<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            // deteksi wajah: off | foto (simpan foto saja) | pelanggaran (foto + dihitung pelanggaran)
            $table->string('face_check', 20)->default('foto');
            // hapus foto otomatis N hari setelah siswa mengumpulkan (null = tidak pernah)
            $table->unsignedSmallInteger('photo_retention_days')->nullable();
            // semua | berkala (foto pelanggaran tetap disimpan)
            $table->string('photo_retention_scope', 20)->default('berkala');
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['face_check', 'photo_retention_days', 'photo_retention_scope']);
        });
    }
};
