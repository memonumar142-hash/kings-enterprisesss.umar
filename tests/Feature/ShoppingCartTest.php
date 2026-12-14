<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingCartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function product(array $overrides = []): CompanyProduct
    {
        return CompanyProduct::create(array_merge([
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'category' => 'shirt',
            'sizes' => [],
            'price' => 499.00,
            'stock_quantity' => 5,
            'is_active' => true,
            'is_available' => true,
        ], $overrides));
    }

    public function test_product_cards_have_an_add_to_cart_button_and_price(): void
    {
        $this->product();
        $this->product(['name' => 'HPCL Winter Jacket', 'sizes' => ['M', 'L'], 'price' => 1299]);

        $this->get(route('fuel.show', 'hpcl'))
            ->assertOk()
            ->assertSee('Add to Cart')
            ->assertSee('₹499.00')
            ->assertSee('Choose size')
            ->assertSee('₹1,299.00');
    }

    public function test_cart_shows_photo_name_company_quantity_and_totals(): void
    {
        $product = $this->product([
            'image_path' => 'assets/images/chef-uniform.jpg',
            'sizes' => ['M', 'L'],
        ]);

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => 'M',
            'quantity' => 2,
        ])->assertRedirect(route('cart.index'));

        $delivery = (float) config('shop.delivery_fee', 0);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('HPCL Forecourt Shirt')
            ->assertSee('HPCL')
            ->assertSee('assets/images/chef-uniform.jpg', false)
            ->assertSee('998.00')
            ->assertSee('Delivery')
            ->assertSee($delivery > 0 ? number_format($delivery, 2) : 'Free')
            ->assertSee(number_format(998 + $delivery, 2))
            ->assertSee('Remove')
            ->assertSee('Shopping cart with 2 items', false);
    }

    public function test_the_cart_survives_navigation_and_refresh(): void
    {
        $product = $this->product();

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->get(route('home'))->assertOk()->assertSee('Shopping cart with 1 item', false);
        $this->get(route('fuel.show', 'hpcl'))->assertSee('Shopping cart with 1 item', false);
        $this->get(route('cart.index'))->assertSee('HPCL Forecourt Shirt');
        $this->get(route('cart.index'))->assertSee('HPCL Forecourt Shirt');
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $product = $this->product();

        foreach ([0, -3, 100] as $quantity) {
            $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => $quantity])
                ->assertSessionHasErrors('quantity');
        }

        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_unavailable_and_out_of_stock_products_are_rejected(): void
    {
        $unavailable = $this->product(['name' => 'Hidden Shirt', 'is_available' => false]);
        $soldOut = $this->product(['name' => 'Sold Out Shirt', 'stock_quantity' => 0]);

        $this->post(route('cart.add'), ['product_id' => $unavailable->id])
            ->assertSessionHas('cart_error');

        $this->post(route('cart.add'), ['product_id' => $soldOut->id])
            ->assertSessionHas('cart_error');

        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_quantity_cannot_exceed_the_stock_left(): void
    {
        $product = $this->product(['stock_quantity' => 2]);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 5])
            ->assertSessionHas('cart_error', 'Only 2 pieces are available for HPCL Forecourt Shirt.');

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $key = $product->id.':-';

        // A later stock cut or a large update is clamped to the stock left.
        $this->patch(route('cart.update', $key), ['quantity' => 50])
            ->assertRedirect(route('cart.index'));

        $product->update(['stock_quantity' => 1]);

        $this->get(route('cart.index'))
            ->assertSee('HPCL Forecourt Shirt')
            ->assertSee('value="1"', false)
            ->assertSee('Shopping cart with 1 item', false);
    }

    public function test_items_that_become_unavailable_leave_the_cart(): void
    {
        $product = $this->product();

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $product->update(['is_available' => false]);

        $this->get(route('cart.index'))->assertSee('Your cart is empty');
        $this->get(route('home'))->assertSee('Shopping cart with 0 items', false);
    }

    public function test_customer_can_remove_an_item(): void
    {
        $product = $this->product();

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->delete(route('cart.remove', $product->id.':-'))
            ->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }
}
