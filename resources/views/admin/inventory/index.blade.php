@extends('layouts.admin')

@section('title', 'Inventory')
@section('heading', 'Inventory')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Stock control</span>
            <h1>Product inventory</h1>
            <p>Stock, low-stock limits and availability for every product. Leave stock empty when an item is made to order.</p>
        </div>
        <div class="row-actions">
            <a class="btn btn--outline" href="{{ route('admin.company-products.index') }}">Manage products</a>
            <a class="btn btn--gold" href="{{ route('admin.company-products.create') }}">Add product</a>
        </div>
    </div>

    @if ($totals['low'] > 0 || $totals['out'] > 0)
        <div class="alert alert--error" role="status">
            <x-icon name="alert" />
            <div>
                <strong>Stock needs attention.</strong>
                {{ $totals['low'] }} low-stock and {{ $totals['out'] }} out-of-stock products.
                <a href="{{ route('admin.inventory.index', ['stock' => 'low']) }}">Show low stock</a>.
            </div>
        </div>
    @endif

    <div class="stats-grid stats-grid--tight">
        <div class="stat-card stat-card--ink">
            <span>Total products</span>
            <strong>{{ $totals['products'] }}</strong>
            <small>{{ $totals['published'] }} published on the website</small>
        </div>
        <div class="stat-card">
            <span>Low stock</span>
            <strong>{{ $totals['low'] }}</strong>
            <small>At or below the warning level</small>
        </div>
        <div class="stat-card">
            <span>Out of stock</span>
            <strong>{{ $totals['out'] }}</strong>
            <small>Cannot be ordered online</small>
        </div>
        <div class="stat-card">
            <span>Unavailable</span>
            <strong>{{ $totals['unavailable'] }}</strong>
            <small>Marked unavailable for orders</small>
        </div>
    </div>

    <div class="filter-bar">
        <a class="filter-chip {{ $company === '' ? 'is-active' : '' }}" href="{{ route('admin.inventory.index') }}">
            All collections
        </a>
        @foreach ($companies as $slug => $item)
            <a class="filter-chip {{ $company === $slug ? 'is-active' : '' }}" href="{{ route('admin.inventory.index', array_filter(['company' => $slug, 'stock' => $stock])) }}">
                {{ $item['name'] }}
                <small>{{ (int) ($counts[$slug] ?? 0) }}</small>
            </a>
        @endforeach
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.inventory.index') }}">
            @if ($company !== '')
                <input type="hidden" name="company" value="{{ $company }}">
            @endif
            <div class="field field--grow">
                <label for="q">Search products</label>
                <input class="input" type="search" id="q" name="q" value="{{ $term }}" placeholder="Product name or fabric">
            </div>
            <div class="field">
                <label for="collection">Collection</label>
                <select class="select" id="collection" name="collection">
                    <option value="">All collections</option>
                    @foreach (config('fuel_companies.product_collections') as $value => $label)
                        <option value="{{ $value }}" @selected($collection === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="stock">Stock</label>
                <select class="select" id="stock" name="stock">
                    <option value="">All stock levels</option>
                    <option value="low" @selected($stock === 'low')>Low stock</option>
                    <option value="out" @selected($stock === 'out')>Out of stock</option>
                    <option value="untracked" @selected($stock === 'untracked')>Made to order</option>
                    <option value="available" @selected($stock === 'available')>Available for orders</option>
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                @if ($term !== '' || $collection !== '' || $stock !== '' || $company !== '')
                    <a class="btn btn--outline" href="{{ route('admin.inventory.index') }}">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($products->isEmpty())
            <div class="table-empty">
                <strong>No products match this filter</strong>
                Change the filter, or add a product to a company collection.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Collection</th>
                            <th>Stock</th>
                            <th>Availability</th>
                            <th>Stock update</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        @if ($product->image_path)
                                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                                        @else
                                            <span class="product-cell__empty" aria-hidden="true">KE</span>
                                        @endif
                                        <span>
                                            <span class="strong">{{ $product->name }}</span>
                                            <span class="sub">{{ $companies[$product->company]['name'] ?? strtoupper($product->company) }} · {{ $product->categoryLabel() }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>{{ $product->collectionLabel() }}</td>
                                <td class="nowrap">
                                    @if (! $product->tracksStock())
                                        <span class="badge badge--quoted">Made to order</span>
                                    @elseif ($product->isOutOfStock())
                                        <span class="badge badge--rejected">Out of stock</span>
                                    @elseif ($product->isLowStock())
                                        <span class="badge badge--pending">{{ $product->stock_quantity }} left · low</span>
                                    @else
                                        <span class="badge badge--completed">{{ $product->stock_quantity }} in stock</span>
                                    @endif
                                    <span class="sub">Warn at {{ $product->low_stock_threshold ?? 5 }}</span>
                                </td>
                                <td class="nowrap">
                                    <span class="badge {{ $product->is_active ? 'badge--completed' : 'badge--rejected' }}">
                                        {{ $product->is_active ? 'Published' : 'Unpublished' }}
                                    </span>
                                    <span class="badge {{ $product->is_available ? 'badge--completed' : 'badge--rejected' }}">
                                        {{ $product->is_available ? 'Available' : 'Unavailable' }}
                                    </span>
                                </td>
                                <td>
                                    <form class="stock-form" method="POST" action="{{ route('admin.inventory.stock', $product) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input class="input input--sm" type="number" name="stock_quantity" min="0" max="1000000"
                                            value="{{ $product->stock_quantity }}" placeholder="—" aria-label="Stock quantity for {{ $product->name }}">
                                        <input class="input input--sm" type="number" name="low_stock_threshold" min="0" max="100000"
                                            value="{{ $product->low_stock_threshold ?? 5 }}" aria-label="Low stock level for {{ $product->name }}">
                                        <label class="check check--compact">
                                            <input type="checkbox" name="is_available" value="1" @checked($product->is_available)>
                                            <span>Available</span>
                                        </label>
                                        <button class="btn btn--navy btn--sm" type="submit">Save</button>
                                    </form>
                                </td>
                                <td class="nowrap">
                                    <div class="row-actions">
                                        <a class="btn btn--outline btn--sm" href="{{ route('admin.company-products.edit', $product) }}">Edit</a>
                                        <a class="btn btn--outline btn--sm" href="{{ route('fuel.product', [$product->company, $product]) }}" target="_blank" rel="noopener">View</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($products->hasPages())
        <div class="card card--flush">
            @include('partials.pagination', ['paginator' => $products])
        </div>
    @endif
@endsection
