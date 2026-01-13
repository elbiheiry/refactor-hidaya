<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\{Validator, Auth, App};
use Illuminate\Http\Request;
use App\Models\{Quiz, Question, QuizAnswer};
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class QuizController extends ApiController
{

    public function __construct()
    {
        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    /**
     * Get list of quizzes by type
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Quizzes fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Islamic Knowledge Quiz","duration":"30","type":"GENERAL","image":"quiz.png","question_count":20}],"total":10}}'])]
    #[QueryParameter(name: 'type', type: 'string', required: true, description: 'Quiz type: GENERAL, KIDS, etc.')]
    public function getQuiz(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'type' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $select_fields = "id," . $locale . "_title as title,duration,type,image";
                $quiz = Quiz::selectRaw($select_fields)->where(['status' => 1])->where('type', $request->type)->withCount('question')->orderBy('id', 'asc')->paginate(20);
                if (isset($quiz[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.success');
                    $this->data = $quiz;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
    /**
     * Get questions for a specific quiz
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Quiz questions fetched successfully.","data":[{"id":1,"question":"What is the first pillar of Islam?","type":"text","file":null,"option1":"Shahada","option2":"Salah","option3":"Zakat","option4":"Sawm","answer":"1","options":[{"key":1,"value":"Shahada"},{"key":2,"value":"Salah"},{"key":3,"value":"Zakat"},{"key":4,"value":"Sawm"}]}]}'])]
    #[QueryParameter(name: 'quiz_id', type: 'int', required: true)]
    public function getQuestion(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'quiz_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $select_fields = "id," . $locale . "_question as question,type,file," . $locale . "_option1 as option1," . $locale . "_option2 as option2," . $locale . "_option3 as option3," . $locale . "_option4 as option4,answer";
                $questions = Question::selectRaw($select_fields)->where(['status' => 1])->where('quiz_id', $request->quiz_id);

                $questions = $questions->orderBy('id', 'asc')->get();
                if (isset($questions[0])) {
                    foreach ($questions as $k => $v) {
                        $questions[$k]['options'] = [["key" => 1, "value" => $v->option1], ["key" => 2, "value" => $v->option2], ["key" => 3, "value" => $v->option3], ["key" => 4, "value" => $v->option4]];
                    }
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.question_success');
                    $this->data = $questions;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.question_not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Submit quiz answers and calculate score
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Quiz submitted successfully.","data":[]}'])]
    #[QueryParameter(name: 'quiz_id', type: 'int', required: true), QueryParameter(name: 'time_spent', type: 'string', required: true), QueryParameter(name: 'answers', type: 'string', required: true, description: 'JSON string of answers')]
    public function quizAnswer(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'quiz_id' => 'required',
            'time_spent' => 'required',
            'answers' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $qa = new QuizAnswer;
                $qa->quiz_id = $request->quiz_id;
                $qa->user_id = Auth::user()->id;
                $qa->time_spent = $request->time_spent;
                $qa->answers = $request->answers;
                $answers = json_decode($request->answers);
                $correct_count = 0;
                foreach ($answers as $answer) {
                    $que = Question::find($answer->question_id);
                    if ($que->answer == $answer->answer) {
                        $correct_count++;
                    }
                }
                $total_ques = Question::where('quiz_id', $request->quiz_id)->count();
                $score = ($correct_count / $total_ques) * 100;
                $qa->score = $score;
                $qa->correct_answers = $correct_count;
                $qa->save();
                $this->status = "true";
                $this->message = trans('api_common.quiz.submit_success');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get quiz leaderboard
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Leaderboard fetched successfully.","data":{"leaderboard":[{"user_id":1,"name":"User Name","score":100,"rank":1}]}}'])]
    #[QueryParameter(name: 'quiz_id', type: 'int', required: true)]
    public function getLeaderboard(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            // 'quiz_id' => 'required',
            // 'time_spent' => 'required',
            // 'answers' => 'required',
        ]);
        if ($this->validate($validator)) {
            //try {
            $scores = QuizAnswer::selectRaw('users.id,users.name,users.thumb_image,ROUND(AVG(score),1) as score')->leftJoin('users', 'quiz_answers.user_id', 'users.id')->groupBy('user_id')->orderBY('score', 'desc')->get();
            if (isset($scores[0])) {
                $my_score = new \stdClass();;
                foreach ($scores as $k => $score) {
                    if ($score->id == Auth::user()->id) {
                        $my_score = $score;
                        $my_score['rank'] = $k + 1;
                    }
                }
                $this->status = "true";
                $this->message = trans('api_common.quiz.leaderboard_success');
                $this->data['others_score'] = $scores;
                $this->data['my_score'] = $my_score;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.quiz.leaderboard_not_found');
                $this->data = [];
            }
            /*} catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }*/
        }
        $this->response();
    }
}
