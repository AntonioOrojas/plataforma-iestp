<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Migra y ejecuta RbacSeeder + InstituteSeeder + DemoSeeder una sola vez por corrida. */
    protected bool $seed = true;

    protected function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    protected function as(string $email): static
    {
        return $this->actingAs($this->user($email));
    }
}
