<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\User;
use App\Services\Supabase\AuthClient;
use App\Services\Supabase\StorageClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SupabaseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_a_picture_path_follows_the_company_and_collection_folders(): void
    {
        $client = new StorageClient('https://demo.supabase.co', 'service-key', 'kings-enterprises');
        $file = UploadedFile::fake()->image('Navy Shirt.jpg');

        $path = $client->pathFor($file, 'indianoil', 'winter');

        $this->assertStringStartsWith('indian-oil/winter-collection/navy-shirt-', $path);
        $this->assertStringEndsWith('.jpg', $path);
        $this->assertTrue($client->enabled());
    }

    public function test_every_company_uses_its_own_folder_name(): void
    {
        $client = new StorageClient('https://demo.supabase.co', 'service-key', 'kings-enterprises');
        $file = UploadedFile::fake()->image('jacket.png');

        $this->assertStringStartsWith('hpcl/products/', $client->pathFor($file, 'hpcl', 'regular'));
        $this->assertStringStartsWith('bpcl/products/', $client->pathFor($file, 'bpcl', 'regular'));
        $this->assertStringStartsWith('indian-oil/products/', $client->pathFor($file, 'indianoil', 'regular'));
        $this->assertStringStartsWith('indian-oil/winter-collection/', $client->pathFor($file, 'indianoil', 'winter'));
    }

    public function test_the_same_picture_gets_the_same_path(): void
    {
        $client = new StorageClient('https://demo.supabase.co', 'service-key', 'kings-enterprises');
        $file = UploadedFile::fake()->image('shirt.jpg');

        $this->assertSame(
            $client->pathFor($file, 'hpcl', 'regular'),
            $client->pathFor($file, 'hpcl', 'regular')
        );
    }

    public function test_a_public_url_points_back_to_its_object_path(): void
    {
        $client = new StorageClient('https://demo.supabase.co', 'service-key', 'kings-enterprises');
        $path = 'hpcl/products/shirt-abc123.jpg';
        $url = $client->publicUrl($path);

        $this->assertSame('https://demo.supabase.co/storage/v1/object/public/kings-enterprises/hpcl/products/shirt-abc123.jpg', $url);
        $this->assertSame($path, $client->pathFromUrl($url));
        $this->assertTrue($client->ownsUrl($url));
        $this->assertFalse($client->ownsUrl('https://example.com/photo.jpg'));
    }

    public function test_without_keys_supabase_is_off_and_uploads_stay_local(): void
    {
        $this->assertFalse((new StorageClient('', '', ''))->enabled());
        $this->assertFalse((new AuthClient('', '', ''))->enabled());

        $response = $this->actingAs($this->admin())->post(route('admin.company-products.store'), [
            'company' => 'hpcl',
            'name' => 'Local shirt',
            'collection' => 'regular',
            'is_active' => '1',
            'images' => [UploadedFile::fake()->image('shirt.jpg')],
        ]);

        $response->assertRedirect();

        $product = CompanyProduct::where('name', 'Local shirt')->firstOrFail();
        $this->assertStringStartsWith('assets/products/hpcl/', $product->image_path);
        $this->assertTrue(is_file(public_path($product->image_path)));

        @unlink(public_path($product->image_path));
    }

    public function test_an_admin_can_save_a_winter_product_with_specifications(): void
    {
        $this->actingAs($this->admin())->post(route('admin.company-products.store'), [
            'company' => 'indianoil',
            'name' => 'Winter jacket',
            'collection' => 'winter',
            'short_description' => 'Quilted jacket for night shifts',
            'description' => 'A warm jacket for the winter collection.',
            'specifications' => "GSM: 180\nFit: Regular",
            'is_active' => '1',
        ])->assertRedirect();

        $product = CompanyProduct::where('name', 'Winter jacket')->firstOrFail();

        $this->assertSame('winter', $product->collection);
        $this->assertSame('Quilted jacket for night shifts', $product->short_description);
        $this->assertSame(['GSM' => '180', 'Fit' => 'Regular'], $product->specifications);
        $this->assertSame('Winter Collection', $product->collectionLabel());
    }

    public function test_a_product_moves_between_regular_and_winter(): void
    {
        $product = CompanyProduct::create([
            'company' => 'bpcl',
            'name' => 'Point collar shirt',
            'collection' => 'regular',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())->put(route('admin.company-products.update', $product), [
            'company' => 'bpcl',
            'name' => 'Point collar shirt',
            'collection' => 'winter',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('winter', $product->fresh()->collection);
    }

    public function test_an_admin_can_replace_the_cover_photo(): void
    {
        $product = CompanyProduct::create([
            'company' => 'hpcl',
            'name' => 'Cover shirt',
            'collection' => 'regular',
            'image_path' => 'assets/products/hpcl/cover-old.jpg',
            'is_active' => true,
        ]);

        @mkdir(public_path('assets/products/hpcl'), 0755, true);
        file_put_contents(public_path('assets/products/hpcl/cover-old.jpg'), 'old');
        file_put_contents(public_path('assets/products/hpcl/cover-new.jpg'), 'new');

        $product->images()->create(['image_path' => 'assets/products/hpcl/cover-new.jpg', 'sort_order' => 1]);

        $this->actingAs($this->admin())
            ->delete(route('admin.company-products.cover.destroy', $product))
            ->assertRedirect(route('admin.company-products.edit', $product));

        $product->refresh();

        $this->assertSame('assets/products/hpcl/cover-new.jpg', $product->image_path);
        $this->assertFalse(is_file(public_path('assets/products/hpcl/cover-old.jpg')));
        $this->assertCount(0, $product->images);

        @unlink(public_path('assets/products/hpcl/cover-new.jpg'));
    }

    public function test_an_unknown_collection_is_rejected(): void
    {
        $this->actingAs($this->admin())->post(route('admin.company-products.store'), [
            'company' => 'hpcl',
            'name' => 'Bad collection',
            'collection' => 'summer',
            'is_active' => '1',
        ])->assertSessionHasErrors('collection');
    }
}
