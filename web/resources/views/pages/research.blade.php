@extends('layouts.app')

@section('title', 'Research')
@section('meta_description', config('tich-seo.pages.research.description'))

@section('content')
    <x-animated-section animation="top">
        <section class="tich-section" aria-labelledby="research-heading">
            <div class="tich-container">
                <header class="tich-section__intro tich-public-page-head tich-public-section-background tich-mb-8">
                    <h1 id="research-heading" class="tich-h1">Research</h1>
                    <p class="tich-text tich-mt-2">A hub of research excellence linking classrooms to communities and policy.</p>
                </header>

                @if (session('status'))
                    <div class="tich-alert tich-alert--success tich-mb-6">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="tich-alert tich-alert--error tich-mb-6">
                        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif

                @php
                    // The six areas are named once so the excellence panel and the partner form's
                    // "Interested research area" dropdown can never drift apart in wording.
                    $researchAreas = [
                        'Community Health Systems Strengthening',
                        'Maternal, Neonatal, and Child Health (MNCH)',
                        'Health Equity and Social Determinants of Health',
                        'Digital Health and Innovation',
                        'Health Policy and Implementation Science',
                        'Climate Change and Health',
                    ];

                    // A study the school has already finished stays on the website under Completed
                    // research, so the work of previous years is still citable by a partner.
                    $isActiveStudy = fn ($project): bool => in_array((string) $project->status, ['upcoming', 'ongoing'], true);
                    $studyGroups = collect([
                        'Active research' => $projects->filter($isActiveStudy)->values(),
                        'Completed research' => $projects->reject($isActiveStudy)->values(),
                    ])->reject(fn ($group) => $group->isEmpty());
                @endphp

                <x-animated-section animation="bottom">
                    <div class="tich-mt-10 tich-mb-8">
                        <div data-live-search>
                            @if ($projects->isNotEmpty())
                                <div class="tich-flex-wrap" style="gap: 1rem; align-items: end; justify-content: space-between;">
                                    <h2 class="tich-h2" style="margin: 0;">Research activities</h2>
                                    <div class="tich-form-group" style="margin: 0; min-width: min(100%, 16rem);">
                                        <label for="research-search" class="tich-label">Search activities</label>
                                        <input
                                            type="search"
                                            id="research-search"
                                            data-live-search-input
                                            placeholder="Title, status, keyword..."
                                            class="tich-input"
                                            autocomplete="off"
                                        >
                                    </div>
                                </div>
                                @foreach ($studyGroups as $groupHeading => $group)
                                    <h3 class="tich-h3" style="margin: 2rem 0 0;">{{ $groupHeading }} <span class="tich-text tich-text--muted" style="font-weight: 400;">({{ $group->count() }})</span></h3>
                                    <div class="tich-course-grid tich-mt-6">
                                        @foreach ($group as $project)
                                            @include('research.partials.project-card', [
                                                'project' => $project,
                                                'headingTag' => 'h4',
                                                'excerptLimit' => 180,
                                            ])
                                        @endforeach
                                    </div>
                                @endforeach
                                <p class="tich-text tich-mt-6" data-live-search-empty hidden>No research activities match your search.</p>
                            @else
                                <p class="tich-text">Research activities will appear here once published.</p>
                            @endif
                        </div>
                    </div>
                </x-animated-section>

                <div class="tich-grid tich-grid--2 tich-mt-10 tich-mb-8" style="gap: 2rem; align-items: start;">
                    <x-animated-card animation="left">
                        <div>
                            <h2 class="tich-h2">Research excellence</h2>
                            <p class="tich-text tich-mt-4">
                                From health and education to technology, environment, and social development, our multidisciplinary research teams work at the intersection of theory and practice-translating research into action and policy.
                            </p>
                            <p class="tich-text tich-mt-4">
                                Through partnership with local and global organizations, we address real-world challenges by generating knowledge that empowers individuals and strengthens communities.
                            </p>

                            <div class="tich-mt-6">
                                <h3 class="tich-h3">Our research areas</h3>
                                <ul class="tich-mt-4">
                                    @foreach ($researchAreas as $area)
                                        <li>{{ $area }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </x-animated-card>

                    <x-animated-card animation="right">
                        <div class="research-partner-form">
                            <h3 class="tich-h3">Be a research partner</h3>
                            <form method="POST" action="{{ route('research.partnerships.store') }}" enctype="multipart/form-data" class="tich-mt-4 uf-form" data-partnership-form data-uf="skip" style="margin-top:1rem;">
                                @csrf
                                <div class="uf-field">
                                    <label for="applicant_type">Applying as <span class="uf-req">*</span></label>
                                    <select id="applicant_type" name="applicant_type" required data-applicant-type>
                                        <option value="organisation" @selected(old('applicant_type', 'organisation') === 'organisation')>Organisation</option>
                                        <option value="individual" @selected(old('applicant_type') === 'individual')>Individual</option>
                                    </select>
                                </div>

                                <div class="tich-grid tich-grid--2 tich-mt-4">
                                    <div class="uf-field">
                                        <label for="first_name">First name <span class="uf-req">*</span></label>
                                        <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" required maxlength="120">
                                    </div>
                                    <div class="uf-field">
                                        <label for="last_name">Last name <span class="uf-req">*</span></label>
                                        <input type="text" id="last_name" name="last_name" value="{{ old('last_name') }}" required maxlength="120">
                                    </div>
                                </div>

                                <div class="tich-grid tich-grid--2 tich-mt-4">
                                    <div class="uf-field">
                                        <label for="email">Email <span class="uf-req">*</span></label>
                                        <input type="email" id="email" name="email" value="{{ old('email') }}" required>
                                    </div>
                                    <div class="uf-field">
                                        <label for="phone">Phone</label>
                                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}">
                                    </div>
                                </div>

                                @php
                                    $areaOptions = array_merge($researchAreas, ['Other']);
                                    $oldArea = old('research_area');
                                    $areaSelected = in_array($oldArea, $areaOptions, true)
                                        ? $oldArea
                                        : (old('research_area_other') ? 'Other' : ($oldArea ?: $researchAreas[0]));
                                @endphp
                                <div class="uf-field tich-mt-4">
                                    <label for="research_area">Interested research area</label>
                                    <select id="research_area" name="research_area" data-research-area>
                                        @foreach ($areaOptions as $area)
                                            <option value="{{ $area }}" @selected($areaSelected === $area)>{{ $area }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="uf-field tich-mt-4" data-research-area-other @if($areaSelected !== 'Other') hidden @endif>
                                    <label for="research_area_other">Specify research area <span class="uf-req">*</span></label>
                                    <input
                                        type="text"
                                        id="research_area_other"
                                        name="research_area_other"
                                        value="{{ old('research_area_other') }}"
                                        maxlength="200"
                                        placeholder="Type the research area"
                                    >
                                </div>

                                <div data-org-fields class="tich-mt-4">
                                    <div class="uf-field">
                                        <label for="organization_name">Organisation name <span class="uf-req">*</span></label>
                                        <input type="text" id="organization_name" name="organization_name" value="{{ old('organization_name') }}" maxlength="300">
                                    </div>
                                    @php
                                        $typeOptions = [
                                            'ngo' => 'NGO',
                                            'county_government' => 'County government',
                                            'academic_institution' => 'Academic institution',
                                            'corporate' => 'Corporate',
                                            'other' => 'Other',
                                        ];
                                        $oldType = old('organization_type');
                                        $typeSelected = array_key_exists((string) $oldType, $typeOptions)
                                            ? $oldType
                                            : (old('organization_type_other') ? 'other' : ($oldType ?: 'ngo'));
                                    @endphp
                                    <div class="uf-field tich-mt-4">
                                        <label for="organization_type">Organisation type <span class="uf-req">*</span></label>
                                        <select id="organization_type" name="organization_type" data-organization-type>
                                            @foreach ($typeOptions as $value => $label)
                                                <option value="{{ $value }}" @selected($typeSelected === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="uf-field tich-mt-4" data-organization-type-other @if($typeSelected !== 'other') hidden @endif>
                                        <label for="organization_type_other">Specify organisation type <span class="uf-req">*</span></label>
                                        <input
                                            type="text"
                                            id="organization_type_other"
                                            name="organization_type_other"
                                            value="{{ old('organization_type_other') }}"
                                            maxlength="100"
                                            placeholder="Type the organisation type"
                                        >
                                    </div>
                                    <div class="uf-field tich-mt-4">
                                        <label for="organisation_details">Organisation details <span class="uf-req">*</span></label>
                                        <textarea id="organisation_details" name="organisation_details" rows="3" maxlength="5000">{{ old('organisation_details') }}</textarea>
                                    </div>
                                </div>

                                <div data-individual-fields class="tich-mt-4" hidden>
                                    <div class="uf-field">
                                        <label for="individual_details">About you <span class="uf-req">*</span></label>
                                        <textarea id="individual_details" name="individual_details" rows="3" maxlength="5000">{{ old('individual_details') }}</textarea>
                                    </div>
                                </div>

                                <div class="uf-field tich-mt-4">
                                    <label for="why_partnership">Why do you want this partnership? <span class="uf-req">*</span></label>
                                    <textarea id="why_partnership" name="why_partnership" rows="3" required maxlength="5000">{{ old('why_partnership') }}</textarea>
                                </div>
                                <div class="uf-field tich-mt-4">
                                    <label for="attachments">Supporting document(s)</label>
                                    <input type="file" id="attachments" name="attachments[]" multiple accept=".pdf,.doc,.docx,image/png,image/jpeg">
                                    <span class="uf-hint">Optional. Up to 5 files (PDF, Word, or image).</span>
                                </div>

                                <button type="submit" class="tich-btn tich-btn-primary tich-mt-4">Submit partnership inquiry</button>
                            </form>
                        </div>
                    </x-animated-card>
                </div>

                @if ($resources->isNotEmpty())
                    <x-animated-section animation="bottom">
                        <div class="tich-mt-10 tich-mb-8" id="research-resources">
                            <h2 class="tich-h2 tich-text-center" style="margin: 0;">Research resources</h2>
                            <p class="tich-text tich-text-center tich-mt-2">Books, papers and reports from our teams, posted here for download.</p>
                            <div class="research-resources__rail tich-mt-6">
                                @if ($resources->currentPage() > 1)
                                    <a class="research-resources__arrow" href="{{ $resources->url($resources->currentPage() - 1) }}#research-resources" aria-label="Earlier research resources">
                                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    </a>
                                @endif
                                <ul class="research-resources">
                                    @foreach ($resources as $resource)
                                        <li class="research-resources__item">
                                            @if ($resource->year || $resource->publisher)
                                                <p class="research-resources__lead">@if ($resource->year)<span class="research-resources__year">{{ $resource->year }}</span>@endif {{ $resource->publisher ?? '' }}</p>
                                            @endif
                                            <h3 class="research-resources__title">{{ $resource->title }}</h3>
                                            @if ($resource->authors)
                                                <p class="research-resources__authors">By {{ preg_replace('/^by\s+/i', '', $resource->authors) }}</p>
                                            @endif
                                            @if ($resource->isbn)
                                                <p class="research-resources__id">ISBN: {{ $resource->isbn }}</p>
                                            @endif
                                            @if ($resource->doi)
                                                <p class="research-resources__id">DOI: {{ $resource->doi }}</p>
                                            @endif
                                            @if ($resource->description)
                                                <p class="tich-text tich-text--sm tich-mt-3">{{ $resource->description }}</p>
                                            @endif
                                            @if ($resource->hasFile())
                                                <a href="{{ route('research.resource.download', $resource) }}" class="tich-btn tich-btn-primary tich-mt-4">Download</a>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($resources->hasMorePages())
                                    <a class="research-resources__arrow" href="{{ $resources->url($resources->currentPage() + 1) }}#research-resources" aria-label="More research resources">
                                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    </a>
                                @endif
                            </div>

                            @if ($resources->hasPages())
                                <nav class="research-resources__pager" aria-label="Research resources pages">
                                    @for ($page = 1; $page <= $resources->lastPage(); $page++)
                                        @if ($page === $resources->currentPage())
                                            <span class="research-resources__page research-resources__page--current" aria-current="page">{{ $page }}</span>
                                        @else
                                            <a class="research-resources__page" href="{{ $resources->url($page) }}#research-resources">{{ $page }}</a>
                                        @endif
                                    @endfor
                                </nav>
                            @endif
                        </div>
                    </x-animated-section>
                @endif

                @if ($partners->isNotEmpty())
                    <x-animated-section animation="bottom">
                        <div class="tich-mt-10 tich-mb-8">
                            <h2 class="tich-h2 tich-text-center research-partners__head" style="margin: 0;">Our partners</h2>
                            <ul class="research-partners tich-mt-6">
                                @foreach ($partners as $partner)
                                    <li class="research-partners__item{{ $partner->name ? '' : ' research-partners__item--logo-only' }}{{ $partner->backgroundIsDark() ? ' research-partners__item--tinted' : '' }}" style="background-color: {{ $partner->backgroundColor() }};">
                                        @if ($partner->logoUrl())
                                            <img src="{{ $partner->logoUrl() }}" alt="{{ $partner->displayLabel() }}" class="research-partners__logo" loading="lazy">
                                        @else
                                            <span class="research-partners__logo research-partners__logo--text" aria-hidden="true">{{ $partner->name }}</span>
                                        @endif
                                        @if ($partner->name)
                                            <span class="research-partners__name">{{ $partner->name }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </x-animated-section>
                @endif

            </div>
        </section>
    </x-animated-section>
@endsection

@section('scripts')
    @parent
    <script>
    (function () {
        var form = document.querySelector('[data-partnership-form]');
        if (!form) return;

        var type = form.querySelector('[data-applicant-type]');
        var org = form.querySelector('[data-org-fields]');
        var ind = form.querySelector('[data-individual-fields]');
        var areaSelect = form.querySelector('[data-research-area]');
        var areaOtherWrap = form.querySelector('[data-research-area-other]');
        var areaOtherInput = form.querySelector('#research_area_other');
        var orgTypeSelect = form.querySelector('[data-organization-type]');
        var orgTypeOtherWrap = form.querySelector('[data-organization-type-other]');
        var orgTypeOtherInput = form.querySelector('#organization_type_other');

        function syncApplicant() {
            var isOrg = type.value === 'organisation';
            org.hidden = !isOrg;
            ind.hidden = isOrg;

            ['organization_name', 'organization_type', 'organisation_details'].forEach(function (name) {
                var el = org.querySelector('[name="' + name + '"]');
                if (el) el.required = isOrg;
            });
            ind.querySelectorAll('textarea').forEach(function (el) {
                el.required = !isOrg;
            });
            syncOrgTypeOther(isOrg);
        }

        function syncAreaOther() {
            var isOther = areaSelect && areaSelect.value === 'Other';
            if (areaOtherWrap) areaOtherWrap.hidden = !isOther;
            if (areaOtherInput) areaOtherInput.required = !!isOther;
        }

        function syncOrgTypeOther(isOrg) {
            if (typeof isOrg === 'undefined') {
                isOrg = type.value === 'organisation';
            }
            var isOther = isOrg && orgTypeSelect && orgTypeSelect.value === 'other';
            if (orgTypeOtherWrap) orgTypeOtherWrap.hidden = !isOther;
            if (orgTypeOtherInput) orgTypeOtherInput.required = !!isOther;
        }

        type.addEventListener('change', syncApplicant);
        if (areaSelect) areaSelect.addEventListener('change', syncAreaOther);
        if (orgTypeSelect) orgTypeSelect.addEventListener('change', function () { syncOrgTypeOther(); });

        syncApplicant();
        syncAreaOther();
    })();
    </script>
@endsection
