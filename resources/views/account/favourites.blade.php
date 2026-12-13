@extends('layouts.account')

@section('title', 'Favourite services')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Saved</span>
            <h1>Favourite services</h1>
            <p>Services you saved for later.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('services.index') }}">Browse services</a>
    </div>

    @if ($services->isEmpty())
        <div class="card"><div class="empty-note">You have not saved any services. Open a service page and choose "Save to favourites".</div></div>
    @else
        <div class="service-grid">
            @foreach ($services as $service)
                <div class="card">
                    <div class="card__head">
                        <h2>{{ $service->name }}</h2>
                    </div>
                    <p class="small">{{ $service->summary }}</p>
                    <div class="form-actions">
                        <a class="btn btn--navy btn--sm" href="{{ route('services.show', $service) }}">Open service</a>
                        <form method="POST" action="{{ route('account.favourites.toggle', $service) }}">
                            @csrf
                            <button class="btn btn--outline btn--sm" type="submit">Remove</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
