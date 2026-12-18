@php
    $plateValue = old('plate_number');
    if ($plateValue === null && ! empty($vehicle?->plate_number)) {
        $plateValue = \App\Support\VehiclePlateNumber::normalize($vehicle->plate_number);
    }
@endphp
<div class="tich-form-group">
    <label class="tich-label" for="plate_number">Plate number</label>
    <input
        type="text"
        name="plate_number"
        id="plate_number"
        class="tich-input"
        required
        maxlength="8"
        autocomplete="off"
        autocapitalize="characters"
        spellcheck="false"
        placeholder="KAA 123A"
        style="text-transform: uppercase;"
        value="{{ $plateValue ?? '' }}"
    >
</div>

@once
    @push('scripts')
        <script>
            (function () {
                const input = document.getElementById('plate_number');
                if (!input) return;

                function formatPlate(raw) {
                    const alnum = String(raw).replace(/[^A-Za-z0-9]/g, '').toUpperCase();
                    const prefix = alnum.slice(0, 3);
                    const suffix = alnum.slice(3, 7);
                    return suffix ? prefix + ' ' + suffix : prefix;
                }

                input.addEventListener('input', function () {
                    const formatted = formatPlate(input.value);
                    if (formatted !== input.value) {
                        input.value = formatted;
                        input.setSelectionRange(formatted.length, formatted.length);
                    }
                });

                input.addEventListener('blur', function () {
                    input.value = formatPlate(input.value);
                });

                if (input.value) {
                    input.value = formatPlate(input.value);
                }
            })();
        </script>
    @endpush
@endonce
<div class="tich-form-row">
    <div class="tich-form-group">
        <label class="tich-label" for="make">Make (brand)</label>
        <input type="text" name="make" id="make" class="tich-input" required placeholder="Toyota, Nissan" value="{{ old('make', $vehicle->make ?? '') }}">
    </div>
    <div class="tich-form-group">
        <label class="tich-label" for="model">Model (nameplate)</label>
        <input type="text" name="model" id="model" class="tich-input" required placeholder="Corolla, Navara" value="{{ old('model', $vehicle->model ?? '') }}">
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