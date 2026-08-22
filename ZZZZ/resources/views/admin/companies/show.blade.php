@extends('layouts.admin')

@section('title', $company->company_name)

@section('content')

{{-- ── Top bar ──────────────────────────────────────────────────────────── --}}
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
        </a>
        @if($company->logo_path)
        <img src="{{ asset('storage/'.$company->logo_path) }}" class="rounded" style="width:48px;height:48px;object-fit:contain;" alt="">
        @endif
        <div>
            <h5 class="mb-0 fw-bold">{{ $company->company_name }}</h5>
            <div class="text-muted small">{{ $company->organization_number }}
                @if($company->legal_form) &middot; {{ $company->legal_form }} @endif
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('companies.show', $company->slug) }}" target="_blank"
           class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('admin.btn_public_page') }}
        </a>
        <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-sm btn-primary">
            <i class="bi bi-pencil me-1"></i>{{ __('admin.btn_edit') }}
        </a>
        @if(!$company->trashed())
        <form method="POST" action="{{ route('admin.companies.destroy', $company) }}"
              id="js-archive-company-form">
            @csrf @method('DELETE')
            <button type="button"
                    class="btn btn-sm btn-outline-danger"
                    data-archive-name="{{ $company->company_name }}"
                    onclick="confirmArchiveCompany(this)">
                <i class="bi bi-archive me-1"></i>{{ __('admin.btn_archive') }}
            </button>
        </form>
        @else
        <form method="POST" action="{{ route('admin.companies.restore', $company->id) }}">
            @csrf
            <button class="btn btn-sm btn-outline-success">
                <i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('admin.btn_restore') }}
            </button>
        </form>
        @endif
    </div>
</div>

{{-- ── Status badges ────────────────────────────────────────────────────── --}}
<div class="d-flex flex-wrap gap-2 mb-4">
    @php
        $statusClass = match($company->status) {
            'active'   => 'bg-success',
            'inactive' => 'bg-secondary',
            'pending'  => 'bg-warning text-dark',
            'rejected' => 'bg-danger',
            default    => 'bg-secondary',
        };
    @endphp
    <span class="badge fs-6 {{ $statusClass }}">
        {{ ucfirst($company->status) }}
    </span>
    @if($company->is_premium)
    <span class="badge fs-6" style="background:linear-gradient(135deg,#FFD700,#FFA500);color:#1a1a1a;">
        <i class="bi bi-star-fill me-1"></i>Premium
    </span>
    @endif
    @if($company->premium_badge)
    <span class="badge fs-6 bg-warning text-dark"><i class="bi bi-award-fill me-1"></i>Badge</span>
    @endif
    @if($company->is_highlighted)
    <span class="badge fs-6 bg-primary"><i class="bi bi-lightning-fill me-1"></i>Utvald</span>
    @endif
    <span class="badge fs-6 bg-light text-dark border">
        Prio: {{ $company->priority_order }}
    </span>
</div>

{{-- ── Quick toggles ────────────────────────────────────────────────────── --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold small text-uppercase text-muted">{{ __('admin.quick_toggles') }}</div>
    <div class="card-body d-flex flex-wrap gap-3">
        @foreach([
            ['field'=>'is_premium',     'icon'=>'star-fill',     'label'=>__('admin.col_premium'),    'color'=>'warning', 'value'=>$company->is_premium],
            ['field'=>'premium_badge',  'icon'=>'award-fill',    'label'=>__('admin.col_badge'),       'color'=>'warning', 'value'=>$company->premium_badge],
            ['field'=>'is_highlighted', 'icon'=>'lightning-fill','label'=>__('admin.col_highlighted'), 'color'=>'primary', 'value'=>$company->is_highlighted],
        ] as $t)
        <form method="POST" action="{{ route('admin.companies.toggle', $company) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="field" value="{{ $t['field'] }}">
            <button type="submit" class="btn btn-sm {{ $t['value'] ? 'btn-'.$t['color'] : 'btn-outline-'.$t['color'] }}">
                <i class="bi bi-{{ $t['icon'] }} me-1"></i>{{ $t['label'] }}
                <span class="badge {{ $t['value'] ? 'bg-white text-dark' : 'bg-'.($t['color']).'' }} ms-1">
                    {{ $t['value'] ? __('admin.toggle_on') : __('admin.toggle_off') }}
                </span>
            </button>
        </form>
        @endforeach
    </div>
</div>

<div class="row g-4">

    {{-- ── Left column ──────────────────────────────────────────────────── --}}
    <div class="col-lg-8">

        {{-- Company info --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">{{ __('admin.section_details') }}</div>
            <div class="card-body">
                <div class="row g-0">
                    @php
                    $fields = [
                        __('admin.field_address')    => $company->full_address ?: '–',
                        __('admin.field_phone')      => $company->phone ?? '–',
                        __('admin.field_email')      => $company->email ?? '–',
                        __('admin.field_website')    => $company->website_url ?? '–',
                        __('admin.field_sni')        => $company->sni_code ?? '–',
                        __('admin.field_industry')   => $company->industry_description ?? '–',
                        __('admin.field_employees')  => $company->financials->first()?->number_of_employees ?? '–',
                        __('admin.field_revenue')    => $company->financials->first()?->net_revenue ? number_format($company->financials->first()->net_revenue,0,',',' ').' kr' : '–',
                        __('admin.field_registered') => $company->registration_date?->format('Y-m-d') ?? '–',
                        __('admin.field_slug')       => $company->slug,
                    ];
                    @endphp
                    @foreach($fields as $label => $val)
                    <div class="col-sm-6 py-2 @if(!$loop->last) border-bottom @endif">
                        <div class="small text-muted">{{ $label }}</div>
                        <div class="fw-medium">
                            @if(str_starts_with((string)$val, 'http'))
                                <a href="{{ $val }}" target="_blank">{{ $val }}</a>
                            @else
                                {{ $val }}
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Description --}}
        @if($company->description || $company->extended_description)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">{{ __('admin.section_description') }}</div>
            <div class="card-body">
                @if($company->description)
                <p class="mb-0">{{ $company->description }}</p>
                @endif
                @if($company->extended_description)
                <hr>
                <p class="small text-muted mb-1"><i class="bi bi-star-fill text-warning me-1"></i>{{ __('admin.extended_label') }}</p>
                <div>{!! nl2br(e($company->extended_description)) !!}</div>
                @endif
            </div>
        </div>
        @endif

        {{-- Financials --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-graph-up me-2 text-primary"></i>{{ __('admin.section_financials') }}
                    <span class="badge bg-secondary ms-1">{{ $company->financials->count() }}</span>
                </span>
                <a href="{{ route('admin.companies.financials.create', $company) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('admin.fin_add_btn') }}
                </a>
            </div>
            @if($company->financials->count())
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('admin.fin_year') }}</th>
                            <th class="text-end">{{ __('admin.fin_revenue') }}</th>
                            <th class="text-end">{{ __('admin.fin_operating') }}</th>
                            <th class="text-end">{{ __('admin.fin_net') }}</th>
                            <th class="text-end">{{ __('admin.fin_equity') }}</th>
                            <th class="text-end">{{ __('admin.fin_employees') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($company->financials->sortByDesc('period_start') as $fin)
                        <tr>
                            <td class="fw-semibold">{{ $fin->period_start?->format('Y') }}</td>
                            <td class="text-end">{{ $fin->formatted_revenue }}</td>
                            <td class="text-end @if($fin->operating_profit < 0) text-danger @else text-success @endif">
                                {{ $fin->operating_profit !== null ? number_format($fin->operating_profit,0,',',' ').' kr' : '–' }}
                            </td>
                            <td class="text-end @if($fin->net_profit < 0) text-danger @else text-success @endif">
                                {{ $fin->net_profit !== null ? number_format($fin->net_profit,0,',',' ').' kr' : '–' }}
                            </td>
                            <td class="text-end">{{ $fin->equity_ratio !== null ? $fin->equity_ratio.' %' : '–' }}</td>
                            <td class="text-end">{{ $fin->number_of_employees ?? '–' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.companies.financials.edit', [$company, $fin]) }}"
                                   class="btn btn-sm btn-outline-secondary py-0 px-1" title="{{ __('admin.btn_edit') }}">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST"
                                      action="{{ route('admin.companies.financials.destroy', [$company, $fin]) }}"
                                      class="d-inline"
                                      data-confirm="{{ __('admin.fin_confirm_delete') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" title="{{ __('admin.btn_delete') }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="card-body text-muted text-center py-4 small">
                <i class="bi bi-graph-up fs-3 d-block mb-2 opacity-25"></i>
                {{ __('admin.fin_empty') }}
                <a href="{{ route('admin.companies.financials.create', $company) }}" class="d-block mt-2">{{ __('admin.fin_add_btn') }}</a>
            </div>
            @endif
        </div>

        {{-- FAQ --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-question-circle me-2 text-primary"></i>{{ __('admin.section_faqs') }}
                    <span class="badge bg-secondary ms-1">{{ $company->faqs->count() }}</span>
                </span>
                <a href="{{ route('admin.companies.faqs.create', $company) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('admin.faq_add_btn') }}
                </a>
            </div>
            @if($company->faqs->count())
            <ul class="list-group list-group-flush">
                @foreach($company->faqs as $faq)
                <li class="list-group-item d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-medium">{{ $faq->question }}</div>
                        <div class="small text-muted">{{ Str::limit($faq->answer, 80) }}</div>
                    </div>
                    <div class="text-nowrap ms-2">
                        <a href="{{ route('admin.companies.faqs.edit', [$company, $faq]) }}" class="btn btn-sm btn-outline-secondary py-0 px-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.companies.faqs.destroy', [$company, $faq]) }}" class="d-inline"
                              data-confirm="{{ __('admin.faq_confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </li>
                @endforeach
            </ul>
            @else
            <div class="card-body text-muted text-center py-3 small">{{ __('admin.faq_empty') }}</div>
            @endif
        </div>

        {{-- Certifications --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-patch-check me-2 text-primary"></i>{{ __('admin.section_certifications') }}
                    <span class="badge bg-secondary ms-1">{{ $company->certifications->count() }}</span>
                </span>
                <a href="{{ route('admin.companies.certifications.create', $company) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('admin.cert_add_btn') }}
                </a>
            </div>
            @if($company->certifications->count())
            <ul class="list-group list-group-flush">
                @foreach($company->certifications as $certification)
                <li class="list-group-item d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-medium">{{ $certification->title }}</div>
                        <div class="small text-muted">{{ $certification->icon }}</div>
                    </div>
                    <div class="text-nowrap ms-2">
                        <a href="{{ route('admin.companies.certifications.edit', [$company, $certification]) }}" class="btn btn-sm btn-outline-secondary py-0 px-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.companies.certifications.destroy', [$company, $certification]) }}" class="d-inline"
                              data-confirm="{{ __('admin.cert_confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </li>
                @endforeach
            </ul>
            @else
            <div class="card-body text-muted text-center py-3 small">{{ __('admin.cert_empty') }}</div>
            @endif
        </div>

        {{-- Services --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-tools me-2 text-primary"></i>{{ __('admin.section_services') }}
                    <span class="badge bg-secondary ms-1">{{ $company->services->count() }}</span>
                </span>
                <a href="{{ route('admin.companies.services.create', $company) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('admin.service_add_btn') }}
                </a>
            </div>
            @if($company->services->count())
            <ul class="list-group list-group-flush">
                @foreach($company->services as $service)
                <li class="list-group-item d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-medium">{{ $service->title }}</div>
                        <div class="small text-muted">{{ Str::limit($service->description, 80) }}</div>
                    </div>
                    <div class="text-nowrap ms-2">
                        <a href="{{ route('admin.companies.services.edit', [$company, $service]) }}" class="btn btn-sm btn-outline-secondary py-0 px-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.companies.services.destroy', [$company, $service]) }}" class="d-inline"
                              data-confirm="{{ __('admin.service_confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </li>
                @endforeach
            </ul>
            @else
            <div class="card-body text-muted text-center py-3 small">{{ __('admin.service_empty') }}</div>
            @endif
        </div>

    </div>

    {{-- ── Right column ──────────────────────────────────────────────────── --}}
    <div class="col-lg-4">

        {{-- Logo --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">{{ __('admin.section_logo') }}</div>
            <div class="card-body text-center">
                @if($company->logo_path)
                <img src="{{ asset('storage/'.$company->logo_path) }}"
                     alt="{{ __('admin.logo_alt') }}" class="img-fluid rounded" style="max-height:120px;">
                <div class="small text-muted mt-2">{{ $company->logo_path }}</div>
                @else
                <div class="text-muted py-3"><i class="bi bi-image fs-3 d-block mb-1"></i>{{ __('admin.no_logo') }}</div>
                @endif
            </div>
            <div class="card-footer bg-white">
                <a href="{{ route('admin.companies.edit', $company) }}#logo" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-upload me-1"></i>{{ $company->logo_path ? __('admin.change_logo') : __('admin.form_upload_logo') }}
                </a>
            </div>
        </div>

        {{-- Gallery images --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                {{ __('admin.section_gallery') }}
                <span class="badge bg-secondary ms-1">{{ $company->images->where('type','gallery')->count() }}</span>
            </div>
            <div class="card-body">
                @if($company->images->where('type','gallery')->count())
                <div class="row g-2">
                    @foreach($company->images->where('type','gallery') as $img)
                    <div class="col-4 position-relative">
                        <img src="{{ $img->url }}" alt="{{ $img->alt_text }}"
                             class="img-fluid rounded" style="height:70px;width:100%;object-fit:cover;">
                        <form method="POST"
                              action="{{ route('admin.companies.images.destroy', [$company, $img]) }}"
                              data-confirm="{{ __('admin.confirm_delete_image') }}">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 lh-1"
                                    style="width:18px;height:18px;font-size:.6rem;">
                                <i class="bi bi-x"></i>
                            </button>
                        </form>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="text-muted small text-center py-2">{{ __('admin.no_gallery') }}</div>
                @endif
            </div>
            <div class="card-footer bg-white">
                <a href="{{ route('admin.companies.edit', $company) }}#gallery" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('admin.form_add_images') }}
                </a>
            </div>
        </div>

        {{-- Opening Hours --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">{{ __('admin.section_hours') }}</div>
            <div class="card-footer bg-white">
                <a href="{{ route('admin.companies.opening-hours.edit', $company) }}" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-clock me-1"></i>{{ __('admin.hours_edit_title') }}
                </a>
            </div>
        </div>

        {{-- Socials --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">{{ __('admin.section_socials') }}</div>
            <div class="card-footer bg-white">
                <a href="{{ route('admin.companies.socials.edit', $company) }}" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-share me-1"></i>{{ __('admin.socials_edit_title') }}
                </a>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function confirmArchiveCompany(btn) {
    var companyName = btn.getAttribute('data-archive-name');
    Swal.fire({
        title: '{{ __('admin.confirm_archive') }}',
        html: 'Type <strong>' + companyName + '</strong> to confirm',
        input: 'text',
        inputPlaceholder: companyName,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '{{ __('admin.btn_archive') }}',
        cancelButtonText: '{{ __('admin.swal_cancel') }}',
        preConfirm: function (value) {
            if (value !== companyName) {
                Swal.showValidationMessage('{{ __('admin.swal_name_mismatch') }}');
            }
        }
    }).then(function (result) {
        if (result.isConfirmed) {
            document.getElementById('js-archive-company-form').submit();
        }
    });
}
</script>
@endpush
