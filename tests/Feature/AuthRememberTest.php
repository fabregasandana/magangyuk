<?php

namespace Tests\Feature;

use App\Models\DataDiri;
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

        $nik = $this->buatDataDiri($user);

        $response = $this->post(route('login'), [
            'email' => $nik,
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

        $nik = $this->buatDataDiri($user);

        $response = $this->post(route('login'), [
            'email' => $nik,
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect();
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->remember_token);
    }

    private function buatDataDiri(User $user): string
    {
        $nik = '1273'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT);

        DataDiri::create([
            'user_id' => $user->id,
            'nik' => $nik,
            'nama_lengkap' => $user->nama_lengkap,
            'tempat_lahir' => 'Medan',
            'tanggal_lahir' => '2003-03-12',
            'alamat' => 'Jl. Dr. Mansyur No. 12, Medan',
            'jenis_kelamin' => 'L',
            'email' => $user->email,
            'no_hp' => '0813000'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
        ]);

        return $nik;
    }
}
