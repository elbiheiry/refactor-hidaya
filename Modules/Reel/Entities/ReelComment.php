<?php

namespace Modules\Reel\Entities;

use Auth;
use Illuminate\Database\Eloquent\Model;
use Modules\User\Entities\User;

class ReelComment extends Model
{

    public function user()
    {
        return $this->belongsTo(User::class)->select('id', 'name', 'profile_picture');
    }
    public static function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $input = [])
    {
        $q = self::select('reel_comments.*', 'users.name')->where('reel_id', $input['reel_id'])->leftJoin('users', 'users.id', '=', 'reel_comments.user_id');

        $orderby = $orderby ? $orderby : 'created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('users.name', 'LIKE', '%' . $search . '%')
                    ->orWhere('reel_comments.comment', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
}
