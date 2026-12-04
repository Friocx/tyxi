<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuestionGeneratorController extends Controller
{
    public function index(): View
    {
        $totalQuestions = Question::count();
        $flaggedCount = Question::where('flagged_as_error', true)->count();

        $domainCounts = Question::select('domain', DB::raw('count(*) as total'))
            ->groupBy('domain')
            ->pluck('total', 'domain');

        $sourceFiles = Question::select('source_file', DB::raw('count(*) as total'))
            ->groupBy('source_file')
            ->orderByDesc('total')
            ->get();

        $domains = [
            [
                'number' => '01',
                'domain' => 'Numerical Reasoning',
                'title' => 'Numerical Reasoning',
                'description' => 'Number series, basic arithmetic, percentages, and word problems.',
                'count' => (int) ($domainCounts['Numerical Reasoning'] ?? 0),
            ],
            [
                'number' => '02',
                'domain' => 'Verbal Ability',
                'title' => 'Verbal Ability',
                'description' => 'English & Filipino grammar, vocabulary, paragraph org, and reading.',
                'count' => (int) ($domainCounts['Verbal Ability'] ?? 0),
            ],
            [
                'number' => '03',
                'domain' => 'Analytical/Clerical',
                'title' => 'Analytical / Clerical',
                'description' => 'Word analogies, logical reasoning, syllogisms, and filing rules.',
                'count' => (int) ($domainCounts['Analytical/Clerical'] ?? 0),
            ],
            [
                'number' => '04',
                'domain' => 'General Information',
                'title' => 'General Information',
                'description' => '1987 Constitution, R.A. 6713, environment, and disaster prep.',
                'count' => (int) ($domainCounts['General Information'] ?? 0),
            ],
        ];

        return view('generator', [
            'totalQuestions' => $totalQuestions,
            'flaggedCount' => $flaggedCount,
            'domains' => $domains,
            'sourceFiles' => $sourceFiles,
        ]);
    }

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => ['nullable', 'string'],
            'subtopic' => ['nullable', 'string'],
            'source_file' => ['nullable', 'string'],
            'mode' => ['nullable', 'in:drill,mock_pro,mock_subpro,error_log'],
            'count' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $mode = $validated['mode'] ?? 'drill';
        $count = match ($mode) {
            'mock_pro' => 170,
            'mock_subpro' => 165,
            default => (int) ($validated['count'] ?? 10),
        };

        $query = Question::query();

        if ($mode === 'error_log') {
            $query->where('flagged_as_error', true);
        }

        if (!empty($validated['domain']) && $validated['domain'] !== 'all') {
            $query->where('domain', $validated['domain']);
        }

        if (!empty($validated['subtopic']) && $validated['subtopic'] !== 'all') {
            $query->where('subtopic', $validated['subtopic']);
        }

        if (!empty($validated['source_file']) && $validated['source_file'] !== 'all') {
            $query->where('source_file', $validated['source_file']);
        }

        $questions = $query->inRandomOrder()->limit($count)->get([
            'id',
            'code',
            'domain',
            'subtopic',
            'question',
            'option_a',
            'option_b',
            'option_c',
            'option_d',
            'option_e',
            'correct_answer',
            'explanation',
            'source_file',
            'attempts',
            'correct_count',
            'flagged_as_error',
        ]);

        return response()->json([
            'mode' => $mode,
            'requested' => $count,
            'returned' => $questions->count(),
            'questions' => $questions,
        ]);
    }

    public function recordAnswer(Request $request, Question $question): JsonResponse
    {
        $validated = $request->validate([
            'selected' => ['required', 'in:A,B,C,D,E'],
        ]);

        $isCorrect = $validated['selected'] === $question->correct_answer;

        $question->attempts += 1;
        $question->last_reviewed = now();

        if ($isCorrect) {
            $question->correct_count += 1;
            if ($question->flagged_as_error && $question->correct_count >= 2) {
                $question->flagged_as_error = false;
            }
        } else {
            $question->flagged_as_error = true;
        }

        $question->save();

        return response()->json([
            'correct' => $isCorrect,
            'correct_answer' => $question->correct_answer,
            'explanation' => $question->explanation,
            'flagged_as_error' => $question->flagged_as_error,
            'attempts' => $question->attempts,
            'correct_count' => $question->correct_count,
        ]);
    }
}
