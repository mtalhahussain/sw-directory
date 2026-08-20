{{-- Board & Management --}}
@php
    $boardMembers = is_array($company->board_members ?? null) ? array_filter($company->board_members) : [];
    $roleLines = collect(preg_split('/\r\n|\r|\n/', (string) $company->management_roles))
        ->map(fn ($line) => trim($line))
        ->filter()
        ->map(fn ($line) => preg_split('/\t+|\s{2,}/', $line, 2))
        ->values();
    $hasBoardSection = $company->ceo || $company->company_signatories || $company->auditors
        || count($boardMembers) || $roleLines->isNotEmpty();
@endphp
@if($hasBoardSection)
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold py-3">
        <i class="bi bi-people me-2 text-primary"></i>{{ __('companies.section_board') }}
    </div>
    <div class="card-body">
        @if($company->ceo || $company->company_signatories || $company->auditors)
        <div class="row g-3 mb-3">
            @if($company->ceo)
            <div class="col-md-4">
                <div class="small text-muted mb-1">{{ __('companies.board_ceo') }}</div>
                <div class="fw-semibold small">{{ $company->ceo }}</div>
            </div>
            @endif
            @if($company->company_signatories)
            <div class="col-md-4">
                <div class="small text-muted mb-1">{{ __('companies.board_signatories') }}</div>
                <div class="fw-semibold small">{{ $company->company_signatories }}</div>
            </div>
            @endif
            @if($company->auditors)
            <div class="col-md-4">
                <div class="small text-muted mb-1">{{ __('companies.board_auditors') }}</div>
                <div class="fw-semibold small">{{ $company->auditors }}</div>
            </div>
            @endif
        </div>
        @endif

        @if(count($boardMembers))
        <div class="{{ $roleLines->isNotEmpty() ? 'mb-3' : '' }}">
            <p class="small text-muted mb-2 fw-semibold">{{ __('companies.board_members_title') }}</p>
            <ul class="list-unstyled mb-0 small">
                @foreach($boardMembers as $member)
                <li class="mb-1"><i class="bi bi-person-fill text-muted me-2"></i>{{ $member }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @if($roleLines->isNotEmpty())
        <div>
            <p class="small text-muted mb-2 fw-semibold">{{ __('companies.board_roles_title') }}</p>
            <div class="table-responsive">
                <table class="table table-sm mb-0 small">
                    <tbody>
                        @foreach($roleLines as $parts)
                        <tr>
                            <td class="fw-semibold" style="width:40%">{{ $parts[0] ?? '' }}</td>
                            <td>{{ $parts[1] ?? '' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endif
