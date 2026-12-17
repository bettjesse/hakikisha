<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\LoanProduct;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class LoanProductTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::factory()->create();
        $this->admin = $this->staff('Information Technology');
    }

    private function staff(string $role): User
    {
        $branch = Branch::factory()->for(Region::factory()->for($this->company))->create();

        $user = User::factory()->inBranch($branch)->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function validProduct(): array
    {
        return [
            'name' => 'NAWIRI 5 WEEKS',
            'description' => 'Five week loan',
            'installments' => '5',
            'interestRate' => '31.3',
            'minAmount' => '21000',
            'maxAmount' => '50000',
        ];
    }

    public function test_only_the_own_company_products_are_listed_and_searchable(): void
    {
        LoanProduct::factory()->for($this->company)->create(['name' => 'BUSTA 4 WEEKS']);
        LoanProduct::factory()->for($this->company)->create(['name' => 'FARAJA 6 WEEKS']);
        LoanProduct::factory()->create(['name' => 'RIVAL PRODUCT']);

        $this->actingAs($this->admin);

        Volt::test('pages.products.index')
            ->assertSee('BUSTA 4 WEEKS')
            ->assertSee('FARAJA 6 WEEKS')
            ->assertDontSee('RIVAL PRODUCT')
            ->set('search', 'FARAJA')
            ->assertSee('FARAJA 6 WEEKS')
            ->assertDontSee('BUSTA 4 WEEKS');
    }

    public function test_roles_without_the_setup_permission_are_forbidden(): void
    {
        $this->actingAs($this->staff('Field Officer'))->get(route('products.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('products.index'))->assertOk()->assertSee('Loan Products');
    }

    public function test_viewers_without_the_manage_permission_cannot_change_products(): void
    {
        $viewer = $this->staff('Field Officer');
        $viewer->givePermissionTo('setup.products');
        $product = LoanProduct::factory()->for($this->company)->create();

        $this->actingAs($viewer);

        Volt::test('pages.products.index')
            ->assertSee($product->name)
            ->set($this->validProduct())
            ->call('save')
            ->assertForbidden();

        Volt::test('pages.products.index')->call('toggleActive', $product->id)->assertForbidden();

        $this->assertTrue($product->fresh()->is_active);
        $this->assertDatabaseCount('loan_products', 1);
    }

    public function test_a_product_can_be_created_for_the_company(): void
    {
        $this->actingAs($this->admin);

        Volt::test('pages.products.index')
            ->set($this->validProduct())
            ->set('isGroup', true)
            ->call('save')
            ->assertHasNoErrors();

        $product = LoanProduct::firstOrFail();

        $this->assertSame($this->company->id, $product->company_id);
        $this->assertSame(5, $product->installments);
        $this->assertSame('31.30', $product->interest_rate);
        $this->assertSame(21000, $product->min_amount);
        $this->assertTrue($product->is_group);
        $this->assertTrue($product->is_active);
    }

    public function test_product_input_is_validated(): void
    {
        $this->actingAs($this->admin);

        Volt::test('pages.products.index')
            ->call('save')
            ->assertHasErrors(['name', 'installments', 'interestRate', 'minAmount', 'maxAmount'])
            ->set($this->validProduct())
            ->set('minAmount', '60000')
            ->call('save')
            ->assertHasErrors('maxAmount')
            ->set('minAmount', '21000')
            ->set('interestRate', '150')
            ->call('save')
            ->assertHasErrors('interestRate');

        $this->assertDatabaseCount('loan_products', 0);
    }

    public function test_a_product_can_be_edited_and_deactivated(): void
    {
        $product = LoanProduct::factory()->for($this->company)->create(['name' => 'Old name']);

        $this->actingAs($this->admin);

        Volt::test('pages.products.index')
            ->call('edit', $product->id)
            ->assertSet('name', 'Old name')
            ->set('name', 'New name')
            ->call('save')
            ->assertHasNoErrors()
            ->call('toggleActive', $product->id);

        $product->refresh();

        $this->assertSame('New name', $product->name);
        $this->assertFalse($product->is_active);

        Volt::test('pages.products.index')->call('toggleActive', $product->id);

        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_products_of_another_company_cannot_be_changed(): void
    {
        $foreign = LoanProduct::factory()->create();

        $this->actingAs($this->admin);

        $this->expectException(ModelNotFoundException::class);

        try {
            Volt::test('pages.products.index')->call('toggleActive', $foreign->id);
        } finally {
            $this->assertTrue($foreign->fresh()->is_active);
        }
    }
}
