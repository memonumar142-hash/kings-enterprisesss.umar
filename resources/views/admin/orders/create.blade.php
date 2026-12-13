@extends('layouts.admin')

@section('title', 'New order')
@section('heading', 'New order')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Production</span>
            <h1>New order</h1>
            <p>Record the customer requirement. The order reference is generated automatically.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.orders.index') }}">Back to orders</a>
    </div>

    <form method="POST" action="{{ route('admin.orders.store') }}">
        @csrf

        <div class="card">
            <div class="card__head"><h2>Order details</h2></div>
            @include('admin.orders.form', ['order' => null])
        </div>

        <div class="card">
            <div class="card__head"><h2>Clothing items (optional)</h2></div>
            <p class="hint" style="margin-bottom:12px">Add the individual garments in this order. You can also add items later from the order page.</p>

            @for ($i = 0; $i < 3; $i++)
                <div class="admin-form-grid">
                    <div class="field">
                        <label for="item_description_{{ $i }}">Item description</label>
                        <input class="input" type="text" id="item_description_{{ $i }}" name="items[{{ $i }}][description]" value="{{ old("items.$i.description") }}" maxlength="150" placeholder="e.g. Boys' summer shirt">
                    </div>
                    <div class="field">
                        <label for="item_garment_{{ $i }}">Garment type</label>
                        <select class="select" id="item_garment_{{ $i }}" name="items[{{ $i }}][garment_type]">
                            @foreach ($garments as $value => $label)
                                <option value="{{ $value }}" @selected(old("items.$i.garment_type") === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="item_quantity_{{ $i }}">Quantity</label>
                        <input class="input" type="number" id="item_quantity_{{ $i }}" name="items[{{ $i }}][quantity]" min="1" max="100000" value="{{ old("items.$i.quantity", 1) }}">
                    </div>
                    <div class="field">
                        <label for="item_fabric_{{ $i }}">Fabric</label>
                        <input class="input" type="text" id="item_fabric_{{ $i }}" name="items[{{ $i }}][fabric]" value="{{ old("items.$i.fabric") }}" maxlength="150">
                    </div>
                </div>
            @endfor
        </div>

        <div class="form-actions">
            <button class="btn btn--gold" type="submit">Create order</button>
            <a class="btn btn--outline" href="{{ route('admin.orders.index') }}">Cancel</a>
        </div>
    </form>
@endsection
