<?php

namespace App\Services\Clustering;

use App\Models\Comment;
use App\Models\Theme;
use Illuminate\Support\Facades\DB;

class TfidfClusterer
{
    private const THRESHOLD = 0.06;

    /** @var list<string> */
    private const STOP_WORDS = [
        'a', 'about', 'after', 'again', 'all', 'an', 'and', 'are', 'as', 'at', 'be', 'been',
        'before', 'but', 'by', 'can', 'could', 'did', 'do', 'does', 'for', 'from', 'had',
        'has', 'have', 'he', 'her', 'here', 'how', 'i', 'if', 'in', 'is', 'it', 'its',
        'just', 'me', 'my', 'of', 'on', 'or', 'our', 'out', 'she', 'so', 'that', 'the',
        'their', 'them', 'there', 'they', 'this', 'to', 'too', 'up', 'us', 'was', 'we',
        'were', 'what', 'when', 'with', 'would', 'you', 'your',
    ];

    /** Rebuild themes using a deterministic, greedy TF-IDF cosine pass. */
    /** @return list<Theme> */
    public function cluster(): array
    {
        $comments = Comment::query()->orderBy('id')->get();
        $documents = $comments->map(fn (Comment $comment): array => $this->termFrequencies($comment->body))->all();
        $documentCount = count($documents);

        if ($documentCount === 0) {
            Theme::query()->delete();

            return [];
        }

        $documentFrequencies = [];
        foreach ($documents as $document) {
            foreach (array_keys($document) as $term) {
                $documentFrequencies[$term] = ($documentFrequencies[$term] ?? 0) + 1;
            }
        }

        $vectors = [];
        foreach ($documents as $document) {
            $vector = [];
            foreach ($document as $term => $frequency) {
                $inverseDocumentFrequency = log(($documentCount + 1) / (($documentFrequencies[$term] ?? 0) + 1)) + 1;
                $vector[$term] = $frequency * $inverseDocumentFrequency;
            }
            $vectors[] = $this->normalize($vector);
        }

        /** @var list<array{members: list<Comment>, vector: array<string, float>}> $clusters */
        $clusters = [];
        foreach ($comments as $index => $comment) {
            $bestCluster = null;
            $bestScore = 0.0;
            foreach ($clusters as $clusterIndex => $cluster) {
                $score = $this->cosine($vectors[$index], $cluster['vector']);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestCluster = $clusterIndex;
                }
            }

            if ($bestCluster !== null && $bestScore >= self::THRESHOLD) {
                $clusters[$bestCluster]['members'][] = $comment;
                $clusters[$bestCluster]['vector'] = $this->centroid($clusters[$bestCluster]['members'], $vectors, $comments);
            } else {
                $clusters[] = ['members' => [$comment], 'vector' => $vectors[$index]];
            }
        }

        return DB::transaction(function () use ($clusters): array {
            Comment::query()->update(['theme_id' => null]);
            Theme::query()->delete();

            $themes = [];
            foreach ($clusters as $cluster) {
                /** @var list<Comment> $members */
                $members = $cluster['members'];
                $theme = Theme::query()->create([
                    'label' => $this->defaultLabel($members),
                    'size' => count($members),
                    'example_ids' => array_map(fn (Comment $comment): int => $comment->id, array_slice($members, 0, 3)),
                ]);
                Comment::query()->whereKey(array_map(fn (Comment $comment): int => $comment->id, $members))
                    ->update(['theme_id' => $theme->id]);
                $themes[] = $theme->load('comments');
            }

            return $themes;
        });
    }

    /** @return array<string, int> */
    private function termFrequencies(string $text): array
    {
        preg_match_all('/[a-z]{2,}/', strtolower($text), $matches);
        $tokens = array_values(array_filter($matches[0], fn (string $token): bool => ! in_array($token, self::STOP_WORDS, true)));

        return array_count_values($tokens);
    }

    /** @param array<string, float|int> $vector
     * @return array<string, float>
     */
    private function normalize(array $vector): array
    {
        $length = sqrt(array_sum(array_map(fn (float|int $weight): float => $weight ** 2, $vector)));
        if ($length === 0.0) {
            return [];
        }

        return array_map(fn (float|int $weight): float => $weight / $length, $vector);
    }

    /** @param array<string, float> $left
     * @param  array<string, float>  $right
     */
    private function cosine(array $left, array $right): float
    {
        $score = 0.0;
        foreach ($left as $term => $weight) {
            $score += $weight * ($right[$term] ?? 0.0);
        }

        return $score;
    }

    /** @param list<Comment> $members
     * @param  list<array<string, float>>  $vectors
     * @param  iterable<Comment>  $comments
     * @return array<string, float>
     */
    private function centroid(array $members, array $vectors, iterable $comments): array
    {
        $ids = array_fill_keys(array_map(fn (Comment $comment): int => $comment->id, $members), true);
        $sum = [];
        foreach ($comments as $index => $comment) {
            if (! isset($ids[$comment->id])) {
                continue;
            }
            foreach ($vectors[$index] as $term => $weight) {
                $sum[$term] = ($sum[$term] ?? 0.0) + $weight;
            }
        }

        return $this->normalize($sum);
    }

    /** @param list<Comment> $members */
    private function defaultLabel(array $members): string
    {
        return 'Emerging theme '.(count($members) > 1 ? '· '.count($members).' comments' : '· needs a label');
    }
}
