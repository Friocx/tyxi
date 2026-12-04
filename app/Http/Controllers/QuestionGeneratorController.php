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
                'description' => 'Abstract reasoning figures, word analogies, logic, and filing rules.',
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
            'domains' => ['nullable', 'array'],
            'domains.*' => ['string'],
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

        $selectedDomains = collect($validated['domains'] ?? [])
            ->filter(fn ($d) => $d !== '' && $d !== 'all')
            ->values()
            ->all();

        if (empty($selectedDomains) && !empty($validated['domain']) && $validated['domain'] !== 'all') {
            $selectedDomains = [$validated['domain']];
        }

        $columns = [
            'id',
            'code',
            'domain',
            'subtopic',
            'instruction',
            'question',
            'image_url',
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
        ];

        $applyCommonFilters = function ($q) use ($mode, $validated) {
            if ($mode === 'error_log') {
                $q->where('flagged_as_error', true);
            }
            if (!empty($validated['subtopic']) && $validated['subtopic'] !== 'all') {
                $q->where('subtopic', $validated['subtopic']);
            }
            if (!empty($validated['source_file']) && $validated['source_file'] !== 'all') {
                $q->where('source_file', $validated['source_file']);
            }
        };

        if ($mode === 'drill') {
            $domainsToFetch = !empty($selectedDomains)
                ? $selectedDomains
                : ['Numerical Reasoning', 'Verbal Ability', 'Analytical/Clerical', 'General Information'];

            $questions = collect();
            foreach ($domainsToFetch as $dom) {
                $q = Question::query()->where('domain', $dom);
                $applyCommonFilters($q);
                $questions = $questions->concat(
                    $q->inRandomOrder()->limit($count)->get($columns)
                );
            }
        } else {
            $q = Question::query();
            $applyCommonFilters($q);
            if (!empty($selectedDomains)) {
                $q->whereIn('domain', $selectedDomains);
            }
            $questions = $q->inRandomOrder()->limit($count)->get($columns);
        }

        return response()->json([
            'mode' => $mode,
            'requested' => $count,
            'returned' => $questions->count(),
            'questions' => $questions->values(),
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
