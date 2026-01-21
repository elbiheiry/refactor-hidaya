<?php

namespace Modules\Quiz\Entities;

use Illuminate\Database\Eloquent\Model;
use Auth;

class QuizAnswer extends Model
{
    protected $guarded = [];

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

    public function question()
    {
        return $this->hasMany('Modules\Quiz\Entities\Question', 'quiz_id');
    }
    public function getThumbImageAttribute($value)
    {
        return file_checker($value, '');
    }
}
