@extends('layouts.employee')

@section('title', 'Request vehicle')

@section('employee-content')
<x-page-toolbar title="Request a vehicle" meta="Trip details for administration and logistics" />

<article class="tich-card tich-mt-6" style="max-width:42rem;">
    <form method="POST" action="{{ route('employee.logistics.trip-requests.store') }}">
        @csrf
        <div class="tich-form-group">
            <label class="tich-label" for="requesting_department_id">Department</label>
            <select name="requesting_department_id" id="requesting_department_id" class="tich-input">
                <option value="">— Auto (your department) —</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) old('requesting_department_id', $defaultDepartmentId) === (string) $department->id)>
                        {{ $department->dept_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="tich-form-group">
            <label class="tich-label" for="origin">Coming from</label>
            <input type="text" name="origin" id="origin" class="tich-input" required value="{{ old('origin') }}">
        </div>
        <div class="tich-form-group">
            <label class="tich-label" for="destination">Going to</label>
            <input type="text" name="destination" id="destination" class="tich-input" required value="{{ old('destination') }}">
        </div>
        <div class="tich-form-group">
            <label class="tich-label" for="purpose">Purpose of trip</label>
            <textarea name="purpose" id="purpose" class="tich-input" rows="4" required>{{ old('purpose') }}</textarea>
        </div>
        <div class="tich-form-group">
            <label class="tich-label" for="estimated_minutes">Estimated trip time (minutes)</label>
            <input type="number" name="estimated_minutes" id="estimated_minutes" class="tich-input" min="15" value="{{ old('estimated_minutes') }}">
        </div>
        <div class="tich-form-group">
            <label class="tich-label" for="preferred_departure_at">Preferred departure</label>
            <input type="datetime-local" name="preferred_departure_at" id="preferred_departure_at" class="tich-input" value="{{ old('preferred_departure_at') }}">
        </div>
        <div class="tich-form-group">
            <label class="tich-label" for="vehicle_id">Preferred vehicle (optional)</label>
            <select name="vehicle_id" id="vehicle_id" class="tich-input">
                <option value="">— Any available vehicle —</option>
                @foreach ($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>{{ $vehicle->displayLabel() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="tich-btn tich-btn-primary tich-mt-4">Submit request</button>
    </form>
</article>
@endsection