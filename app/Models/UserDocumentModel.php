<?php

namespace App\Models;

use App\Services\UploadService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserDocumentModel extends Model
{
    use HasUuids;

    protected $table = 'user_documents';

    protected $fillable = [
        'user_id', 'school_id', 'uploaded_by', 'title',
        'file_name', 'file_path', 'file_ext', 'file_size',
    ];

    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        return UploadService::url($this->file_path);
    }
}
