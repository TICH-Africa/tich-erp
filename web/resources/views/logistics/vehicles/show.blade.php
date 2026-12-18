@extends('layouts.logistics')

@section('title', $vehicle->plate_number)

@section('logistics-content')
@php
    $files = app(\App\Services\StoredFileService::class);
@endphp
<x-page-toolbar :title="$vehicle->displayLabel()" meta="Fleet vehicle">
    <x-slot:actions>
        @can('logistics.manage')
            <a href="{{ route('logistics.vehicles.edit', $vehicle) }}" class="tich-btn tich-btn-secondary">Edit</a>
        @endcan
    </x-slot:actions>
</x-page-toolbar>

<article class="tich-card tich-mt-6">
    <dl class="tich-kv-grid">
        <div><dt class="tich-kv-grid__label">Plate</dt><dd class="tich-kv-grid__value">{{ $vehicle->plate_number }}</dd></div>
        <div><dt class="tich-kv-grid__label">Make / model</dt><dd class="tich-kv-grid__value">{{ $vehicle->make }} {{ $vehicle->model }}</dd></div>
        <div><dt class="tich-kv-grid__label">Colour</dt><dd class="tich-kv-grid__value">{{ $vehicle->color ?? '—' }}</dd></div>
        <div><dt class="tich-kv-grid__label">Year</dt><dd class="tich-kv-grid__value">{{ $vehicle->year_manufactured ?? '—' }}</dd></div>
        <div><dt class="tich-kv-grid__label">Driver</dt><dd class="tich-kv-grid__value">{{ $vehicle->assignedDriver?->fullName() ?? '—' }}</dd></div>
        <div><dt class="tich-kv-grid__label">Status</dt><dd class="tich-kv-grid__value">{{ ucfirst(str_replace('_', ' ', $vehicle->status)) }}</dd></div>
    </dl>
    @if ($vehicle->notes)
        <p class="tich-text tich-mt-4">{{ $vehicle->notes }}</p>
    @endif
</article>

@if ($vehicle->attachments->isNotEmpty())
    <article class="tich-card tich-mt-6">
        <h2 class="tich-h3">Attachments</h2>
        <ul class="tich-mt-4">
            @foreach ($vehicle->attachments as $attachment)
                <li class="tich-mb-2">
                    <a href="{{ $files->url($attachment->file_path) }}" class="tich-link" target="_blank" rel="noopener">
                        {{ $attachment->label ?? ucfirst($attachment->attachment_type) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </article>
@endif
@endsection