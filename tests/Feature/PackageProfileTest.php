<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Router;
use App\Models\RouterProfile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Package Plan -> MikroTik profile workflow: the form loads profiles for the
 * chosen server + protocol, and a plan can be saved with a profile that does
 * not exist on the router yet (it is created there when the router answers).
 */
class PackageProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('app.installed', true);
        $this->actingAs(User::factory()->create());
    }

    /** A router on a closed port: the connection fails immediately. */
    private function offlineRouter(): Router
    {
        return Router::create([
            'name' => 'DIS1',
            'host' => '127.0.0.1',
            'port' => 9,
            'protocol' => 'api',
            'username' => 'maruf',
            'password_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString('secret'),
            'connection_timeout' => 1,
            'is_enabled' => true,
        ]);
    }

    public function test_profile_fetch_endpoint_validates_its_input(): void
    {
        $this->postJson(route('admin.packages.fetch-profiles'), [])->assertStatus(422);

        $this->postJson(route('admin.packages.fetch-profiles'), [
            'router_id' => 999,
            'connection_type' => 'nope',
        ])->assertStatus(422);
    }

    public function test_plan_requires_a_profile_name(): void
    {
        $router = $this->offlineRouter();

        $this->post(route('admin.packages.store'), [
            'name' => '550TK',
            'monthly_price' => 500,
            'speed_mbps' => 40,
            'volume_gb' => 0,
            'validity' => 31,
            'validity_hour' => 0,
            'validity_unit' => 'days',
            'router_id' => $router->id,
            'connection_type' => 'pppoe',
            'profile_name' => '   ',
            'is_active' => 1,
            'privacy' => 'private',
        ])->assertSessionHasErrors('profile_name');

        $this->assertDatabaseMissing('packages', ['name' => '550TK']);
    }

    public function test_plan_is_created_when_the_router_cannot_be_reached(): void
    {
        $router = $this->offlineRouter();

        $response = $this->post(route('admin.packages.store'), [
            'name' => '550TK',
            'monthly_price' => 500,
            'otc' => 0,
            'speed_mbps' => 40,
            'volume_gb' => 0,
            'validity' => 31,
            'validity_hour' => 0,
            'validity_unit' => 'days',
            'router_id' => $router->id,
            'connection_type' => 'pppoe',
            'profile_name' => '550TK',
            'is_active' => 1,
            'privacy' => 'private',
            'color' => '#3b82f6',
        ]);

        $response->assertRedirect(route('admin.packages.index'));

        $package = Package::where('name', '550TK')->firstOrFail();
        $this->assertSame($router->id, $package->router_id);
        $this->assertSame('pppoe', $package->connection_type);
        $this->assertSame(40000, $package->download_speed);

        $profile = RouterProfile::where('router_id', $router->id)->where('name', '550TK')->firstOrFail();
        $this->assertSame('pppoe', $profile->type);
        $this->assertSame($profile->id, $package->router_profile_id);

        $this->assertStringContainsString('could not be reached', session('success'));
    }

    public function test_plan_maps_to_an_existing_router_profile(): void
    {
        $router = $this->offlineRouter();

        // A profile already known locally (as if imported earlier).
        $existing = RouterProfile::create([
            'router_id' => $router->id,
            'name' => '40M-Package',
            'type' => 'pppoe',
            'attributes' => [],
            'is_managed' => true,
        ]);

        $this->post(route('admin.packages.store'), [
            'name' => '40M Plan',
            'monthly_price' => 350,
            'speed_mbps' => 40,
            'validity' => 30,
            'validity_unit' => 'days',
            'router_id' => $router->id,
            'connection_type' => 'pppoe',
            'profile_name' => '40M-Package',
            'is_active' => 1,
            'privacy' => 'private',
        ])->assertRedirect(route('admin.packages.index'));

        $package = Package::where('name', '40M Plan')->firstOrFail();
        $this->assertSame($existing->id, $package->router_profile_id);
    }

    public function test_plan_can_be_remapped_to_another_profile(): void
    {
        $router = $this->offlineRouter();

        $first = RouterProfile::create([
            'router_id' => $router->id,
            'name' => '40M-Package',
            'type' => 'pppoe',
            'attributes' => [],
            'is_managed' => true,
        ]);

        $package = Package::create([
            'name' => '40M Plan',
            'router_id' => $router->id,
            'router_profile_id' => $first->id,
            'connection_type' => 'pppoe',
            'download_speed' => 40000,
            'upload_speed' => 40000,
            'monthly_price' => 350,
            'validity' => 30,
            'validity_unit' => 'days',
            'volume' => 'Unlimited',
            'privacy' => 'private',
            'is_active' => true,
        ]);

        $second = RouterProfile::create([
            'router_id' => $router->id,
            'name' => '80M-Package',
            'type' => 'pppoe',
            'attributes' => [],
            'is_managed' => true,
        ]);

        $this->put(route('admin.packages.update', $package), [
            'name' => '40M Plan',
            'router_id' => $router->id,
            'connection_type' => 'pppoe',
            'profile_name' => '80M-Package',
            'download_speed' => 40000,
            'upload_speed' => 40000,
            'monthly_price' => 350,
            'validity' => 30,
            'validity_unit' => 'days',
            'privacy' => 'private',
        ])->assertRedirect(route('admin.packages.index'));

        $this->assertSame($second->id, $package->fresh()->router_profile_id);
    }
}
