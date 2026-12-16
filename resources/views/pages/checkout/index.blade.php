@extends('layouts.app')

@section('title', 'Checkout')
@section('description', 'Enter the delivery details for your Kings Enterprises uniform order.')

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Cart', 'url' => route('cart.index')],
                ['label' => 'Checkout'],
            ]])
            <h1>Checkout</h1>
            <p>Give the delivery details, choose a payment method and place the order.</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            @if ($errors->any())
                <div class="alert alert--error" role="alert">
                    <x-icon name="alert" />
                    <div>
                        <strong>Please check the form.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('checkout.store') }}" data-loading>
                @csrf

                <div class="checkout-layout">
                    <div class="form-card">
                        <span class="eyebrow">Delivery details</span>
                        <h2>Where should we send the order?</h2>

                        @auth
                            <p class="small">Signed in as {{ auth()->user()->email }}. Your name, email and phone are filled in.</p>
                        @else
                            <p class="small">Checking out as a guest. You can <a href="{{ route('account.login') }}">sign in</a> to use your saved details.</p>
                        @endauth

                        @php
                            $saved = $savedAddresses ?? collect();
                            $defaultAddress = $saved->firstWhere('is_default', true) ?? $saved->first();
                        @endphp

                        <div class="form-grid">
                            @if (auth()->check() && $saved->isNotEmpty())
                                <div class="field field--full">
                                    <label for="saved_address">Use a saved delivery address</label>
                                    <select class="select" id="saved_address">
                                        <option value="">Enter a new address</option>
                                        @foreach ($saved as $address)
                                            <option value="{{ $address->id }}"
                                                data-name="{{ $address->customer_name ?? '' }}"
                                                data-phone="{{ $address->phone ?? '' }}"
                                                data-house="{{ $address->house_number }}"
                                                data-street="{{ $address->street_area }}"
                                                data-city="{{ $address->city }}"
                                                data-state="{{ $address->state }}"
                                                data-pincode="{{ $address->pincode }}"
                                                data-instructions="{{ $address->instructions ?? '' }}">
                                                {{ $address->label }} — {{ $address->oneLine() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="small">Pick an address to fill the fields below. You can still edit the fields.</span>
                                </div>
                            @endif

                            <div class="field @error('customer_name') has-error @enderror">
                                <label for="customer_name">Full name <span class="req">*</span></label>
                                <input class="input" type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $user->name ?? '') }}" required maxlength="100" autocomplete="name">
                                @error('customer_name') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('email') has-error @enderror">
                                <label for="email">Email address <span class="req">*</span></label>
                                <input class="input" type="email" id="email" name="email" value="{{ old('email', $user->email ?? '') }}" required maxlength="190" autocomplete="email">
                                @error('email') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('phone') has-error @enderror">
                                <label for="phone">Mobile number <span class="req">*</span></label>
                                <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone ?? '') }}" required maxlength="14" autocomplete="tel" placeholder="9975165154">
                                @error('phone') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('house_number') has-error @enderror">
                                <label for="house_number">House or building number <span class="req">*</span></label>
                                <input class="input" type="text" id="house_number" name="house_number" value="{{ old('house_number', $defaultAddress->house_number ?? '') }}" required maxlength="100" autocomplete="address-line1" placeholder="Flat 4B, Sai Residency">
                                @error('house_number') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('street_area') has-error @enderror">
                                <label for="street_area">Street and area <span class="req">*</span></label>
                                <input class="input" type="text" id="street_area" name="street_area" value="{{ old('street_area', $defaultAddress->street_area ?? ($user->address ?? '')) }}" required maxlength="150" autocomplete="address-line2" placeholder="Kondhwa Khurd, near the main road">
                                @error('street_area') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('pincode') has-error @enderror">
                                <label for="pincode">PIN code <span class="req">*</span></label>
                                <input class="input" type="text" id="pincode" name="pincode" value="{{ old('pincode', $defaultAddress->pincode ?? ($user->pincode ?? '')) }}" required maxlength="6" inputmode="numeric" placeholder="411048" autocomplete="postal-code">
                                @error('pincode') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('city') has-error @enderror">
                                <label for="city">City <span class="req">*</span></label>
                                <input class="input" type="text" id="city" name="city" value="{{ old('city', $defaultAddress->city ?? ($user?->city ?: 'Pune')) }}" required maxlength="100" autocomplete="address-level2">
                                @error('city') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('state') has-error @enderror">
                                <label for="state">State <span class="req">*</span></label>
                                <input class="input" type="text" id="state" name="state" value="{{ old('state', $defaultAddress->state ?? 'Maharashtra') }}" required maxlength="100" autocomplete="address-level1">
                                @error('state') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field field--full @error('instructions') has-error @enderror">
                                <label for="instructions">Delivery instructions <span class="small">(optional)</span></label>
                                <textarea class="textarea" id="instructions" name="instructions" rows="3" maxlength="500">{{ old('instructions', $defaultAddress->instructions ?? '') }}</textarea>
                                @error('instructions') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            @auth
                                <div class="field field--full">
                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="save_address" value="1" @checked(old('save_address', true))>
                                        Save this address to my account
                                    </label>
                                </div>
                                <div class="field">
                                    <label for="address_label">Address label <span class="small">(optional)</span></label>
                                    <input class="input" type="text" id="address_label" name="address_label" value="{{ old('address_label', $defaultAddress->label ?? 'Home') }}" maxlength="40" placeholder="Home, Office, Shop">
                                    @error('address_label') <span class="error-text">{{ $message }}</span> @enderror
                                </div>
                            @endauth
                        </div>

                        <h3 class="mt-lg">Payment method</h3>

                        @if ($errors->has('payment_method'))
                            <p class="error-text">{{ $errors->first('payment_method') }}</p>
                        @endif

                        <div class="payment-options">
                            @foreach ($paymentMethods as $key => $method)
                                <label class="payment-option {{ $method['enabled'] ? '' : 'is-disabled' }}">
                                    <input type="radio" name="payment_method" value="{{ $key }}"
                                           @checked(old('payment_method', 'cod') === $key)
                                           @disabled(! $method['enabled'])>
                                    <span>
                                        <strong>
                                            {{ $method['label'] }}
                                            @if ($method['gateway'])<span class="small">(UPI)</span>@endif
                                        </strong>
                                        <small>{{ $method['description'] }}</small>
                                        @if (! $method['enabled'])
                                            <small class="error-text">Not available yet. The gateway keys are not set.</small>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @if ($sandbox)
                            <p class="small">Payment gateways are in sandbox (test) mode. No real money moves until live merchant keys are set.</p>
                        @endif

                        <div class="mt-md">
                            <button class="btn btn--gold" type="submit">Place Order</button>
                        </div>
                        <p class="small mt-sm">Online payments open the provider's secure page. Kings Enterprises never sees your UPI PIN, card number or bank password. A product with no online price stays enquiry-only. For custom-made items and unpriced products, <a href="{{ route('quotes.create', ['category' => 'corporate']) }}">request a quotation</a>; the team will confirm the amount before any work starts.</p>
                    </div>

                    <aside class="cart-summary form-card">
                        <h2>Order summary</h2>

                        <div class="checkout-items">
                            @foreach ($lines as $line)
                                <div class="checkout-item">
                                    <div class="checkout-item__media">
                                        @if ($line['product']->image_path)
                                            <img src="{{ $line['product']->imageUrl() }}" alt="{{ $line['product']->name }}" loading="lazy">
                                        @else
                                            <span class="fuel-product__placeholder">KE</span>
                                        @endif
                                    </div>
                                    <div>
                                        <strong>{{ $line['product']->name }}</strong>
                                        <small>{{ $line['product']->companyDetails()['name'] ?? '' }}@if ($line['size']) · {{ $line['size'] }}@endif · Qty {{ $line['qty'] }}</small>
                                        <span>₹{{ number_format($line['line_total'], 2) }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <dl class="summary-list">
                            <div><dt>Subtotal</dt><dd>₹{{ number_format($subtotal, 2) }}</dd></div>
                            <div><dt>Delivery</dt><dd>{{ $deliveryFee > 0 ? '₹'.number_format($deliveryFee, 2) : 'Free' }}</dd></div>
                            <div class="summary-list__total"><dt>Payable</dt><dd>₹{{ number_format($total, 2) }}</dd></div>
                        </dl>

                        <a class="link-arrow" href="{{ route('cart.index') }}">Back to cart</a>
                    </aside>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            var select = document.getElementById('saved_address');
            if (!select) return;
            select.addEventListener('change', function () {
                var option = select.options[select.selectedIndex];
                if (!option || !option.value) return;
                var map = {
                    customer_name: option.dataset.name,
                    phone: option.dataset.phone,
                    house_number: option.dataset.house,
                    street_area: option.dataset.street,
                    city: option.dataset.city,
                    state: option.dataset.state,
                    pincode: option.dataset.pincode,
                    instructions: option.dataset.instructions
                };
                Object.keys(map).forEach(function (name) {
                    var field = document.getElementById(name);
                    if (field && map[name]) field.value = map[name];
                });
            });
        })();
    </script>
@endpush
