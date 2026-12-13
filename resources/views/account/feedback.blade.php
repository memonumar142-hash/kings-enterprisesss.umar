@extends('layouts.account')

@section('title', 'Share feedback')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Feedback</span>
            <h1>Share your experience</h1>
            <p>Feedback from verified customers is reviewed by the team before it can appear on the website.</p>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('account.feedback.store') }}">
            @csrf
            <div class="admin-form-grid">
                <div class="field">
                    <label for="order_id">Related order (optional)</label>
                    <select class="select" id="order_id" name="order_id">
                        <option value="">Not related to a specific order</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->id }}" @selected(old('order_id') == $order->id)>{{ $order->reference }} · {{ $order->categoryLabel() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="service">Service (optional)</label>
                    <select class="select" id="service" name="service">
                        <option value="">Choose a service</option>
                        @foreach ($services as $label)
                            <option value="{{ $label }}" @selected(old('service') === $label)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="rating">Rating</label>
                    <select class="select" id="rating" name="rating" required>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected(old('rating') == $i)>{{ $i }} star{{ $i === 1 ? '' : 's' }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="comments">Your feedback</label>
                <textarea class="textarea" id="comments" name="comments" rows="5" maxlength="2000" required>{{ old('comments') }}</textarea>
                <span class="hint">Suggestions, service feedback and general comments are welcome. Do not include other people's private details.</span>
            </div>
            <div class="form-actions">
                <button class="btn btn--gold" type="submit">Submit feedback</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card__head"><h2>How moderation works</h2></div>
        <ul class="feature-list" style="grid-template-columns:1fr">
            <li><x-icon name="check" /> Only feedback from verified customers can be approved.</li>
            <li><x-icon name="check" /> The administrator reviews every submission.</li>
            <li><x-icon name="check" /> Nothing is published automatically, and testimonials are never written for you.</li>
        </ul>
    </div>
@endsection
