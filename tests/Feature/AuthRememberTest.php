<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthRememberTest extends TestCase
{
    use RefreshDatabase;

    public function test_remember_me_issues_recaller_cookie_and_stores_token(): void
    {
        $user = User::factory()->create([
            'email' => 'peserta@example.com',
            'password' => 'rahasia123',
            'role' => User::ROLE_PESERTA,
            'status' => 'aktif',
            'remember_token' => null,
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'rahasia123',
            'remember' => '1',
        ]);

        $response->assertRedirect();
        $response->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_without_remember_me_does_not_issue_recaller_cookie(): void
    {
        $user = User::factory()->create([
            'email' => 'peserta@example.com',
            'password' => 'rahasia123',
            'role' => User::ROLE_PESERTA,
            'status' => 'aktif',
            'remember_token' => null,
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect();
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->remember_token);
    }
}
