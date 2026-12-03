<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'institution', 'bio', 'avatar_path', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Bahasa email/notifikasi mengikuti pilihan user. */
    public function preferredLocale(): string
    {
        return $this->locale ?: config('app.locale');
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? route('avatar', [$this, 'v' => $this->updated_at?->timestamp]) : null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyEmailId);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordId($token));
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    public function teachingClassrooms()
    {
        return $this->hasMany(Classroom::class, 'teacher_id');
    }

    public function joinedClassrooms()
    {
        return $this->belongsToMany(Classroom::class, 'classroom_student', 'student_id')->withTimestamps();
    }

    /** Guru pemilik kelas atau siswa anggota kelas. */
    public function canAccess(Classroom $classroom): bool
    {
        if ($this->isGuru()) {
            return $classroom->teacher_id === $this->id;
        }

        return $classroom->students()->whereKey($this->id)->exists();
    }
}
