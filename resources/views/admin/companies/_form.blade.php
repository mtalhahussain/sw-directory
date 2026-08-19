{{--
    Shared company form partial.
    $company  – existing model (edit) or null (create)
    $action   – form ACTION URL
    $method   – PUT or POST
--}}
@php
    $company = $company ?? null;
    $isEdit  = $company && $company->exists;
@endphp

<form method="POST"
      action="{{ $action }}"
      enctype="multipart/form-data"
      novalidate>
    @csrf
    @if($isEdit) @method('PUT') @endif

    {{-- ── Identity ─────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-building me-2 text-primary"></i>{{ __('admin.form_identity') }}
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_company_name') }} <span class="text-danger">*</span></label>
                    <input type="text" name="company_name" class="form-control @error('company_name') is-invalid @enderror"
                           value="{{ old('company_name', $company->company_name ?? '') }}" required>
                    @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ __('admin.form_org_nr') }}</label>
                    <input type="text" name="organization_number" class="form-control @error('organization_number') is-invalid @enderror"
                           value="{{ old('organization_number', $company->organization_number ?? '') }}"
                           placeholder="XXXXXXXXXX">
                    @error('organization_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-medium">{{ __('admin.form_legal_form') }}</label>
                    <input type="text" name="legal_form" class="form-control"
                           value="{{ old('legal_form', $company->legal_form ?? '') }}"
                           placeholder="AB, HB, EF…">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-medium">{{ __('admin.form_status') }} <span class="text-danger">*</span></label>
                    <select name="status" class="form-select @error('status') is-invalid @enderror">
                        @foreach(['active'=>__('admin.status_active'),'inactive'=>__('admin.status_inactive'),'dissolved'=>__('admin.status_dissolved')] as $val => $label)
                        <option value="{{ $val }}" @selected(old('status', $company->status ?? 'active') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ __('admin.form_reg_date') }}</label>
                    <input type="date" name="registration_date" class="form-control @error('registration_date') is-invalid @enderror"
                           value="{{ old('registration_date', $company?->registration_date?->format('Y-m-d') ?? '') }}">
                    @error('registration_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- ── Address ───────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-geo-alt me-2 text-primary"></i>{{ __('admin.form_addr_section') }}
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_street') }}</label>
                    <input type="text" name="street_address" class="form-control"
                           value="{{ old('street_address', $company->street_address ?? '') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-medium">{{ __('admin.form_postal') }}</label>
                    <input type="text" name="postal_code" class="form-control"
                           value="{{ old('postal_code', $company->postal_code ?? '') }}"
                           placeholder="12345">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">{{ __('admin.form_city') }}</label>
                    <input type="text" name="city" class="form-control"
                           value="{{ old('city', $company->city ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">{{ __('admin.form_county') }}</label>
                    <input type="text" name="county" class="form-control"
                           value="{{ old('county', $company->county ?? '') }}">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">{{ __('admin.form_reg_address') }} <small class="text-muted">({{ __('admin.form_reg_date') }})</small></label>
                    <input type="text" name="registered_address" class="form-control"
                           value="{{ old('registered_address', $company->registered_address ?? '') }}"
                           placeholder="c/o Namn, Gatuadress, Postnummer Ort">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">{{ __('admin.form_phone') }}</label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone', $company->phone ?? '') }}"
                           placeholder="+46 70 000 00 00">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-medium">{{ __('admin.form_website') }}</label>
                    <input type="url" name="website_url" class="form-control @error('website_url') is-invalid @enderror"
                           value="{{ old('website_url', $company->website_url ?? '') }}"
                           placeholder="https://www.example.se">
                    @error('website_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-medium">{{ __('admin.form_email') }}</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $company->email ?? '') }}"
                           placeholder="info@example.se">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- ── Contact ───────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-telephone me-2 text-primary"></i>{{ __('admin.form_contact') }}
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-2">
                    <label class="form-label small fw-medium">{{ __('admin.form_sni_code') }}</label>
                    <input type="text" name="sni_code" class="form-control"
                           value="{{ old('sni_code', $company->sni_code ?? '') }}"
                           placeholder="86221">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-medium">{{ __('admin.form_sni_desc') }}</label>
                    <input type="text" name="sni_description" class="form-control"
                           value="{{ old('sni_description', $company->sni_description ?? '') }}"
                           placeholder="Specialistläkarverksamhet inom…">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-medium">{{ __('admin.form_industry_class') }}</label>
                    <input type="text" name="industry_classification" class="form-control"
                           value="{{ old('industry_classification', $company->industry_classification ?? '') }}"
                           placeholder="Hälsotjänster, Läkare">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">{{ __('admin.form_industry_desc') }}</label>
                    <input type="text" name="industry_description" class="form-control"
                           value="{{ old('industry_description', $company->industry_description ?? '') }}">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">{{ __('admin.form_activity') }}</label>
                    <input type="text" name="business_activity" class="form-control"
                           value="{{ old('business_activity', $company->business_activity ?? '') }}"
                           placeholder="Primär och sekundär affärsverksamhet">
                </div>
            </div>
        </div>
    </div>
    {{-- ── Management ──────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-people me-2 text-primary"></i>{{ __('admin.form_management') }}
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_ceo') }}</label>
                    <input type="text" name="ceo" class="form-control"
                           value="{{ old('ceo', $company->ceo ?? '') }}"
                           placeholder="Namn (f. åååå)">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_signatories') }}</label>
                    <input type="text" name="company_signatories" class="form-control"
                           value="{{ old('company_signatories', $company->company_signatories ?? '') }}"
                           placeholder="Firman tecknas av…">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_auditors') }}</label>
                    <input type="text" name="auditors" class="form-control"
                           value="{{ old('auditors', $company->auditors ?? '') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_board') }} <small class="text-muted">({{ __('admin.page_form_excerpt') }})</small></label>
                    <textarea name="board_members" rows="3" class="form-control"
                              placeholder="Namn (f. 1980)&#10;Namn (f. 1975)">{{ old('board_members', is_array($company->board_members ?? null) ? implode("\n", $company->board_members) : ($company->board_members ?? '')) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">{{ __('admin.form_roles') }} <small class="text-muted">({{ __('admin.form_content') }})</small></label>
                    <textarea name="management_roles" rows="4" class="form-control"
                              placeholder="Ledamot   Namn&#10;Suppleant  Namn">{{ old('management_roles', $company->management_roles ?? '') }}</textarea>
                </div>
            </div>
        </div>
    </div>
    {{-- ── Content ───────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-file-text me-2 text-primary"></i>{{ __('admin.form_content') }}
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label small fw-medium">{{ __('admin.form_short_desc') }} <small class="text-muted">(max 1 000 tecken)</small></label>
                    <textarea name="description" rows="3" class="form-control @error('description') is-invalid @enderror"
                              maxlength="1000">{{ old('description', $company->description ?? '') }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">
                        {{ __('admin.form_extended_desc') }}
                    </label>
                    <textarea name="extended_description" rows="6" class="form-control">{{ old('extended_description', $company->extended_description ?? '') }}</textarea>
                    <div class="form-text">{{ __('admin.form_extended_hint') }}</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_client_types') }}</label>
                    <input type="text" name="client_types" class="form-control"
                           value="{{ old('client_types', $company->client_types ?? '') }}"
                           placeholder="Privatpersoner, Företag, Bostadsrättsföreningar, Fastighetsbolag">
                    <div class="form-text">{{ __('admin.form_client_types_hint') }}</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_service_areas') }}</label>
                    <input type="text" name="service_areas" class="form-control"
                           value="{{ old('service_areas', $company->service_areas ?? '') }}"
                           placeholder="Örebro, Nora, Askersund, Hallsberg, Lindesberg, Karlskoga">
                    <div class="form-text">{{ __('admin.form_service_areas_hint') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Display / Premium ────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-star me-2 text-warning"></i>{{ __('admin.form_display') }}
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-sm-4 col-lg-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="is_premium"
                               name="is_premium" value="1" @checked(old('is_premium', $company->is_premium ?? false))>
                        <label class="form-check-label fw-medium" for="is_premium">
                            <i class="bi bi-star-fill text-warning me-1"></i>Premium
                        </label>
                    </div>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="premium_badge"
                               name="premium_badge" value="1" @checked(old('premium_badge', $company->premium_badge ?? false))>
                        <label class="form-check-label fw-medium" for="premium_badge">
                            <i class="bi bi-award-fill text-warning me-1"></i>Badge
                        </label>
                    </div>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="is_highlighted"
                               name="is_highlighted" value="1" @checked(old('is_highlighted', $company->is_highlighted ?? false))>
                        <label class="form-check-label fw-medium" for="is_highlighted">
                            <i class="bi bi-lightning-fill text-primary me-1"></i>Utvald
                        </label>
                    </div>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label class="form-label small fw-medium mb-1">{{ __('admin.form_priority') }}</label>
                    <input type="number" name="priority_order" class="form-control form-control-sm"
                           min="0" max="9999" value="{{ old('priority_order', $company->priority_order ?? 0) }}">
                    <div class="form-text" style="font-size:.7rem;">{{ __('admin.form_priority_hint') }}</div>
                </div>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_google_place_id') }}</label>
                    <input type="text" name="google_place_id" class="form-control form-control-sm @error('google_place_id') is-invalid @enderror"
                           value="{{ old('google_place_id', $company->google_place_id ?? '') }}"
                           placeholder="ChIJN1t_tDeuEmsRUsoyG83frY4">
                    @error('google_place_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text" style="font-size:.7rem;">
                        {{ __('admin.form_google_place_id_hint') }}
                        <a href="https://developers.google.com/maps/documentation/places/web-service/place-id" target="_blank" rel="noopener">{{ __('admin.form_google_place_id_link') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Logo upload ──────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-image me-2 text-primary"></i>{{ __('admin.form_logo_section') }}
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-start">
                @if($isEdit && $company->logo_path)
                <div class="col-auto">
                    <img src="{{ asset('storage/'.$company->logo_path) }}"
                         alt="{{ __('admin.form_current_logo') }}" class="rounded border"
                         style="width:80px;height:80px;object-fit:contain;">
                    <div class="mt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_logo" id="remove_logo" value="1">
                            <label class="form-check-label small text-danger" for="remove_logo">{{ __('admin.form_remove_logo') }}</label>
                        </div>
                    </div>
                </div>
                @endif
                <div class="col-md-6">
                    <label class="form-label small fw-medium">
                        {{ ($isEdit && $company->logo_path) ? __('admin.form_replace_logo') : __('admin.form_upload_logo') }}
                    </label>
                    <input type="file" name="logo" id="logo"
                           class="form-control @error('logo') is-invalid @enderror"
                           accept="image/jpeg,image/png,image/webp,image/svg+xml"
                           onchange="previewLogo(this)">
                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ __('admin.form_logo_hint') }}</div>
                    <img id="logo-preview" src="#" alt="{{ __('admin.form_preview') }}" class="mt-2 rounded border d-none"
                         style="width:80px;height:80px;object-fit:contain;">
                </div>
            </div>
        </div>
    </div>

    {{-- ── Hero image upload ────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-image-fill me-2 text-primary"></i>{{ __('admin.form_hero_section') }}
        </div>
        <div class="card-body">
            @php $existingHero = $isEdit ? $company->images->firstWhere('type', 'hero') : null; @endphp
            <div class="row g-3 align-items-start">
                @if($existingHero)
                <div class="col-auto">
                    <img src="{{ asset('storage/'.$existingHero->image_path) }}"
                         alt="{{ __('admin.form_current_hero') }}" class="rounded border"
                         style="width:160px;height:90px;object-fit:cover;">
                    <div class="mt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_hero" id="remove_hero" value="1">
                            <label class="form-check-label small text-danger" for="remove_hero">{{ __('admin.form_remove_hero') }}</label>
                        </div>
                    </div>
                </div>
                @endif
                <div class="col-md-6">
                    <label class="form-label small fw-medium">
                        {{ $existingHero ? __('admin.form_replace_hero') : __('admin.form_upload_hero') }}
                    </label>
                    <input type="file" name="hero" id="hero"
                           class="form-control @error('hero') is-invalid @enderror"
                           accept="image/jpeg,image/png,image/webp">
                    @error('hero')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ __('admin.form_hero_hint') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Gallery upload ───────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-images me-2 text-primary"></i>{{ __('admin.form_gallery_section') }}
        </div>
        <div class="card-body">

            @if($isEdit && $company->images->where('type','gallery')->count())
            <p class="small fw-medium mb-2">{{ __('admin.form_existing_images') }}</p>
            <div class="row g-2 mb-3" id="gallery-existing">
                @foreach($company->images->where('type','gallery') as $img)
                <div class="col-auto" id="img-{{ $img->id }}">
                    <div class="position-relative">
                        <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? '' }}"
                             class="rounded border" style="width:88px;height:88px;object-fit:cover;">
                        {{-- Not a real nested <form> — this whole partial is already inside the
                             company create/edit <form> (opened above), and HTML forbids nested
                             forms (the browser drops the inner one, so its action/method get
                             silently absorbed into the outer form — the exact bug that made
                             image deletion submit as DELETE against the company update route).
                             Deletion goes through AJAX instead; see the ajax-delete-image
                             handler in layouts/admin.blade.php. --}}
                        <button type="button"
                                class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 lh-1 ajax-delete-image"
                                style="width:20px;height:20px;font-size:.65rem;"
                                title="{{ __('admin.form_remove_logo') }}"
                                data-url="{{ route('admin.companies.images.destroy', [$company, $img]) }}"
                                data-confirm="{{ __('admin.form_confirm_del_img') }}"
                                data-target="#img-{{ $img->id }}">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>
                @endforeach
            </div>
            @endif

            <label class="form-label small fw-medium">{{ __('admin.form_add_images') }}</label>
            <input type="file" name="gallery[]" id="gallery"
                   class="form-control @error('gallery.*') is-invalid @enderror"
                   accept="image/jpeg,image/png,image/webp"
                   multiple
                   onchange="previewGallery(this)">
            @error('gallery.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            <div class="form-text">{{ __('admin.form_gallery_hint') }}</div>
            <div id="gallery-preview" class="row g-2 mt-2"></div>
        </div>
    </div>

    {{-- ── Actions ──────────────────────────────────────────────────── --}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check-lg me-1"></i>{{ $isEdit ? __('admin.btn_save') : __('admin.btn_create') }}
        </button>
        <a href="{{ $isEdit ? route('admin.companies.show', $company) : route('admin.companies.index') }}"
           class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>

@push('scripts')
<script>
function previewLogo(input) {
    const preview = document.getElementById('logo-preview');
    if (input.files && input.files[0]) {
        preview.src = URL.createObjectURL(input.files[0]);
        preview.classList.remove('d-none');
    }
}
function previewGallery(input) {
    const container = document.getElementById('gallery-preview');
    container.innerHTML = '';
    [...input.files].forEach(file => {
        const col  = document.createElement('div');
        col.className = 'col-auto';
        const img  = document.createElement('img');
        img.src    = URL.createObjectURL(file);
        img.className = 'rounded border';
        img.style.cssText = 'width:88px;height:88px;object-fit:cover;';
        col.appendChild(img);
        container.appendChild(col);
    });
}
</script>
@endpush
