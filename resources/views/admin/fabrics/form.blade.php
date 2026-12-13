@extends('layouts.admin')

@section('title', $fabric->exists ? 'Edit fabric' : 'Add fabric')
@section('heading', $fabric->exists ? 'Edit fabric' : 'Add fabric')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Inventory</span>
            <h1>{{ $fabric->exists ? $fabric->name : 'Add fabric' }}</h1>
            <p>Opening quantity is recorded without changing any existing order.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.fabrics.index') }}">Back to fabrics</a>
    </div>

    <form method="POST" action="{{ $fabric->exists ? route('admin.fabrics.update', $fabric) : route('admin.fabrics.store') }}">
        @csrf
        @if ($fabric->exists)
            @method('PUT')
        @endif

        <div class="card">
            <div class="admin-form-grid">
                <div class="field">
                    <label for="name">Fabric name</label>
                    <input class="input" type="text" id="name" name="name" value="{{ old('name', $fabric->name) }}" required maxlength="150">
                </div>
                <div class="field">
                    <label for="category">Category</label>
                    <input class="input" type="text" id="category" name="category" value="{{ old('category', $fabric->category) }}" maxlength="100" placeholder="e.g. Cotton, polyester blend">
                </div>
                <div class="field">
                    <label for="colour">Colour</label>
                    <input class="input" type="text" id="colour" name="colour" value="{{ old('colour', $fabric->colour) }}" maxlength="100">
                </div>
                <div class="field">
                    <label for="supplier">Supplier</label>
                    <input class="input" type="text" id="supplier" name="supplier" value="{{ old('supplier', $fabric->supplier) }}" maxlength="150">
                </div>
                <div class="field">
                    <label for="quantity">Available quantity</label>
                    <input class="input" type="number" step="0.01" id="quantity" name="quantity" value="{{ old('quantity', $fabric->quantity ?? 0) }}" min="0" required>
                </div>
                <div class="field">
                    <label for="unit">Unit of measurement</label>
                    <input class="input" type="text" id="unit" name="unit" value="{{ old('unit', $fabric->unit ?? 'metres') }}" maxlength="20" required>
                </div>
                <div class="field">
                    <label for="purchase_price">Purchase price per unit (₹)</label>
                    <input class="input" type="number" step="0.01" id="purchase_price" name="purchase_price" value="{{ old('purchase_price', $fabric->purchase_price) }}" min="0">
                </div>
                <div class="field">
                    <label for="min_stock">Minimum stock threshold</label>
                    <input class="input" type="number" step="0.01" id="min_stock" name="min_stock" value="{{ old('min_stock', $fabric->min_stock ?? 0) }}" min="0" required>
                </div>
            </div>
            <div class="field">
                <label for="notes">Notes</label>
                <textarea class="textarea" id="notes" name="notes" rows="3" maxlength="1000">{{ old('notes', $fabric->notes) }}</textarea>
            </div>
            <label class="checkbox-inline">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $fabric->is_active ?? true))> Active fabric line
            </label>
        </div>

        <div class="form-actions">
            <button class="btn btn--gold" type="submit">{{ $fabric->exists ? 'Save fabric' : 'Add fabric' }}</button>
            <a class="btn btn--outline" href="{{ $fabric->exists ? route('admin.fabrics.show', $fabric) : route('admin.fabrics.index') }}">Cancel</a>
        </div>
    </form>

    @if ($fabric->exists)
        <form method="POST" action="{{ route('admin.fabrics.destroy', $fabric) }}" data-confirm="Delete this fabric line and its movement history?">
            @csrf
            @method('DELETE')
            <button class="btn btn--danger btn--sm" type="submit">Delete fabric</button>
        </form>
    @endif
@endsection
