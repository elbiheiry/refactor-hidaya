<?php

namespace Modules\Quiz\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\{Validator, Auth, App};
use Illuminate\Http\Request;
use Modules\Quiz\Entities\{Quiz, Question, QuizAnswer};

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
     * @OA\Post(
     *     path="/api/get-quiz",
     *     tags={"Quiz"},
     *     summary="Get quizzes by type",
     *     description="Retrieve paginated list of quizzes filtered by type",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"type"},
     *             @OA\Property(property="type", type="string", example="islamic_history")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Quizzes retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getQuiz(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'type' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $quiz = Quiz::select('quizzes.id', 'quiz_translations.title', 'quizzes.duration', 'quizzes.type', 'quizzes.image')
                    ->join('quiz_translations', function ($j) use ($locale) {
                        $j->on('quiz_translations.quiz_id', '=', 'quizzes.id')
                            ->where('quiz_translations.locale', '=', $locale);
                    })
                    ->where('quizzes.status', 1)
                    ->where('quizzes.type', $request->type)
                    ->withCount('question')
                    ->orderBy('quizzes.id', 'asc')
                    ->paginate(20);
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
                $this->forceEmptyDataAsObject();
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
    /**
     * Get questions for a specific quiz
     *
     * @OA\Post(
     *     path="/api/get-question",
     *     tags={"Quiz"},
     *     summary="Get quiz questions",
     *     description="Retrieve all questions for a specific quiz with options",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"quiz_id"},
     *             @OA\Property(property="quiz_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Questions retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/quiz-answer",
     *     tags={"Quiz"},
     *     summary="Submit quiz answers",
     *     description="Submit answers for a quiz and receive score calculation",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"quiz_id","time_spent","answers"},
     *             @OA\Property(property="quiz_id", type="integer", example=1),
     *             @OA\Property(property="time_spent", type="integer", example=300, description="Time in seconds"),
     *             @OA\Property(property="answers", type="string", description="JSON array of answers")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Quiz submitted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Quiz submitted successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/get-leaderboard",
     *     tags={"Quiz"},
     *     summary="Get quiz leaderboard",
     *     description="Retrieve quiz leaderboard with user rankings and current user's rank",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Leaderboard retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="others_score", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="my_score", type="object")
     *             )
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
                $this->data = ['others_score' => [], 'my_score' => new \stdClass()];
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
