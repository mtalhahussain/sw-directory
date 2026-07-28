<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-star-half me-2 text-warning"></i>Omdömen
        @if($company->reviews_count)
        <span class="badge bg-warning text-dark ms-1">{{ $company->average_rating }} ({{ $company->reviews_count }})</span>
        @endif
    </div>
    <div class="card-body">
        @forelse($company->approvedReviews as $review)
        <div class="mb-3 pb-3 @if(!$loop->last) border-bottom @endif">
            <div class="d-flex justify-content-between">
                <strong>{{ $review->author_name }}</strong>
                <span class="text-warning">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
            </div>
            <p class="mb-0 small text-muted">{{ $review->comment }}</p>
        </div>
        @empty
        <p class="text-muted small mb-3">Det finns inga omdömen ännu. Bli först med att lämna ett omdöme!</p>
        @endforelse

        <hr>

        @if(session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('companies.reviews.store', $company->slug) }}">
            @csrf
            <div class="row g-2">
                <div class="col-md-6">
                    <input type="text" name="author_name" class="form-control form-control-sm @error('author_name') is-invalid @enderror"
                           placeholder="Ditt namn" value="{{ old('author_name') }}">
                    @error('author_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <select name="rating" class="form-select form-select-sm @error('rating') is-invalid @enderror">
                        @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected(old('rating') == $i)>{{ str_repeat('★', $i) }}</option>
                        @endfor
                    </select>
                    @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <textarea name="comment" rows="2" class="form-control form-control-sm @error('comment') is-invalid @enderror"
                              placeholder="Skriv ditt omdöme…">{{ old('comment') }}</textarea>
                    @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sm btn-primary">Skicka omdöme</button>
                </div>
            </div>
        </form>
    </div>
</div>
