<div class="tich-form-group">
    <label class="tich-label" for="plate_number">Plate number</label>
    <input type="text" name="plate_number" id="plate_number" class="tich-input" required value="{{ old('plate_number', $vehicle->plate_number ?? '') }}">
</div>
<div class="tich-form-row">
    <div class="tich-form-group">
        <label class="tich-label" for="make">Make</label>
        <input type="text" name="make" id="make" class="tich-input" required value="{{ old('make', $vehicle->make ?? '') }}">
    </div>
    <div class="tich-form-group">
        <label class="tich-label" for="model">Model</label>
        <input type="text" name="model" id="model" class="tich-input" required value="{{ old('model', $vehicle->model ?? '') }}">
    </div>
</div>
<div class="tich-form-row">
    <div class="tich-form-group">
        <label class="tich-label" for="color">Colour</label>
        <input type="text" name="color" id="color" class="tich-input" value="{{ old('color', $vehicle->color ?? '') }}">
    </div>
    <div class="tich-form-group">
        <label class="tich-label" for="year_manufactured">Year of manufacture</label>
        <input type="number" name="year_manufactured" id="year_manufactured" class="tich-input" min="1980" max="2100" value="{{ old('year_manufactured', $vehicle->year_manufactured ?? '') }}">
    </div>
</div>
<div class="tich-form-group">
    <label class="tich-label" for="assigned_driver_staff_id">Assigned driver</label>
    <select name="assigned_driver_staff_id" id="assigned_driver_staff_id" class="tich-input">
        <option value="">— None —</option>
        @foreach ($drivers as $driver)
            <option value="{{ $driver->id }}" @selected((string) old('assigned_driver_staff_id', $vehicle->assigned_driver_staff_id ?? '') === (string) $driver->id)>
                {{ $driver->fullName() }} ({{ $driver->employee_number }})
            </option>
        @endforeach
    </select>
</div>
<div class="tich-form-group">
    <label class="tich-label" for="status">Status</label>
    <select name="status" id="status" class="tich-input">
        @foreach (\App\Models\LogisticsVehicle::STATUSES as $status)
            <option value="{{ $status }}" @selected(old('status', $vehicle->status ?? 'available') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
        @endforeach
    </select>
</div>
<div class="tich-form-group">
    <label class="tich-label" for="notes">Notes</label>
    <textarea name="notes" id="notes" class="tich-input" rows="3">{{ old('notes', $vehicle->notes ?? '') }}</textarea>
</div>
<div class="tich-form-group">
    <label class="tich-label" for="insurance">Insurance document</label>
    <input type="file" name="insurance" id="insurance" class="tich-input" accept=".pdf,.jpg,.jpeg,.png,.webp">
</div>
<div class="tich-form-group">
    <label class="tich-label" for="photos">Vehicle photos</label>
    <input type="file" name="photos[]" id="photos" class="tich-input" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple>
</div>