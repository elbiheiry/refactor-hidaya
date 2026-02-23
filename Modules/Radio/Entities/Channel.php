<?php

namespace Modules\Radio\Entities;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class Channel extends Model implements TranslatableContract
{
    use HasFactory, Translatable, BelongsToTenant;

    public $translatedAttributes = ['name'];

    protected $fillable = [
        'tenant_id',
        'image',
        'stream_url',
        'playlist_id'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'channels.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->whereTranslationLike('name', '%' . $search . '%');
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, 'image');
    }

    public function playlists()
    {
        return $this->hasMany(Playlist::class, 'station_id');
    }
}
