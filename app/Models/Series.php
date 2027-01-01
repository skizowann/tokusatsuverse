<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Series extends Model
{
    use HasFactory;

    protected $table = 'series';

    protected $fillable = [
        'title',
        'slug',
        'franchise_id',
        'poster',
        'release_year',
        'synopsis',
    ];

    /**
     * Resolve bundled demo posters from public/images and uploaded posters
     * from Laravel's public storage disk.
     */
    public function getPosterUrlAttribute(): string
    {
        if (! $this->poster) {
            return asset('images/poster-placeholder.png');
        }

        if (str_starts_with($this->poster, 'images/')) {
            return asset($this->poster);
        }

        return asset('storage/' . $this->poster);
    }

    public function franchise()
    {
        return $this->belongsTo(Franchise::class, 'franchise_id');
    }

    public function genres()
    {
        return $this->belongsToMany(Genre::class, 'genre_series', 'series_id', 'genre_id');
    }

    public function videos()
    {
        return $this->hasMany(Video::class, 'series_id');
    }
}
