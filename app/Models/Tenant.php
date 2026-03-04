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
        'short_code',
        'url',
        'logo',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the tenant by URL
     */
    public static function getByUrl($url)
    {
        return static::where('url', $url)->first();
    }

    /**
     * Get the tenant by short code
     */
    public static function getByShortCode($shortCode)
    {
        return static::where('short_code', $shortCode)->first();
    }
}
