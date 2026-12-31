<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('profile.edit'));

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    /** @return array<string, array{0: string|null}> */
    public static function rememberTokens(): array
    {
        return ['with token' => ['existing-remember-token'], 'without token' => [null]];
    }

    #[DataProvider('rememberTokens')]
    public function test_user_can_delete_their_account(?string $rememberToken): void
    {
        $user = User::factory()->create(['remember_token' => $rememberToken]);

        $response = $this
            ->actingAs($user)
            ->delete(route('profile.destroy'), [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_a_company_member_cannot_delete_their_account(): void
    {
        $user = User::factory()->create();
        $tenant = DB::table('tenants')->insertGetId(['name' => 'Deletion protection', 'slug' => 'deletion-protection']);
        DB::table('memberships')->insert(['tenant_id' => $tenant, 'user_id' => $user->id, 'role' => 'owner']);

        $this->actingAs($user)->from(route('profile.edit'))->delete(route('profile.destroy'), [
            'password' => 'password',
        ])->assertSessionHasErrors('password')->assertRedirect(route('profile.edit'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh());
        $this->assertDatabaseHas('memberships', ['tenant_id' => $tenant, 'user_id' => $user->id]);
    }

    public function test_the_last_platform_owner_cannot_delete_their_account(): void
    {
        // Los cambios de estas cuentas sintéticas se revierten al terminar la prueba.
        DB::table('users')->where('platform_owner', true)->update(['platform_owner' => false]);
        $user = User::factory()->create();
        $user->forceFill(['platform_owner' => true])->save();

        $this->actingAs($user)->from(route('profile.edit'))->delete(route('profile.destroy'), [
            'password' => 'password',
        ])->assertSessionHasErrors('password')->assertRedirect(route('profile.edit'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->platform_owner);
    }

    public function test_historical_references_prevent_deletion_without_logging_out(): void
    {
        $user = User::factory()->create();
        $tenant = DB::table('tenants')->insertGetId(['name' => 'History protection', 'slug' => 'deletion-history']);
        DB::select("select set_config('app.tenant_id', ?, true)", [(string) $tenant]);
        DB::table('audit_entries')->insert(['tenant_id' => $tenant, 'actor_id' => $user->id, 'action' => 'synthetic_history', 'reference' => '']);

        $this->actingAs($user)->from(route('profile.edit'))->delete(route('profile.destroy'), [
            'password' => 'password',
        ])->assertSessionHasErrors('password')->assertRedirect(route('profile.edit'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh());
        $this->assertDatabaseHas('audit_entries', ['tenant_id' => $tenant, 'actor_id' => $user->id]);
    }

    public function test_correct_password_must_be_provided_to_delete_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh());
    }
}
