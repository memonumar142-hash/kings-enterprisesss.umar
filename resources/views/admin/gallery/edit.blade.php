@extends('layouts.admin')

@section('title', 'Edit Gallery Image')
@section('heading', 'Edit Gallery Image')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Gallery</span>
            <h1>Edit image</h1>
            <p>{{ $item->title }}</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.gallery.index') }}">Back to gallery</a>
    </div>

    <form method="POST" action="{{ route('admin.gallery.update', $item) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="admin-form-grid">
                <div class="field @error('title') has-error @enderror">
                    <label for="title">Title</label>
                    <input class="input" type="text" id="title" name="title" value="{{ old('title', $item->title) }}" required maxlength="120">
                    @error('title') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('category') has-error @enderror">
                    <label for="category">Category</label>
                    <select class="select" id="category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $item->category) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('caption') has-error @enderror">
                    <label for="caption">Caption</label>
                    <input class="input" type="text" id="caption" name="caption" value="{{ old('caption', $item->caption) }}" maxlength="191">
                </div>

                <div class="field">
                    <label for="sort_order">Display order</label>
                    <input class="input" type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $item->sort_order) }}" min="0" max="999">
                </div>

                <div class="field">
                    <label>Visibility</label>
                    <label class="check">
                        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published))>
                        <span>Published on the website</span>
                    </label>
                </div>

                <div class="field @error('image') has-error @enderror">
                    <label for="image">Replace image (JPG / PNG / WebP, up to 4 MB)</label>
                    <input class="input" type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                    @error('image') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label>Current image</label>
                    <img class="thumb--wide" src="{{ $item->imageUrl() }}" alt="{{ $item->title }}">
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--gold" type="submit">Save image details</button>
                <a class="btn btn--outline" href="{{ route('admin.gallery.index') }}">Cancel</a>
            </div>
        </div>
    </form>
@endsection
