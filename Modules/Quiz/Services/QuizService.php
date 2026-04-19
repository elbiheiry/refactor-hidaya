<?php

namespace Modules\Quiz\Services;

use Modules\Quiz\Interfaces\QuizInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class QuizService
{
    public function __construct(private QuizInterface $repository) {}

    // Quizzes
    public function getQuizzesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getQuizzesPaginated($limit, $start, $search, $column, $order);
    }

    public function findQuizById(int $id)
    {
        return $this->repository->findQuizById($id);
    }

    public function createQuiz(array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('quiz', $image);
        }
        $this->repository->createQuiz($data);
    }

    public function updateQuiz(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('quiz', $image);
        }
        $this->repository->updateQuiz($id, $data);
    }

    public function updateQuizStatus(int $id, int $status): void
    {
        $this->repository->updateQuizStatus($id, $status);
    }

    public function deleteQuiz(int $id): void
    {
        $this->repository->deleteQuiz($id);
    }

    // Questions
    public function getQuestionsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getQuestionsPaginated($limit, $start, $search, $column, $order);
    }

    public function findQuestionById(int $id)
    {
        return $this->repository->findQuestionById($id);
    }

    public function createQuestion(array $data): void
    {
        $this->repository->createQuestion($data);
    }

    public function updateQuestion(int $id, array $data): void
    {
        $this->repository->updateQuestion($id, $data);
    }

    public function updateQuestionStatus(int $id, int $status): void
    {
        $this->repository->updateQuestionStatus($id, $status);
    }

    public function deleteQuestion(int $id): void
    {
        $this->repository->deleteQuestion($id);
    }

    // API
    public function submitAnswer(int $quizId, int $questionId, int $answerId, int $userId): array
    {
        return $this->repository->submitAnswer($quizId, $questionId, $answerId, $userId);
    }

    public function getLeaderboard(int $quizId, int $userId)
    {
        return $this->repository->getLeaderboard($quizId, $userId);
    }
}
