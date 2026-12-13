@extends('layouts.admin')

@section('title', 'Fabrics')
@section('heading', 'Fabric inventory')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Inventory</span>
            <h1>Fabrics</h1>
            <p>Optional fabric stock tracking. Stock changes only when you record a movement.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('admin.fabrics.create') }}"><x-icon name="plus" /> Add fabric</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card stat-card--ink"><span>Fabric lines</span><strong>{{ $totals['items'] }}</strong><small>Recorded fabrics</small></div>
        <div class="stat-card"><span>Low stock</span><strong>{{ $totals['low'] }}</strong><small>At or below the minimum</small></div>
        <div class="stat-card"><span>Stock value</span><strong style="font-size:22px">{{ money_inr($totals['value']) }}</strong><small>Quantity × purchase price</small></div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.fabrics.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Fabric, category, colour, supplier">
            </div>
            <div class="field">
                <label class="checkbox-inline" style="margin-top:26px">
                    <input type="checkbox" name="low" value="1" @checked(! empty($filters['low']))> Low stock only
                </label>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.fabrics.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($fabrics->isEmpty())
            <div class="table-empty">
                <strong>No fabrics found</strong>
                Add fabric lines if you want to track stock. Inventory is optional.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Fabric</th><th>Category</th><th>Colour</th><th>Quantity</th><th>Minimum</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($fabrics as $fabric)
                            <tr>
                                <td><span class="strong">{{ $fabric->name }}</span><span class="sub">{{ $fabric->supplier ?: 'No supplier' }}</span></td>
                                <td>{{ $fabric->category ?: '—' }}</td>
                                <td>{{ $fabric->colour ?: '—' }}</td>
                                <td class="nowrap">{{ $fabric->quantity }} {{ $fabric->unit }}</td>
                                <td class="nowrap">{{ $fabric->min_stock }} {{ $fabric->unit }}</td>
                                <td><span class="badge badge--{{ $fabric->isLowStock() ? 'pending' : 'completed' }}">{{ $fabric->stockLabel() }}</span></td>
                                <td class="nowrap"><a class="btn btn--outline btn--sm" href="{{ route('admin.fabrics.show', $fabric) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $fabrics])
        @endif
    </div>
@endsection
