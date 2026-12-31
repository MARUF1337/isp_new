<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterProfile;
use App\Models\Setting;
use App\Models\User;
use App\Services\MikroTik\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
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
    private function configureSuspension(Customer $client): void
    {
        $profile = RouterProfile::create(['router_id'=>$client->router_id,'name'=>'Expired','type'=>'pppoe']);
        \App\Models\Setting::set('expired_profiles', [$client->router_id=>['pppoe'=>$profile->id]], 'setup');
    }

    private function monthlyClient(): Customer
    {
        $this->travelTo(Carbon::parse('2028-01-31 14:37:20'));
        $router = $this->offlineRouter();
        $profile = RouterProfile::create(['router_id'=>$router->id,'name'=>'Plan','type'=>'pppoe']);
        $plan = Package::create(['name'=>'Plan','router_id'=>$router->id,'router_profile_id'=>$profile->id,
            'connection_type'=>'pppoe','download_speed'=>1000,'upload_speed'=>1000,'monthly_price'=>500,'validity'=>7,'validity_unit'=>'days']);
        return Customer::create([
            'customer_id'=>'C-M','full_name'=>'Monthly Client','phone_primary'=>'01700000001',
            'package_id'=>$plan->id,'router_id'=>$router->id,'connection_type'=>'pppoe',
            'zone_id'=>\App\Models\Zone::create(['name'=>'West'])->id,
            'monthly_bill'=>425.50, 'advance_balance'=>600, 'portal_password'=>bcrypt('portal-test'),
            'registration_date'=>today(),'expiration_date'=>'2028-01-01','status'=>'expired',
        ]);
    }

    public function test_full_month_preview_and_pop_debit(): void
    {
        $client = $this->monthlyClient();
        $user = auth()->user();
        $user->assignRole(\Spatie\Permission\Models\Role::findOrCreate('pop-in-charge'));
        $user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('pppoe.users'));
        $user->forceFill(['balance'=>350, 'managed_access'=>true])->save();
        \DB::table('package_user')->insert(['user_id'=>$user->id,'package_id'=>$client->package_id,'sell_price'=>325]);
        \DB::table('user_zone')->insert(['user_id'=>$user->id,'zone_id'=>$client->zone_id]);
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        $data = ['ids'=>[$client->id], 'pending'=>0,'full_month'=>1];
        $url = route('admin.customers.renew-preview');
        $this->get(route('admin.operator'))->assertOk()->assertSee('Full Month');
        $this->post($url,$data+['days'=>2])->assertSessionHasErrors('full_month');
        $preview = $this->post($url,$data)->assertOk()->assertSee('325.00')->assertSee('425.50')->assertSee('2028-02-29');
        $confirm = route('admin.customers.renew-confirm');
        $this->post($confirm,['batch'=>$preview->viewData('batch')])->assertSessionHas('success');
        $this->post($confirm,['batch'=>$preview->viewData('batch')])->assertSessionHas('error');
        $this->assertEquals(25,$user->fresh()->balance);
        $this->assertEquals(600,$client->fresh()->advance_balance);
        $this->assertSame('14:37:00',$client->fresh()->expiration_time);
        $preview = $this->post($url,$data)->assertOk();
        $this->post($confirm,['batch'=>$preview->viewData('batch')])->assertSessionHas('error');
        $this->assertDatabaseCount('payments',1);
        $this->assertDatabaseCount('user_balance_entries',1);
    }

    public function test_super_admin_full_month_does_not_debit_any_wallet(): void
    {
        $client = $this->monthlyClient();
        $this->travelTo(Carbon::parse('2028-12-26 15:42'));
        auth()->user()->assignRole(\Spatie\Permission\Models\Role::findOrCreate('super-admin'));
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        $preview = $this->post(route('admin.customers.renew-preview'), ['ids'=>[$client->id],'pending'=>0,'full_month'=>1])
            ->assertOk()->assertSee('2029-01-26')->assertSee('425.50');
        $this->post(route('admin.customers.renew-confirm'),['batch'=>$preview->viewData('batch')])->assertSessionHas('success');
        $this->assertDatabaseCount('user_balance_entries',0);
        $this->assertEquals(600,$client->fresh()->advance_balance);
        $this->assertSame('2029-01-26 15:42',$client->fresh()->formattedExpiry('Y-m-d'));
    }

    private function portalLogin(): string
    {
        auth()->logout();
        $this->post(route('portal.login'),['customer_id'=>'C-M','password'=>'portal-test'])->assertRedirect(route('portal.show'));
        return $this->get(route('portal.show'))->assertOk()->assertSee('425.50')->viewData('token');
    }

    public function test_portal_wallet_uses_the_monthly_bill_once(): void
    {
        $client = $this->monthlyClient();
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        $token = $this->portalLogin();
        $this->post(route('portal.renew'),compact('token'))->assertSessionHas('success');
        $this->post(route('portal.renew'),compact('token'))->assertStatus(419);
        $this->assertEquals(174.50,$client->fresh()->advance_balance);
        $this->assertSame('2028-02-29 14:37',$client->fresh()->formattedExpiry('Y-m-d'));
        $token = $this->get(route('portal.show'))->viewData('token');
        $this->post(route('portal.renew'),compact('token'))->assertSessionHasErrors('balance');
        $this->assertDatabaseCount('payments',1);
    }

    public function test_pop_special_renew_checks_zone_and_charges_daily_rate(): void
    {
        $client = $this->monthlyClient();
        $user = auth()->user();
        $user->assignRole(\Spatie\Permission\Models\Role::findOrCreate('pop-in-charge'));
        $user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('pppoe.users'));
        $user->forceFill(['balance'=>350, 'managed_access'=>true])->save();
        \DB::table('package_user')->insert(['user_id'=>$user->id,'package_id'=>$client->package_id,'sell_price'=>310]);
        $url = route('admin.customers.renew-preview');
        $data = ['ids'=>[$client->id],'pending'=>0,'special'=>1,'until'=>'2028-02-01'];
        $this->post($url,$data)->assertForbidden();
        \DB::table('user_zone')->insert(['user_id'=>$user->id,'zone_id'=>$client->zone_id]);
        $preview = $this->post($url,$data)->assertOk()->assertSee('10.00');
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        $this->post(route('admin.customers.renew-confirm'),['batch'=>$preview->viewData('batch')])->assertSessionHas('success');
        $this->assertEquals(340,$user->fresh()->balance);
        $this->actingAs(User::factory()->create());
        $history = $this->get(route('admin.reports.recharge-history',['method'=>'renewal','user_id'=>$user->id]))->assertOk();
        $this->assertEquals('10.00',$history->viewData('summary')['Total Debit']);
        $this->assertEquals('10.00',$this->get(route('admin.reports.pop-sales'))->assertOk()->viewData('cards')['Received Amount']);
    }

    public function test_suspend_and_restore_preserve_subscription_and_filter_membership(): void
    {
        $client = $this->monthlyClient();
        $client->update(['status'=>'offline','expiration_date'=>'2028-02-12','expiration_time'=>'08:30:00']);
        auth()->user()->assignRole(\Spatie\Permission\Models\Role::findOrCreate('super-admin'));
        $router = $this->mock(ProvisioningService::class);
        $this->configureSuspension($client);
        $router->shouldReceive('provisionCustomer')->twice()->andReturn(['ok'=>true]);
        $router->shouldReceive('disconnectSession')->twice()->andReturn(['ok'=>true]);
        $this->post(route('admin.customers.suspend',$client))->assertSessionHas('success');
        $this->assertTrue($client->refresh()->is_expired);
        $this->assertSame('31-01-2028 14:37',$client->formattedExpiry('d-m-Y'));
        $this->get(route('admin.customers.show',$client))->assertOk()->assertSee('Expired (Suspended)')
            ->assertSee('>Restore</button>',false)->assertDontSee('>Suspend</button>',false);
        foreach ([[], ['status'=>'suspended']] as $filter) {
            $this->get(route('admin.customers.index',$filter))->assertOk()->assertSee('Monthly Client');
        }
        $this->post(route('admin.customers.suspend',$client))->assertStatus(409);
        $this->post(route('admin.customers.unsuspend',$client))->assertSessionHas('success');
        $this->assertSame('offline',$client->refresh()->status);
        $this->assertFalse($client->is_expired);
        $this->assertSame('12-02-2028 08:30',$client->formattedExpiry('d-m-Y'));
        $this->get(route('admin.customers.index',['status'=>'suspended']))->assertDontSee('Monthly Client');
        $this->get(route('admin.customers.show',$client))->assertSee('>Suspend</button>',false)->assertDontSee('>Restore</button>',false);
    }

    public function test_restore_does_not_enable_a_subscription_that_expired_during_suspension(): void
    {
        $client = $this->monthlyClient();
        $client->update(['status'=>'active','expiration_date'=>'2028-02-01']);
        auth()->user()->assignRole(\Spatie\Permission\Models\Role::findOrCreate('super-admin'));
        $router = $this->mock(ProvisioningService::class);
        $this->configureSuspension($client);
        $router->shouldReceive('provisionCustomer','disconnectSession')->andReturn(['ok'=>true]);
        $router->shouldNotReceive('enableCustomer');
        $this->post(route('admin.customers.suspend',$client))->assertSessionHas('success');
        $this->travel(3)->days();
        $this->post(route('admin.customers.unsuspend',$client))->assertSessionHas('success');
        $this->assertSame('expired',$client->fresh()->status);
    }

    public function test_new_ppp_secrets_are_restricted_to_pppoe_without_changing_hotspot(): void
    {
        $client = $this->monthlyClient();
        $client->fill(['pppoe_username'=>'demo', 'pppoe_password'=>'example']);
        $api = \Mockery::mock(\App\Services\MikroTik\RouterOsApi::class);
        $service = \Mockery::mock(ProvisioningService::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('connect')->twice()->andReturn($api);
        $service->shouldReceive('ensureProfileOn')->twice()->andReturn([]);
        $api->shouldReceive('disconnect')->twice();
        $done = [['!type'=>'!done']];
        foreach (['pppoe'=>'/ppp/secret', 'hotspot'=>'/ip/hotspot/user'] as $type=>$path) {
            $client->connection_type = $type;
            $fields = ['=name=demo', '=comment='.$client->routerComment(), '=profile=Plan', '=password=example', '=disabled=no'];
            if ($type === 'pppoe') {
                $this->assertStringNotContainsString($client->customer_id, $client->routerComment());
                $fields[] = '=service=pppoe';
            }
            $api->shouldReceive('command')->once()->with($path.'/print', [], ['?name=demo'])->andReturn($done);
            $api->shouldReceive('command')->once()->with($path.'/add', $fields)->andReturn($done);
            $this->assertTrue($service->provisionCustomer($client)['ok']);
        }
    }

    public function test_pppoe_edits_sync_managed_secret_and_roll_back_on_router_failure(): void
    {
        $client = $this->monthlyClient();
        $client->update(['pppoe_username'=>'old', 'pppoe_password'=>'before']);
        $api = \Mockery::mock(\App\Services\MikroTik\RouterOsApi::class);
        $connection = \Mockery::mock(\App\Services\MikroTik\ClientConnection::class)
            ->makePartial()->shouldAllowMockingProtectedMethods();
        $connection->shouldReceive('connect')->andReturn($api);
        $this->app->instance(\App\Services\MikroTik\ClientConnection::class, $connection);
        $api->shouldReceive('disconnect')->times(3);
        $done = [['!type'=>'!done']];
        $secret = ['.id'=>'*7','comment'=>'MINJU:C-M'];
        $api->shouldReceive('command')->with('/ppp/secret/print', ['=.proplist=.id,name,comment'], ['?comment='.$client->routerComment()])
            ->times(3)->andReturn($done);
        $api->shouldReceive('command')->with('/ppp/secret/print', ['=.proplist=.id,name,comment'], ['?comment=MINJU:C-M'])
            ->times(3)->andReturn([$secret+['name'=>'old']], [$secret+['name'=>'new']]);
        $api->shouldReceive('command')->with('/ppp/secret/print', ['=.proplist=.id'], ['?name=new'])->once()->andReturn($done);
        $api->shouldReceive('command')->with('/ppp/secret/set', ['=.id=*7','=name=new','=password=after'], [])->once()->andReturn($done);
        $api->shouldReceive('command')->with('/ppp/secret/set', ['=.id=*7','=password=after'], [])->once()->andReturn($done);
        $api->shouldReceive('command')->with('/ppp/secret/set', ['=.id=*7','=password=failed'], [])->once()->andReturn([['!type'=>'!trap']]);
        $data = $client->only('full_name','phone_primary','router_id','package_id') + ['pppoe_username'=>'new','pppoe_password'=>'after'];
        $this->put(route('admin.customers.update',$client), $data)->assertSessionHas('success');
        $this->assertSame('new', $client->fresh()->pppoe_username);
        $this->put(route('admin.customers.update',$client), $data + ['sync_credentials'=>1])->assertSessionHas('success');
        $this->post(route('admin.customers.change-password',$client), ['pppoe_password'=>'failed'])->assertSessionHas('error');
        $this->assertSame('after', $client->fresh()->pppoe_password);
    }

    public function test_live_traffic_mac_lock_and_disconnect_are_scoped_to_the_ppp_user(): void
    {
        $client = $this->monthlyClient();
        $client->update(['pppoe_username'=>'alice','status'=>'active','expiration_date'=>'2028-02-29']);
        $api = \Mockery::mock(\App\Services\MikroTik\RouterOsApi::class);
        $connection = \Mockery::mock(\App\Services\MikroTik\ClientConnection::class)
            ->makePartial()->shouldAllowMockingProtectedMethods();
        $connection->shouldReceive('connect')->andReturn($api);
        $this->app->instance(\App\Services\MikroTik\ClientConnection::class, $connection);
        $api->shouldReceive('disconnect')->times(7);
        $mac = 'AA:BB:CC:11:22:33';
        $session = ['.id'=>'*1','name'=>'alice','caller-id'=>$mac,'bytes'=>'50000/7000'];
        $other = ['.id'=>'*2','name'=>'bob','bytes'=>'1000/2000'];
        $api->shouldReceive('command')->with('/interface/pppoe-server/print',['=.proplist=.id,name,user'],['?user=alice'])
            ->once()->andReturn([]);
        $api->shouldReceive('command')->with('/interface/pppoe-server/print',['=.proplist=.id,name,user'],['?user=alice'])
            ->once()->andReturn([['!type'=>'!done']]);
        $api->shouldReceive('command')->with('/ppp/active/print',['=stats='],['?name=alice'])->once()
            ->andReturn([$session,$other]);
        $this->getJson(route('admin.customers.traffic',$client))->assertOk()
            ->assertJson(['download'=>50000,'upload'=>7000,'online'=>true]);
        $this->getJson(route('admin.customers.traffic',$client))->assertOk()->assertJson(['online'=>false]);
        $secret = ['.id'=>'*3','name'=>'alice','comment'=>'MINJU:'.$client->customer_id];
        $locked = $secret + ['caller-id'=>$mac];
        $api->shouldReceive('command')->with('/ppp/secret/print',['=.proplist=.id,name,comment,caller-id,last-logged-out'],['?name=alice'])
            ->times(6)->andReturn([$secret],[$secret],[$locked],[$locked],[$secret],[array_merge($secret,['comment'=>'MINJU:other'])]);
        $api->shouldReceive('command')->with('/ppp/active/print',[],['?name=alice'])->twice()->andReturn([$session,$other]);
        foreach ([$mac,''] as $target) {
            $api->shouldReceive('command')->with('/ppp/secret/set',['=.id=*3','=caller-id='.$target],[])->once()->andReturn([['!type'=>'!done']]);
        }
        $this->getJson(route('admin.customers.mac',$client))->assertOk()->assertJson(['mac'=>'']);
        $this->postJson(route('admin.customers.mac-change',[$client,'bind']))->assertOk()->assertJson(['mac'=>$mac]);
        $this->postJson(route('admin.customers.mac-change',[$client,'unbind']))->assertOk()->assertJson(['mac'=>'']);
        $this->postJson(route('admin.customers.mac-change',[$client,'bind']))->assertStatus(503);
        $api->shouldReceive('command')->with('/ppp/active/remove',['=.id=*1'],[])->once()->andReturn([['!type'=>'!done']]);
        $this->post(route('admin.customers.disconnect',$client))->assertSessionHas('success');
        $this->assertSame('active',$client->refresh()->status);
        $this->assertSame('2028-02-29',$client->expiration_date->toDateString());
    }

    public function test_graph_uses_pppoe_interface_when_session_has_no_counters(): void
    {
        $client = $this->monthlyClient();
        $client->update(['pppoe_username'=>'110', 'pppoe_password'=>'test<&123','status'=>'active']);
        $this->get(route('admin.customers.show',$client))->assertOk()
            ->assertSee('<b class="credential">test&lt;&amp;123</b>', false)->assertSee('show-traffic');
        $api = \Mockery::mock(\App\Services\MikroTik\RouterOsApi::class);
        $connection = \Mockery::mock(\App\Services\MikroTik\ClientConnection::class)
            ->makePartial()->shouldAllowMockingProtectedMethods();
        $connection->shouldReceive('connect')->andReturn($api);
        $this->app->instance(\App\Services\MikroTik\ClientConnection::class, $connection);
        $api->shouldReceive('disconnect')->twice();
        // Request 1: interface list gives a valid binding -> interface counters (5000/800).
        // Request 2: interface list is unavailable -> fall through to sessions (none), then
        // the final interface re-check throws, which the controller reports as 503.
        $api->shouldReceive('command')->with('/interface/pppoe-server/print', ['=.proplist=.id,name,user'], ['?user=110'])
            ->andReturn([['.id'=>'*2','name'=>'client-link','user'=>'110']], [], []);
        $api->shouldReceive('command')->with('/interface/print', ['=stats=', '=.proplist=.id,name,tx-byte,rx-byte'], ['?name=client-link'])
            ->once()->andReturn([['.id'=>'*2','name'=>'client-link','tx-byte'=>'5000','rx-byte'=>'800']]);
        $api->shouldReceive('command')->with('/ppp/active/print', ['=stats='], ['?name=110'])
            ->once()->andReturn([['!type'=>'!done']]);
        $api->shouldReceive('command')->with('/ppp/active/print', [], ['?name=110'])
            ->once()->andReturn([['!type'=>'!done']]);
        $url = route('admin.customers.traffic',$client);
        $this->getJson($url)->assertOk()->assertJson(['online'=>true,'download'=>5000,'upload'=>800]);
        $this->getJson($url)->assertStatus(503);
    }

    public function test_suspension_uses_configured_profile_and_keeps_secret_enabled(): void
    {
        $client = $this->monthlyClient();
        $this->configureSuspension($client);
        $client->fill(['status'=>'suspended','pppoe_username'=>'alice','pppoe_password'=>'unchanged']);
        $api = \Mockery::mock(\App\Services\MikroTik\RouterOsApi::class);
        $service = \Mockery::mock(ProvisioningService::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('connect')->once()->andReturn($api);
        $api->shouldReceive('command')->with('/ppp/secret/print', [], ['?name=alice'])->once()
            ->andReturn([['.id'=>'*1','comment'=>$client->routerComment(),'profile'=>'Plan']]);
        $api->shouldReceive('command')->with('/ppp/secret/set', ['=.id=*1','=profile=Expired','=disabled=no'])
            ->once()->andReturn([['!type'=>'!done']]);
        $api->shouldReceive('disconnect')->once();
        $this->assertTrue($service->provisionCustomer($client)['ok']);
    }

    public function test_expiry_disables_the_secret_and_moves_it_to_the_expired_profile(): void
    {
        $client = $this->monthlyClient();
        $this->configureSuspension($client);
        $client->update([
            'pppoe_username'=>'alice', 'status'=>'active', 'advance_balance'=>0,
            'expiration_date'=>'2028-01-31', 'expiration_time'=>'14:38:00',
        ]);

        $api = \Mockery::mock(\App\Services\MikroTik\RouterOsApi::class);
        $api->shouldReceive('command')->with('/ppp/secret/print', [], ['?name=alice'])->once()
            ->andReturn([['.id'=>'*1', 'comment'=>$client->routerComment(), 'profile'=>'Plan', 'disabled'=>'false']]);
        $api->shouldReceive('command')->with('/ppp/secret/set', ['=.id=*1','=profile=Expired','=disabled=yes'])->once()
            ->andReturn([['!type'=>'!done']]);
        $api->shouldReceive('disconnect')->twice();

        $service = \Mockery::mock(ProvisioningService::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('connect')->twice()->andReturn($api);
        $this->app->instance(ProvisioningService::class, $service);

        $this->travelTo(Carbon::parse('2028-01-31 14:38:00'));
        $this->artisan('minju:process-expirations')->assertSuccessful();

        $this->assertSame('expired', $client->fresh()->status);
        $this->assertSame('provisioned', $client->fresh()->provisioning_status);
    }

    public function test_wallet_charges_package_once_at_expiry(): void
    {
        $client = $this->monthlyClient();
        $client->update(['advance_balance'=>0, 'status'=>'active', 'expiration_date'=>'2028-01-31', 'expiration_time'=>'14:38:00']);
        $url = route('admin.customers.recharge', $client);
        $input = ['payment_method'=>'cash','notes'=>'Front desk'];
        $this->post($url, $input+['action'=>'credit','amount'=>'550.25'])->assertSessionHas('success');
        $this->post($url, $input+['action'=>'debit','amount'=>551])->assertSessionHasErrors('amount');
        $this->post($url, $input+['action'=>'debit','amount'=>50])->assertSessionHas('success');
        $this->artisan('minju:process-expirations')->assertSuccessful();
        $this->assertSame('500.25', $client->refresh()->advance_balance);
        $this->travelTo(Carbon::parse('2028-01-31 14:38:00'));
        $this->artisan('minju:process-expirations')->assertSuccessful();
        $this->artisan('minju:process-expirations')->assertSuccessful();
        $this->assertSame('0.25', $client->refresh()->advance_balance);
        $this->assertSame('2028-02-07', $client->expiration_date->toDateString());
        $this->assertSame('14:38:00', $client->expiration_time);
        $this->assertSame(3, $client->transactions()->count());
        $this->get(route('admin.customers.show', $client))->assertOk()->assertSee('Front desk');
    }

    public function test_ping_uses_router_session_and_keeps_mac_history(): void
    {
        $client = $this->monthlyClient();
        $client->update(['pppoe_username'=>'alice']);
        $row = ['.id'=>'*1','name'=>'alice','address'=>'10.0.0.5','caller-id'=>'9C:53:22:EA:78:6C'];
        \App\Models\CustomerSession::observePpp($client, $row);
        \App\Models\CustomerSession::observePpp($client, $row);
        \App\Models\CustomerSession::observePpp($client, ['caller-id'=>'AC:BB:CC:11:22:33'] + $row);
        $this->assertSame(2, $client->sessions()->count());
        $this->assertSame(1, $client->sessions()->active()->count());
        $this->get(route('admin.customers.show',$client))->assertOk()->assertSee('TP-Link')
            ->assertSee('http://10.0.0.5/')->assertDontSee('Mark Left');
        $api = \Mockery::mock(\App\Services\MikroTik\RouterOsApi::class);
        $connection = \Mockery::mock(\App\Services\MikroTik\ClientConnection::class)
            ->makePartial()->shouldAllowMockingProtectedMethods();
        $connection->shouldReceive('connect')->andReturn($api);
        $this->app->instance(\App\Services\MikroTik\ClientConnection::class, $connection);
        $api->shouldReceive('disconnect')->once();
        $api->shouldReceive('command')->with('/ppp/active/print', [], ['?name=alice'])->once()->andReturn([$row]);
        $api->shouldReceive('command')->with('/ping',['=address=10.0.0.5','=count=5'])->once()
            ->andReturn([['time'=>'10ms','ttl'=>'64'],['status'=>'timeout'],['!type'=>'!done']]);
        $this->postJson(route('admin.customers.ping',$client),['ip'=>'10.0.0.1'])->assertOk()
            ->assertJsonPath('ip','10.0.0.5')->assertJsonCount(2,'packets');
    }

    public function test_live_info_works_without_a_cached_session(): void
    {
        $client = $this->monthlyClient();
        $client->update(['pppoe_username'=>'110', 'status'=>'active']);
        $api = \Mockery::mock(\App\Services\MikroTik\RouterOsApi::class);
        $connection = \Mockery::mock(\App\Services\MikroTik\ClientConnection::class)
            ->makePartial()->shouldAllowMockingProtectedMethods();
        $connection->shouldReceive('connect')->andReturn($api);
        $this->app->instance(\App\Services\MikroTik\ClientConnection::class, $connection);
        $api->shouldReceive('disconnect')->twice();
        $row = ['.id'=>'*1','name'=>'110','address'=>'10.0.0.5','caller-id'=>'AA:BB:CC:11:22:33','uptime'=>'3m'];
        // Request 1: Interface unavailable (empty list) -> fall through to sessions(stats) -> get bytes '100/50'
        // Request 2: sessions(non-stats) returns empty, so liveInfo online=false without calling readTraffic
        $api->shouldReceive('command')->with('/interface/pppoe-server/print', ['=.proplist=.id,name,user'], ['?user=110'])
            ->once()->andReturn([]);
        $api->shouldReceive('command')->with('/ppp/active/print', [], ['?name=110'])->twice()
            ->andReturn([$row], [['!type'=>'!done']]);
        $api->shouldReceive('command')->with('/ppp/secret/print', ['=.proplist=.id,name,comment,caller-id,last-logged-out'], ['?name=110'])
            ->twice()->andReturn([['.id'=>'*2','name'=>'110','comment'=>$client->routerComment()]]);
        $api->shouldReceive('command')->with('/ppp/active/print', ['=stats='], ['?name=110'])->once()->andReturn([$row+['bytes'=>'100/50']]);
        $url = route('admin.customers.traffic', [$client, 'info'=>1]);
        $this->get(route('admin.customers.show',$client))->assertOk()->assertSee('refreshSession()');
        $this->getJson($url)->assertOk()->assertJson(['online'=>true,'mac'=>$row['caller-id'],'ip'=>$row['address'],'uptime'=>'3m','bytes'=>150]);
        $this->getJson($url)->assertOk()->assertJson(['online'=>false,'mac'=>null,'ip'=>null]);
    }

    public function test_report_restores_missing_expiration_time(): void
    {
        $this->monthlyClient();
        $migration = require database_path('migrations/2026_12_26_235959_add_expiration_time_to_customers.php');
        $migration->down();
        $this->get(route('admin.reports.pop-clients'))->assertOk();
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('customers', 'expiration_time'));
        $migration->up();
    }

    public function test_billing_reports_and_live_server_breakdown(): void
    {
        $client = $this->monthlyClient();
        $client->update(['pppoe_username'=>'amy','is_vip'=>true]);
        $router = $this->mock(ProvisioningService::class);
        $router->shouldReceive('enableCustomer')->twice()->andReturn(['ok'=>true]);
        $router->shouldReceive('activeSessions')->once()->andReturn(['pppoe'=>[['name'=>'amy'],['name'=>'amy']],'hotspot'=>[]]);
        foreach ([100,150] as $amount) {
            $this->post(route('admin.customers.renew',$client),['amount'=>$amount,'payment_method'=>'cash'])->assertSessionHas('success');
        }
        $get = fn($page,$params=[])=>$this->get(route('admin.reports.'.$page,$params))->assertOk()
            ->assertDontSee('Merchant Payments')->assertDontSee('Merchant Monthly Report');
        foreach (['pop-clients','subzone-clients','server-online','online-transactions','recharge-history','activity','invoices',
            'month-sales','server-wise-sales','pop-sales','active-users'] as $page) {
            $reports[$page]=$get($page);
        }
        $this->assertEquals(1,$reports['pop-clients']->viewData('rows')[0][9]);
        $this->assertEquals(2,$reports['month-sales']->viewData('rows')[0][2]);
        $this->assertEquals('250.00',$reports['pop-sales']->viewData('cards')['Total Amount']);
        $this->assertEquals(1,$reports['pop-sales']->viewData('cards')['Total Clients']);
        $this->assertCount(2,$reports['invoices']->viewData('rows'));
        $this->assertCount(0,$get('invoices',['status'=>'unpaid'])->viewData('rows'));
        $this->assertCount(1,$get('active-users',['unique'=>1])->viewData('rows'));
        $this->assertCount(0,$get('active-users',['month'=>'2027-01'])->viewData('rows'));
        $this->assertNotEmpty($get('activity',['tab'=>'all'])->viewData('rows'));
        $this->assertCount(2,$get('activity',['tab'=>'activity','search'=>'customers.renew'])->viewData('rows'));
        $this->assertCount(2,$get('invoices',['pop'=>'direct','payment_method'=>'cash'])->viewData('rows'));
        $this->getJson(route('admin.reports.server-live',$client->router_id))->assertOk()->assertJsonPath('groups.0.3',1);
        $this->get(route('admin.reports.month-sales',['pdf'=>1]))->assertOk()->assertDownload('month-sales.pdf');
        $this->get('/admin/reports/merchant-payments')->assertNotFound();
    }

    public function test_client_location_update_and_validation(): void
    {
        $client = $this->monthlyClient();
        auth()->user()->assignRole(\Spatie\Permission\Models\Role::findOrCreate('super-admin'));
        $url = route('admin.customers.location', $client);
        $this->patch($url, ['coordinates'=>'23.8103, 90.4125'])->assertRedirect(route('admin.customers.show', $client));
        $this->get(route('admin.customers.show', $client))->assertOk()->assertSee('Update Map Location')
            ->assertSee('https://maps.google.com/?q=23.8103,90.4125');
        foreach (['91,0','0,-181','23,90,12','bad',''] as $invalid) {
            $this->patch($url, ['coordinates'=>$invalid])->assertSessionHasErrors('coordinates');
        }
        $this->assertDatabaseHas('customers', ['id'=>$client->id,'gps_latitude'=>'23.8103','gps_longitude'=>'90.4125']);
    }

    public function test_recharge_adds_paid_invoice_without_renewing(): void
    {
        $client = $this->monthlyClient();
        auth()->user()->assignRole(\Spatie\Permission\Models\Role::findOrCreate('super-admin'));
        $this->post(route('admin.customers.recharge',$client),['amount'=>125.50,'payment_method'=>'cash'])->assertSessionHas('success');
        $client->refresh();
        $this->assertEquals(725.50,$client->advance_balance);
        $this->assertSame('expired',$client->status);
        $this->assertSame('2028-01-01',$client->expiration_date->toDateString());
        $invoice = $client->invoices()->sole();
        foreach (['print','thermal'] as $type) {
            $this->get(route('admin.invoices.'.$type,$invoice))->assertOk()->assertSee('Advance recharge');
        }
        $this->assertEquals(125.50,$invoice->paid_amount);
        $this->assertSame('paid',$invoice->status);
        $this->assertSame($invoice->id,$client->payments()->sole()->invoice_id);
        $this->assertSame($invoice->id,$client->transactions()->sole()->invoice_id);
        $this->get(route('admin.customers.show',[$client,'invoice_search'=>'cash']))->assertOk()
            ->assertSee($invoice->invoice_number)->assertSee('Advance recharge');
    }

    public function test_client_renew_options(): void
    {
        $client = $this->monthlyClient();
        auth()->user()->assignRole(\Spatie\Permission\Models\Role::findOrCreate('super-admin'));
        $gateway = \App\Models\PaymentGateway::create(['name'=>'bkash','display_name'=>'bKash','is_enabled'=>true,
            'is_sandbox'=>false,'config'=>['instructions'=>'Merchant number']]);
        $token = $this->get(route('admin.customers.renew-form',[$client,'online']))->assertOk()->assertSee('bKash')->viewData('token');
        $this->post(route('admin.customers.renew-online',$client),['token'=>$token,'gateway'=>$gateway->id,'reference'=>'ABC12222'])->assertSessionHas('success');
        $this->assertDatabaseCount('payments',0);
        $this->get(route('admin.customers.renew-form',[$client,'special']))->assertOk()->assertSee('2028-02-29');
        $data = ['ids'=>[$client->id],'pending'=>0,'special'=>1,'until'=>'2028-02-07','remark'=>'Seven days'];
        $preview = $this->post(route('admin.customers.renew-preview'),$data)->assertOk()->assertSee('2028-02-07');
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        $this->post(route('admin.customers.renew-confirm'),['batch'=>$preview->viewData('batch')])->assertSessionHas('success');
        $this->assertSame('2028-02-07 14:37:00',$client->invoices()->sole()->service_expires_at->format('Y-m-d H:i:s'));
        $this->assertSame('2028-02-07',$client->fresh()->expiration_date->toDateString());
        $this->assertDatabaseHas('payments',['notes'=>'Seven days']);
    }

    public function test_direct_merchant_payment_requires_review_and_does_not_charge_wallet(): void
    {
        $client = $this->monthlyClient();
        $admin = auth()->user();
        $admin->assignRole(\Spatie\Permission\Models\Role::findOrCreate('super-admin'));
        $gateway = \App\Models\PaymentGateway::create(['name'=>'bkash','display_name'=>'bKash','is_enabled'=>true,
            'is_sandbox'=>false,'config'=>['instructions'=>'Merchant number']]);
        $token = $this->portalLogin();
        $this->post(route('portal.merchant'),['token'=>$token,'gateway'=>$gateway->id,'reference'=>'ABC12345'])->assertSessionHas('success');
        $this->assertDatabaseCount('payments',0);
        $order = \DB::table('merchant_renewals')->first();
        $this->actingAs($admin)->get(route('admin.gateways.index'))->assertOk()->assertSee('ABC12345');
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        foreach ([1,2] as $attempt) {
            $this->post(route('admin.gateways.review',$order->id),['decision'=>'approve'])->assertSessionHas('success');
        }
        $this->assertDatabaseCount('payments',1);
        $this->assertDatabaseHas('payments',['payment_method'=>'bkash','amount'=>425.50]);
        $transactions = $this->get(route('admin.reports.online-transactions',['gateway'=>'bkash']))->assertOk();
        $this->assertSame('425.50',$transactions->viewData('cards')['Filtered Total']);
        $this->assertCount(1,$transactions->viewData('rows'));
        $this->assertEquals(600,$client->fresh()->advance_balance);
    }

    public function test_hosted_checkout_verifies_the_amount_and_processes_callback_once(): void
    {
        $client = $this->monthlyClient();
        $gateway = \App\Models\PaymentGateway::create(['name'=>'sslcommerz','display_name'=>'SSLCommerz','is_enabled'=>true,
            'is_sandbox'=>false,'config'=>['store_id'=>'test-store','store_password'=>'test-password']]);
        $token = $this->portalLogin();
        $checkout = 'https://securepay.sslcommerz.com/test';
        $attempts = 0;
        \Illuminate\Support\Facades\Http::fake(function ($request) use ($checkout, &$attempts) {
            if ($request->method() === 'POST') {
                $this->assertSame('425.50', $request['total_amount']);
                return \Illuminate\Support\Facades\Http::response(['status'=>'SUCCESS','GatewayPageURL'=>$checkout]);
            }
            return \Illuminate\Support\Facades\Http::response([
                'status'=>'VALID', 'tran_id'=>\DB::table('merchant_renewals')->value('id'),
                'amount'=>++$attempts === 1 ? '10.00' : '425.50', 'currency'=>'BDT', 'risk_level'=>'0', 'bank_tran_id'=>'BANKTEST',
            ]);
        });
        $this->post(route('portal.merchant'),['token'=>$token,'gateway'=>$gateway->id,'email'=>'payer@example.com'])->assertRedirect($checkout);
        $data = ['tran_id'=>\DB::table('merchant_renewals')->value('id'),'val_id'=>'validation'];
        $this->post(route('merchant.callback'),$data)->assertStatus(422);
        $this->assertDatabaseCount('payments',0);
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        $this->post(route('merchant.callback'),$data)->assertOk();
        $this->post(route('merchant.callback'),$data)->assertOk();
        $this->assertDatabaseCount('payments',1);
        $this->assertDatabaseHas('payments',['gateway_transaction_id'=>'BANKTEST','payment_method'=>'sslcommerz']);
        $this->assertEquals(600,$client->fresh()->advance_balance);
    }

    private function offlineRouter(): Router
    {
        return Router::create([
            'name' => 'DIS1',
            'host' => '127.0.0.1',
            'port' => 9,
            'protocol' => 'api',
            'username' => 'maruf',
            'password_encrypted' => Crypt::encryptString('secret'),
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

    public function test_month_plan_rolls_over_in_the_isp_timezone_and_can_be_edited_as_a_day_plan(): void
    {
        Setting::set('app.timezone', 'Asia/Dhaka');
        $this->travelTo(Carbon::parse('2028-01-31 17:59:59', 'UTC'));
        $router = $this->offlineRouter();
        $data = [
            'name' => 'Monthly hotspot', 'router_id' => $router->id, 'profile_name' => 'Guest',
            'connection_type' => 'hotspot', 'privacy' => 'public', 'is_active' => 0,
            'monthly_price' => 500, 'speed_mbps' => 12.5, 'volume_gb' => 25,
            'validity_unit' => 'months', 'color' => '#6366f1',
        ];

        $this->get(route('admin.packages.create'))->assertOk()->assertSee('January 2028 · 31 days')
            ->assertSee('value="1" selected>Enabled', false)
            ->assertSee('id="colorPicker"', false);
        $this->post(route('admin.packages.store'), $data)->assertSessionHasNoErrors();
        $plan = Package::where('name', 'Monthly hotspot')->firstOrFail();
        $this->assertSame(1, $plan->validity);
        $this->get(route('admin.packages.index'))->assertOk()->assertSee('Monthly (31 days)');

        $this->travel(1)->seconds();
        $this->get(route('admin.packages.edit', $plan))->assertOk()
            ->assertSee('February 2028 · 29 days')
            ->assertSee('value="months" selected', false)
            ->assertSee('value="hotspot" selected', false)
            ->assertSee('value="0" selected>Disabled', false)
            ->assertSee('>#6366f1</span>', false)
            ->assertSee('value="Guest"', false)
            ->assertSee('value="25"', false)
            ->assertDontSee('type="color"', false);
        $this->get(route('admin.packages.index', ['validity' => 'months']))->assertOk()->assertSee('Monthly (29 days)');
        $this->get(route('admin.packages.show', $plan))->assertOk()->assertSee('Monthly (29 days)');
        $this->assertSame('2028-03-01', $plan->expiryFrom(Package::calendarNow())->toDateString());
        $this->travelTo(Carbon::parse('2029-02-01', 'Asia/Dhaka'));
        $this->get(route('admin.packages.index'))->assertOk()->assertSee('Monthly (28 days)');

        $changes = ['validity_unit' => 'days', 'validity' => 12, 'speed_mbps' => 15.25, 'volume_gb' => 0,
            'validity_hour' => 3, 'otc' => 50, 'is_active' => 1, 'color' => '#14b8a6'];
        $this->put(route('admin.packages.update', $plan), $changes + $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('packages', [
            'id' => $plan->id, 'validity' => 12, 'validity_unit' => 'days', 'validity_hour' => 3,
            'download_speed' => 15250, 'upload_speed' => 15250, 'volume' => 'Unlimited',
            'otc' => 50, 'is_active' => 1, 'color' => '#14b8a6',
        ]);
        $this->travelTo(Carbon::parse('2029-03-01', 'Asia/Dhaka'));
        $this->get(route('admin.packages.index', ['validity' => 12]))->assertOk()->assertSee('12 days + 3h');
        $this->assertSame('2029-03-13', $plan->fresh()->expiryFrom(Package::calendarNow())->toDateString());
    }

    public function test_day_plans_require_a_day_count_and_new_plans_only_accept_preset_colors(): void
    {
        $router = $this->offlineRouter();
        $this->post(route('admin.packages.store'), [
            'name' => 'Guest', 'router_id' => $router->id, 'profile_name' => 'Guest', 'connection_type' => 'hotspot',
            'privacy' => 'public', 'monthly_price' => 100, 'validity_unit' => 'days', 'color' => '#123456',
        ])->assertSessionHasErrors(['validity', 'color']);
        $this->assertDatabaseMissing('packages', ['name' => 'Guest']);
    }

    public function test_edit_keeps_an_existing_term_color_and_asymmetric_speed_until_changed(): void
    {
        $router = $this->offlineRouter();
        $profile = RouterProfile::create(['router_id' => $router->id, 'name' => 'Legacy', 'type' => 'pppoe']);
        $plan = Package::create([
            'name' => 'Legacy', 'router_id' => $router->id, 'router_profile_id' => $profile->id,
            'connection_type' => 'pppoe', 'download_speed' => 10240, 'upload_speed' => 2048,
            'monthly_price' => 450, 'validity_unit' => 'months', 'validity' => 3, 'color' => '#123456',
        ]);
        $this->get(route('admin.packages.edit', $plan))->assertOk()
            ->assertSee('Existing 3-month term')->assertSee('Current color');
        $form = [
            'name' => 'Renamed', 'monthly_price' => 450, 'router_id' => $router->id, 'profile_name' => 'Legacy',
            'connection_type' => 'pppoe', 'privacy' => 'public', 'speed_mbps' => 10.24, 'color' => '#123456',
        ];
        $this->put(route('admin.packages.update', $plan), $form + ['validity_unit' => 'existing_months'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('packages', ['id' => $plan->id, 'name' => 'Renamed', 'upload_speed' => 2048,
            'validity' => 3, 'validity_unit' => 'months', 'color' => '#123456']);

        $this->put(route('admin.packages.update', $plan), $form + ['validity_unit' => 'months', 'validity' => 31])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('packages', ['id' => $plan->id, 'validity_unit' => 'months', 'validity' => 1]);
    }

    public function test_custom_bulk_renewal_preview_and_confirmation(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00'));
        $router = $this->offlineRouter();
        $plan = Package::create([
            'router_profile_id'=>RouterProfile::create(['router_id'=>$router->id,'name'=>'Monthly','type'=>'pppoe'])->id,
            'name'=>'Monthly','router_id'=>$router->id,'connection_type'=>'pppoe',
            'download_speed'=>1000,'upload_speed'=>1000,'monthly_price'=>500,
            'validity'=>1,'validity_unit'=>'months',
        ]);
        $client = Customer::create([
            'customer_id'=>'C-8','full_name'=>'Renew client','phone_primary'=>'01700000001',
            'package_id'=>$plan->id,'router_id'=>$router->id,'connection_type'=>'pppoe',
            'registration_date'=>today(),'expiration_date'=>'2026-06-10','status'=>'expired',
        ]);
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        $url = route('admin.customers.renew-preview');
        $data = ['ids'=>[$client->id], 'pending'=>0];
        $this->post($url, ['pending'=>0,'days'=>1])->assertSessionHasErrors('ids');
        $this->post($url, $data + ['until'=>'2026-12-26'])->assertSessionHasErrors('until');
        $this->post($url, $data + ['days'=>1])->assertOk()->assertSee('16.13')->assertSee('2026-12-27');
        $preview = $this->post($url, $data + ['until'=>'2026-12-27'])->assertOk()->assertSee('16.13');
        $this->assertDatabaseCount('payments', 0);
        $confirm = route('admin.customers.renew-confirm');
        $batch = ['batch'=>$preview->viewData('batch'), 'amount'=>999];
        $this->post($confirm, $batch)->assertSessionHas('success');
        $this->post($confirm, $batch)->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['amount'=>16.13]);
        $this->assertSame('2026-12-27', $client->fresh()->expiration_date->toDateString());
        $this->post($url, $data + ['days'=>1])->assertOk()->assertSee('2026-12-28');
        $this->assertSame('12:00:00', $client->fresh()->expiration_time);
        $service = $this->app->make(ProvisioningService::class);
        $service->shouldReceive('disableCustomer')->once()->andReturn(['ok'=>true]);
        $service->shouldReceive('disconnectSession')->once()->andReturn(['ok'=>true]);
        $this->travelTo(Carbon::parse('2026-12-27 11:59:59'));
        $this->artisan('minju:process-expirations')->assertSuccessful();
        $this->assertFalse($client->fresh()->is_expired);
        $this->assertSame('active', $client->fresh()->status);
        $this->travelTo(Carbon::parse('2026-12-27 12:00:00'));
        $this->assertTrue($client->fresh()->is_expired);
        $this->artisan('minju:process-expirations')->assertSuccessful();
        $this->assertSame('expired', $client->fresh()->status);
    }

    public function test_bulk_renewal_filters_and_sms_credits(): void
    {
        $router = $this->offlineRouter();
        $profile = RouterProfile::create(['router_id'=>$router->id,'name'=>'Monthly','type'=>'pppoe']);
        $plan = Package::create([
            'name'=>'Monthly','router_id'=>$router->id,'router_profile_id'=>$profile->id,
            'connection_type'=>'pppoe','download_speed'=>1000,'upload_speed'=>1000,
            'monthly_price'=>500,'validity'=>1,'validity_unit'=>'months',
        ]);
        $client = Customer::create([
            'customer_id'=>'C-7','full_name'=>'Bulk client','phone_primary'=>'01700000000',
            'package_id'=>$plan->id,'router_id'=>$router->id,'connection_type'=>'pppoe',
            'registration_date'=>today(),'expiration_date'=>today(),'status'=>'expired',
            'billing_date'=>'2026-01-15','previous_due'=>20,'pon_port'=>'PON2','onu_serial'=>'serial',
        ]);
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok'=>true]);
        $data = ['action'=>'renew','ids'=>[$client->id],'batch'=>(string) \Illuminate\Support\Str::uuid()];
        $this->post(route('admin.customers.bulk'), $data)->assertSessionHas('success');
        $this->post(route('admin.customers.bulk'), $data)->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['amount'=>500]);
        $this->get(route('admin.customers.index', [
            'cycle_date'=>15,'cycle_type'=>'months','balance'=>'negative','onu'=>1,'pon_port'=>'PON2',
            'payment_from'=>today()->toDateString(),'payment_to'=>today()->toDateString(),
        ]))->assertOk()->assertSee('Bulk client');
        $this->get(route('admin.customers.index', ['onu'=>0]))->assertOk()->assertDontSee('Bulk client');

        $this->get(route('admin.customers.index'))->assertSeeInOrder([
            'More Actions', 'Suspend/Restore', 'Bulk Extend', 'Change Owner', 'Change Zone',
            'Change Billing Type', 'Change Billing Category', 'Change Server', 'Change Plan',
            'Adv Renew', 'Change Date', 'BTRC Report', 'BTRC Report New', 'Export',
            'Activate Client', 'Left Client',
        ])->assertDontSee('Delete Client');
        $this->get(route('admin.customers.index', ['status'=>'left']))->assertSee('Delete Client');
        $bulk = route('admin.customers.bulk');
        $selection = ['ids'=>[$client->id]];
        $this->post($bulk, $selection + ['action'=>'delete'])->assertSessionHas('error');
        $this->assertFalse($client->fresh()->trashed());
        $expiry = $client->fresh()->expiration_date->addDays(3);
        $this->post($bulk, $selection + [
            'action'=>'extend', 'days'=>3, 'batch'=>(string) \Illuminate\Support\Str::uuid(),
        ])->assertSessionHas('success');
        $this->assertTrue($client->fresh()->expiration_date->equalTo($expiry));
        $this->post($bulk, $selection + ['action'=>'billing', 'billing_type'=>'postpaid'])->assertSessionHas('success');
        $this->assertSame('postpaid', $client->fresh()->billing_type);

        $this->get(route('admin.customers.sms', ['ids'=>[$client->id]]))->assertOk()
            ->assertSee('Bulk client')->assertSeeInOrder(['-- Select Template --', 'Create (PPP)', 'Renew (PPP)', 'Extend (PPP)', 'Expire Alert-1', 'Expire Alert-2']);

        config(['services.sms'=>['url'=>'https://sms.test/send','token'=>'test']]);
        \Illuminate\Support\Facades\Http::fake(['sms.test/*'=>\Illuminate\Support\Facades\Http::response(['success'=>true])]);
        auth()->user()->forceFill(['sms_limit'=>1])->save();
        $this->post(route('admin.customers.bulk'), [
            'action'=>'sms','ids'=>[$client->id],'batch'=>(string) \Illuminate\Support\Str::uuid(),'message'=>'Hello {ClientName}',
        ])->assertSessionHas('success');
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request['message'] === 'Hello Bulk client'
            && $request['recipients'] === [$client->phone_primary]);
        $this->get(route('admin.customers.logs',[$client,'sms']))->assertOk()->assertSee('Hello Bulk client')->assertSee('Accepted');
        $this->assertEquals(0, auth()->user()->fresh()->sms_limit);
        \Illuminate\Support\Facades\Http::assertSentCount(1);
    }

    public function test_account_password_column_is_admin_only(): void
    {
        $client = $this->monthlyClient();
        $client->update(['connection_type'=>'pppoe', 'pppoe_password'=>'sample<&pass']);
        $url = route('admin.customers.index');
        $this->get($url)->assertOk()->assertDontSee('sample<&pass');
        auth()->user()->assignRole(\Spatie\Permission\Models\Role::findOrCreate('admin'));
        $this->get($url)->assertOk()->assertSee('PPPoE Password')->assertSee('sample<&pass');
    }

    public function test_account_windows_and_page_exports(): void
    {
        $this->travelTo(Carbon::parse('2028-01-31 12:00:00'));
        $router = $this->offlineRouter();
        $profile = RouterProfile::create(['router_id'=>$router->id,'name'=>'Plan','type'=>'pppoe']);
        $plan = Package::create(['name'=>'Plan','router_id'=>$router->id,'router_profile_id'=>$profile->id,'connection_type'=>'pppoe',
            'download_speed'=>1000,'upload_speed'=>1000,'monthly_price'=>500,'validity'=>1,'validity_unit'=>'months']);
        foreach (range(-1, 20) as $day) {
            $client = Customer::create([
                'customer_id'=>'Day'.$day,'full_name'=>'Client '.$day,'phone_primary'=>'01700000000',
                'package_id'=>$plan->id,'router_id'=>$router->id,'connection_type'=>'pppoe',
                'registration_date'=>today(),'expiration_date'=>today()->addDays($day),'status'=>'active',
            ]);
        }
        $client->forceFill(['created_at'=>today()->subDay()])->save();
        foreach (['today'=>21, 'expire-3'=>4, 'expire-7'=>8, 'active'=>21, 'expired'=>1] as $key=>$count) {
            $field = in_array($key, ['active','expired']) ? 'status' : 'filter';
            $this->get(route('admin.customers.index', [$field=>$key]))->assertOk()
                ->assertViewHas('customers', function ($rows) use ($key, $count) {
                    $this->assertSame($count, $rows->total(), $key);
                    return $rows->perPage() === 20;
                });
        }
        $client->update(['pppoe_username'=>'demo-account','mac_address'=>'AA:BB:CC:11:22:33']);
        $client->update(['mac_address'=>'AA:BB:CC:44:55:66']);
        $client->sessions()->create([
            'router_id'=>$router->id, 'connected_at'=>now()->subHour(), 'uptime_seconds'=>3600,
            'ip_address'=>'10.0.0.55', 'bytes_in'=>1048576, 'bytes_out'=>524288,
        ]);
        $this->get(route('admin.customers.index',['search'=>'demo-account']))
            ->assertOk()->assertSee('href="'.route('admin.customers.show',$client).'">demo-account</a>', false);
        $this->get(route('admin.customers.show',$client))->assertOk()
            ->assertSeeInOrder(['Account Information','Billing Information','Server Information','demo-account','10.0.0.55','01:00:00','1.50 MB','ONU Information']);
        $this->get(route('admin.customers.logs',$client))->assertOk()->assertSee('MAC Address History')->assertSee('AA:BB:CC:11:22:33')->assertSee('AA:BB:CC:44:55:66')->assertSee('Previous')->assertDontSee('Call Logs');
        foreach (['sms'=>'SMS History','task'=>'demo-account','sessions'=>'10.0.0.55','recharge'=>'Recharge / Balance History'] as $tab=>$expected) {
            $this->get(route('admin.customers.logs',[$client,$tab]))->assertOk()->assertSee($expected);
        }
        $this->get(route('admin.customers.logs',[$client,'call']))->assertNotFound();
        $this->get(route('admin.customers.agreement',$client))->assertOk()->assertSee('Download PDF')->assertSee('demo-account');
        $pdf = $this->get(route('admin.customers.agreement',[$client,'pdf'=>1]))->assertOk()->assertDownload("agreement-{$client->id}.pdf");
        $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $pdf->getContent()));
        $client->update(['status'=>'pending_activation']);
        $this->get(route('admin.customers.show',$client))->assertOk()->assertSee('Awaiting renewal');
        $this->get(route('admin.customers.index', ['status'=>'pending']))->assertOk()
            ->assertSee('Bulk SMS')->assertSee('More Actions')->assertSee('Export (current page)');
        $this->mock(ProvisioningService::class)->shouldReceive('provisionCustomer')->once()->andReturn(['ok'=>true]);
        $preview = $this->post(route('admin.customers.renew-preview'), [
            'ids'=>[$client->id], 'pending'=>1, 'days'=>1,
        ])->assertOk();
        $this->post(route('admin.customers.renew-confirm'), ['batch'=>$preview->viewData('batch')])->assertSessionHas('success');
        $this->get(route('admin.customers.show', $client))->assertOk()->assertSee('01-02-2028');
        $this->get(route('admin.customers.logs',[$client,'recharge']))->assertOk()->assertSee('Renewal Plan');
        $this->get(route('admin.customers.logs',[$client,'task']))->assertOk()->assertSee('Expiration date changed');
        $this->assertSame('2028-02-01', $client->fresh()->expiration_date->toDateString());
        foreach (['expire-3', 'expire-7'] as $filter) {
            $this->get(route('admin.customers.index', compact('filter')))->assertOk()->assertSee('Day20');
        }
        foreach (['csv','xlsx','pdf'] as $format) {
            $response = $this->get(route('admin.customers.export', compact('format') + ['page'=>2]));
            $response->assertOk()->assertDownload('accounts.'.$format);
            if ($format === 'csv') {
                $csv = file_get_contents($response->baseResponse->getFile()->getPathname());
                $this->assertStringContainsString('Day20', $csv);
                $this->assertStringNotContainsString('Day19', $csv);
            }
        }
    }

    public function test_pop_creation_debits_assigned_price_once_and_rolls_back_on_shortfall(): void
    {
        $user = auth()->user();
        $user->assignRole(\Spatie\Permission\Models\Role::findOrCreate('pop-in-charge'));
        $user->forceFill(['balance'=>350, 'managed_access'=>true])->save();
        $router = $this->offlineRouter();
        $zone = \App\Models\Zone::create(['name'=>'North']);
        $profile = RouterProfile::create(['router_id'=>$router->id,'name'=>'Plan','type'=>'pppoe']);
        $plan = Package::create(['name'=>'Plan','router_id'=>$router->id,'router_profile_id'=>$profile->id,'connection_type'=>'pppoe',
            'download_speed'=>1000,'upload_speed'=>1000,'monthly_price'=>500,'validity'=>1,'validity_unit'=>'months']);
        \Illuminate\Support\Facades\DB::table('package_user')->insert(['user_id'=>$user->id,'package_id'=>$plan->id,'sell_price'=>325]);
        \Illuminate\Support\Facades\DB::table('user_zone')->insert(['user_id'=>$user->id,'zone_id'=>$zone->id]);
        $this->mock(ProvisioningService::class)->shouldReceive('provisionCustomer')->once()->andReturn(['ok'=>true]);
        $data = ['router_id'=>$router->id,'package_id'=>$plan->id,'zone_id'=>$zone->id,'mode'=>'new',
            'full_name'=>'Client','phone_primary'=>'01700000000','monthly_bill'=>1];
        $this->get(route('admin.customers.create'))->assertOk()->assertSee('325');
        $this->post(route('admin.customers.store'), $data + ['pppoe_username'=>'first'])->assertSessionHasNoErrors();
        $this->post(route('admin.customers.store'), $data + ['pppoe_username'=>'second'])->assertSessionHasErrors('package_id');
        $this->assertEquals(25, $user->fresh()->balance);
        $this->assertDatabaseCount('user_balance_entries', 1);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_pppoe_username_can_be_reused_on_the_same_router(): void
    {
        $migration = require database_path('migrations/2026_12_26_062000_allow_repeated_pppoe_usernames.php');
        $migration->down(); // Simulate an FTP upgrade with the original unique index.
        $router = $this->offlineRouter();
        $profile = RouterProfile::create(['router_id'=>$router->id,'name'=>'Shared','type'=>'pppoe']);
        $plan = Package::create(['name'=>'Shared','router_id'=>$router->id,'router_profile_id'=>$profile->id,
            'connection_type'=>'pppoe','download_speed'=>1000,'upload_speed'=>1000,'monthly_price'=>500,
            'validity'=>1,'validity_unit'=>'months']);
        $this->mock(ProvisioningService::class)->shouldReceive('provisionCustomer')->twice()->andReturn(['ok'=>true]);
        $data = ['router_id'=>$router->id,'package_id'=>$plan->id,'phone_primary'=>'01700000000',
            'pppoe_username'=>'repeat-user','static_ip'=>'10.0.0.8','full_name'=>'Repeat client'];
        foreach (['new','new','only','only'] as $mode) {
            $this->post(route('admin.customers.store'), $data + compact('mode'))->assertSessionHasNoErrors()->assertRedirect();
        }
        $accounts = Customer::where('pppoe_username','repeat-user')->get();
        $migration->up(); // A subsequent Artisan migration must still succeed.
        $this->assertCount(4, $accounts->pluck('customer_id')->unique());
        $this->assertCount(2, $accounts->where('status','pending_activation'));
        $this->assertDatabaseCount('payments', 2);
        $this->put(route('admin.customers.update',$accounts->first()), $data)->assertSessionHasNoErrors();
    }

    public function test_pending_profile_is_router_specific_and_renewal_disconnects_the_session(): void
    {
        $router = $this->offlineRouter();
        $expired = RouterProfile::create(['router_id'=>$router->id,'name'=>'Restricted','type'=>'pppoe']);
        $paid = RouterProfile::create(['router_id'=>$router->id,'name'=>'Plan','type'=>'pppoe']);
        $plan = Package::create(['name'=>'Plan','router_id'=>$router->id,'router_profile_id'=>$paid->id,
            'connection_type'=>'pppoe','download_speed'=>1000,'upload_speed'=>1000,'monthly_price'=>500,'validity'=>5,'validity_unit'=>'days']);
        $this->get(route('admin.settings.setup'))->assertOk()->assertSee('Restricted');
        $this->post(route('admin.settings.save-setup'), ['expired_profiles'=>[$router->id=>['hotspot'=>$expired->id]]])
            ->assertSessionHasErrors('expired_profiles');
        $this->post(route('admin.settings.save-setup'), ['expired_profiles'=>[$router->id=>['pppoe'=>$expired->id]]])
            ->assertSessionHasNoErrors();

        $service = $this->mock(ProvisioningService::class);
        $service->shouldReceive('provisionCustomer')->once()->withArgs(fn ($c) =>
            $c->status === 'pending_activation' && RouterProfile::expiredFor($c)->is($expired))->ordered()->andReturn(['ok'=>true]);
        $service->shouldReceive('provisionCustomer')->once()->withArgs(fn ($c) =>
            $c->status === 'active' && $c->package->routerProfile->is($paid))->ordered()->andReturn(['ok'=>true]);
        $service->shouldReceive('disconnectSession')->once()->ordered()->andReturn(['ok'=>true]);
        $this->post(route('admin.customers.store'), ['mode'=>'only','router_id'=>$router->id,'package_id'=>$plan->id,
            'phone_primary'=>'01700000000','pppoe_username'=>'pending1','full_name'=>'Pending Client'])->assertSessionHasNoErrors();
        $client = Customer::where('pppoe_username','pending1')->firstOrFail();
        $this->assertDatabaseCount('payments', 0);
        $this->post(route('admin.customers.renew-pending'), ['ids'=>[$client->id]])->assertSessionHasNoErrors();
        $this->assertSame('active', $client->fresh()->status);
    }

    public function test_initial_recharge_and_bulk_pending_renewal(): void
    {
        $this->travelTo(Carbon::parse('2028-01-31 12:00:00'));
        $router = $this->offlineRouter();
        $profile = RouterProfile::create(['router_id'=>$router->id,'name'=>'Plan','type'=>'pppoe']);
        $plan = Package::create(['name'=>'Five days','router_id'=>$router->id,'router_profile_id'=>$profile->id,
            'connection_type'=>'pppoe','download_speed'=>1000,'upload_speed'=>1000,'monthly_price'=>500,'validity'=>5,'validity_unit'=>'days']);
        $this->mock(ProvisioningService::class)->shouldReceive('provisionCustomer')->twice()->andReturn(['ok'=>true]);
        $base = ['router_id'=>$router->id,'package_id'=>$plan->id,'phone_primary'=>'01700000000'];
        foreach (['only','new'] as $mode) {
            $this->post(route('admin.customers.store'),$base+['mode'=>$mode,'pppoe_username'=>$mode,'full_name'=>'Client '.$mode])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('payments',1);
        $this->get(route('admin.customers.index'))->assertOk()->assertSee('Client new')->assertDontSee('Client only');
        $this->get(route('admin.customers.index',['status'=>'pending']))->assertOk()->assertSee('Client only')->assertDontSee('Client new');
        $client = Customer::where('pppoe_username','only')->firstOrFail();
        foreach ([1,2] as $attempt) {
            $this->post(route('admin.customers.renew-pending'),['ids'=>[$client->id]])->assertRedirect(route('admin.customers.index'));
        }
        $this->assertDatabaseCount('payments',2);
        $this->assertSame('2028-02-29',$client->fresh()->expiration_date->toDateString());
        $this->get(route('admin.customers.index'))->assertOk()->assertSee('Client only');
    }

    public function test_renewal_uses_the_calendar_month_in_which_the_new_period_starts(): void
    {
        Setting::set('app.timezone', 'Asia/Dhaka');
        $this->travelTo(Carbon::parse('2029-01-30', 'Asia/Dhaka'));
        $router = $this->offlineRouter();
        $profile = RouterProfile::create(['router_id' => $router->id, 'name' => 'Monthly', 'type' => 'pppoe']);
        $plan = Package::create([
            'name' => 'Monthly', 'router_id' => $router->id, 'router_profile_id' => $profile->id,
            'connection_type' => 'pppoe', 'download_speed' => 10000, 'upload_speed' => 10000,
            'monthly_price' => 500, 'validity_unit' => 'months', 'validity' => 1,
        ]);
        $customer = Customer::create([
            'customer_id' => 'C-1', 'full_name' => 'Monthly customer', 'phone_primary' => '01700000000',
            'package_id' => $plan->id, 'router_id' => $router->id, 'connection_type' => 'pppoe',
            'status' => 'active', 'registration_date' => '2029-01-01', 'expiration_date' => '2029-02-01',
        ]);
        $this->mock(ProvisioningService::class)->shouldReceive('enableCustomer')->once()->andReturn(['ok' => true]);

        $this->post(route('admin.customers.renew', $customer), ['amount' => 500, 'payment_method' => 'cash'])
            ->assertRedirect()->assertSessionHas('success', 'Renewed until 2029-03-01.');
        $this->assertSame('2029-03-01', $customer->fresh()->expiration_date->toDateString());
    }
}
