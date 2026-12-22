<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AssistantConversation;
use App\Models\Candidate;
use App\Models\ScreeningResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AssistantController extends Controller
{
    public function conversations(Request $request): JsonResponse
    {
        $items = AssistantConversation::with(['messages' => fn ($q) => $q->orderBy('created_at')])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(20)
            ->get();

        return response()->json(['data' => $items]);
    }

    public function ask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:1000'],
            'conversation_id' => ['nullable', 'integer', 'exists:assistant_conversations,id'],
            'job_id' => ['nullable', 'integer', 'exists:jobs,id'],
        ]);

        $user = $request->user();
        $conversation = ! empty($data['conversation_id'])
            ? AssistantConversation::where('id', $data['conversation_id'])->where('user_id', $user->id)->firstOrFail()
            : AssistantConversation::create([
                'user_id' => $user->id,
                'job_id' => $data['job_id'] ?? null,
                'title' => Str::limit($data['question'], 60),
            ]);

        $conversation->messages()->create([
            'sender' => 'user',
            'content' => $data['question'],
            'created_at' => now(),
        ]);

        [$answer, $citations] = $this->answerFromAuthorizedData($data['question'], $data['job_id'] ?? $conversation->job_id);

        $assistantMsg = $conversation->messages()->create([
            'sender' => 'assistant',
            'content' => $answer,
            'cited_records' => $citations,
            'query_metadata' => ['grounded' => true, 'advisory_only' => true],
            'created_at' => now(),
        ]);

        return response()->json([
            'conversation_id' => $conversation->id,
            'message' => $assistantMsg,
        ]);
    }

    /**
     * Grounded retrieval over authorized MySQL records. Never makes hiring decisions.
     *
     * @return array{0: string, 1: array<int, array<string, mixed>>}
     */
    private function answerFromAuthorizedData(string $question, ?int $jobId): array
    {
        $q = Str::lower($question);
        $appsQuery = Application::with(['candidate.skills', 'job:id,title', 'latestScreening']);
        if ($jobId) {
            $appsQuery->where('job_id', $jobId);
        }

        // 1. Missing skills frequency
        if (str_contains($q, 'missing') && str_contains($q, 'skill')) {
            $results = ScreeningResult::where('is_latest', true)
                ->when($jobId, fn ($qr) => $qr->where('job_id', $jobId))
                ->get(['missing_required_skills']);

            $counts = [];
            foreach ($results as $res) {
                foreach ($res->missing_required_skills ?? [] as $skill) {
                    $counts[$skill] = ($counts[$skill] ?? 0) + 1;
                }
            }
            arsort($counts);
            $top = array_slice($counts, 0, 5, true);

            if (empty($top)) {
                return ['No missing required skills are recorded yet for the screened applications.', []];
            }

            $lines = array_map(fn ($s, $c) => "• {$s} (missing in {$c} screening(s))", array_keys($top), array_values($top));
            return [
                "Most frequently missing required skills:\n".implode("\n", $lines)."\n\nNote: Use this insight to review job requirements or candidate pools with human judgment.",
                [],
            ];
        }

        // 2. Experience threshold query (e.g., "more than 3 years")
        if (preg_match('/(\d+(?:\.\d+)?)\s*\+?\s*years?/', $q, $m)) {
            $minYears = (float) $m[1];
            $matches = Candidate::where('total_experience_years', '>=', $minYears)
                ->orderByDesc('total_experience_years')
                ->limit(8)
                ->get(['id', 'full_name', 'total_experience_years', 'highest_education']);

            if ($matches->isEmpty()) {
                return ["No candidates in your authorized records currently list {$minYears}+ years of experience.", []];
            }

            $lines = $matches->map(fn ($c) => "• ".($c->full_name ?: "Candidate #{$c->id}")." — {$c->total_experience_years} yrs")->all();
            $citations = $matches->map(fn ($c) => ['type' => 'candidate', 'id' => $c->id, 'name' => $c->full_name])->all();

            return ["Candidates with {$minYears}+ years of experience:\n".implode("\n", $lines), $citations];
        }

        // 3. Top / highest / compare candidates
        if (str_contains($q, 'highest') || str_contains($q, 'top') || str_contains($q, 'compare')) {
            $topApps = (clone $appsQuery)
                ->whereNotNull('overall_score')
                ->orderByDesc('overall_score')
                ->limit(3)
                ->get();

            if ($topApps->isEmpty()) {
                return ['No screened applications with calculated scores exist yet. Run AI Screening first.', []];
            }

            $lines = $topApps->map(function ($app, $idx) {
                $name = $app->candidate?->full_name ?: "Candidate #{$app->candidate_id}";
                $jobTitle = $app->job?->title ?: "Job #{$app->job_id}";
                return ($idx + 1).". {$name} — {$app->overall_score}/100 ({$jobTitle}, Status: {$app->status})";
            })->all();
            $citations = $topApps->map(fn ($a) => ['type' => 'application', 'id' => $a->id, 'score' => $a->overall_score])->all();

            return [
                "Top ranked candidates by AI relevance score:\n".implode("\n", $lines)."\n\nScores are advisory and require human review before advancing or rejecting.",
                $citations,
            ];
        }

        // 4. Default pool summary
        $totalApps = (clone $appsQuery)->count();
        $screenedCount = (clone $appsQuery)->whereNotNull('overall_score')->count();
        $avgScore = round((float) ((clone $appsQuery)->whereNotNull('overall_score')->avg('overall_score') ?? 0), 1);
        $shortlistedCount = (clone $appsQuery)->where('is_shortlisted', true)->count();

        return [
            "Current authorized applicant pool summary:\n• Total applications: {$totalApps}\n• Screened: {$screenedCount}\n• Shortlisted: {$shortlistedCount}\n• Average match score: {$avgScore}/100\n\nTry asking about top candidates, missing required skills, or candidates with more than 3 years of experience.",
            [],
        ];
    }
}
