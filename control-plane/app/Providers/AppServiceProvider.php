<?php

namespace App\Providers;

use App\Services\Knowledge\Contracts\EmbeddingProviderInterface;
use App\Services\Knowledge\LexicalEmbeddingProvider;
use App\Services\Knowledge\OpenAiEmbeddingProvider;
use App\Services\Llm\AnthropicLlmProvider;
use App\Services\Llm\Contracts\LlmProviderInterface;
use App\Services\Llm\OpenAiCompatibleLlmProvider;
use App\Services\Llm\UnconfiguredLlmProvider;
use App\Support\Integrations;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EmbeddingProviderInterface::class, function () {
            $dimensions = (int) config('integrations.embedding_dimensions', 1536);
            $apiKey = (string) config('integrations.openai_api_key', '');

            if (config('integrations.embedding_provider') === 'openai' && !empty($apiKey)) {
                return new OpenAiEmbeddingProvider(
                    apiKey: $apiKey,
                    model: (string) config('integrations.embedding_model', 'text-embedding-3-small'),
                    dimensions: $dimensions
                );
            }

            // Lexical (keyword-hashing) vectors: real deterministic retrieval with no external dependency.
            return new LexicalEmbeddingProvider(dimensions: $dimensions);
        });

        $this->app->bind(LlmProviderInterface::class, function () {
            $apiKey = Integrations::get('llm_api_key');
            if (!$apiKey) {
                return new UnconfiguredLlmProvider();
            }

            $provider = strtolower(trim((string) Integrations::get('llm_provider', 'openai')));
            $model = trim((string) Integrations::get('llm_model', ''));
            $customBaseUrl = trim((string) Integrations::get('llm_base_url', ''));

            if (str_contains($provider, 'anthropic') || str_contains($provider, 'claude')) {
                $resolvedModel = ($model !== '' && !str_starts_with($model, 'gpt-') && !str_starts_with($model, 'gemini-'))
                    ? $model
                    : 'claude-sonnet-4-5';

                return new AnthropicLlmProvider(apiKey: $apiKey, model: $resolvedModel);
            }

            if (str_contains($provider, 'gemini') || str_contains($provider, 'google')) {
                $resolvedModel = ($model !== '' && !str_starts_with($model, 'gpt-') && !str_starts_with($model, 'claude-'))
                    ? $model
                    : 'gemini-3.5-flash-lite';

                return new OpenAiCompatibleLlmProvider(
                    apiKey: $apiKey,
                    model: $resolvedModel,
                    baseUrl: $customBaseUrl !== '' ? $customBaseUrl : 'https://generativelanguage.googleapis.com/v1beta/openai',
                    name: 'gemini'
                );
            }

            $resolvedModel = ($model !== '' && !str_starts_with($model, 'gemini-') && !str_starts_with($model, 'claude-'))
                ? $model
                : 'gpt-4o-mini';

            return new OpenAiCompatibleLlmProvider(
                apiKey: $apiKey,
                model: $resolvedModel,
                baseUrl: $customBaseUrl !== '' ? $customBaseUrl : 'https://api.openai.com/v1',
                name: $provider ?: 'openai'
            );
        });
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
