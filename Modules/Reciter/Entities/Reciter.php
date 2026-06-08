<?php

namespace Modules\Reciter\Entities;

use Modules\User\Entities\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class Reciter extends Model implements TranslatableContract
{
    use Translatable;

    public $translatedAttributes = ['title'];

    protected $guarded = [];
    protected $appends = ['is_following', 'no_of_following'];
    protected $fillable = [
        'image',
        'status',
        'is_favourite',
        'en_description',
        'ar_description',
        'fr_description',
        'ur_description',
        'hi_description',
        'id_description',
        'ms_description',
        'tr_description',
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'reciters.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->whereTranslationLike('title', '%' . $search . '%');
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function getIsFollowingAttribute()
    {
        if (array_key_exists('is_following', $this->attributes)) {
            return (int) $this->attributes['is_following'];
        }

        $userId = Auth::id();
        if (!$userId) {
            return 0; // Guest users cannot follow
        }

        return ReciterFollower::where('user_id', $userId)->where('reciter_id', $this->id)->count() ?? 0;
    }

    public function getNoOfFollowingAttribute()
    {
        if (array_key_exists('no_of_following', $this->attributes)) {
            return (int) $this->attributes['no_of_following'];
        }

        return ReciterFollower::where('reciter_id', $this->id)->count();
    }

    public function followers(): HasMany
    {
        return $this->hasMany(ReciterFollower::class, 'reciter_id');
    }
}
