<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_recharge_and_open_a_restricted_account(): void
    {
        Setting::set('app.installed', true);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.users.create'))->assertOk();
        $this->post(route('admin.users.store'), ['name' => 'Operator', 'email' => 'operator@example.test', 'password' => 'Example-password', 'role' => 'pop-in-charge', 'credit_limit' => 0, 'is_active' => 1])->assertSessionHasNoErrors();
        $user = User::where('email', 'operator@example.test')->firstOrFail();
        $this->get(route('admin.users.show', $user))->assertOk();
        foreach (['permissions', 'plans', 'zones'] as $section) {
            $this->get(route('admin.users.access', [$user, $section]))->assertOk();
        }
        $this->put(route('admin.users.access.save', [$user, 'permissions']), ['selected' => ['account.balance']])->assertSessionHasNoErrors();
        $entry = ['reference' => (string) Str::uuid(), 'action' => 'credit', 'amount' => '12.34', 'remarks' => 'Cash received', 'method' => 'cash'];
        $this->post(route('admin.users.recharge', $user), $entry)->assertSessionHasNoErrors();
        $this->post(route('admin.users.recharge', $user), $entry)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('user_balance_entries', 1);
        $this->post(route('admin.users.login', $user))->assertRedirect(route('admin.operator'));
        $this->get(route('admin.operator'))->assertOk()->assertSee('12.34');
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->post(route('admin.return-admin'))->assertRedirect(route('admin.users.index'));
        $this->assertAuthenticatedAs($admin);
    }
}
