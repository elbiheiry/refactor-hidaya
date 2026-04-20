<?php

namespace Modules\Quiz\Repositories;

use Modules\Quiz\Entities\{Quiz, Question, QuizAnswer};
use Modules\Quiz\Interfaces\QuizInterface;

class QuizRepository implements QuizInterface
{
    public function getQuizzesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Quiz())->getModel($limit, $start, $search, $column, $order);
    }

    public function findQuizById(int $id)
    {
        return Quiz::findOrFail($id);
    }

    public function createQuiz(array $data): void
    {
        Quiz::create($data);
    }

    public function updateQuiz(int $id, array $data): void
    {
        Quiz::findOrFail($id)->update($data);
    }

    public function updateQuizStatus(int $id, int $status): void
    {
        $quiz = Quiz::findOrFail($id);
        $quiz->status = $status;
        $quiz->save();
    }

    public function deleteQuiz(int $id): void
    {
        Quiz::findOrFail($id)->delete();
    }

    public function getQuestionsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Question())->getModel($limit, $start, $search, $column, $order);
    }

    public function findQuestionById(int $id)
    {
        return Question::findOrFail($id);
    }

    public function createQuestion(array $data): void
    {
        Question::create($data);
    }

    public function updateQuestion(int $id, array $data): void
    {
        Question::findOrFail($id)->update($data);
    }

    public function deleteQuestion(int $id): void
    {
        Question::findOrFail($id)->delete();
    }

    public function updateQuestionStatus(int $id, int $status): void
    {
        $question = Question::findOrFail($id);
        $question->status = $status;
        $question->save();
    }

    public function getApiQuizzes(array $filters)
    {
        $query = Quiz::where('status', 1);
        if (!empty($filters['search'])) {
            $query->whereHas('translations', fn($t) => $t->where('title', 'like', '%' . $filters['search'] . '%'));
        }
        return $query->orderBy('id', 'desc')->paginate(10);
    }

    public function getApiQuestions(int $quizId)
    {
        return Question::where('quiz_id', $quizId)->where('status', 1)->orderBy('sort', 'asc')->get();
    }

    public function submitAnswer(int $questionId, int $userId, string $answer): array
    {
        $question = Question::find($questionId);
        if (!$question) {
            return ['is_correct' => false, 'correct_answer' => null];
        }
        $isCorrect = $question->answer === $answer;
        $quizAnswer = new QuizAnswer();
        $quizAnswer->user_id = $userId;
        $quizAnswer->question_id = $questionId;
        $quizAnswer->answer = $answer;
        $quizAnswer->score = $isCorrect ? $question->score ?? 1 : 0;
        $quizAnswer->save();
        return ['is_correct' => $isCorrect, 'correct_answer' => $question->answer];
    }

    public function getLeaderboard(int $userId)
    {
        return QuizAnswer::selectRaw('users.id, users.name, users.thumb_image, ROUND(AVG(score),1) as score')
            ->leftJoin('users', 'quiz_answers.user_id', 'users.id')
            ->groupBy('user_id')
            ->orderBy('score', 'desc')
            ->get();
    }
}
