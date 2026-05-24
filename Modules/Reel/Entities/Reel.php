<?php

namespace Modules\Reel\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\User\Entities\User;
use Illuminate\Support\Facades\Auth as FacadesAuth;

class Reel extends Model
{

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::select('reels.*', 'users.name')->where('reels.id', '>', 0)->leftJoin('users', 'users.id', '=', 'reels.user_id');

        $orderby = $orderby ? $orderby : 'created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('users.name', 'LIKE', '%' . $search . '%')
                    ->orWhere('reels.description', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function getVideoAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function user()
    {
        return $this->belongsTo(User::class)
            ->withoutGlobalScope('tenant')
            ->select('id', 'name', 'profile_picture');
    }

    public function likes()
    {
        return $this->hasMany(ReelLike::class)->where(['type' => 'LIKE']);
    }

    public function dislikes()
    {
        return $this->hasMany(ReelLike::class)->where(['type' => 'DISLIKE']);
    }

    public function views()
    {
        return $this->hasMany(ReelView::class);
    }

    public function comments()
    {
        return $this->hasMany(ReelComment::class);
    }

    public function reports()
    {
        return $this->hasMany(ReelReport::class);
    }

    public function isLike()
    {
        $user_id = FacadesAuth::user()->id;
        return $this->hasOne(ReelLike::class)->where(['user_id' => $user_id, 'type' => 'LIKE']);
    }

    public function isDislike()
    {
        $user_id = FacadesAuth::user()->id;
        return $this->hasOne(ReelLike::class)->where(['user_id' => $user_id, 'type' => 'DISLIKE']);
    }
}
