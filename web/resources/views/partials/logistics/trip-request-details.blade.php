<dl class="tich-kv-grid">
    <div><dt class="tich-kv-grid__label">Requester</dt><dd class="tich-kv-grid__value">{{ $trip->requester?->staff?->fullName() ?? $trip->requester?->name }}</dd></div>
    <div><dt class="tich-kv-grid__label">Department</dt><dd class="tich-kv-grid__value">{{ $trip->requestingDepartment?->dept_name ?? '—' }}</dd></div>
    <div><dt class="tich-kv-grid__label">From</dt><dd class="tich-kv-grid__value">{{ $trip->origin }}</dd></div>
    <div><dt class="tich-kv-grid__label">To</dt><dd class="tich-kv-grid__value">{{ $trip->destination }}</dd></div>
    <div><dt class="tich-kv-grid__label">Purpose</dt><dd class="tich-kv-grid__value">{{ $trip->purpose }}</dd></div>
    <div><dt class="tich-kv-grid__label">Estimated time</dt><dd class="tich-kv-grid__value">{{ $trip->estimated_minutes ? $trip->estimated_minutes.' minutes' : '—' }}</dd></div>
    <div><dt class="tich-kv-grid__label">Preferred departure</dt><dd class="tich-kv-grid__value">{{ optional($trip->preferred_departure_at)?->format('d M Y H:i') ?? '—' }}</dd></div>
    <div><dt class="tich-kv-grid__label">Vehicle</dt><dd class="tich-kv-grid__value">{{ $trip->vehicle?->displayLabel() ?? '—' }}</dd></div>
    <div><dt class="tich-kv-grid__label">Driver</dt><dd class="tich-kv-grid__value">{{ $trip->driver?->fullName() ?? '—' }}</dd></div>
    <div><dt class="tich-kv-grid__label">Status</dt><dd class="tich-kv-grid__value">{{ $trip->statusLabel() }}</dd></div>
</dl>