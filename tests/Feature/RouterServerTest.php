<?php

namespace Tests\Feature;

use App\Models\Router;
use App\Models\Setting;
use App\Models\User;
use App\Support\RouterSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The Server Mikrotik screen stores dns_name / winbox_port / web_port.
 * Databases that were migrated before those columns existed must heal instead
 * of failing with "insert into routers (...)".
 */
class RouterServerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('app.installed', true);
        $this->actingAs(User::factory()->create());
    }

    public function test_server_columns_are_created_when_the_database_is_outdated(): void
    {
        Schema::table('routers', fn ($table) => $table->dropColumn(['dns_name', 'winbox_port', 'web_port']));
        $this->assertFalse(Schema::hasColumn('routers', 'dns_name'));

        $this->get(route('admin.routers.index'))->assertOk();

        $this->assertTrue(Schema::hasColumn('routers', 'dns_name'));
        $this->assertTrue(Schema::hasColumn('routers', 'winbox_port'));
        $this->assertTrue(Schema::hasColumn('routers', 'web_port'));
    }

    public function test_mikrotik_server_can_be_added_with_empty_optional_fields(): void
    {
        $response = $this->post(route('admin.routers.store'), [
            'name' => 'DIS1',
            'host' => '103.189.247.28',
            'dns_name' => '',
            'protocol' => 'api',
            'port' => 7010,
            'winbox_port' => '',
            'web_port' => '',
            'username' => 'maruf',
            'password' => 'secret-pass',
            'connection_timeout' => 10,
            'is_enabled' => 1,
        ]);

        $response->assertRedirect(route('admin.routers.index'));

        $router = Router::where('name', 'DIS1')->firstOrFail();
        $this->assertSame('103.189.247.28', $router->host);
        $this->assertSame(7010, $router->port);
        $this->assertNull($router->dns_name);
        $this->assertNull($router->winbox_port);
        $this->assertNull($router->web_port);
        $this->assertSame('secret-pass', \Illuminate\Support\Facades\Crypt::decryptString($router->password_encrypted));
    }

    public function test_existing_server_can_be_updated_without_replacing_the_password(): void
    {
        $router = Router::create([
            'name' => 'DIS-SER-1',
            'host' => '103.189.247.28',
            'protocol' => 'api',
            'port' => 7010,
            'username' => 'maruf',
            'password_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString('old-pass'),
            'connection_timeout' => 10,
            'is_enabled' => true,
        ]);

        $this->put(route('admin.routers.update', $router), [
            'name' => 'DIS-SER-1',
            'host' => '103.189.247.29',
            'dns_name' => 'net.disbd.net',
            'protocol' => 'api',
            'port' => 7010,
            'winbox_port' => 8291,
            'web_port' => 8080,
            'username' => 'maruf',
            'password' => '',
            'connection_timeout' => 15,
            'is_enabled' => 1,
        ])->assertRedirect(route('admin.routers.index'));

        $router->refresh();
        $this->assertSame('103.189.247.29', $router->host);
        $this->assertSame('net.disbd.net', $router->dns_name);
        $this->assertSame(8291, $router->winbox_port);
        $this->assertSame('old-pass', \Illuminate\Support\Facades\Crypt::decryptString($router->password_encrypted));
    }

    protected function tearDown(): void
    {
        // Reset the per-request schema guard so tests never reuse a stale check.
        RouterSchema::forgetGuard();

        parent::tearDown();
    }
}
