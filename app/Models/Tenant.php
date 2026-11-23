<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use HasFactory;

    protected $table = 'tenants';

    protected $fillable = [
        'name',
        'country',
        'phone_code',
        'short_code',
        'url',
        'logo',
        'flag',
        'free_trial',
        'redirection',
        'status',
        'channel_id_flag',
        'type_flag',
        'default_language',
    ];

    protected $casts = [
        'free_trial' => 'boolean',
        'channel_id_flag' => 'boolean',
        'type_flag' => 'boolean',
        'status' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the tenant by URL
     */
    public static function getByUrl($url)
    {
        return static::where('url', $url)->where('status', 1)->first();
    }

    /**
     * Get the tenant by short code
     */
    public static function getByShortCode($shortCode)
    {
        return static::where('short_code', $shortCode)->where('status', 1)->first();
    }

    public function getFlagUrlAttribute(): ?string
    {
        $flag = trim((string) ($this->flag ?? ''));
        if ($flag === '') {
            return null;
        }

        if (str_starts_with($flag, 'http://') || str_starts_with($flag, 'https://')) {
            return $flag;
        }

        return asset('img/' . ltrim($flag, '/'));
    }
}
