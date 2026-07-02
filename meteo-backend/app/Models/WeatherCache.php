<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeatherCache extends Model
{
    public $timestamps = false;

    protected $table = 'weather_cache';

    protected $fillable = ['location_id', 'type', 'data', 'cached_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'data'       => 'array',
            'cached_at'  => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return now()->greaterThan($this->expires_at);
    }
}
