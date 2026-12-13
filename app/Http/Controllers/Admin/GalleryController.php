<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\GalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        $items = GalleryItem::orderBy('sort_order')->latest('id')->paginate(12);
        $categories = config('kings.gallery_categories');

        return view('admin.gallery.index', compact('items', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:191'],
            'category' => ['required', Rule::in(config('kings.gallery_categories'))],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('kings.uploads.max_kilobytes')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $data['image_path'] = $request->file('image')->store('gallery', 'public');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $item = GalleryItem::create($data);
        AuditLog::record('gallery.created', $item, 'Gallery image "'.$item->title.'" added.');

        return back()->with('status', 'Image added to the gallery.');
    }

    public function edit(GalleryItem $gallery): View
    {
        $categories = config('kings.gallery_categories');

        return view('admin.gallery.edit', ['item' => $gallery, 'categories' => $categories]);
    }

    public function update(Request $request, GalleryItem $gallery): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:191'],
            'category' => ['required', Rule::in(config('kings.gallery_categories'))],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('kings.uploads.max_kilobytes')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $data['is_published'] = $request->boolean('is_published');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($request->hasFile('image')) {
            $this->deleteUploadedFile($gallery);
            $data['image_path'] = $request->file('image')->store('gallery', 'public');
        }

        $gallery->update($data);
        AuditLog::record('gallery.updated', $gallery, 'Gallery image "'.$gallery->title.'" updated.');

        return redirect()->route('admin.gallery.index')->with('status', 'Gallery item updated.');
    }

    public function destroy(GalleryItem $gallery): RedirectResponse
    {
        AuditLog::record('gallery.deleted', $gallery, 'Gallery image "'.$gallery->title.'" deleted.');
        $this->deleteUploadedFile($gallery);
        $gallery->delete();

        return back()->with('status', 'Gallery item removed.');
    }

    protected function deleteUploadedFile(GalleryItem $gallery): void
    {
        if ($gallery->image_path && ! str_starts_with($gallery->image_path, 'assets/')) {
            Storage::disk('public')->delete($gallery->image_path);
        }
    }
}
