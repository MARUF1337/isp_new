<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Setting;
use App\Models\SubZone;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SubZoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_on_a_branch_only_install_keeps_existing_sub_zones_and_links_new_ones_to_the_selected_zone(): void
    {
        Setting::set('app.installed', true);
        $this->actingAs(User::factory()->create());
        $legacyZone = Zone::create(['name' => 'North']);
        $selectedZone = Zone::create(['name' => 'South']);
        $branch = Branch::create(['name' => 'North branch', 'zone_id' => $legacyZone->id]);

        Schema::drop('sub_zones');
        (require database_path('migrations/2026_12_17_145257_create_sub_zones_table.php'))->up();
        $legacy = SubZone::create(['name' => 'Old market', 'branch_id' => $branch->id]);

        $result = $this->postJson(route('admin.subzones.store'), ['name' => 'Prosika MOR', 'zone_id' => $selectedZone->id])
            ->assertOk()->assertJsonPath('ok', true);
        $id = $result->json('subZone.id');
        $this->assertDatabaseHas('sub_zones', ['id' => $id, 'zone_id' => $selectedZone->id, 'branch_id' => null]);
        $this->assertDatabaseHas('sub_zones', ['id' => $legacy->id, 'zone_id' => $legacyZone->id, 'branch_id' => $branch->id]);

        (require database_path('migrations/2026_12_20_000003_add_zone_id_to_sub_zones_table.php'))->up();
        (require database_path('migrations/2026_12_20_000004_make_branch_id_nullable_in_sub_zones_table.php'))->up();
        $this->putJson(route('admin.subzones.update', $id), ['name' => 'Prosika MOR', 'zone_id' => $legacyZone->id])
            ->assertOk()->assertJsonPath('subZone.id', $id);
        $this->assertDatabaseHas('sub_zones', ['id' => $id, 'zone_id' => $legacyZone->id]);
    }
}
