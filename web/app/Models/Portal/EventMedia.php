<?php

namespace App\Models\Portal;

use App\Models\Concerns\PrunesStoredFiles;
use App\Support\PublicAsset;
use Illuminate\Database\Eloquent\Model;

class EventMedia extends Model
{
    use PrunesStoredFiles;

    protected $table = 'media_attachments';

    public $timestamps = false;

    protected array $storedFiles = [
        'file_path' => 'public',
    ];

    protected $fillable = [
        'entity_type', 'entity_id', 'file_path', 'file_type', 'title', 'caption',
        'display_order', 'uploaded_by', 'uploaded_at', 'created_by',
    ];

    protected $casts = [
        'display_order' => 'integer',
        'uploaded_at' => 'datetime',
    ];

    public function url(): ?string
    {
        return PublicAsset::media($this->file_path);
    }
}
