<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiClientService
{
    private string $baseUrl;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.ai.url', env('AI_SERVICE_URL', 'http://ai-service:8001')), '/');
        $this->token = (string) config('services.ai.token', env('AI_SERVICE_TOKEN', ''));
    }

    private function client(int $timeout = 60): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->timeout($timeout)
            ->acceptJson()
            ->withHeaders([
                'X-AI-Service-Token' => $this->token,
            ]);
    }

    public function health(): array
    {
        $response = $this->client(5)->get('/health');
        return $this->decode($response, 'AI service health check failed.');
    }

    public function analyzeJobDescription(string $title, string $description): array
    {
        $response = $this->client(30)->post('/analyze-jd', [
            'title' => $title,
            'description' => $description,
        ]);

        return $this->decode($response, 'Job description analysis failed.');
    }

    public function parseResume(string $filePath, string $originalFilename): array
    {
        $stream = fopen($filePath, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Unable to read resume file for parsing.');
        }

        try {
            $response = $this->client(90)
                ->attach('file', $stream, $originalFilename)
                ->post('/parse-resume');
        } finally {
            fclose($stream);
        }

        return $this->decode($response, 'Resume parsing failed.');
    }

    public function matchCandidate(array $payload): array
    {
        $response = $this->client(60)->post('/match', $payload);
        return $this->decode($response, 'Semantic matching failed.');
    }

    public function generateSkillGraph(array $payload): array
    {
        $response = $this->client(60)->post('/skillgraph/generate', $payload);
        return $this->decode($response, 'SkillGraph generation failed.');
    }

    public function getCandidateSkillGraph(int $candidateId, string $view = 'complete'): array
    {
        $response = $this->client(30)->get("/skillgraph/candidates/{$candidateId}", [
            'view' => $view,
        ]);
        return $this->decode($response, 'Unable to fetch candidate SkillGraph.');
    }

    public function getCandidateSkillGaps(int $candidateId, array $payload): array
    {
        $response = $this->client(30)->post("/skillgraph/candidates/{$candidateId}/skill-gaps", $payload);
        return $this->decode($response, 'Skill gap analysis failed.');
    }

    public function verifySkillGraphEdge(array $payload): array
    {
        $response = $this->client(20)->post('/skillgraph/relationships/verify', $payload);
        return $this->decode($response, 'Relationship verification failed.');
    }

    private function decode(Response $response, string $fallbackError): array
    {
        if (! $response->successful()) {
            $detail = $response->json('detail') ?? $response->json('message') ?? $fallbackError;
            throw new RuntimeException((string) $detail);
        }

        return $response->json() ?? [];
    }
}
