<?php

namespace Modules\Quiz\Entities;

use Illuminate\Database\Eloquent\Model;
use Auth;

class Question extends Model
{
    protected $guarded = [];
    //protected $appends = ['is_following','no_of_following'];
    protected $fillable = [
        'quiz_id',
        'en_question',
        'ar_question',
        'fr_question',
        'ur_question',
        'hi_question',
        'id_question',
        'ms_question',
        'tr_question',
        'en_answer',
        'ar_answer',
        'fr_answer',
        'ur_answer',
        'hi_answer',
        'id_answer',
        'ms_answer',
        'tr_answer',
        'file',
        'type',
        'en_option1',
        'en_option2',
        'en_option3',
        'en_option4',
        'ar_option1',
        'ar_option2',
        'ar_option3',
        'ar_option4',
        'fr_option1',
        'fr_option2',
        'fr_option3',
        'fr_option4',
        'ur_option1',
        'ur_option2',
        'ur_option3',
        'ur_option4',
        'hi_option1',
        'hi_option2',
        'hi_option3',
        'hi_option4',
        'id_option1',
        'id_option2',
        'id_option3',
        'id_option4',
        'ms_option1',
        'ms_option2',
        'ms_option3',
        'ms_option4',
        'tr_option1',
        'tr_option2',
        'tr_option3',
        'tr_option4',
        'answer',
        'status'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'questions.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('questions.en_question', 'LIKE', '%' . $search . '%')
                    ->orWhere('questions.ar_question', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->with('quiz')->orderBy($orderby, $order);
        return $response;
    }
    public function quiz()
    {
        return $this->belongsTo('Modules\Quiz\Entities\Quiz', 'quiz_id');
    }
    public function getFileAttribute($value)
    {
        return file_checker($value, 'audio');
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
