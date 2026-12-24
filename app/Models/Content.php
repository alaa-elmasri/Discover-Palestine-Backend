<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Content extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'title_ar',
        'title_en',
        'slug',
        'city_id',
        'short_description',
        'description',
        'image',
        'extra_data',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'extra_data' => 'array',
        ];
    }

    /**
     * Content belongs to one city.
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * Content has many images.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ContentImage::class);
    }

    /**
     * Content has many comments.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Content has many ratings.
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * Content has many favorites.
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }
}
