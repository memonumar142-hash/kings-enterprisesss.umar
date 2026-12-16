@extends('layouts.app')

@section('title', 'Request a Quotation')
@section('description', 'Request a uniform or custom tailoring quotation for HPCL, BPCL, IOCL, MNGL, winter collections, corporate uniforms, bulk orders or custom tailoring. Kings Enterprises reviews every requirement and prepares the quotation.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>Request a Quote</span>
            </nav>
            <h1>Request a quotation.</h1>
            <p>Share your organisation, product collection and quantity. Our team reviews the requirement and prepares the quotation personally.</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            @include('partials.quote-contact-panel', [
                'quoteContact' => $quoteContact,
                'formDescription' => 'Prefer to write in detail? Open the quotation form below and share your organisation, contact details, category, quantity, fabric preference and requirements.',
            ])

            <div class="booking-shell">
                <div class="form-card" id="quote-form">
                    @if ($errors->any())
                        <div class="alert alert--error" role="alert">
                            <x-icon name="alert" />
                            <div>
                                <strong>We could not send this request. Please check the fields below.</strong>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('quotes.store') }}" enctype="multipart/form-data" data-loading>
                        @csrf

                        <div class="form-grid">
                            <div class="field @error('name') has-error @enderror">
                                <label for="name">Customer or organisation name <span class="req">*</span></label>
                                <input class="input" type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="150" placeholder="School, hospital, hotel or company name">
                                @error('name') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('contact_person') has-error @enderror">
                                <label for="contact_person">Contact person <span class="req">*</span></label>
                                <input class="input" type="text" id="contact_person" name="contact_person" value="{{ old('contact_person') }}" required maxlength="100">
                                @error('contact_person') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('phone') has-error @enderror">
                                <label for="phone">Phone number <span class="req">*</span></label>
                                <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="20" placeholder="+91 99751 65154">
                                @error('phone') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('email') has-error @enderror">
                                <label for="email">Email <span class="small">(optional)</span></label>
                                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" maxlength="190">
                                @error('email') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('category') has-error @enderror">
                                <label for="category">Organisation category <span class="req">*</span></label>
                                <select class="select" id="category" name="category" required>
                                    <option value="">Select a category</option>
                                    @foreach ($categories as $value => $label)
                                        <option value="{{ $value }}" @selected(old('category', $preselectedCategory) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('uniform_category') has-error @enderror">
                                <label for="uniform_category">Required uniform category <span class="req">*</span></label>
                                <select class="select" id="uniform_category" name="uniform_category" required>
                                    <option value="">Select a uniform category</option>
                                    @foreach ($uniformCategories as $value => $label)
                                        <option value="{{ $value }}" @selected(old('uniform_category', $preselectedUniform) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('uniform_category') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('collection') has-error @enderror">
                                <label for="collection">Product collection</label>
                                <select class="select" id="collection" name="collection">
                                    <option value="">Select a collection</option>
                                    @foreach ($collections as $value => $label)
                                        <option value="{{ $value }}" @selected(old('collection', $preselectedCollection) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <span class="small">HPCL, BPCL, IOCL, MNGL, winter, corporate, bulk or custom tailoring.</span>
                                @error('collection') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('product_name') has-error @enderror">
                                <label for="product_name">Product name <span class="small">(optional)</span></label>
                                <input class="input" type="text" id="product_name" name="product_name" value="{{ old('product_name', $preselectedProduct) }}" maxlength="150" placeholder="For example HPCL Forecourt Shirt">
                                @error('product_name') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('quantity') has-error @enderror">
                                <label for="quantity">Estimated quantity <span class="req">*</span></label>
                                <input class="input" type="number" id="quantity" name="quantity" value="{{ old('quantity') }}" required min="1" max="100000" step="1" inputmode="numeric" placeholder="For example 120">
                                @error('quantity') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('fabric') has-error @enderror">
                                <label for="fabric">Preferred fabric <span class="small">(optional)</span></label>
                                <input class="input" type="text" id="fabric" name="fabric" value="{{ old('fabric') }}" maxlength="150" placeholder="Cotton, poly-cotton, wool blend…">
                                @error('fabric') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field field--full @error('requirements') has-error @enderror">
                                <label for="requirements">Additional requirements <span class="small">(optional)</span></label>
                                <textarea class="textarea" id="requirements" name="requirements" rows="4" maxlength="3000"
                                          placeholder="Classes or roles, sizes, colours, delivery location, reference details.">{{ old('requirements', $preselectedRequirements ?? '') }}</textarea>
                                @error('requirements') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field field--full @error('image') has-error @enderror">
                                <label for="image">Reference image <span class="small">(optional, JPG / PNG / WebP, up to 4 MB)</span></label>
                                <input class="input" type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" data-file-input="imagePreview">
                                @error('image') <span class="error-text">{{ $message }}</span> @enderror
                                <div id="imagePreview" hidden class="mt-sm"></div>
                            </div>
                        </div>

                        <label class="check mt-md @error('consent') has-error @enderror">
                            <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                            <span>
                                I agree that Kings Enterprises may contact me about this request, and I accept the
                                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">privacy policy</a>.
                            </span>
                        </label>
                        @error('consent') <p class="error-text mt-sm">{{ $message }}</p> @enderror

                        <div class="mt-md">
                            <button class="btn btn--gold" type="submit">Send Quotation Request</button>
                            <p class="small mt-sm">No quotation is generated automatically. Our team prepares it after reviewing your requirement.</p>
                        </div>
                    </form>
                </div>

                <aside class="booking-aside">
                    <h3>How bulk quotations work</h3>
                    <p>We keep the process simple and personal. Your request goes directly to our team with a reference number.</p>
                    <ul>
                        <li><x-icon name="check" /> Share the organisation, category and estimated quantity.</li>
                        <li><x-icon name="check" /> Add fabric preferences or a reference image if you have one.</li>
                        <li><x-icon name="check" /> Our team reviews the requirement and contacts you.</li>
                        <li><x-icon name="check" /> The quotation is confirmed by Kings Enterprises, not generated online.</li>
                    </ul>
                    <div class="aside-contact">
                        <a href="{{ phone_tel($site->phonePrimary()) }}"><x-icon name="phone" /> {{ $site->phonePrimary() }}</a>
                        <a href="{{ phone_tel($site->phoneSecondary()) }}"><x-icon name="phone" /> {{ $site->phoneSecondary() }}</a>
                        <a href="{{ $site->whatsappUrl('Hello Kings Enterprises, I would like to discuss a bulk uniform requirement.') }}" target="_blank" rel="noopener"><x-icon name="whatsapp" /> WhatsApp us</a>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
