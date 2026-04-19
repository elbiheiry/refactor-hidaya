<?php

namespace Modules\Quiz\Interfaces;

interface QuizInterface
{
    // Quizzes (Admin)
    public function getQuizzesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findQuizById(int $id);
    public function createQuiz(array $data): void;
    public function updateQuiz(int $id, array $data): void;
    public function updateQuizStatus(int $id, int $status): void;
    public function deleteQuiz(int $id): void;

    // Questions (Admin)
    public function getQuestionsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findQuestionById(int $id);
    public function createQuestion(array $data): void;
    public function updateQuestion(int $id, array $data): void;
    public function updateQuestionStatus(int $id, int $status): void;
    public function deleteQuestion(int $id): void;

    // API
    public function getApiQuizzes(array $filters);
    public function getApiQuestions(int $quizId);
    public function submitAnswer(int $questionId, int $userId, string $answer): array;
    public function getLeaderboard(int $userId);
}
