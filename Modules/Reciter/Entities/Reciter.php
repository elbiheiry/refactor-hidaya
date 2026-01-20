<?php

namespace Modules\Reciter\Entities;

use Modules\User\Entities\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reciter extends Model
{
    protected $guarded = [];
    protected $appends = ['is_following', 'no_of_following'];
    protected $fillable = [
        'en_title',
        'ar_title',
        'hi_title',
        'ur_title',
        'ms_title',
        'id_title',
        'tr_title',
        'fr_title',
        'en_description',
        'ar_description',
        'hi_description',
        'ur_description',
        'ms_description',
        'id_description',
        'tr_description',
        'fr_description',
        'image',
        'status',
        'is_favourite'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'reciters.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('reciters.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('reciters.ar_title', 'LIKE', '%' . $search . '%');
            });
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
        return ReciterFollower::where('user_id', Auth::id())->where('reciter_id', $this->id)->count() ?? 0;
    }

    public function getNoOfFollowingAttribute()
    {
        return ReciterFollower::where('reciter_id', $this->id)->count();
    }
}
