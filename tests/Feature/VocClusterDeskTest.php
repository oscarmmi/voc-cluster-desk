<?php

use App\Models\Comment;
use App\Models\Theme;
use App\Services\Llm\FakeLlmClient;
use App\Services\Llm\LlmClient;
use Database\Seeders\DatabaseSeeder;

it('groups shipping-like comments into the same theme', function () {
    $comments = collect([
        'My package arrived late and the tracking never updated.',
        'The delivery was delayed and my parcel arrived after the estimate.',
        'I paid for express shipping but the package still arrived late.',
        'The invoice has an extra charge and I need a refund.',
    ])->map(fn (string $body): Comment => Comment::query()->create(['body' => $body]));

    $this->postJson('/cluster')->assertOk();

    expect($comments[0]->fresh()->theme_id)->toBe($comments[1]->fresh()->theme_id)
        ->and($comments[1]->fresh()->theme_id)->toBe($comments[2]->fresh()->theme_id)
        ->and($comments[3]->fresh()->theme_id)->not->toBe($comments[0]->fresh()->theme_id);
});

it('binds the fake labeler without an API key', function () {
    config(['services.gemini.api_key' => null]);

    expect(app(LlmClient::class))->toBeInstanceOf(FakeLlmClient::class);
});

it('allows a guest to run clustering successfully', function () {
    Comment::query()->create(['body' => 'My package arrived late after shipping delays.']);

    $this->postJson('/cluster')
        ->assertOk()
        ->assertJsonPath('clusteredCount', 1)
        ->assertJsonCount(1, 'themes');
});

it('labels themes through the fake client for guests', function () {
    $comment = Comment::query()->create(['body' => 'My package arrived late after shipping delays.']);
    $theme = Theme::query()->create(['label' => 'Emerging theme', 'size' => 1, 'example_ids' => [$comment->id]]);
    $comment->update(['theme_id' => $theme->id]);

    $this->postJson("/themes/{$theme->id}/label")
        ->assertOk()
        ->assertJsonPath('theme.label', 'Shipping');
});

it('seeds twelve fictional comments across the three demo topics', function () {
    app(DatabaseSeeder::class)->run();

    expect(Comment::query()->count())->toBe(12)
        ->and(Theme::query()->count())->toBe(3)
        ->and(Comment::query()->whereNull('theme_id')->count())->toBe(0);
});
