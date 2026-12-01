@extends('layouts.hr')

@section('title', 'Upload completed questionnaire')

@section('hr-content')
    <x-page-toolbar title="Upload completed questionnaire" meta="Record a paper questionnaire completed outside the employee portal">
        <x-slot:actions>
            <a href="{{ route('hr.offboarding.questionnaires.invitations.index') }}" class="tich-btn tich-btn-ghost">← Questionnaires</a>
        </x-slot:actions>
    </x-page-toolbar>

    <form method="POST" action="{{ route('hr.offboarding.questionnaires.invitations.offline.store') }}" enctype="multipart/form-data" class="uf-form tich-card tich-mt-6" style="padding:1.25rem;">
        @csrf
        <div class="uf-field">
            <label for="staff_id">Employee <span class="uf-req">*</span></label>
            <select id="staff_id" name="staff_id" class="tich-input" required>
                <option value="">Select employee</option>
                @foreach ($staffList as $member)
                    @php
                        $category = $categoryLabels[$member->employment_category] ?? \App\Support\EmploymentCategory::label($member->employment_category);
                    @endphp
                    <option value="{{ $member->id }}" @selected(old('staff_id') == $member->id)>
                        {{ $member->fullName() }} · {{ $member->employee_number }} · {{ $category }}
                    </option>
                @endforeach
            </select>
            @error('staff_id') <span class="uf-error">{{ $message }}</span> @enderror
        </div>

        <div class="uf-field">
            <label for="template_id">Questionnaire template <span class="uf-req">*</span></label>
            <select id="template_id" name="template_id" class="tich-input" required>
                <option value="">Select template</option>
                @foreach ($templates as $template)
                    <option value="{{ $template->id }}" @selected(old('template_id') == $template->id)>
                        {{ $template->title }}
                    </option>
                @endforeach
            </select>
            @error('template_id') <span class="uf-error">{{ $message }}</span> @enderror
        </div>

        <div class="uf-field">
            <label for="file">Completed questionnaire scan <span class="uf-req">*</span></label>
            <input id="file" name="file" type="file" class="tich-input" accept=".pdf,.jpg,.jpeg,.png" required>
            <p class="uf-hint">Upload a PDF or image, up to 10 MB. HR can preview it and replace it later if the wrong file was selected.</p>
            @error('file') <span class="uf-error">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="tich-btn tich-btn-primary">Save offline questionnaire</button>
    </form>
@endsection
