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

    public function test_header_only_shows_the_signed_in_users_unread_notifications(): void
    {
        Setting::set('app.installed', true);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
        \Illuminate\Support\Facades\Schema::drop('broadcast_notifications');

        foreach ([$admin->getMorphClass() => 'Admin message', \App\Models\Customer::class => 'Customer message'] as $type => $title) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'notifiable_type' => $type,
                'notifiable_id' => $admin->id,
                'type' => 'test',
                'data' => json_encode(['title' => $title]),
                'created_at' => now(),
            ]);
        }

        $this->get(route('admin.users.index'))->assertOk()->assertSee('Admin message')->assertDontSee('Customer message');
        \Illuminate\Support\Facades\Schema::drop('notifications');
        $this->get(route('admin.users.index'))->assertOk()->assertDontSee('Admin message');
    }

    public function test_existing_account_can_log_in_when_soft_delete_column_is_missing(): void
    {
        $user = User::factory()->create();
        \Illuminate\Support\Facades\Schema::table('users', fn ($table) => $table->dropColumn('deleted_at'));
        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $user->delete();
        $this->assertNull(User::find($user->id));
    }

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
