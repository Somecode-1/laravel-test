<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'yandex_url',
        'yandex_org_id',
        'name',
        'address',
        'category',
        'phone',
        'working_hours',
        'rating',
        'reviews_count',
        'ratings_count',
        'last_parsed_at',
        'parse_status',
        'parse_error',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:2',
            'last_parsed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
