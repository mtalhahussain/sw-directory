<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label small">Titel <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $page->title ?? '') }}" required>
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label small">Slug</label>
        <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror"
               value="{{ old('slug', $page->slug ?? '') }}" placeholder="auto-genereras">
        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label small">Placering <span class="text-danger">*</span></label>
        <select name="location" class="form-select" required>
            @foreach(['footer','header','sidebar'] as $loc)
            <option value="{{ $loc }}" @selected(old('location', $page->location ?? 'footer') === $loc)>{{ ucfirst($loc) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label small">Ordning</label>
        <input type="number" name="sort_order" class="form-control"
               value="{{ old('sort_order', $page->sort_order ?? 0) }}" min="0">
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check form-switch pb-1">
            <input class="form-check-input" type="checkbox" id="is_published"
                   name="is_published" value="1" @checked(old('is_published', $page->is_published ?? false))>
            <label class="form-check-label" for="is_published">Publicera</label>
        </div>
    </div>
    <div class="col-12">
        <label class="form-label small">Ingress</label>
        <input type="text" name="excerpt" class="form-control"
               value="{{ old('excerpt', $page->excerpt ?? '') }}" maxlength="500">
    </div>
    <div class="col-12">
        <label class="form-label small">Innehåll (HTML)</label>
        <textarea name="content" rows="12" class="form-control font-monospace"
                  style="font-size:.85rem;">{{ old('content', $page->content ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label small">Meta-titel</label>
        <input type="text" name="meta_title" class="form-control"
               value="{{ old('meta_title', $page->meta_title ?? '') }}" maxlength="255">
    </div>
    <div class="col-md-6">
        <label class="form-label small">Meta-beskrivning</label>
        <input type="text" name="meta_description" class="form-control"
               value="{{ old('meta_description', $page->meta_description ?? '') }}" maxlength="500">
    </div>
</div>
