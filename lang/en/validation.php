<?php

// Pesan validasi bahasa Inggris: pakai bawaan framework, tambah nama atribut khusus aplikasi.
// (auth.php & passwords.php bahasa Inggris otomatis memakai file bawaan framework.)
$framework = base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');

return array_merge(file_exists($framework) ? require $framework : [], [
    'attributes' => [
        'name' => 'name', 'email' => 'email', 'password' => 'password', 'current_password' => 'current password',
        'password_delete' => 'password', 'role' => 'role', 'title' => 'title', 'body' => 'content', 'link' => 'link',
        'attachment' => 'attachment', 'due_at' => 'due date', 'max_score' => 'maximum score', 'score' => 'score',
        'feedback' => 'comment', 'code' => 'class code', 'subject' => 'subject', 'description' => 'description',
        'duration_minutes' => 'duration', 'opens_at' => 'opening time', 'closes_at' => 'closing time',
        'max_warnings' => 'warning limit', 'snapshot_interval_seconds' => 'photo interval', 'text' => 'question',
        'points' => 'points', 'file' => 'file', 'avatar' => 'profile photo', 'phone' => 'phone number', 'institution' => 'school/institution',
    ],
]);
