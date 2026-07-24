<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-question-circle me-2 text-primary"></i>{{ __('admin.section_faqs') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label small fw-medium">{{ __('admin.faq_question') }} <span class="text-danger">*</span></label>
                <input type="text" name="question" class="form-control @error('question') is-invalid @enderror"
                       value="{{ old('question', $faq->question ?? '') }}" maxlength="255" required>
                @error('question')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium">{{ __('admin.faq_answer') }} <span class="text-danger">*</span></label>
                <textarea name="answer" rows="4" class="form-control @error('answer') is-invalid @enderror" required>{{ old('answer', $faq->answer ?? '') }}</textarea>
                @error('answer')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">{{ __('admin.faq_sort_order') }}</label>
                <input type="number" name="sort_order" class="form-control" min="0" max="9999"
                       value="{{ old('sort_order', $faq->sort_order ?? 0) }}">
            </div>
        </div>
    </div>
</div>
