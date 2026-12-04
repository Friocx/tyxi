<?php

namespace Tests\Feature;

use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_and_generator_pages_load(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/generator')->assertStatus(200);
    }

    public function test_generate_and_record_answer_workflow(): void
    {
        $question = Question::create([
            'code' => 'NUM_001',
            'stem_hash' => hash('sha256', 'sampletestquestionstem'),
            'domain' => 'Numerical Reasoning',
            'subtopic' => 'Work Problems',
            'instruction' => 'Solve the math problem carefully and choose the correct answer.',
            'question' => 'Sample test question stem?',
            'image_url' => '/images/abstract/q01.png',
            'option_a' => '1 hour',
            'option_b' => '2 hours',
            'option_c' => '3 hours',
            'option_d' => '4 hours',
            'correct_answer' => 'B',
            'explanation' => 'Sample explanation.',
            'source_file' => 'sample.pdf',
        ]);

        $gen = $this->postJson('/api/questions/generate', [
            'mode' => 'drill',
            'domains' => ['Numerical Reasoning', 'Verbal Ability'],
            'subtopic' => 'Work Problems',
            'count' => 10,
        ]);

        $gen->assertStatus(200)
            ->assertJsonPath('returned', 1)
            ->assertJsonPath('questions.0.code', 'NUM_001')
            ->assertJsonPath('questions.0.image_url', '/images/abstract/q01.png');

        // Wrong answer flags the question for spaced repetition
        $this->postJson("/api/questions/{$question->id}/answer", ['selected' => 'A'])
            ->assertStatus(200)
            ->assertJsonPath('correct', false)
            ->assertJsonPath('flagged_as_error', true);

        // Two consecutive correct answers clear the error flag
        $this->postJson("/api/questions/{$question->id}/answer", ['selected' => 'B'])
            ->assertStatus(200)
            ->assertJsonPath('correct', true)
            ->assertJsonPath('flagged_as_error', true);

        $this->postJson("/api/questions/{$question->id}/answer", ['selected' => 'B'])
            ->assertStatus(200)
            ->assertJsonPath('correct', true)
            ->assertJsonPath('flagged_as_error', false);
    }
}
