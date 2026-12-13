@extends('layouts.admin')

@section('title', 'Enquiry '.$enquiry->reference)
@section('heading', 'Enquiry '.$enquiry->reference)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Bulk enquiry</span>
            <h1>{{ $enquiry->reference }}</h1>
            <p>Received {{ $enquiry->created_at->format('l, j F Y \a\t g:i A') }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span>
            <a class="btn btn--outline" href="{{ route('admin.enquiries.index') }}">Back to list</a>
        </div>
    </div>

    <div class="detail-grid">
        <div class="card">
            <div class="card__head">
                <h2>Requirement</h2>
            </div>
            <dl class="detail-list">
                <div class="detail-row"><dt>Organisation</dt><dd><strong>{{ $enquiry->name }}</strong> ({{ $enquiry->categoryLabel() }})</dd></div>
                <div class="detail-row"><dt>Contact person</dt><dd>{{ $enquiry->contact_person }}</dd></div>
                <div class="detail-row"><dt>Phone</dt><dd><a href="{{ phone_tel($enquiry->phone) }}">{{ $enquiry->phone }}</a></dd></div>
                <div class="detail-row">
                    <dt>Email</dt>
                    <dd>
                        @if ($enquiry->email)
                            <a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a>
                        @else
                            Not provided
                        @endif
                    </dd>
                </div>
                <div class="detail-row"><dt>Uniform category</dt><dd>{{ config('kings.uniform_categories')[$enquiry->uniform_category] ?? $enquiry->uniform_category }}</dd></div>
                <div class="detail-row"><dt>Estimated quantity</dt><dd>{{ $enquiry->quantity }}</dd></div>
                <div class="detail-row"><dt>Preferred fabric</dt><dd>{{ $enquiry->fabric ?: 'Not specified' }}</dd></div>
                <div class="detail-row"><dt>Additional requirements</dt><dd>{{ $enquiry->requirements ?: 'None added.' }}</dd></div>
            </dl>

            @if ($enquiry->imageUrl())
                <div style="margin-top:18px">
                    <span class="eyebrow">Reference image</span>
                    <a href="{{ $enquiry->imageUrl() }}" target="_blank" rel="noopener">
                        <img class="thumb--wide" src="{{ $enquiry->imageUrl() }}" alt="Reference image for {{ $enquiry->reference }}">
                    </a>
                </div>
            @endif
        </div>

        <div>
            <div class="card">
                <div class="card__head">
                    <h2>Manage enquiry</h2>
                </div>
                <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}">
                    @csrf
                    @method('PATCH')

                    <div class="field">
                        <label for="status">Status</label>
                        <select class="select" id="status" name="status" required>
                            @foreach (\App\Models\Enquiry::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $enquiry->status) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field" style="margin-top:14px">
                        <label for="admin_note">Internal note</label>
                        <textarea class="textarea" id="admin_note" name="admin_note" rows="5" maxlength="2000">{{ old('admin_note', $enquiry->admin_note) }}</textarea>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn--navy" type="submit">Save update</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card__head">
                    <h2>Contact the customer</h2>
                </div>
                <div class="actions-stack">
                    <a class="btn btn--outline" href="{{ phone_tel($enquiry->phone) }}">Call {{ $enquiry->phone }}</a>
                    <a class="btn btn--outline" href="{{ $site->whatsappUrl('Hello '.$enquiry->contact_person.', this is Kings Enterprises regarding quotation '.$enquiry->reference.'.') }}" target="_blank" rel="noopener">WhatsApp about this enquiry</a>
                    @if ($enquiry->email)
                        <a class="btn btn--outline" href="mailto:{{ $enquiry->email }}?subject={{ rawurlencode('Kings Enterprises quotation '.$enquiry->reference) }}">Email the contact</a>
                    @endif
                </div>
                <p class="hint" style="margin-top:14px">Prepare the quotation from the business. No automatic price is shown to the customer.</p>
            </div>
        </div>
    </div>
@endsection
