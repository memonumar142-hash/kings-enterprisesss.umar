@extends('layouts.account')

@section('title', 'Delivery addresses')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Account</span>
            <h1>Saved delivery addresses</h1>
            <p>Keep the addresses you use often. Your default address fills in at checkout.</p>
        </div>
    </div>

    <div class="split-lists">
        <div>
            @if ($addresses->isEmpty())
                <div class="card">
                    <div class="empty-note">No saved addresses yet. Add one on the right, or save the address during checkout.</div>
                </div>
            @else
                @foreach ($addresses as $address)
                    <div class="card">
                        <div class="card__head">
                            <h2>{{ $address->label }}</h2>
                            @if ($address->is_default)
                                <span class="badge badge--completed">Default</span>
                            @endif
                        </div>

                        <p>
                            @if ($address->customer_name){{ $address->customer_name }}<br>@endif
                            {{ $address->house_number }}<br>
                            {{ $address->street_area }}<br>
                            {{ $address->city }}, {{ $address->state }} {{ $address->pincode }}
                            @if ($address->phone)<br>{{ $address->phone }}@endif
                        </p>
                        @if ($address->instructions)
                            <p class="small">Delivery instructions: {{ $address->instructions }}</p>
                        @endif

                        <div class="row-actions mt-sm">
                            @unless ($address->is_default)
                                <form method="POST" action="{{ route('account.addresses.default', $address) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn--outline btn--sm" type="submit">Make default</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--outline btn--sm" type="submit">Remove</button>
                            </form>
                        </div>

                        <details class="mt-md">
                            <summary class="small">Edit this address</summary>
                            <form method="POST" action="{{ route('account.addresses.update', $address) }}" class="mt-sm">
                                @csrf
                                @method('PUT')
                                @include('account.addresses.partials.fields', ['address' => $address, 'prefix' => 'edit-'.$address->id])
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="is_default" value="1" @checked($address->is_default)> Use as default delivery address
                                </label>
                                <div class="form-actions">
                                    <button class="btn btn--navy btn--sm" type="submit">Update address</button>
                                </div>
                            </form>
                        </details>
                    </div>
                @endforeach
            @endif
        </div>

        <div class="card">
            <div class="card__head"><h2>Add a delivery address</h2></div>
            <form method="POST" action="{{ route('account.addresses.store') }}">
                @csrf
                @include('account.addresses.partials.fields', ['address' => null, 'prefix' => 'new'])
                <label class="checkbox-inline">
                    <input type="checkbox" name="is_default" value="1" @checked($addresses->isEmpty())> Use as default delivery address
                </label>
                <div class="form-actions">
                    <button class="btn btn--gold" type="submit">Save address</button>
                </div>
            </form>
        </div>
    </div>
@endsection
