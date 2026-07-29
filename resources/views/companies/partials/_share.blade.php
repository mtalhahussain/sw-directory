<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-share me-2 text-primary"></i>{{ __('companies.section_share') }}
    </div>
    <div class="card-body d-flex gap-2">
        <a class="btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center"
           style="width:40px;height:40px;"
           href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}"
           target="_blank" rel="noopener" aria-label="{{ __('companies.share_facebook') }}">
            <i class="bi bi-facebook"></i>
        </a>
        <a class="btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center"
           style="width:40px;height:40px;"
           href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}"
           target="_blank" rel="noopener" aria-label="{{ __('companies.share_linkedin') }}">
            <i class="bi bi-linkedin"></i>
        </a>
        <a class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center"
           style="width:40px;height:40px;"
           href="mailto:?subject={{ urlencode($company->company_name) }}&body={{ urlencode(url()->current()) }}"
           aria-label="{{ __('companies.share_email') }}">
            <i class="bi bi-envelope"></i>
        </a>
    </div>
</div>
