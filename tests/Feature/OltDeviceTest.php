<?php

namespace Tests\Feature;

use App\Models\OltDevice;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * OLT add/edit: the Management Protocol selector (SNMP / Telnet / Web) drives
 * which credential block is shown and which fields are required — the server
 * enforces the same rules (OltController::validated).
 */
class OltDeviceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('app.installed', true);
        $this->actingAs(User::factory()->create());
    }

    public function test_create_form_offers_all_three_protocols_with_dynamic_sections(): void
    {
        $this->get(route('admin.olt.create'))->assertOk()
            ->assertSee('name="connection_protocol"', false)
            ->assertSee('x-model="proto"', false)
            ->assertSee("proto === 'snmp'", false)
            ->assertSee("proto === 'telnet'", false)
            ->assertSee("proto === 'web'", false)
            ->assertSee('Telnet Settings');
    }

    public function test_store_requires_credentials_for_the_selected_protocol(): void
    {
        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-1', 'host' => '10.0.0.9',
            'connection_protocol' => 'telnet', 'web_protocol' => 'http',
        ])->assertSessionHasErrors(['telnet_port', 'telnet_username', 'telnet_password']);

        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-1', 'host' => '10.0.0.9',
            'connection_protocol' => 'web', 'web_protocol' => 'http', 'web_port' => 80,
        ])->assertSessionHasErrors(['web_username', 'web_password']);

        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-1', 'host' => '10.0.0.9',
            'connection_protocol' => 'snmp', 'web_protocol' => 'http', 'snmp_version' => '2c',
        ])->assertSessionHasErrors(['snmp_port', 'snmp_community']);
    }

    public function test_store_creates_an_olt_for_each_protocol(): void
    {
        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-Telnet', 'host' => '10.0.0.1',
            'connection_protocol' => 'telnet', 'web_protocol' => 'http',
            'telnet_port' => 2323, 'telnet_username' => 'admin', 'telnet_password' => 'secret123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.olt.index'));

        $olt = OltDevice::where('name', 'OLT-Telnet')->firstOrFail();
        $this->assertSame('telnet', $olt->connection_protocol);
        $this->assertSame(2323, $olt->telnet_port);
        $this->assertSame('admin', $olt->telnet_username);
        $this->assertSame('secret123', $olt->telnet_password);

        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-SNMP', 'host' => '10.0.0.2',
            'connection_protocol' => 'snmp', 'web_protocol' => 'http',
            'snmp_port' => 161, 'snmp_version' => '2c', 'snmp_community' => 'private',
        ])->assertSessionHasNoErrors();

        $olt = OltDevice::where('name', 'OLT-SNMP')->firstOrFail();
        $this->assertSame('snmp', $olt->connection_protocol);
        $this->assertSame(161, $olt->snmp_port);
        $this->assertSame('private', $olt->snmp_community);

        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-Web', 'host' => '10.0.0.3',
            'connection_protocol' => 'web', 'web_protocol' => 'https', 'web_port' => 8443,
            'web_username' => 'root', 'web_password' => 'websecret',
        ])->assertSessionHasNoErrors();

        $olt = OltDevice::where('name', 'OLT-Web')->firstOrFail();
        $this->assertSame('web', $olt->connection_protocol);
        $this->assertSame(8443, $olt->web_port);
        $this->assertSame('https', $olt->web_protocol);
        $this->assertSame('websecret', $olt->web_password);
    }

    public function test_store_snmp_v3_requires_security_fields(): void
    {
        $base = [
            'name' => 'OLT-V3', 'host' => '10.0.0.4',
            'connection_protocol' => 'snmp', 'web_protocol' => 'http',
            'snmp_port' => 161, 'snmp_version' => '3',
        ];

        $this->post(route('admin.olt.store'), $base)
            ->assertSessionHasErrors(['snmp_username', 'snmp_security_level']);

        $this->post(route('admin.olt.store'), $base + [
            'snmp_username' => 'mon', 'snmp_security_level' => 'authPriv',
        ])->assertSessionHasErrors([
            'snmp_auth_protocol', 'snmp_auth_password', 'snmp_privacy_protocol', 'snmp_privacy_password',
        ]);

        $this->post(route('admin.olt.store'), $base + [
            'snmp_username' => 'mon', 'snmp_security_level' => 'authPriv',
            'snmp_auth_protocol' => 'SHA', 'snmp_auth_password' => 'authpass123',
            'snmp_privacy_protocol' => 'AES', 'snmp_privacy_password' => 'privpass123',
        ])->assertSessionHasNoErrors();

        $olt = OltDevice::where('name', 'OLT-V3')->firstOrFail();
        $this->assertSame('3', $olt->snmp_version);
        $this->assertSame('mon', $olt->snmp_username);
        $this->assertSame('authpass123', $olt->snmp_auth_password);
        $this->assertSame('privpass123', $olt->snmp_privacy_password);
    }

    public function test_store_accepts_the_gpon_epon_selector(): void
    {
        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-EPON', 'host' => '10.0.0.7',
            'connection_protocol' => 'telnet', 'web_protocol' => 'http', 'pon_type' => 'epon',
            'telnet_port' => 23, 'telnet_username' => 'admin', 'telnet_password' => 'secret123',
        ])->assertSessionHasNoErrors();

        $this->assertSame('epon', OltDevice::where('name', 'OLT-EPON')->firstOrFail()->pon_type);

        // Invalid value rejected
        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-Bad', 'host' => '10.0.0.8',
            'connection_protocol' => 'telnet', 'web_protocol' => 'http', 'pon_type' => 'fiber',
            'telnet_port' => 23, 'telnet_username' => 'admin', 'telnet_password' => 'secret123',
        ])->assertSessionHasErrors('pon_type');

        // Omitted → database default GPON
        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-Default', 'host' => '10.0.0.9',
            'connection_protocol' => 'telnet', 'web_protocol' => 'http',
            'telnet_port' => 23, 'telnet_username' => 'admin', 'telnet_password' => 'secret123',
        ])->assertSessionHasNoErrors();

        $this->assertSame('gpon', OltDevice::where('name', 'OLT-Default')->firstOrFail()->pon_type);

        // The create form exposes the selector
        $this->get(route('admin.olt.create'))->assertOk()
            ->assertSee('name="pon_type"', false)
            ->assertSee('EPON');
    }

    public function test_update_can_switch_pon_type(): void
    {
        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-Switch', 'host' => '10.0.0.6',
            'connection_protocol' => 'telnet', 'web_protocol' => 'http', 'pon_type' => 'gpon',
            'telnet_port' => 23, 'telnet_username' => 'admin', 'telnet_password' => 'secret123',
        ])->assertSessionHasNoErrors();

        $olt = OltDevice::where('name', 'OLT-Switch')->firstOrFail();
        $this->assertSame('gpon', $olt->pon_type);

        $this->get(route('admin.olt.edit', $olt))->assertOk()->assertSee('name="pon_type"', false);

        $this->put(route('admin.olt.update', $olt), [
            'name' => $olt->name, 'host' => $olt->host,
            'connection_protocol' => 'telnet', 'web_protocol' => 'http', 'pon_type' => 'epon',
            'telnet_port' => 23, 'telnet_username' => 'admin',
        ])->assertSessionHasNoErrors();

        $this->assertSame('epon', $olt->fresh()->pon_type);
    }

    public function test_update_can_switch_protocol_and_blank_passwords_keep_stored_values(): void
    {
        $this->post(route('admin.olt.store'), [
            'name' => 'OLT-Switch', 'host' => '10.0.0.5',
            'connection_protocol' => 'telnet', 'web_protocol' => 'http',
            'telnet_port' => 23, 'telnet_username' => 'admin', 'telnet_password' => 'secret123',
        ])->assertSessionHasNoErrors();

        $olt = OltDevice::where('name', 'OLT-Switch')->firstOrFail();

        $this->get(route('admin.olt.edit', $olt))->assertOk()
            ->assertSee("proto === 'telnet'", false);

        // Switch telnet -> snmp; telnet credentials are not re-submitted, so they stay.
        $this->put(route('admin.olt.update', $olt), [
            'name' => $olt->name, 'host' => $olt->host,
            'connection_protocol' => 'snmp', 'web_protocol' => 'http',
            'snmp_port' => 161, 'snmp_version' => '2c', 'snmp_community' => 'public',
        ])->assertSessionHasNoErrors();

        $olt->refresh();
        $this->assertSame('snmp', $olt->connection_protocol);
        $this->assertSame('secret123', $olt->telnet_password);
        $this->assertSame('admin', $olt->telnet_username);
        $this->assertSame('public', $olt->snmp_community);

        // Switching back to telnet re-requires the username; the stored password stays.
        $this->put(route('admin.olt.update', $olt), [
            'name' => $olt->name, 'host' => $olt->host,
            'connection_protocol' => 'telnet', 'web_protocol' => 'http',
            'telnet_port' => 23,
        ])->assertSessionHasErrors('telnet_username');

        $olt->refresh();
        $this->assertSame('secret123', $olt->telnet_password);

        // Switching to web — never stored — demands both username and password.
        $this->put(route('admin.olt.update', $olt), [
            'name' => $olt->name, 'host' => $olt->host,
            'connection_protocol' => 'web', 'web_protocol' => 'http', 'web_port' => 80,
        ])->assertSessionHasErrors(['web_username', 'web_password']);
    }
}
