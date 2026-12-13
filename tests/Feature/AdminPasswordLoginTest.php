<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_the_login_page_asks_for_a_password_only(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('name="password"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('Email address')
            ->assertSee('No email address is needed.');
    }

    public function test_the_owner_signs_in_with_the_password_only(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $admin->forceFill(['password' => Hash::make('kings5154')])->save();

        $this->post(route('admin.login.attempt'), ['password' => 'kings5154'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin->fresh());
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $admin->forceFill(['password' => Hash::make('kings5154')])->save();

        $this->post(route('admin.login.attempt'), ['password' => 'not-the-password'])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_an_empty_password_is_rejected(): void
    {
        $this->post(route('admin.login.attempt'), ['password' => ''])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_a_customer_password_cannot_open_the_admin_area(): void
    {
        User::where('is_admin', true)->delete();

        User::factory()->create([
            'email' => 'customer@example.com',
            'password' => Hash::make('kings5154'),
            'is_admin' => false,
        ]);

        $this->post(route('admin.login.attempt'), ['password' => 'kings5154'])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_the_admin_pages_stay_closed_without_a_sign_in(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.company-products.index'))->assertRedirect(route('admin.login'));
    }
}
