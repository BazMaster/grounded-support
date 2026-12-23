<?php

declare(strict_types=1);

namespace App\Providers;

use App\Ai\Embedder;
use App\Ai\EmbeddingGemma;
use App\Ai\LiveEmbeddingSource;
use App\Ai\LiveTextModel;
use App\Ai\ModelUnavailable;
use App\Ai\PaidTextModel;
use App\Ai\PriceList;
use App\Ai\RecordedEmbeddingSource;
use App\Ai\RecordedTextModel;
use App\Ai\RecordingFile;
use App\Ai\SpendingLimit;
use App\Ai\TextModel;
use App\Evaluation\QuestionSet;
use App\Evaluation\ReportFile;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TextModel::class, fn (): TextModel => $this->textModel());
        $this->app->singleton(Embedder::class, fn (): Embedder => $this->embedder());
        $this->app->singleton(SpendingLimit::class, fn (): SpendingLimit => new SpendingLimit(
            (int) round(config()->float('assistant.paid.monthly_limit_usd') * 1_000_000),
        ));
        $this->app->singleton(PriceList::class, fn (): PriceList => new PriceList(config()->array('assistant.paid.prices')));
        $this->app->singleton(QuestionSet::class, fn (): QuestionSet => new QuestionSet(config()->string('assistant.dataset_path')));
        $this->app->singleton(ReportFile::class, fn (): ReportFile => new ReportFile(config()->string('assistant.reports_path')));
    }

    public function boot(): void
    {
        RateLimiter::for('ask', fn (Request $request): Limit => Limit::perMinute(20)->by((string) $request->ip()));
        RateLimiter::for('mcp', fn (Request $request): Limit => Limit::perMinute(120)->by((string) $request->ip()));
    }

    private function textModel(): TextModel
    {
        $file = new RecordingFile(config()->string('assistant.recordings_path').'/answers.jsonl');

        return match (config()->string('assistant.mode')) {
            'recorded' => new RecordedTextModel($file),
            'record' => new RecordedTextModel($file, $this->liveTextModel()),
            'live' => $this->liveTextModel(),
            default => throw new InvalidArgumentException('ASSISTANT_MODE must be recorded, live or record.'),
        };
    }

    private function liveTextModel(): TextModel
    {
        $provider = config()->string('assistant.provider');

        return match ($provider) {
            'ollama' => new LiveTextModel,
            'anthropic' => $this->paidTextModel(),
            default => throw new InvalidArgumentException("Unknown provider: {$provider}."),
        };
    }

    private function paidTextModel(): TextModel
    {
        if (! config()->boolean('assistant.paid.enabled')) {
            throw new ModelUnavailable('The paid provider is off. Set PAID_PROVIDER_ENABLED=true to allow paid requests.');
        }

        return new PaidTextModel(new LiveTextModel, $this->app->make(SpendingLimit::class), $this->app->make(PriceList::class));
    }

    private function embedder(): Embedder
    {
        $model = config()->string('assistant.embedding_model');
        $file = new RecordingFile(config()->string('assistant.recordings_path').'/embeddings.jsonl');

        return new EmbeddingGemma(match (config()->string('assistant.mode')) {
            'recorded' => new RecordedEmbeddingSource($file, $model),
            'record' => new RecordedEmbeddingSource($file, $model, new LiveEmbeddingSource($model)),
            default => new LiveEmbeddingSource($model),
        });
    }
}
