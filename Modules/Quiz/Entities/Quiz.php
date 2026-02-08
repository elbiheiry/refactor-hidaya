<?php

namespace Modules\Quiz\Entities;

use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Auth;

class Quiz extends Model implements TranslatableContract
{
    use Translatable;

    public $translatedAttributes = ['title'];

    protected $guarded = [];
    protected $fillable = [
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
