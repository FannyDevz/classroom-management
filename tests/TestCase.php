<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Ganti user = sesi baru (AuthenticateSession menyimpan hash sandi user sebelumnya). */
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        if (auth()->guard($guard)->user()?->getAuthIdentifier() !== $user->getAuthIdentifier()) {
            $this->flushSession();
        }

        return parent::actingAs($user, $guard);
    }

    /** Symfony mengirim Accept-Language: en-us secara default; uji memakai bahasa bawaan (id). */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Accept-Language', 'id');
    }
}
