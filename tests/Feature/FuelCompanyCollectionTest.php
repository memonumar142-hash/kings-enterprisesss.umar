<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuelCompanyCollectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_overview_lists_the_four_company_labels(): void
    {
        $response = $this->get(route('fuel.index'));

        $response->assertOk();
        $response->assertSee('Petrol Pump Uniforms');
        $response->assertSee('HPCL');
        $response->assertSee('BPCL');
        $response->assertSee('IndianOil');
        $response->assertSee('MNGL');
        $response->assertDontSee('IOCL');
        $response->assertSee('Hindustan Petroleum Corporation Limited');
        $response->assertSee('Bharat Petroleum Corporation Limited');
        $response->assertSee('Indian Oil Corporation Limited');
        $response->assertSee('Maharashtra Natural Gas Limited');
        $response->assertSee('New collection coming soon');
    }

    public function test_company_logos_exist_in_the_project(): void
    {
        foreach (config('fuel_companies.companies') as $company) {
            $this->assertFileExists(public_path($company['logo']));
        }
    }

    public function test_every_company_page_opens_with_an_empty_collection(): void
    {
        foreach (config('fuel_companies.companies') as $slug => $company) {
            $response = $this->get(route('fuel.show', $slug));

            $response->assertOk();
            $response->assertSee($company['name']);
            $response->assertSee('New Collection Coming Soon');
            $response->assertSee(asset($company['logo']), false);
        }
    }

    public function test_old_iocl_address_opens_the_indianoil_collection(): void
    {
        $this->get(route('fuel.show', 'iocl'))
            ->assertRedirect(route('fuel.show', 'indianoil'))
            ->assertStatus(301);

        $this->assertArrayNotHasKey('iocl', config('fuel_companies.companies'));
        $this->assertCount(4, config('fuel_companies.companies'));
        $this->assertCount(4, config('fuel_companies.display_order'));
    }

    public function test_no_iocl_label_is_shown_anywhere(): void
    {
        $this->get(route('fuel.index'))->assertDontSee('IOCL');
        $this->get(route('fuel.show', 'indianoil'))->assertDontSee('IOCL');
        $this->get(route('home'))->assertDontSee('IOCL');
    }

    public function test_winter_page_groups_products_by_company(): void
    {
        CompanyProduct::create([
            'company' => 'bpcl',
            'name' => 'BPCL Padded Jacket',
            'category' => 'jacket',
            'collection' => 'winter',
            'is_active' => true,
        ]);

        $this->get(route('fuel.winter'))
            ->assertOk()
            ->assertSee('Winter Collection')
            ->assertSee('BPCL Winter Collection')
            ->assertSee('BPCL Padded Jacket')
            ->assertSee('HPCL Winter Collection')
            ->assertSee('IndianOil Winter Collection')
            ->assertSee('MNGL Winter Collection');

        // A winter item stays inside its own company and its own section.
        $this->get(route('fuel.show', 'bpcl'))->assertSee('BPCL Padded Jacket');
        $this->get(route('fuel.show', 'hpcl'))->assertDontSee('BPCL Padded Jacket');
        $this->get(route('fuel.show', 'mngl'))->assertDontSee('BPCL Padded Jacket');
    }

    public function test_collections_stay_independent(): void
    {
        CompanyProduct::create([
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'category' => 'shirt',
            'sizes' => ['M', 'L'],
            'is_active' => true,
        ]);

        $this->get(route('fuel.show', 'hpcl'))
            ->assertOk()
            ->assertSee('HPCL Forecourt Shirt')
            ->assertDontSee('New Collection Coming Soon');

        $this->get(route('fuel.show', 'bpcl'))
            ->assertOk()
            ->assertDontSee('HPCL Forecourt Shirt')
            ->assertSee('New Collection Coming Soon');

        $this->get(route('fuel.show', 'indianoil'))
            ->assertOk()
            ->assertDontSee('HPCL Forecourt Shirt');
    }

    public function test_hidden_items_are_not_public(): void
    {
        $product = CompanyProduct::create([
            'company' => 'bpcl',
            'name' => 'Hidden BPCL Jacket',
            'is_active' => false,
        ]);

        $this->get(route('fuel.show', 'bpcl'))->assertDontSee('Hidden BPCL Jacket');
        $this->get(route('fuel.product', ['bpcl', $product]))->assertNotFound();
    }

    public function test_product_detail_only_opens_under_its_own_company(): void
    {
        $product = CompanyProduct::create([
            'company' => 'hpcl',
            'name' => 'HPCL Coverall',
            'category' => 'uniform_set',
            'description' => 'Two piece coverall for forecourt work.',
            'sizes' => ['L', 'XL'],
            'is_active' => true,
        ]);

        $this->get(route('fuel.product', ['hpcl', $product]))
            ->assertOk()
            ->assertSee('HPCL Coverall')
            ->assertSee('L');

        $this->get(route('fuel.product', ['bpcl', $product]))->assertNotFound();
    }

    public function test_search_and_category_filter_work(): void
    {
        CompanyProduct::create([
            'company' => 'bpcl',
            'name' => 'BPCL Summer Shirt',
            'category' => 'shirt',
            'is_active' => true,
        ]);
        CompanyProduct::create([
            'company' => 'bpcl',
            'name' => 'BPCL Winter Jacket',
            'category' => 'jacket',
            'is_active' => true,
        ]);

        $this->get(route('fuel.show', ['bpcl', 'q' => 'Summer']))
            ->assertOk()
            ->assertSee('BPCL Summer Shirt')
            ->assertDontSee('BPCL Winter Jacket');

        $this->get(route('fuel.show', ['bpcl', 'category' => 'jacket']))
            ->assertOk()
            ->assertSee('BPCL Winter Jacket')
            ->assertDontSee('BPCL Summer Shirt');
    }

    public function test_admin_can_add_a_uniform_to_one_company(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.company-products.store'), [
                'company' => 'indianoil',
                'name' => 'IndianOil Staff Trouser',
                'category' => 'trouser',
                'description' => 'Formal trouser for forecourt staff.',
                'sizes' => ['M', 'L', 'XL'],
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.company-products.index', ['company' => 'indianoil']));

        $this->assertDatabaseHas('company_products', [
            'company' => 'indianoil',
            'name' => 'IndianOil Staff Trouser',
        ]);

        $this->assertDatabaseCount('company_products', 1);
        $this->get(route('fuel.show', 'indianoil'))->assertSee('IndianOil Staff Trouser');
        $this->get(route('fuel.show', 'hpcl'))->assertDontSee('IndianOil Staff Trouser');
    }

    public function test_admin_pages_need_an_admin_login(): void
    {
        $this->get(route('admin.company-products.index'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('admin.company-products.index'))
            ->assertForbidden();
    }
}
