@extends('layouts.app')

@section('title', 'Shopping Cart')
@section('description', 'Review the uniform products in your Kings Enterprises cart before checkout.')

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Shopping Cart'],
            ]])
            <h1>Shopping Cart</h1>
            <p>Review your items, change the quantity, then continue to checkout.</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            @if (session('cart_status'))
                <div class="alert alert--success" role="status">
                    <x-icon name="check" />
                    <span>{{ session('cart_status') }}</span>
                </div>
            @endif

            @if (session('cart_error'))
                <div class="alert alert--error" role="alert">
                    <x-icon name="alert" />
                    <span>{{ session('cart_error') }}</span>
                </div>
            @endif

            @if ($lines === [])
                <div class="empty-collection">
                    <div class="empty-collection__mark" aria-hidden="true">CART</div>
                    <h2>Your cart is empty.</h2>
                    <p>Open a company collection and add a product that has an online price.</p>
                    <div class="btn-row" style="justify-content:center">
                        <a class="btn btn--gold" href="{{ route('fuel.index') }}">Browse Collections</a>
                        <a class="btn btn--outline" href="{{ route('quotes.create') }}">Request a Quote</a>
                    </div>
                </div>
            @else
                <div class="cart-layout">
                    <div class="cart-lines">
                        @foreach ($lines as $line)
                            <article class="cart-line">
                                <div class="cart-line__media">
                                    @if ($line['product']->image_path)
                                        <img src="{{ $line['product']->imageUrl() }}" alt="{{ $line['product']->name }}" loading="lazy">
                                    @else
                                        <span class="fuel-product__placeholder">KE</span>
                                    @endif
                                </div>

                                <div class="cart-line__body">
                                    <span class="fuel-product__category">{{ $line['product']->companyDetails()['name'] ?? '' }} · {{ $line['product']->categoryLabel() }}</span>
                                    <h3><a href="{{ route('fuel.product', [$line['product']->company, $line['product']]) }}">{{ $line['product']->name }}</a></h3>
                                    @if ($line['size'])
                                        <p class="small">Size: {{ $line['size'] }}</p>
                                    @endif
                                    <p class="small">₹{{ number_format($line['unit_price'], 2) }} each</p>
                                </div>

                                <form class="cart-line__qty" method="POST" action="{{ route('cart.update', $line['key']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <label class="visually-hidden" for="qty-{{ $loop->index }}">Quantity</label>
                                    <div class="qty-stepper" data-qty>
                                        <button class="qty-stepper__btn" type="button" data-qty-step="-1" aria-label="Decrease quantity for {{ $line['product']->name }}">−</button>
                                        <input class="input" type="number" id="qty-{{ $loop->index }}" name="quantity" value="{{ $line['qty'] }}" min="1" max="{{ $line['max_qty'] }}" inputmode="numeric">
                                        <button class="qty-stepper__btn" type="button" data-qty-step="1" aria-label="Increase quantity for {{ $line['product']->name }}">+</button>
                                    </div>
                                    <button class="btn btn--outline btn--sm" type="submit">Update</button>
                                    @if ($line['max_qty'] < 99)
                                        <span class="cart-line__limit">Only {{ $line['max_qty'] }} available</span>
                                    @endif
                                </form>

                                <div class="cart-line__total">
                                    <strong>₹{{ number_format($line['line_total'], 2) }}</strong>
                                    <form method="POST" action="{{ route('cart.remove', $line['key']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="link-arrow" type="submit">Remove</button>
                                    </form>
                                </div>
                            </article>
                        @endforeach

                        <div class="btn-row mt-md">
                            <a class="btn btn--outline btn--sm" href="{{ route('fuel.index') }}">Continue shopping</a>
                            <form method="POST" action="{{ route('cart.clear') }}">
                                @csrf
                                <button class="btn btn--outline btn--sm" type="submit">Clear cart</button>
                            </form>
                        </div>
                    </div>

                    <aside class="cart-summary form-card">
                        <h2>Order summary</h2>
                        <dl class="summary-list">
                            <div><dt>Subtotal</dt><dd>₹{{ number_format($subtotal, 2) }}</dd></div>
                            <div><dt>Delivery</dt><dd>{{ $deliveryFee > 0 ? '₹'.number_format($deliveryFee, 2) : 'Free' }}</dd></div>
                            <div><dt>Items</dt><dd>{{ array_sum(array_column($lines, 'qty')) }}</dd></div>
                            <div class="summary-list__total"><dt>Total</dt><dd>₹{{ number_format($subtotal + $deliveryFee, 2) }}</dd></div>
                        </dl>
                        <a class="btn btn--gold btn--block" href="{{ route('checkout.index') }}">Proceed to Checkout</a>
                        <p class="small mt-sm">Payment is cash on delivery for now. Online payment appears after the merchant account is connected.</p>
                    </aside>
                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // Quantity steppers: stay between 1 and the stock limit.
        document.querySelectorAll('[data-qty]').forEach(function (stepper) {
            const input = stepper.querySelector('input');
            if (!input) return;

            stepper.querySelectorAll('[data-qty-step]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const step = parseInt(button.dataset.qtyStep, 10) || 0;
                    const min = parseInt(input.min, 10) || 1;
                    const max = parseInt(input.max, 10) || 99;
                    const next = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + step));
                    input.value = next;
                });
            });
        });
    </script>
@endpush
