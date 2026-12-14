@extends('layouts.app')

@section('title', 'Track Your Order')
@section('description', 'Look up a Kings Enterprises order with the order number and mobile number.')

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Track Order'],
            ]])
            <h1>Track Your Order</h1>
            <p>Enter the order number from your confirmation and the mobile number used for the order.</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container container--narrow">
            <div class="form-card">
                @if ($errors->any())
                    <div class="alert alert--error" role="alert">
                        <x-icon name="alert" />
                        <div>
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('track.lookup') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field @error('reference') has-error @enderror">
                            <label for="reference">Order number</label>
                            <input class="input" type="text" id="reference" name="reference" value="{{ old('reference') }}" required maxlength="40" placeholder="KE-SHP-2026-ABC123">
                        </div>

                        <div class="field @error('phone') has-error @enderror">
                            <label for="phone">Mobile number</label>
                            <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="14" placeholder="9975165154">
                        </div>
                    </div>

                    <div class="mt-md">
                        <button class="btn btn--gold" type="submit">Find My Order</button>
                    </div>
                </form>

                <p class="small mt-md">Both values must match. This keeps other customers from opening your order.</p>
            </div>
        </div>
    </section>
@endsection
