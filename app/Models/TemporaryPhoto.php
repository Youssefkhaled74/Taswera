<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * TemporaryPhoto Model
 * 
 * This model represents photos that are uploaded but not yet approved.
 * Photos stay in this table until they are approved and moved to the main photos table.
 */
class TemporaryPhoto extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'temporary_photos';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'barcode_prefix',
        'file_path',
        'original_filename',
        'uploaded_by',
        'branch_id',
        'is_edited',
        'thumbnail_path',
        'status',
        'sync_status',
        'metadata'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_edited' => 'boolean',
        'metadata' => 'array',
    ];

    /**
     * Get the user that will own the photo (nullable until assigned).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the staff member who uploaded the photo.
     */
    public function uploader()
    {
        return $this->belongsTo(Staff::class, 'uploaded_by');
    }

    /**
     * Alias for uploader (backward compatibility).
     */
    public function staff()
    {
        return $this->belongsTo(Staff::class, 'uploaded_by');
    }

    /**
     * Get the branch that the photo belongs to.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Move this temporary photo to the main photos table.
     * 
     * @return Photo The newly created photo in the main table
     */
    public function approve(): Photo
    {
        // Create the photo in the main photos table
        $photo = Photo::create([
            'user_id' => $this->user_id,
            'barcode_prefix' => $this->barcode_prefix,
            'file_path' => $this->file_path,
            'original_filename' => $this->original_filename,
            'uploaded_by' => $this->uploaded_by,
            'branch_id' => $this->branch_id,
            'is_edited' => $this->is_edited,
            'thumbnail_path' => $this->thumbnail_path,
            'status' => 'approved', // Mark as approved
            'sync_status' => $this->sync_status,
            'metadata' => $this->metadata,
        ]);

        // Map compressed temporary photo that was uploaded together with this temporary photo
        try {
            \App\Models\TemporaryPhotoCompressed::where('temporary_photo_id', $this->id)
                ->whereNull('photo_id')
                ->update(['photo_id' => $photo->id]);
        } catch (\Exception $e) {
            // Don't block approval on mapping errors; log if necessary
            // logger()->error('Failed to map compressed photos to approved photo', ['error' => $e->getMessage()]);
        }

        // Delete from temporary table
        // $this->delete();

        return $photo;
    }
}
