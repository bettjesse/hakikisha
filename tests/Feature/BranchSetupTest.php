<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class BranchSetupTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Region $region;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::factory()->create();
        $this->region = Region::factory()->for($this->company)->create(['name' => 'Nairobi Region']);

        $this->admin = $this->staff('Information Technology', Branch::factory()->for($this->region)->create());
    }

    private function staff(string $role, Branch $branch): User
    {
        $user = User::factory()->inBranch($branch)->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_only_the_own_company_structure_is_listed(): void
    {
        Branch::factory()->for($this->region)->create(['name' => 'Kawangware']);
        Branch::factory()->for(Region::factory()->create(['name' => 'Rival Region']))->create(['name' => 'Rival Branch']);

        $this->actingAs($this->admin);

        Volt::test('pages.branches.index')
            ->assertSee('Nairobi Region')
            ->assertSee('Kawangware')
            ->assertDontSee('Rival Region')
            ->assertDontSee('Rival Branch');
    }

    public function test_roles_without_the_setup_permission_are_forbidden(): void
    {
        $officer = $this->staff('Field Officer', Branch::factory()->for($this->region)->create());

        $this->actingAs($officer)->get(route('branches.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('branches.index'))->assertOk()->assertSee('Regions &amp; Branches', false);
    }

    public function test_viewers_without_the_manage_permission_cannot_change_anything(): void
    {
        $viewer = $this->staff('Field Officer', Branch::factory()->for($this->region)->create());
        $viewer->givePermissionTo('setup.branches');

        $this->actingAs($viewer);

        Volt::test('pages.branches.index')
            ->assertSee('Nairobi Region')
            ->set('regionName', 'Coast Region')
            ->call('saveRegion')
            ->assertForbidden();

        $this->assertDatabaseMissing('regions', ['name' => 'Coast Region']);
    }

    public function test_a_region_can_be_created_renamed_and_must_be_unique_in_the_company(): void
    {
        $this->actingAs($this->admin);

        Volt::test('pages.branches.index')
            ->set('regionName', 'Coast Region')
            ->call('saveRegion')
            ->assertHasNoErrors();

        $coast = Region::where('name', 'Coast Region')->firstOrFail();
        $this->assertSame($this->company->id, $coast->company_id);

        Volt::test('pages.branches.index')
            ->call('editRegion', $coast->id)
            ->set('regionName', 'Nairobi Region')
            ->call('saveRegion')
            ->assertHasErrors('regionName')
            ->set('regionName', 'Mombasa Region')
            ->call('saveRegion')
            ->assertHasNoErrors();

        $this->assertSame('Mombasa Region', $coast->fresh()->name);
    }

    public function test_a_branch_can_be_created_moved_and_must_be_unique_in_its_region(): void
    {
        $other = Region::factory()->for($this->company)->create();

        $this->actingAs($this->admin);

        Volt::test('pages.branches.index')
            ->call('createBranch', $this->region->id)
            ->set('branchName', 'Kawangware')
            ->call('saveBranch')
            ->assertHasNoErrors()
            ->call('createBranch', $this->region->id)
            ->set('branchName', 'Kawangware')
            ->call('saveBranch')
            ->assertHasErrors('branchName');

        $branch = Branch::where('name', 'Kawangware')->firstOrFail();
        $this->assertSame($this->company->id, $branch->company_id);

        Volt::test('pages.branches.index')
            ->call('editBranch', $branch->id)
            ->set('branchRegionId', $other->id)
            ->call('saveBranch')
            ->assertHasNoErrors();

        $this->assertSame($other->id, $branch->fresh()->region_id);
    }

    public function test_branches_cannot_be_placed_in_another_company(): void
    {
        $foreignRegion = Region::factory()->create();

        $this->actingAs($this->admin);

        Volt::test('pages.branches.index')
            ->set('branchRegionId', $foreignRegion->id)
            ->set('branchName', 'Sneaky')
            ->call('saveBranch')
            ->assertHasErrors('branchRegionId');

        $this->assertDatabaseMissing('branches', ['name' => 'Sneaky']);
    }

    public function test_branches_of_another_company_cannot_be_deleted(): void
    {
        $foreignBranch = Branch::factory()->create();

        $this->actingAs($this->admin);

        $this->expectException(ModelNotFoundException::class);

        try {
            Volt::test('pages.branches.index')->call('deleteBranch', $foreignBranch->id);
        } finally {
            $this->assertModelExists($foreignBranch);
        }
    }

    public function test_regions_with_branches_and_branches_with_staff_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin);

        Volt::test('pages.branches.index')
            ->call('deleteRegion', $this->region->id)
            ->assertHasErrors('delete')
            ->call('deleteBranch', $this->admin->branch_id)
            ->assertHasErrors('delete');

        $this->assertModelExists($this->region);
        $this->assertModelExists($this->admin->branch);
    }

    public function test_empty_branches_and_regions_can_be_deleted(): void
    {
        $emptyRegion = Region::factory()->for($this->company)->create();
        $emptyBranch = Branch::factory()->for($this->region)->create();

        $this->actingAs($this->admin);

        Volt::test('pages.branches.index')
            ->call('deleteBranch', $emptyBranch->id)
            ->call('deleteRegion', $emptyRegion->id)
            ->assertHasNoErrors();

        $this->assertModelMissing($emptyBranch);
        $this->assertModelMissing($emptyRegion);
    }
}
