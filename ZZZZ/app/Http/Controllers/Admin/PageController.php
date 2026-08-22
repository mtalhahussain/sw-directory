<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(): View
    {
        $pages = Page::withTrashed()->orderBy('location')->orderBy('sort_order')->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function create(): View
    {
        return view('admin.pages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'               => 'required|string|max:255',
            'title_en'            => 'nullable|string|max:255',
            'slug'                => 'nullable|string|max:255|unique:pages,slug',
            'content'             => 'nullable|string',
            'content_en'          => 'nullable|string',
            'excerpt'             => 'nullable|string|max:500',
            'excerpt_en'          => 'nullable|string|max:500',
            'location'            => 'required|in:footer,header,sidebar',
            'sort_order'          => 'integer|min:0',
            'meta_title'          => 'nullable|string|max:255',
            'meta_title_en'       => 'nullable|string|max:255',
            'meta_description'    => 'nullable|string|max:500',
            'meta_description_en' => 'nullable|string|max:500',
            'is_published'        => 'boolean',
        ]);

        $validated['slug']         = $validated['slug'] ?? Str::slug($validated['title']);
        $validated['is_published'] = $request->boolean('is_published');
        $validated['published_at'] = $validated['is_published'] ? now() : null;

        Page::create($validated);

        return redirect()->route('admin.pages.index')->with('success', 'Sidan skapades.');
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $validated = $request->validate([
            'title'               => 'required|string|max:255',
            'title_en'            => 'nullable|string|max:255',
            'slug'                => 'required|string|max:255|unique:pages,slug,' . $page->id,
            'content'             => 'nullable|string',
            'content_en'          => 'nullable|string',
            'excerpt'             => 'nullable|string|max:500',
            'excerpt_en'          => 'nullable|string|max:500',
            'location'            => 'required|in:footer,header,sidebar',
            'sort_order'          => 'integer|min:0',
            'meta_title'          => 'nullable|string|max:255',
            'meta_title_en'       => 'nullable|string|max:255',
            'meta_description'    => 'nullable|string|max:500',
            'meta_description_en' => 'nullable|string|max:500',
            'is_published'        => 'boolean',
        ]);

        $wasPublished = $page->is_published;
        $validated['is_published'] = $request->boolean('is_published');

        if ($validated['is_published'] && ! $wasPublished) {
            $validated['published_at'] = now();
        }

        $page->update($validated);

        return redirect()->route('admin.pages.index')->with('success', 'Sidan uppdaterades.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', 'Sidan raderades.');
    }
}
