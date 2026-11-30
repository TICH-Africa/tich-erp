<?php

namespace App\Services;

use App\Models\Portal\Event;
use App\Models\Portal\EventMedia;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventMediaService
{
    private const MAX_MEDIA = 24;

    public function __construct(
        protected StoredFileService $files,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function validationRules(): array
    {
        return [
            'media_files' => ['nullable', 'array', 'max:12'],
            'media_files.*' => [
                'nullable',
                'file',
                'mimes:jpeg,jpg,png,gif,webp,mp4,mov,webm',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/quicktime,video/webm',
                'max:51200',
            ],
            'media_captions' => ['nullable', 'array', 'max:12'],
            'media_captions.*' => ['nullable', 'string', 'max:500'],
            'existing_media_ids' => ['nullable', 'array'],
            'existing_media_ids.*' => ['nullable', 'integer'],
            'existing_media_captions' => ['nullable', 'array'],
            'existing_media_captions.*' => ['nullable', 'string', 'max:500'],
            'remove_media_ids' => ['nullable', 'array'],
            'remove_media_ids.*' => ['nullable', 'integer'],
        ];
    }

    public function sync(Event $event, Request $request, ?int $staffId): void
    {
        $existingIds = $this->ids($request->input('existing_media_ids', []));
        $removeIds = $this->ids($request->input('remove_media_ids', []));
        $referencedIds = array_values(array_unique([...$existingIds, ...$removeIds]));
        $owned = $event->media()->whereIn('id', $referencedIds)->get()->keyBy('id');

        if ($owned->count() !== count($referencedIds)) {
            throw ValidationException::withMessages([
                'media_files' => 'One of the selected attachments does not belong to this event.',
            ]);
        }

        $files = array_filter(
            $request->file('media_files', []),
            fn ($file): bool => $file instanceof UploadedFile,
        );
        $remaining = $event->media()->whereNotIn('id', $removeIds)->count();

        if ($remaining + count($files) > self::MAX_MEDIA) {
            throw ValidationException::withMessages([
                'media_files' => 'An event can hold up to '.self::MAX_MEDIA.' photos and videos.',
            ]);
        }

        $captions = $request->input('existing_media_captions', []);
        $newCaptions = $request->input('media_captions', []);

        DB::transaction(function () use ($event, $existingIds, $removeIds, $owned, $captions, $files, $newCaptions, $staffId): void {
            $order = 0;

            foreach ($existingIds as $id) {
                if (in_array($id, $removeIds, true)) {
                    continue;
                }

                $media = $owned->get($id);

                if ($media) {
                    $media->update([
                        'caption' => $captions[$id] ?? null,
                        'display_order' => $order++,
                    ]);
                }
            }

            foreach ($removeIds as $id) {
                $owned->get($id)?->delete();
            }

            foreach ($files as $index => $file) {
                $path = $this->files->store($file, 'events/'.$event->id, 'public');

                EventMedia::query()->create([
                    'entity_type' => Event::MEDIA_ENTITY_TYPE,
                    'entity_id' => $event->id,
                    'file_path' => $path,
                    'file_type' => str_starts_with((string) $file->getMimeType(), 'video/') ? 'video' : 'image',
                    'caption' => $newCaptions[$index] ?? null,
                    'display_order' => $order++,
                    'uploaded_by' => $staffId,
                    'uploaded_at' => now(),
                    'created_by' => $staffId,
                ]);
            }
        });
    }

    /**
     * @return list<int>
     */
    private function ids(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $value),
            fn (int $id): bool => $id > 0,
        )));
    }
}
