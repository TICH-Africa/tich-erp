@props([
    'event' => null,
    'eventTypes' => [],
    'fieldIdPrefix' => '',
])

@php
    $eventMedia = $event?->media ?? collect();
    $newMediaCaptions = old('media_captions', []);
    $newMediaRows = max(1, is_array($newMediaCaptions) ? count($newMediaCaptions) : 1);
    $removedMediaIds = array_map('intval', old('remove_media_ids', []));
@endphp

<div class="tich-form-group">
    <label class="tich-label" @if ($fieldIdPrefix) for="{{ $fieldIdPrefix }}cover_image" @endif>Cover image</label>
    @if ($event?->coverImageUrl())
        <img
            src="{{ $event->coverImageUrl() }}"
            alt="{{ $event->title }}"
            id="{{ $fieldIdPrefix }}cover_preview"
            style="display:block;width:100%;max-width:16rem;height:8rem;object-fit:cover;border-radius:var(--radius-md,0.5rem);margin-bottom:0.75rem;"
        >
    @else
        <img
            src=""
            alt=""
            id="{{ $fieldIdPrefix }}cover_preview"
            hidden
            style="width:100%;max-width:16rem;height:8rem;object-fit:cover;border-radius:var(--radius-md,0.5rem);margin-bottom:0.75rem;"
        >
    @endif
    <input
        type="file"
        name="cover_image"
        @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}cover_image" @endif
        class="tich-input"
        accept="image/jpeg,image/png,image/webp,image/gif"
    >
    <p class="tich-caption tich-mt-2">Upload a file only (JPG, PNG, GIF, or WebP) - not a link. Compressed and saved as WebP. Used on the events feed and featured hero slide.</p>
</div>

<div class="tich-form-group">
    <label class="tich-label" @if ($fieldIdPrefix) for="{{ $fieldIdPrefix }}title" @endif>Title</label>
    <input type="text" name="title" @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}title" @endif class="tich-input" value="{{ old('title', $event->title ?? '') }}" required>
</div>

<div class="tich-form-group">
    <label class="tich-label" @if ($fieldIdPrefix) for="{{ $fieldIdPrefix }}subtitle" @endif>Subtitle</label>
    <input type="text" name="subtitle" @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}subtitle" @endif class="tich-input" value="{{ old('subtitle', $event->subtitle ?? '') }}">
</div>

<div class="tich-form-group">
    <label class="tich-label" @if ($fieldIdPrefix) for="{{ $fieldIdPrefix }}event_type" @endif>Type</label>
    <select name="event_type" @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}event_type" @endif class="tich-input" required>
        @foreach ($eventTypes as $type)
            <option value="{{ $type }}" @selected(old('event_type', $event->event_type ?? 'conference') === $type)>
                {{ ucfirst(str_replace('_', ' ', $type)) }}
            </option>
        @endforeach
    </select>
</div>

<div class="tich-form-group">
    <x-cms-basic-editor
        name="description"
        :id="($fieldIdPrefix ?? '').'description'"
        label="Description"
        :value="old('description', $event->description ?? '')"
        min-height="7rem"
    />
</div>

<div class="tich-form-group" data-event-media-manager>
    <label class="tich-label">Event photos and videos</label>
    <p class="tich-caption tich-mt-2">Add photos or short videos from the event, whether it is upcoming or already past. Visitors see them on the event page with their captions.</p>

    <div data-existing-event-media class="tich-event-media-editor-list">
        @foreach ($eventMedia as $media)
            <div class="tich-event-media-editor" data-existing-event-media-item>
                <input type="hidden" name="existing_media_ids[]" value="{{ $media->id }}">
                <div class="tich-event-media-editor__preview">
                    @if ($media->file_type === 'video')
                        <video src="{{ $media->url() }}" controls preload="metadata" playsinline></video>
                    @else
                        <img src="{{ $media->url() }}" alt="{{ $media->caption ?: $event->title }}" loading="lazy">
                    @endif
                </div>
                <div class="tich-event-media-editor__fields">
                    <label class="tich-label" for="{{ $fieldIdPrefix }}media_caption_{{ $media->id }}">Caption</label>
                    <input
                        type="text"
                        id="{{ $fieldIdPrefix }}media_caption_{{ $media->id }}"
                        name="existing_media_captions[{{ $media->id }}]"
                        class="tich-input"
                        maxlength="500"
                        value="{{ old("existing_media_captions.$media->id", $media->caption) }}"
                    >
                    <label class="tich-event-media-editor__remove">
                        <input type="checkbox" name="remove_media_ids[]" value="{{ $media->id }}" @checked(in_array($media->id, $removedMediaIds, true))>
                        Remove this attachment
                    </label>
                </div>
            </div>
        @endforeach
    </div>

    <template data-existing-event-media-template>
        <div class="tich-event-media-editor" data-existing-event-media-item>
            <input type="hidden" name="existing_media_ids[]" value="" data-existing-media-id>
            <div class="tich-event-media-editor__preview" data-existing-media-preview></div>
            <div class="tich-event-media-editor__fields">
                <label class="tich-label">Caption</label>
                <input type="text" name="existing_media_captions[]" class="tich-input" maxlength="500" data-existing-media-caption>
                <label class="tich-event-media-editor__remove">
                    <input type="checkbox" name="remove_media_ids[]" value="" data-remove-existing-media>
                    Remove this attachment
                </label>
            </div>
        </div>
    </template>

    <div data-event-media-rows class="tich-event-media-editor-list">
        @for ($mediaRow = 0; $mediaRow < $newMediaRows; $mediaRow++)
            <div class="tich-event-media-editor" data-event-media-row>
                <div class="tich-event-media-editor__fields">
                    <label class="tich-label" for="{{ $fieldIdPrefix }}media_file_{{ $mediaRow }}">Photo or video</label>
                    <input
                        type="file"
                        id="{{ $fieldIdPrefix }}media_file_{{ $mediaRow }}"
                        name="media_files[]"
                        class="tich-input"
                        accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/quicktime,video/webm"
                    >
                    <label class="tich-label" for="{{ $fieldIdPrefix }}media_new_caption_{{ $mediaRow }}">Caption</label>
                    <input
                        type="text"
                        id="{{ $fieldIdPrefix }}media_new_caption_{{ $mediaRow }}"
                        name="media_captions[]"
                        class="tich-input"
                        maxlength="500"
                        value="{{ old("media_captions.$mediaRow") }}"
                        placeholder="What is happening in this photo or video?"
                    >
                    <button type="button" class="tich-btn tich-btn-secondary" data-remove-event-media-row>Remove row</button>
                </div>
            </div>
        @endfor
    </div>
    <button type="button" class="tich-btn tich-btn-secondary tich-mt-3" data-add-event-media-row>Add another photo or video</button>
    <p class="tich-caption tich-mt-2">JPG, PNG, GIF, WebP, MP4, MOV, or WebM. Each file can be up to 50 MB; an event can hold up to 24 attachments.</p>
</div>

<div class="tich-form-group">
    <label class="tich-label" @if ($fieldIdPrefix) for="{{ $fieldIdPrefix }}start_datetime" @endif>Starts</label>
    <input
        type="datetime-local"
        name="start_datetime"
        @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}start_datetime" @endif
        class="tich-input"
        value="{{ old('start_datetime', isset($event) && $event->start_datetime ? $event->start_datetime->format('Y-m-d\\TH:i') : '') }}"
    >
    <p class="tich-caption tich-mt-2">Optional. Leave the start and end blank when the date is not set.</p>
</div>

<div class="tich-form-group">
    <label class="tich-label" @if ($fieldIdPrefix) for="{{ $fieldIdPrefix }}end_datetime" @endif>Ends</label>
    <input
        type="datetime-local"
        name="end_datetime"
        @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}end_datetime" @endif
        class="tich-input"
        value="{{ old('end_datetime', isset($event) && $event->end_datetime ? $event->end_datetime->format('Y-m-d\\TH:i') : '') }}"
    >
</div>

<div class="tich-form-group">
    <label class="tich-label" @if ($fieldIdPrefix) for="{{ $fieldIdPrefix }}venue" @endif>Venue</label>
    <input type="text" name="venue" @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}venue" @endif class="tich-input" value="{{ old('venue', $event->venue ?? '') }}">
</div>

<div class="tich-form-group">
    <label class="tich-label" @if ($fieldIdPrefix) for="{{ $fieldIdPrefix }}registration_url_or_form" @endif>Registration URL</label>
    <input type="text" name="registration_url_or_form" @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}registration_url_or_form" @endif class="tich-input" value="{{ old('registration_url_or_form', $event->registration_url_or_form ?? '') }}" placeholder="/events or https://…">
</div>

<label style="display:flex;gap:0.5rem;align-items:center;margin-bottom:0.75rem;">
    <input type="checkbox" name="is_public" value="1" @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}is_public" @endif @checked(old('is_public', $event->is_public ?? true))>
    <span class="tich-text">Public (show on website)</span>
</label>

<label style="display:flex;gap:0.5rem;align-items:center;">
    <input type="checkbox" name="is_featured" value="1" @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}is_featured" @endif @checked(old('is_featured', $event->is_featured ?? false))>
    <span class="tich-text">Featured on homepage hero</span>
</label>
<p class="tich-caption tich-mt-2">Featured public events appear as slides in the homepage hero carousel.</p>

<label style="display:flex;gap:0.5rem;align-items:center;margin-top:0.75rem;">
    <input type="checkbox" name="is_important" value="1" @if ($fieldIdPrefix) id="{{ $fieldIdPrefix }}is_important" @endif @checked(old('is_important', $event->is_important ?? false))>
    <span class="tich-text">Important event</span>
</label>
@php
    // Only one event may hold the countdown at a time, so the form names the current holder.
    $countdownHolder = \App\Models\Portal\Event::countdownHolder($event->id ?? null);
@endphp
<p class="tich-caption tich-mt-2">
    One event at a time shows a live countdown to its start date (Nairobi time) in the Events banner and on the homepage, and it goes away on its own once that day begins.
    @if ($countdownHolder)
        It is currently on "{{ $countdownHolder->title }}" ({{ $countdownHolder->start_datetime->format('M j, Y, g:i A') }}) - untick Important there first, or wait for that day to pass.
    @endif
</p>
