<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class CustomerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Branch $homeBranch;

    private Branch $sameRegionBranch;

    private Branch $otherCompanyBranch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $company = Company::factory()->create();
        $region = Region::factory()->for($company)->create();

        $this->homeBranch = Branch::factory()->for($region)->create(['company_id' => $company->id]);
        $this->sameRegionBranch = Branch::factory()->for($region)->create(['company_id' => $company->id]);
        $this->otherCompanyBranch = Branch::factory()->create();
    }

    private function staff(string $role, Branch $branch): User
    {
        $user = User::factory()->inBranch($branch)->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array<string, string>
     */
    private function validRegistration(): array
    {
        return [
            'name' => 'Wanjiru Kamau',
            'idNumber' => '12345678',
            'phone' => '0712345678',
            'gender' => 'Female',
            'dateOfBirth' => '1990-04-12',
        ];
    }

    public function test_a_field_officer_registers_a_pending_customer_in_their_branch(): void
    {
        $officer = $this->staff('Field Officer', $this->homeBranch);

        $this->actingAs($officer);

        Volt::test('pages.customers.create')
            ->set($this->validRegistration())
            ->call('register')
            ->assertHasNoErrors();

        $customer = Customer::firstOrFail();

        $this->assertSame(CustomerStatus::Pending, $customer->status);
        $this->assertSame($this->homeBranch->id, $customer->branch_id);
        $this->assertSame($this->homeBranch->region_id, $customer->region_id);
        $this->assertSame($this->homeBranch->company_id, $customer->company_id);
        $this->assertSame($officer->id, $customer->assigned_user_id);
    }

    public function test_registration_is_validated(): void
    {
        Customer::factory()->inBranch($this->sameRegionBranch)->create(['id_number' => '12345678']);

        $this->actingAs($this->staff('Field Officer', $this->homeBranch));

        Volt::test('pages.customers.create')
            ->call('register')
            ->assertHasErrors(['name', 'idNumber', 'phone', 'gender', 'dateOfBirth']);

        Volt::test('pages.customers.create')
            ->set($this->validRegistration())
            ->assertHasNoErrors()
            ->call('register')
            ->assertHasErrors('idNumber')
            ->set('idNumber', '87654321')
            ->set('phone', '12345')
            ->set('dateOfBirth', now()->subYears(17)->toDateString())
            ->call('register')
            ->assertHasErrors(['phone', 'dateOfBirth']);

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_the_same_id_number_may_exist_in_another_company(): void
    {
        Customer::factory()->inBranch($this->otherCompanyBranch)->create(['id_number' => '12345678']);

        $this->actingAs($this->staff('Field Officer', $this->homeBranch));

        Volt::test('pages.customers.create')
            ->set($this->validRegistration())
            ->call('register')
            ->assertHasNoErrors();
    }

    public function test_only_permitted_roles_can_register_or_review(): void
    {
        $officer = $this->staff('Field Officer', $this->homeBranch);
        $collector = $this->staff('Collections Officer', $this->homeBranch);

        $this->actingAs($officer)->get(route('customers.create'))->assertOk();
        $this->actingAs($officer)->get(route('customers.pending'))->assertForbidden();
        $this->actingAs($collector)->get(route('customers.create'))->assertForbidden();
    }

    public function test_approved_list_only_shows_approved_customers_within_scope(): void
    {
        Customer::factory()->inBranch($this->homeBranch)->approved()->create(['name' => 'Approved Home']);
        Customer::factory()->inBranch($this->sameRegionBranch)->approved()->create(['name' => 'Approved Sibling']);
        Customer::factory()->inBranch($this->homeBranch)->create(['name' => 'Pending Home']);
        Customer::factory()->inBranch($this->otherCompanyBranch)->approved()->create(['name' => 'Approved Outsider']);

        $this->actingAs($this->staff('Branch User', $this->homeBranch));

        Volt::test('pages.customers.index')
            ->assertSee('Approved Home')
            ->assertDontSee('Approved Sibling')
            ->assertDontSee('Pending Home')
            ->assertDontSee('Approved Outsider');
    }

    public function test_individual_roles_only_see_the_customers_they_registered(): void
    {
        $officer = $this->staff('Field Officer', $this->homeBranch);
        $colleague = $this->staff('Field Officer', $this->homeBranch);

        Customer::factory()->inBranch($this->homeBranch)->registeredBy($officer)->approved()->create(['name' => 'My Customer']);
        Customer::factory()->inBranch($this->homeBranch)->registeredBy($colleague)->approved()->create(['name' => 'Their Customer']);

        $this->actingAs($officer);

        Volt::test('pages.customers.index')
            ->assertSee('My Customer')
            ->assertDontSee('Their Customer')
            ->set('search', 'Customer')
            ->assertSee('My Customer');
    }

    public function test_search_narrows_the_approved_list(): void
    {
        Customer::factory()->inBranch($this->homeBranch)->approved()->create(['name' => 'Akinyi Otieno', 'id_number' => '11112222']);
        Customer::factory()->inBranch($this->homeBranch)->approved()->create(['name' => 'Baraka Mwangi', 'id_number' => '33334444']);

        $this->actingAs($this->staff('Branch User', $this->homeBranch));

        Volt::test('pages.customers.index')
            ->set('search', '3333')
            ->assertSee('Baraka Mwangi')
            ->assertDontSee('Akinyi Otieno');
    }

    public function test_a_reviewer_approves_a_pending_customer(): void
    {
        $manager = $this->staff('Regional Manager', $this->homeBranch);
        $customer = Customer::factory()->inBranch($this->sameRegionBranch)->create();

        $this->actingAs($manager);

        Volt::test('pages.customers.pending')
            ->assertSee($customer->name)
            ->call('approve', $customer->id)
            ->assertHasNoErrors();

        $customer->refresh();

        $this->assertSame(CustomerStatus::Approved, $customer->status);
        $this->assertSame($manager->id, $customer->reviewed_by);
        $this->assertNotNull($customer->reviewed_at);
    }

    public function test_rejection_requires_a_reason_and_removes_the_customer_from_the_queue(): void
    {
        $customer = Customer::factory()->inBranch($this->homeBranch)->create();

        $this->actingAs($this->staff('Branch User', $this->homeBranch));

        Volt::test('pages.customers.pending')
            ->call('startRejecting', $customer->id)
            ->call('reject')
            ->assertHasErrors('rejectionReason')
            ->set('rejectionReason', 'ID number does not match the photo')
            ->call('reject')
            ->assertHasNoErrors()
            ->assertDontSee($customer->name);

        $customer->refresh();

        $this->assertSame(CustomerStatus::Rejected, $customer->status);
        $this->assertSame('ID number does not match the photo', $customer->rejection_reason);
    }

    public function test_reviewers_cannot_approve_their_own_registrations(): void
    {
        $manager = $this->staff('Regional Manager', $this->homeBranch);
        $customer = Customer::factory()->inBranch($this->homeBranch)->registeredBy($manager)->create();

        $this->actingAs($manager);

        Volt::test('pages.customers.pending')
            ->call('approve', $customer->id)
            ->assertForbidden();

        $this->assertSame(CustomerStatus::Pending, $customer->fresh()->status);
    }

    public function test_reviewers_cannot_decide_on_customers_outside_their_scope(): void
    {
        $outsider = Customer::factory()->inBranch($this->otherCompanyBranch)->create();

        $this->actingAs($this->staff('Regional Manager', $this->homeBranch));

        $this->expectException(ModelNotFoundException::class);

        try {
            Volt::test('pages.customers.pending')->call('approve', $outsider->id);
        } finally {
            $this->assertSame(CustomerStatus::Pending, $outsider->fresh()->status);
        }
    }
}
