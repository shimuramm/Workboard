<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        foreach (['/', '/board', '/shares', '/connect', '/settings'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_login_page_is_shown(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_dev_login_signs_in_when_enabled(): void
    {
        config(['workboard.dev_login' => true]);

        $this->post('/dev-login', ['user' => 1])->assertRedirect(route('board'));

        $this->assertAuthenticated();
        $this->assertSame('担当者B', auth()->user()->name);
    }

    public function test_dev_login_is_hidden_when_disabled(): void
    {
        config(['workboard.dev_login' => false]);

        $this->post('/dev-login', ['user' => 0])->assertNotFound();
        $this->assertGuest();
    }

    public function test_google_login_accepts_company_account(): void
    {
        $this->fakeGoogle('member@etb-rights.com', 'etb-rights.com', true);

        $this->get('/auth/google/callback')->assertRedirect(route('board'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'member@etb-rights.com', 'google_id' => 'g-1']);
    }

    public function test_google_login_rejects_other_domain(): void
    {
        $this->fakeGoogle('someone@gmail.com', null, true);

        $this->get('/auth/google/callback')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_login_rejects_spoofed_address_without_hosted_domain(): void
    {
        $this->fakeGoogle('fake@etb-rights.com', null, true);

        $this->get('/auth/google/callback')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_google_login_rejects_unverified_email(): void
    {
        $this->fakeGoogle('member@etb-rights.com', 'etb-rights.com', false);

        $this->get('/auth/google/callback')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_theme_can_be_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings/theme', ['mode' => 'dark', 'accent' => '#ffc400'])->assertSessionHasNoErrors();
        $this->assertSame('dark', $user->fresh()->theme_mode);
        $this->assertSame('#FFC400', $user->fresh()->theme_accent);

        $this->actingAs($user)->put('/settings/theme', ['mode' => 'night', 'accent' => 'red'])->assertSessionHasErrors(['mode', 'accent']);
        $this->assertSame('dark', $user->fresh()->theme_mode);
    }

    private function fakeGoogle(string $email, ?string $hd, bool $verified): void
    {
        config(['workboard.allowed_domain' => 'etb-rights.com']);

        $google = (new GoogleUser)->setRaw(array_filter(['hd' => $hd, 'email_verified' => $verified], fn ($value) => $value !== null))
            ->map(['id' => 'g-1', 'name' => 'メンバー', 'email' => $email, 'avatar' => null]);

        Socialite::shouldReceive('driver->user')->andReturn($google);
    }
}
