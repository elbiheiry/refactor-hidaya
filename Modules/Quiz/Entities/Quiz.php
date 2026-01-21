<?php

namespace Modules\Quiz\Entities;

use Illuminate\Database\Eloquent\Model;
use Auth;

class Quiz extends Model
{
    protected $guarded = [];
    protected $fillable = [
        'en_title',
        'ar_title',
        'fr_title',
        'ur_title',
        'hi_title',
        'id_title',
        'ms_title',
        'tr_title',
        'image',
        'status',
        'type',
        'duration'
    ];
    //protected $appends = ['is_following','no_of_following'];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'quizzes.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('quizzes.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('quizzes.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    public function getImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }
    public function question()
    {
        return $this->hasMany('Modules\Quiz\Entities\Question', 'quiz_id')->where('status', 1);
    }
    /*public function getIsFollowingAttribute()
    {
    	$user = Auth::user();
    	$count = ReciterFollower::where(['user_id'=>$user->id,'reciter_id'=>$this->id])->count() ?? 0;
        return $count;
    }
    public function getNoOfFollowingAttribute()
    {
    	$count = ReciterFollower::where(['reciter_id'=>$this->id])->count() ?? 0;
        return $count;
    }*/
}
