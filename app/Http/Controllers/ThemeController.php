<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Theme;
use App\Services\Clustering\TfidfClusterer;
use App\Services\Llm\FakeLlmClient;
use App\Services\Llm\LlmClient;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ThemeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Welcome', [
            'themes' => $this->themeData(),
            'commentCount' => Comment::query()->count(),
            'clusteredCount' => Comment::query()->whereNotNull('theme_id')->count(),
            'llmEnabled' => (bool) config('services.gemini.api_key'),
        ]);
    }

    public function cluster(TfidfClusterer $clusterer): JsonResponse
    {
        $clusterer->cluster();

        return response()->json([
            'themes' => $this->themeData(),
            'clusteredCount' => Comment::query()->whereNotNull('theme_id')->count(),
        ]);
    }

    public function label(Theme $theme, LlmClient $llm): JsonResponse
    {
        $examples = array_values(array_map('strval', $theme->comments()->orderBy('id')->pluck('body')->all()));

        try {
            $label = $llm->nameTheme($examples);
        } catch (Throwable) {
            $label = app(FakeLlmClient::class)->nameTheme($examples);
        }

        $theme->update(['label' => $label]);

        return response()->json(['theme' => $this->serializeTheme($theme->fresh('comments'))]);
    }

    /** @return list<array{id: int, label: string, size: int, examples: list<array{id: int, body: string}>}> */
    private function themeData(): array
    {
        $themes = Theme::query()->with(['comments' => fn ($query) => $query->orderBy('id')])
            ->orderByDesc('size')
            ->orderBy('id')
            ->get();

        return array_values($themes->map(fn (Theme $theme): array => $this->serializeTheme($theme))->all());
    }

    /** @return array{id: int, label: string, size: int, examples: list<array{id: int, body: string}>} */
    private function serializeTheme(Theme $theme): array
    {
        return [
            'id' => $theme->id,
            'label' => $theme->label,
            'size' => $theme->size,
            'examples' => array_values($theme->comments->take(3)->map(fn (Comment $comment): array => [
                'id' => $comment->id,
                'body' => $comment->body,
            ])->all()),
        ];
    }
}
