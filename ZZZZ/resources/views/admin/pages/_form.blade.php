<div class="accordion" id="pageLangAccordion">
    <div class="accordion-item">
        <h2 class="accordion-header" id="langSvHeading">
            <button class="accordion-button" type="button" data-bs-toggle="collapse"
                    data-bs-target="#langSv" aria-expanded="true" aria-controls="langSv">
                SV <span class="text-muted small ms-2">{{ __('admin.page_form_lang_sv') }}</span>
            </button>
        </h2>
        <div id="langSv" class="accordion-collapse collapse show"
             aria-labelledby="langSvHeading" data-bs-parent="#pageLangAccordion">
            <div class="accordion-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small">{{ __('admin.page_form_title') }} <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title', $page->title ?? '') }}" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">{{ __('admin.page_form_slug') }}</label>
                        <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror"
                               value="{{ old('slug', $page->slug ?? '') }}" placeholder="{{ __('admin.page_form_slug_placeholder') }}">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">{{ __('admin.page_form_location') }} <span class="text-danger">*</span></label>
                        <select name="location" class="form-select" required>
                            @foreach(['footer','header','sidebar'] as $loc)
                            <option value="{{ $loc }}" @selected(old('location', $page->location ?? 'footer') === $loc)>{{ ucfirst($loc) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">{{ __('admin.page_form_order') }}</label>
                        <input type="number" name="sort_order" class="form-control"
                               value="{{ old('sort_order', $page->sort_order ?? 0) }}" min="0">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check form-switch pb-1">
                            <input class="form-check-input" type="checkbox" id="is_published"
                                   name="is_published" value="1" @checked(old('is_published', $page->is_published ?? false))>
                            <label class="form-check-label" for="is_published">{{ __('admin.page_form_publish') }}</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small">{{ __('admin.page_form_excerpt') }}</label>
                        <input type="text" name="excerpt" class="form-control"
                               value="{{ old('excerpt', $page->excerpt ?? '') }}" maxlength="500">
                    </div>
                    <div class="col-12">
                        <label class="form-label small">{{ __('admin.page_form_content') }}</label>
                        <textarea name="content" rows="12" class="form-control ckeditor">{{ old('content', $page->content ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">{{ __('admin.page_form_meta_title') }}</label>
                        <input type="text" name="meta_title" class="form-control"
                               value="{{ old('meta_title', $page->meta_title ?? '') }}" maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">{{ __('admin.page_form_meta_desc') }}</label>
                        <input type="text" name="meta_description" class="form-control"
                               value="{{ old('meta_description', $page->meta_description ?? '') }}" maxlength="500">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="accordion-item">
        <h2 class="accordion-header" id="langEnHeading">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                    data-bs-target="#langEn" aria-expanded="false" aria-controls="langEn">
                ENG <span class="text-muted small ms-2">{{ __('admin.page_form_lang_en') }}</span>
            </button>
        </h2>
        <div id="langEn" class="accordion-collapse collapse"
             aria-labelledby="langEnHeading" data-bs-parent="#pageLangAccordion">
            <div class="accordion-body">
                <p class="small text-muted mb-3">{{ __('admin.page_form_translation_note') }}</p>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small">{{ __('admin.page_form_title_en') }}</label>
                        <input type="text" name="title_en" class="form-control @error('title_en') is-invalid @enderror"
                               value="{{ old('title_en', $page->title_en ?? '') }}" maxlength="255">
                        @error('title_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label small">{{ __('admin.page_form_excerpt_en') }}</label>
                        <input type="text" name="excerpt_en" class="form-control"
                               value="{{ old('excerpt_en', $page->excerpt_en ?? '') }}" maxlength="500">
                    </div>
                    <div class="col-12">
                        <label class="form-label small">{{ __('admin.page_form_content_en') }}</label>
                        <textarea name="content_en" rows="12" class="form-control ckeditor">{{ old('content_en', $page->content_en ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">{{ __('admin.page_form_meta_title_en') }}</label>
                        <input type="text" name="meta_title_en" class="form-control"
                               value="{{ old('meta_title_en', $page->meta_title_en ?? '') }}" maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">{{ __('admin.page_form_meta_desc_en') }}</label>
                        <input type="text" name="meta_description_en" class="form-control"
                               value="{{ old('meta_description_en', $page->meta_description_en ?? '') }}" maxlength="500">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.ckeditor.com/ckeditor5/41.0.0/classic/ckeditor.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('textarea.ckeditor').forEach(function (el) {
        ClassicEditor
            .create(el, {
                toolbar: [
                    'heading', '|',
                    'bold', 'italic', 'underline', 'link',
                    'bulletedList', 'numberedList', 'blockQuote', 'insertTable',
                    'undo', 'redo',
                ],
            })
            .catch(function (error) { console.error(error); });
    });
});
</script>
<style>
    .ck-editor__editable_inline { min-height: 300px; }
</style>
@endpush
