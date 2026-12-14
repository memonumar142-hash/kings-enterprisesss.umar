@extends('layouts.admin')

@section('title', 'Petrol Pump Uniforms')
@section('heading', 'Petrol Pump Uniforms')

@section('content')
    @php
        $createUrl = route('admin.company-products.create', array_filter(['company' => $company]));
        $total = $counts->sum();
    @endphp

    <div class="page-head">
        <div>
            <span class="eyebrow">Product management</span>
            <h1>Petrol Pump Uniforms</h1>
            <p>Add and edit clothing for HPCL, BPCL, IndianOil and MNGL. A product appears only in the company you choose.</p>
        </div>
        <a class="btn btn--gold" href="{{ $createUrl }}">Add product</a>
    </div>

    <div class="filter-bar">
        <a class="filter-chip {{ $company === '' ? 'is-active' : '' }}" href="{{ route('admin.company-products.index') }}">
            All collections
            <small>{{ $total }}</small>
        </a>
        @foreach ($companies as $slug => $item)
            <a class="filter-chip {{ $company === $slug ? 'is-active' : '' }}" href="{{ route('admin.company-products.index', ['company' => $slug]) }}">
                {{ $item['name'] }}
                <small>{{ (int) ($counts[$slug] ?? 0) }}</small>
            </a>
        @endforeach
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.company-products.index') }}">
            @if ($company !== '')
                <input type="hidden" name="company" value="{{ $company }}">
            @endif
            <div class="field field--grow">
                <label for="q">Search products</label>
                <input class="input" type="search" id="q" name="q" value="{{ $term }}" placeholder="Product name, fabric or description">
            </div>
            <div class="field">
                <label for="category">Category</label>
                <select class="select" id="category" name="category">
                    <option value="">All categories</option>
                    @foreach (config('fuel_companies.product_categories') as $value => $label)
                        <option value="{{ $value }}" @selected($category === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="featured">Featured</label>
                <select class="select" id="featured" name="featured">
                    <option value="">All products</option>
                    <option value="1" @selected($featured)>Featured only</option>
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                @if ($term !== '' || $category !== '' || $featured)
                    <a class="btn btn--outline" href="{{ route('admin.company-products.index', array_filter(['company' => $company])) }}">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($products->isEmpty())
            <div class="table-empty">
                <strong>{{ $term !== '' || $category !== '' ? 'No products match this filter' : 'No products yet' }}</strong>
                @if ($term !== '' || $category !== '')
                    Change the search or clear the filter.
                @else
                    The public page shows “New Collection Coming Soon” until the first product is added.
                @endif
                <div style="margin-top:14px">
                    <a class="btn btn--gold btn--sm" href="{{ $createUrl }}">Add a product</a>
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Collection</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Sizes</th>
                            <th>Status</th>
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
                                            <span class="strong">
                                                {{ $product->name }}
                                                @if ($product->is_featured)
                                                    <span class="badge badge--quoted">Featured</span>
                                                @endif
                                            </span>
                                            <span class="sub">{{ $product->fabric ?: Str::limit($product->description ?: 'No description yet', 60) }}</span>
                                            @if ($product->images->isNotEmpty())
                                                <span class="sub">{{ $product->images->count() + ($product->image_path ? 1 : 0) }} photos</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td>{{ $companies[$product->company]['name'] ?? strtoupper($product->company) }}</td>
                                <td>{{ $product->categoryLabel() }}</td>
                                <td class="nowrap">
                                    @if (! $product->tracksStock())
                                        <span class="badge badge--quoted">Made to order</span>
                                    @elseif ($product->isOutOfStock())
                                        <span class="badge badge--rejected">Out of stock</span>
                                    @elseif ($product->isLowStock())
                                        <span class="badge badge--pending">{{ $product->stock_quantity }} · low</span>
                                    @else
                                        <span class="badge badge--completed">{{ $product->stock_quantity }} in stock</span>
                                    @endif
                                </td>
                                <td>{{ $product->sizes ? implode(', ', $product->sizes) : '—' }}</td>
                                <td>
                                    <span class="badge {{ $product->is_active ? 'badge--completed' : 'badge--rejected' }}">
                                        {{ $product->is_active ? 'Published' : 'Unpublished' }}
                                    </span>
                                    @unless ($product->is_available)
                                        <span class="badge badge--rejected">Unavailable</span>
                                    @endunless
                                </td>
                                <td class="nowrap">
                                    <div class="row-actions">
                                        <a class="btn btn--outline btn--sm" href="{{ route('fuel.product', [$product->company, $product]) }}" target="_blank" rel="noopener">View</a>
                                        <a class="btn btn--outline btn--sm" href="{{ route('admin.company-products.edit', $product) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.company-products.destroy', $product) }}" data-confirm="Delete {{ $product->name }}? Its photos are removed too.">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn--danger btn--sm" type="submit">Delete</button>
                                        </form>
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
