@extends('layouts.hr')

@section('title', 'Send offboarding questionnaire')

@section('hr-content')
    <x-page-toolbar title="Send questionnaire" meta="Use when a contract is ending and renewal is not expected">
        <x-slot:actions>
            <a href="{{ route('hr.offboarding.questionnaires.invitations.index') }}" class="tich-btn tich-btn-ghost">← Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    @error('send')
        <div class="tich-alert tich-alert--error tich-mt-4">{{ $message }}</div>
    @enderror
    @error('template_id')
        <div class="tich-alert tich-alert--error tich-mt-4">{{ $message }}</div>
    @enderror
    @if ($templates->isEmpty())
        <div class="tich-alert tich-alert--warning tich-mt-4">
            No active questionnaire templates. <a href="{{ route('hr.offboarding.questionnaires.templates.index') }}">Create or activate a template</a> before sending.
        </div>
    @endif

    <div class="tich-card tich-mb-6" style="padding: 1.25rem;">
        <h2 class="tich-h4">Contracts expiring soon</h2>
        <p class="tich-caption">Select a row to pre-fill staff and link the contract end date.</p>
        <div class="tich-table-wrap tich-mt-4">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Type</th>
                        <th>Ends</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expiringContracts as $contract)
                        <tr>
                            <td>{{ $contract->staff?->fullName() }}</td>
                            <td class="tich-caption">{{ $categoryLabels[$contract->staff?->employment_category] ?? $contract->contract_type }}</td>
                            <td>{{ $contract->end_date?->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('hr.offboarding.questionnaires.invitations.create', ['staff_id' => $contract->staff_id, 'staff_contract_id' => $contract->id]) }}" class="tich-btn tich-btn-ghost tich-btn--sm">Use</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="tich-caption">No contracts ending in the next 60 days.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" action="{{ route('hr.offboarding.questionnaires.invitations.store') }}" class="uf-form tich-card" style="padding: 1.25rem;">
        @csrf
        <input type="hidden" name="staff_contract_id" value="{{ old('staff_contract_id', request('staff_contract_id')) }}">

        <div class="uf-field">
            <label for="staff_id">Employee <span class="uf-req">*</span></label>
            <select name="staff_id" id="staff_id" class="tich-input" required>
                <option value="">Select staff</option>
                @foreach ($staffList as $member)
                    @php
                        $category = $categoryLabels[$member->employment_category] ?? \App\Support\EmploymentCategory::label($member->employment_category);
                        $email = $member->organisation_email ?: $member->primary_email;
                        $contractEnds = $member->contracts->first()?->end_date ?? $member->contract_end_date;
                        $endsLabel = $contractEnds?->format('d M Y') ?? '-';
                    @endphp
                    <option value="{{ $member->id }}" @selected(old('staff_id', $preselectedStaffId) == $member->id)>
                        {{ $member->fullName() }} · {{ $category }} · {{ $email ?: '-' }} · {{ $endsLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="uf-field">
            <label for="template_id">Questionnaire template <span class="uf-req">*</span></label>
            <select name="template_id" id="template_id" class="tich-input" required @disabled($templates->isEmpty())>
                <option value="">Select template</option>
                @foreach ($templates as $template)
                    @php
                        $typeLabels = array_map(
                            fn ($code) => $categoryLabels[$code] ?? \App\Support\EmploymentCategory::label($code),
                            $template->employment_categories ?? []
                        );
                    @endphp
                    <option value="{{ $template->id }}" @selected(old('template_id') == $template->id)>
                        {{ $template->title }} · {{ implode(', ', $typeLabels) }}
                    </option>
                @endforeach
            </select>
            <p class="uf-hint">Choose the template that matches this employee’s category. Sending will fail if the template does not apply to them.</p>
        </div>

        <button type="submit" class="tich-btn tich-btn-primary tich-mt-4" @disabled($templates->isEmpty())>Send to employee</button>
    </form>

    <div class="tich-card tich-mt-8" style="padding: 1.25rem;">
        <h2 class="tich-h4">Paper form completed offline</h2>
        <p class="tich-caption">Use when the employee filled a printed questionnaire and HR is filing the scanned copy — no portal notification is sent.</p>

        @error('paper')
            <div class="tich-alert tich-alert--error tich-mt-4">{{ $message }}</div>
        @enderror

        <form method="POST" action="{{ route('hr.offboarding.questionnaires.invitations.store-paper') }}" enctype="multipart/form-data" class="uf-form tich-mt-4">
            @csrf
            <input type="hidden" name="staff_contract_id" value="{{ old('staff_contract_id', request('staff_contract_id')) }}">

            <div class="uf-field">
                <label for="paper_staff_id">Employee <span class="uf-req">*</span></label>
                <select name="staff_id" id="paper_staff_id" class="tich-input" required>
                    <option value="">Select staff</option>
                    @foreach ($staffList as $member)
                        <option value="{{ $member->id }}" @selected(old('staff_id', $preselectedStaffId) == $member->id)>
                            {{ $member->fullName() }} · {{ $member->employee_number }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="uf-field">
                <label for="paper_template_id">Questionnaire template <span class="uf-req">*</span></label>
                <select name="template_id" id="paper_template_id" class="tich-input" required @disabled($templates->isEmpty())>
                    <option value="">Select template</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}" @selected(old('template_id') == $template->id)>{{ $template->title }}</option>
                    @endforeach
                </select>
            </div>

            <div class="uf-field">
                <label for="paper_file">Upload document <span class="uf-req">*</span></label>
                <input type="file" name="paper_file" id="paper_file" class="tich-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp,application/pdf" required @disabled($templates->isEmpty())>
                <p class="uf-hint">PDF, DOC/DOCX, or image (JPG, PNG, WebP). Max 20 MB.</p>
            </div>

            <div class="uf-field">
                <label for="paper_notes">Notes (optional)</label>
                <textarea name="paper_notes" id="paper_notes" class="tich-input" rows="2" maxlength="2000">{{ old('paper_notes') }}</textarea>
            </div>

            <button type="submit" class="tich-btn tich-btn-secondary tich-mt-4" @disabled($templates->isEmpty())>Save paper submission</button>
        </form>
    </div>
@endsection