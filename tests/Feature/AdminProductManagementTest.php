<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\CompanyProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    protected array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            $full = public_path($path);

            if (File::isFile($full)) {
                File::delete($full);
            }
        }

        parent::tearDown();
    }

    protected function admin(): User
    {
        // The seeder may already have created this account from the environment.
        return User::updateOrCreate(
            ['email' => 'admin.king@gmail.com'],
            [
                'name' => 'Kings Enterprises Admin',
                'password' => Hash::make('Admin-Pass-2026'),
                'is_admin' => true,
            ]
        );
    }

    protected function rememberFiles(CompanyProduct $product): void
    {
        $product->load('images');

        if ($product->image_path) {
            $this->createdFiles[] = $product->image_path;
        }

        foreach ($product->images as $image) {
            $this->createdFiles[] = $image->image_path;
        }
    }

    public function test_admin_can_sign_in_with_the_configured_account(): void
    {
        $this->admin();

        $this->post(route('admin.login.attempt'), [
            'password' => 'Admin-Pass-2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Product collections');
    }

    public function test_the_dashboard_has_an_add_product_button(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Add product')
            ->assertSee(route('admin.company-products.create'), false);
    }

    public function test_the_add_product_page_has_simple_fields_and_a_photo_picker(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.company-products.create'))
            ->assertOk()
            ->assertSee('Add a product')
            ->assertSee('name="name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('data-upload-box', false)
            ->assertSee('Drag photos here, or click to choose')
            ->assertSee('name="images[]"', false)
            ->assertSee('upload-preview', false);
    }

    public function test_admin_can_sign_out(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_a_customer_account_cannot_sign_in_to_the_admin_area(): void
    {
        User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'Customer-Pass-2026',
            'is_admin' => false,
        ]);

        $this->post(route('admin.login.attempt'), [
            'password' => 'Customer-Pass-2026',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_public_registration_cannot_create_an_administrator(): void
    {
        $this->post(route('account.register.store'), [
            'name' => 'Test Customer',
            'email' => 'new.customer@example.com',
            'phone' => '9000000009',
            'password' => 'Customer-Pass-2026',
            'password_confirmation' => 'Customer-Pass-2026',
            'is_admin' => 1,
            'consent' => 1,
        ]);

        $user = User::where('email', 'new.customer@example.com')->first();

        $this->assertNotNull($user);
        $this->assertFalse($user->is_admin);
    }

    public function test_admin_can_add_a_product_with_photos_colours_and_featured_flag(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.company-products.store'), [
                'company' => 'bpcl',
                'name' => 'BPCL Forecourt Shirt',
                'category' => 'shirt',
                'description' => 'Half sleeve shirt for forecourt staff.',
                'fabric' => 'Poly cotton 180 GSM',
                'colours' => 'Navy, White, Navy',
                'sizes' => ['M', 'L', 'XL'],
                'images' => [
                    UploadedFile::fake()->image('front.jpg'),
                    UploadedFile::fake()->image('back.jpg'),
                ],
                'sort_order' => 1,
                'is_active' => 1,
                'is_featured' => 1,
            ])
            ->assertRedirect(route('admin.company-products.index', ['company' => 'bpcl']));

        $product = CompanyProduct::firstOrFail();
        $this->rememberFiles($product);

        $this->assertSame('bpcl', $product->company);
        $this->assertSame(['Navy', 'White'], $product->colours);
        $this->assertSame('Poly cotton 180 GSM', $product->fabric);
        $this->assertTrue($product->is_featured);
        $this->assertNotNull($product->image_path);
        $this->assertCount(1, $product->images);
        $this->assertFileExists(public_path($product->image_path));

        // The public website shows the new product, its details and the WhatsApp button.
        $this->get(route('fuel.product', ['bpcl', $product]))
            ->assertOk()
            ->assertSee('BPCL Forecourt Shirt')
            ->assertSee('Poly cotton 180 GSM')
            ->assertSee('Navy, White')
            ->assertSee('Enquire on WhatsApp')
            ->assertSee('Featured');

        $this->get(route('fuel.show', 'bpcl'))->assertSee('BPCL Forecourt Shirt');

        // The product never appears in another company collection.
        $this->get(route('fuel.show', 'hpcl'))->assertDontSee('BPCL Forecourt Shirt');
        $this->get(route('fuel.show', 'indianoil'))->assertDontSee('BPCL Forecourt Shirt');
    }

    public function test_admin_can_edit_a_product_and_the_website_updates(): void
    {
        $admin = $this->admin();
        $product = CompanyProduct::create([
            'company' => 'hpcl',
            'name' => 'Old Shirt Name',
            'category' => 'shirt',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.company-products.update', $product), [
                'company' => 'hpcl',
                'name' => 'HPCL Staff Shirt',
                'category' => 'tshirt',
                'description' => 'Updated description.',
                'fabric' => 'Cotton',
                'colours' => 'Orange',
                'sizes' => ['S', 'M'],
                'is_active' => 1,
                'is_featured' => 1,
            ])
            ->assertRedirect(route('admin.company-products.index', ['company' => 'hpcl']));

        $product->refresh();

        $this->assertSame('HPCL Staff Shirt', $product->name);
        $this->assertSame('tshirt', $product->category);
        $this->assertTrue($product->is_featured);

        $this->get(route('fuel.product', ['hpcl', $product]))
            ->assertSee('HPCL Staff Shirt')
            ->assertSee('T-shirts')
            ->assertSee('Cotton')
            ->assertSee('Orange');

        $this->get(route('fuel.show', 'hpcl'))
            ->assertSee('HPCL Staff Shirt')
            ->assertDontSee('Old Shirt Name');
    }

    public function test_admin_can_delete_a_product_and_it_leaves_the_website(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.company-products.store'), [
            'company' => 'indianoil',
            'name' => 'IndianOil Jacket',
            'category' => 'jacket',
            'images' => [UploadedFile::fake()->image('jacket.jpg')],
            'is_active' => 1,
        ]);

        $product = CompanyProduct::firstOrFail();
        $this->rememberFiles($product);
        $coverPath = public_path($product->image_path);

        $this->get(route('fuel.show', 'indianoil'))->assertSee('IndianOil Jacket');

        $this->actingAs($admin)
            ->delete(route('admin.company-products.destroy', $product))
            ->assertRedirect(route('admin.company-products.index', ['company' => 'indianoil']));

        $this->assertDatabaseCount('company_products', 0);
        $this->assertFileDoesNotExist($coverPath);
        $this->get(route('fuel.show', 'indianoil'))->assertDontSee('IndianOil Jacket');
    }

    public function test_admin_can_remove_one_photo_from_a_product(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.company-products.store'), [
            'company' => 'hpcl',
            'name' => 'HPCL Trousers',
            'category' => 'trouser',
            'images' => [
                UploadedFile::fake()->image('one.jpg'),
                UploadedFile::fake()->image('two.jpg'),
            ],
            'is_active' => 1,
        ]);

        $product = CompanyProduct::firstOrFail();
        $this->rememberFiles($product);

        $image = CompanyProductImage::firstOrFail();
        $path = public_path($image->image_path);

        $this->actingAs($admin)
            ->delete(route('admin.company-products.images.destroy', [$product, $image]))
            ->assertRedirect(route('admin.company-products.edit', $product));

        $this->assertDatabaseCount('company_product_images', 0);
        $this->assertFileDoesNotExist($path);
    }

    public function test_dashboard_shows_product_totals_for_each_company(): void
    {
        CompanyProduct::create(['company' => 'hpcl', 'name' => 'A', 'is_active' => true]);
        CompanyProduct::create(['company' => 'hpcl', 'name' => 'B', 'is_active' => true]);
        CompanyProduct::create(['company' => 'bpcl', 'name' => 'C', 'is_active' => true]);
        CompanyProduct::create(['company' => 'indianoil', 'name' => 'D', 'is_active' => true]);

        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Total products');
        $response->assertSee('Product collections');
        $response->assertSee('HPCL');
        $response->assertSee('BPCL');
        $response->assertSee('IndianOil');
        $response->assertSee('4');
    }

    public function test_admin_can_change_the_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'Admin-Pass-2026',
                'password' => 'New-Admin-Pass-2026',
                'password_confirmation' => 'New-Admin-Pass-2026',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('New-Admin-Pass-2026', $admin->fresh()->password));
        $this->assertFalse(Hash::check('Admin-Pass-2026', $admin->fresh()->password));
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'wrong-password',
                'password' => 'New-Admin-Pass-2026',
                'password_confirmation' => 'New-Admin-Pass-2026',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Admin-Pass-2026', $admin->fresh()->password));
    }

    public function test_guests_and_customers_cannot_manage_products(): void
    {
        $this->get(route('admin.company-products.index'))->assertRedirect(route('admin.login'));

        $customer = User::factory()->create(['is_admin' => false]);

        $this->actingAs($customer)
            ->post(route('admin.company-products.store'), [
                'company' => 'hpcl',
                'name' => 'Not allowed',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('company_products', 0);
    }
}
