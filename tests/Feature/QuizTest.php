<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class QuizTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get quizzes by type.
     */
    public function test_user_can_get_quizzes()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/get-quiz', [
            'type' => 'daily',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get quiz questions.
     */
    public function test_user_can_get_quiz_questions()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/get-question', [
            'quiz_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test submit quiz answers.
     */
    public function test_user_can_submit_quiz_answers()
    {
        $this->authenticateUser();

        $answers = [
            [
                'question_id' => 1,
                'answer_id' => 2,
            ],
            [
                'question_id' => 2,
                'answer_id' => 1,
            ],
        ];

        $response = $this->postJson('/api/quiz-answer', [
            'quiz_id' => 1,
            'answers' => json_encode($answers),
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'score',
                'total_questions',
            ],
        ]);
    }

    /**
     * Test get leaderboard.
     */
    public function test_user_can_get_quiz_leaderboard()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/get-leaderboard', [
            'quiz_type' => 'weekly',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get quiz requires type.
     */
    public function test_get_quiz_requires_type()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/get-quiz', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }

    /**
     * Test get questions requires quiz_id.
     */
    public function test_get_questions_requires_quiz_id()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/get-question', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }
}
