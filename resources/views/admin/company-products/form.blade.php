@extends('layouts.admin')

@section('title', $product->exists ? 'Edit '.$product->name : 'Add Product')
@section('heading', $product->exists ? 'Edit Product' : 'Add Product')

@php
    $isEdit = $product->exists;
    $action = $isEdit ? route('admin.company-products.update', $product) : route('admin.company-products.store');
    $selectedCompany = old('company', $product->company ?? array_key_first($companies));
    $photos = $isEdit ? $product->photoUrls() : [];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Petrol pump uniforms</span>
            <h1>{{ $isEdit ? 'Edit '.$product->name : 'Add a product' }}</h1>
            <p>Add a photo, a name and a description. Choose the company carefully: the product appears only in that company's collection.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.company-products.index', ['company' => $selectedCompany]) }}">Back to products</a>
    </div>

    @if ($photos)
        <div class="card">
            <div class="card__head">
                <h2>Current photos</h2>
                <span class="hint">The cover photo appears first on the website.</span>
            </div>
                <div class="photo-grid">
                    @if ($product->image_path)
                        <div class="photo-grid__item">
                            <img src="{{ $product->imageUrl() }}" alt="Cover photo of {{ $product->name }}">
                            <span class="photo-grid__tag">Cover photo</span>
                            <form method="POST" action="{{ route('admin.company-products.cover.destroy', $product) }}" data-confirm="Remove the cover photo? The next photo becomes the cover.">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--danger btn--sm" type="submit">Replace</button>
                            </form>
                        </div>
                    @endif

                    @foreach ($product->images as $image)
                        <div class="photo-grid__item">
                            <img src="{{ $image->url() }}" alt="Photo of {{ $product->name }}">
                            <form method="POST" action="{{ route('admin.company-products.images.destroy', [$product, $image]) }}" data-confirm="Remove this photo?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--danger btn--sm" type="submit">Remove</button>
                            </form>
                        </div>
                    @endforeach
                </div>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="card">
            <div class="card__head">
                <h2>Photos</h2>
                <span class="hint">The first new photo becomes the cover when the product has none. Mark a product as featured to use its first photo as the cover image for that company's collection card.</span>
            </div>

            <div class="upload-box @error('images') has-error @enderror @error('images.*') has-error @enderror" data-upload-box>
                <input class="visually-hidden" type="file" id="images" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple data-upload-input>
                <label class="upload-drop" for="images" data-upload-drop>
                    <span class="upload-drop__icon" aria-hidden="true"><x-icon name="plus" /></span>
                    <strong>Drag photos here, or click to choose</strong>
                    <span class="hint">JPG, PNG or WebP. Up to 4 MB each, 8 at a time.</span>
                </label>
                <div class="upload-preview" data-upload-preview hidden></div>
                @error('images') <span class="error-text">{{ $message }}</span> @enderror
                @error('images.*') <span class="error-text">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Product details</h2>
            </div>

            <div class="admin-form-grid">
                <div class="field field--full @error('name') has-error @enderror">
                    <label for="name">Product name</label>
                    <input class="input" type="text" id="name" name="name" value="{{ old('name', $product->name) }}" required maxlength="150" placeholder="Forecourt staff shirt">
                    @error('name') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full @error('short_description') has-error @enderror">
                    <label for="short_description">Short description</label>
                    <input class="input" type="text" id="short_description" name="short_description" value="{{ old('short_description', $product->short_description) }}" maxlength="300" placeholder="One line shown in the catalogue">
                    @error('short_description') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full @error('description') has-error @enderror">
                    <label for="description">Product description</label>
                    <textarea class="textarea" id="description" name="description" rows="5" maxlength="2000" placeholder="Describe the fit, the finishing and the care of the garment.">{{ old('description', $product->description) }}</textarea>
                    <span class="hint">Fit, finishing and care notes. Do not promise a price or a delivery date.</span>
                    @error('description') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('company') has-error @enderror">
                    <label for="company">Company collection</label>
                    <select class="select" id="company" name="company" required>
                        @foreach ($companies as $slug => $item)
                            <option value="{{ $slug }}" @selected($selectedCompany === $slug)>{{ $item['name'] }} — {{ $item['legal_name'] }}</option>
                        @endforeach
                    </select>
                    @error('company') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('category') has-error @enderror">
                    <label for="category">Clothing category</label>
                    <select class="select" id="category" name="category">
                        <option value="">Not set</option>
                        @foreach (config('fuel_companies.product_categories') as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', $product->category) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('collection') has-error @enderror">
                    <label for="collection">Collection</label>
                    <select class="select" id="collection" name="collection">
                        @foreach (config('fuel_companies.product_collections') as $value => $label)
                            <option value="{{ $value }}" @selected(old('collection', $product->collection ?? 'regular') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Winter items are saved in the winter-collection folder in Supabase Storage.</span>
                    @error('collection') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('fabric') has-error @enderror">
                    <label for="fabric">Fabric</label>
                    <input class="input" type="text" id="fabric" name="fabric" value="{{ old('fabric', $product->fabric) }}" maxlength="150" placeholder="Poly cotton, 180 GSM">
                    @error('fabric') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('price') has-error @enderror">
                    <label for="price">Online price (₹)</label>
                    <input class="input" type="number" step="0.01" min="0" max="9999999" id="price" name="price" value="{{ old('price', $product->price) }}" placeholder="Leave empty for enquiry only">
                    <span class="hint">Set a price to sell this product online. An empty price keeps it enquiry-only.</span>
                    @error('price') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('colours') has-error @enderror">
                    <label for="colours">Colours</label>
                    <input class="input" type="text" id="colours" name="colours" value="{{ old('colours', implode(', ', $product->colours ?? [])) }}" maxlength="300" placeholder="Navy, White, Orange">
                    <span class="hint">Separate each colour with a comma.</span>
                    @error('colours') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full @error('specifications') has-error @enderror">
                    <label for="specifications">Technical specifications</label>
                    <textarea class="textarea" id="specifications" name="specifications" rows="4" maxlength="2000" placeholder="GSM: 180&#10;Fit: Regular&#10;Wash: Machine wash cold">{{ old('specifications', collect($product->specifications ?? [])->map(fn ($value, $key) => $key.': '.$value)->implode("\n")) }}</textarea>
                    <span class="hint">One item on each line, in the form Name: Value.</span>
                    @error('specifications') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full @error('sizes') has-error @enderror">
                    <label>Available sizes</label>
                    <div class="check-grid">
                        @foreach (config('fuel_companies.size_options') as $size)
                            <label class="check">
                                <input type="checkbox" name="sizes[]" value="{{ $size }}" @checked(in_array($size, old('sizes', $product->sizes ?? []), true))>
                                <span>{{ $size }}</span>
                            </label>
                        @endforeach
                    </div>
                    <span class="hint">Tick every size you can supply for this product.</span>
                    @error('sizes') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Stock</h2>
                <span class="hint">Leave the quantity empty when the item is made to order.</span>
            </div>

            <div class="admin-form-grid">
                <div class="field @error('stock_quantity') has-error @enderror">
                    <label for="stock_quantity">Stock quantity</label>
                    <input class="input" type="number" id="stock_quantity" name="stock_quantity" min="0" max="1000000" value="{{ old('stock_quantity', $product->stock_quantity) }}" placeholder="Empty means made to order">
                    <span class="hint">0 shows out of stock. A number counts the pieces ready to sell.</span>
                    @error('stock_quantity') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('low_stock_threshold') has-error @enderror">
                    <label for="low_stock_threshold">Low-stock warning level</label>
                    <input class="input" type="number" id="low_stock_threshold" name="low_stock_threshold" min="0" max="100000" value="{{ old('low_stock_threshold', $product->low_stock_threshold ?? 5) }}">
                    <span class="hint">The dashboard warns you when the stock reaches this number.</span>
                    @error('low_stock_threshold') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Publishing and availability</h2>
            </div>

            <div class="admin-form-grid">
                <div class="field">
                    <label for="sort_order">Display order</label>
                    <input class="input" type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $product->sort_order ?? 0) }}" min="0" max="999">
                </div>

                <div class="field">
                    <label>Visibility</label>
                    <label class="check">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
                        <span>Publish this product on the website</span>
                    </label>
                    <label class="check" style="margin-top:10px">
                        <input type="hidden" name="is_available" value="0">
                        <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available ?? true))>
                        <span>Available for new orders</span>
                    </label>
                    <label class="check" style="margin-top:10px">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured ?? false))>
                        <span>Mark as featured</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--gold" type="submit">{{ $isEdit ? 'Save product' : 'Add product' }}</button>
                <a class="btn btn--outline" href="{{ route('admin.company-products.index', ['company' => $selectedCompany]) }}">Cancel</a>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // Photo picker: click or drag, see each picture before it is saved.
        (function () {
            const box = document.querySelector('[data-upload-box]');
            if (!box) return;

            const input = box.querySelector('[data-upload-input]');
            const drop = box.querySelector('[data-upload-drop]');
            const preview = box.querySelector('[data-upload-preview]');
            const maxFiles = 8;
            const picked = new DataTransfer();

            function syncInput() {
                input.files = picked.files;
            }

            function addFiles(files) {
                Array.from(files).forEach((file) => {
                    if (picked.files.length >= maxFiles) return;
                    if (!file.type.startsWith('image/')) return;
                    picked.items.add(file);
                });

                syncInput();
                render();
            }

            function render() {
                preview.innerHTML = '';

                const files = Array.from(picked.files);
                preview.hidden = files.length === 0;
                drop.classList.toggle('has-files', files.length > 0);

                files.forEach((file, index) => {
                    const tile = document.createElement('div');
                    tile.className = 'upload-preview__item';

                    const image = document.createElement('img');
                    image.src = URL.createObjectURL(file);
                    image.alt = file.name;
                    image.addEventListener('load', () => URL.revokeObjectURL(image.src), { once: true });

                    const label = document.createElement('span');
                    label.className = 'upload-preview__name';
                    label.textContent = index === 0 ? 'Cover photo' : file.name;

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'upload-preview__remove';
                    remove.setAttribute('aria-label', 'Remove ' + file.name);
                    remove.textContent = '×';
                    remove.addEventListener('click', () => {
                        const keep = new DataTransfer();
                        files.forEach((item, i) => {
                            if (i !== index) keep.items.add(item);
                        });
                        picked.items.clear();
                        Array.from(keep.files).forEach((item) => picked.items.add(item));
                        syncInput();
                        render();
                    });

                    tile.append(image, label, remove);
                    preview.appendChild(tile);
                });
            }

            input.addEventListener('change', () => {
                addFiles(input.files);
            });

            ['dragenter', 'dragover'].forEach((name) => {
                drop.addEventListener(name, (event) => {
                    event.preventDefault();
                    drop.classList.add('is-over');
                });
            });

            ['dragleave', 'drop'].forEach((name) => {
                drop.addEventListener(name, (event) => {
                    event.preventDefault();
                    drop.classList.remove('is-over');
                });
            });

            drop.addEventListener('drop', (event) => {
                if (event.dataTransfer && event.dataTransfer.files.length) {
                    addFiles(event.dataTransfer.files);
                }
            });
        })();
    </script>
@endpush
