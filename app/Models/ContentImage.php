<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentImage extends Model
{
    /**
     * اسم الجدول.
     */
    protected $table = 'content_images';

    /**
     * الجدول لا يحتوي على created_at و updated_at.
     */
    public $timestamps = false;

    /**
     * الحقول المسموح بإضافتها وتعديلها.
     */
    protected $fillable = [
        'content_id',
        'image_url',
        'alt_text',
        'sort_order',
    ];

    /**
     * أنواع البيانات.
     */
    protected function casts(): array
    {
        return [
            'content_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * الصورة تتبع محتوى واحدًا.
     */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}
