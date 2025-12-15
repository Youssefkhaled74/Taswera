<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * TemporaryPhotoCompressed Model
 *
 * Represents compressed versions of temporary photos.
 */
class TemporaryPhotoCompressed extends Model
{
    use HasFactory;

    protected $table = 'temporary_photos_compressed';

    protected $fillable = [
        'user_id',
        'barcode_prefix',
        'file_path',
        'original_filename',
        'photo_id',
        'temporary_photo_id',
        'uploaded_by',
        'branch_id',
        'is_edited',
        'thumbnail_path',
        'status',
        'sync_status',
        'metadata',
    ];

    protected $casts = [
        'is_edited' => 'boolean',
        'metadata' => 'array',
    ];

    public function uploader()
    {
        return $this->belongsTo(Staff::class, 'uploaded_by');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function photo()
    {
        return $this->belongsTo(Photo::class, 'photo_id');
    }

    public function temporaryPhoto()
    {
        return $this->belongsTo(TemporaryPhoto::class, 'temporary_photo_id');
    }
}
