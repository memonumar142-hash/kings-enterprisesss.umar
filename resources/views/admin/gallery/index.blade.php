@extends('layouts.admin')

@section('title', 'Gallery')
@section('heading', 'Gallery')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Website gallery</span>
            <h1>Gallery</h1>
            <p>Upload photographs of real Kings Enterprises work. Replace the demo images when your own photographs are ready.</p>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Add an image</h2>
        </div>
        <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="admin-form-grid">
                <div class="field @error('title') has-error @enderror">
                    <label for="title">Title</label>
                    <input class="input" type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="120">
                    @error('title') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('category') has-error @enderror">
                    <label for="category">Category</label>
                    <select class="select" id="category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('caption') has-error @enderror">
                    <label for="caption">Caption</label>
                    <input class="input" type="text" id="caption" name="caption" value="{{ old('caption') }}" maxlength="191">
                </div>

                <div class="field">
                    <label for="sort_order">Display order</label>
                    <input class="input" type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" max="999">
                </div>

                <div class="field field--full @error('image') has-error @enderror">
                    <label for="image">Image (JPG / PNG / WebP, up to 4 MB)</label>
                    <input class="input" type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" required>
                    @error('image') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--gold" type="submit">Upload image</button>
            </div>
        </form>
    </div>

    @if ($items->isEmpty())
        <div class="card table-empty">
            <strong>The gallery is empty</strong>
            Upload the first image above.
        </div>
    @else
        <div class="gallery-admin">
            @foreach ($items as $item)
                <div class="gallery-admin__item">
                    <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}">
                    <div class="gallery-admin__body">
                        <strong>{{ $item->title }}</strong>
                        <span>{{ $item->category }}</span>
                        <span class="badge {{ $item->is_published ? 'badge--completed' : 'badge--reviewing' }}" style="margin-top:6px">
                            {{ $item->is_published ? 'Published' : 'Hidden' }}
                        </span>
                        <div class="gallery-admin__actions">
                            <a class="btn btn--outline btn--sm" href="{{ route('admin.gallery.edit', $item) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.gallery.destroy', $item) }}" data-confirm="Delete this gallery image?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--danger btn--sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card card--flush">
            @include('partials.pagination', ['paginator' => $items])
        </div>
    @endif
@endsection
