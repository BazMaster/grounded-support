<?php

declare(strict_types=1);

namespace App\Knowledge;

use App\Ai\Embedder;
use App\Models\Passage;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds passages by words (PostgreSQL full-text search), by meaning (pgvector), or both.
 */
final readonly class PassageSearch
{
    /** Each search gives this many candidates to the hybrid ranking. */
    private const int CANDIDATES = 20;

    /** From the original paper on Reciprocal Rank Fusion (Cormack et al., 2009). */
    private const int RRF_K = 60;

    public function __construct(private Embedder $embedder) {}

    /** @return list<SearchHit> best first */
    public function search(string $question, SearchMode $mode, int $limit, Corpus $corpus = Corpus::Clean): array
    {
        $hits = match ($mode) {
            SearchMode::Keyword => $this->byKeywords($question, $corpus),
            SearchMode::Vector => $this->byMeaning($question, $corpus),
            SearchMode::Hybrid => $this->fuse($this->byKeywords($question, $corpus), $this->byMeaning($question, $corpus)),
        };

        return array_slice($hits, 0, $limit);
    }

    /** @return list<SearchHit> */
    private function byKeywords(string $question, Corpus $corpus): array
    {
        // plainto_tsquery joins words with AND. A question rarely has all its words in one passage, so use OR.
        $query = "replace(plainto_tsquery('english', ?)::text, '&', '|')::tsquery";

        $passages = $this->passages($corpus)
            ->select('passages.*')
            ->selectRaw("ts_rank_cd(search, {$query}) AS score", [$question])
            ->whereRaw("search @@ {$query}", [$question])
            ->orderByDesc('score')
            ->orderBy('key')
            ->limit(self::CANDIDATES)
            ->get();

        return array_values($passages->map(
            fn (Passage $passage): SearchHit => new SearchHit($passage, (float) $passage->getAttribute('score')),
        )->all());
    }

    /** @return list<SearchHit> */
    private function byMeaning(string $question, Corpus $corpus): array
    {
        $vector = $this->embedder->embedQuestion($question);

        $passages = $this->passages($corpus)
            ->select('passages.*')
            ->selectVectorDistance('embedding', $vector, as: 'distance')
            ->orderByVectorDistance('embedding', $vector)
            ->orderBy('key')
            ->limit(self::CANDIDATES)
            ->get();

        return array_values($passages->map(function (Passage $passage): SearchHit {
            $similarity = 1 - (float) $passage->getAttribute('distance');

            return new SearchHit($passage, $similarity, $similarity);
        })->all());
    }

    /**
     * Reciprocal Rank Fusion: a passage gets 1 / (60 + rank) from each list it is in.
     * Only ranks are used, because the scores of the two searches cannot be compared.
     *
     * @param  list<SearchHit>  $keyword
     * @param  list<SearchHit>  $vector
     * @return list<SearchHit>
     */
    private function fuse(array $keyword, array $vector): array
    {
        $fused = [];

        foreach ([$keyword, $vector] as $hits) {
            foreach ($hits as $index => $hit) {
                $key = $hit->passage->key;
                $known = $fused[$key] ?? null;
                $score = ($known->score ?? 0.0) + 1 / (self::RRF_K + $index + 1);
                $fused[$key] = new SearchHit($hit->passage, $score, $hit->similarity ?? $known?->similarity);
            }
        }

        uasort($fused, fn (SearchHit $a, SearchHit $b): int => [$b->score, $a->passage->key] <=> [$a->score, $b->passage->key]);

        return array_values($fused);
    }

    /** @return Builder<Passage> */
    private function passages(Corpus $corpus): Builder
    {
        // A section can be empty after filtering. It has nothing to cite.
        return Passage::query()->with('document')->where('corpus', $corpus)->where('content', '!=', '');
    }
}
