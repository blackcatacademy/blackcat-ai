<?php

declare(strict_types=1);

namespace BlackCat\Ai\Runtime;

use BlackCat\Ai\Config\AiConfig;
use BlackCat\Ai\Embedding\EmbeddingBuilder;
use BlackCat\Ai\Embedding\EmbeddingStore;
use BlackCat\Ai\Embedding\Vectorizer;
use BlackCat\Ai\Health\HealthReporter;
use BlackCat\Ai\Integration\CentralDependencyChecker;
use BlackCat\Ai\Integration\DatabaseManifest;
use BlackCat\Ai\Integration\MessagePublisher;
use BlackCat\Ai\Integration\OrchestratorBridge;
use BlackCat\Ai\Security\SignatureManager;
use BlackCat\Ai\Telemetry\AiMetrics;

final class EmbeddingManager
{
    public function __construct(
        private readonly AiConfig $config,
        private readonly EmbeddingStore $store,
        private readonly EmbeddingBuilder $builder,
        private readonly AiMetrics $metrics,
        private readonly OrchestratorBridge $orchestrator,
        private readonly MessagePublisher $publisher,
        private readonly DatabaseManifest $databaseManifest,
        private readonly HealthReporter $healthReporter,
        private readonly SignatureManager $signer
    ) {
    }

    public static function boot(AiConfig $config): self
    {
        $signer = new SignatureManager($config->signingKey());
        $metrics = new AiMetrics($config->telemetryFile());

        return new self(
            $config,
            new EmbeddingStore($config->storageDir()),
            new EmbeddingBuilder(new Vectorizer(), $signer),
            $metrics,
            new OrchestratorBridge($config->orchestratorManifestDir(), $config->orchestratorWorkflow()),
            new MessagePublisher($config->messagingTopic(), $config->storageDir()),
            new DatabaseManifest($config->storageDir()),
            new HealthReporter($config, new CentralDependencyChecker(), $signer),
            $signer
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function build(?string $sourceDir = null, string $tag = 'default'): array
    {
        $sources = $sourceDir ? [$sourceDir] : $this->config->sourceDirectories();
        $extensions = $this->config->allowedExtensions();
        $created = [];
        $start = microtime(true);

        foreach ($sources as $source) {
            foreach ($this->builder->buildFromDirectory($source, $tag, $extensions) as $embedding) {
                $enriched = $this->enrich($embedding);
                $this->store->persist($enriched);
                $this->publisher->publish('ai.embedding.created', [
                    'id' => $enriched['id'],
                    'tag' => $enriched['tag'],
                    'source' => $enriched['source'],
                ]);
                $created[] = $enriched;
            }
        }

        $duration = microtime(true) - $start;
        $this->metrics->increment('blackcat_ai_build_invocations_total');
        if ($created !== []) {
            $this->metrics->increment('blackcat_ai_embeddings_total', count($created));
        }
        $this->metrics->observeDuration('blackcat_ai_build_seconds', max(0.0, $duration));

        $this->databaseManifest->sync($this->store->all(), $this->config->databaseTable(), $this->config->databaseDsn());

        return $created;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function embeddings(): array
    {
        return $this->store->all();
    }

    /**
     * @return array<string,mixed>|null
     */
    public function find(string $id): ?array
    {
        return $this->store->find($id);
    }

    /**
     * @return array<string,mixed>
     */
    public function health(): array
    {
        $this->metrics->increment('blackcat_ai_health_checks_total');
        return $this->healthReporter->run();
    }

    public function dispatchWorkflow(string $reason): string
    {
        $payload = [
            'topic' => $this->config->messagingTopic(),
            'table' => $this->config->databaseTable(),
        ];
        $path = $this->orchestrator->dispatch($reason, $payload);
        $this->metrics->increment('blackcat_ai_workflow_dispatch_total');

        return $path;
    }

    /**
     * @param array<string,mixed> $embedding
     *
     * @return array<string,mixed>
     */
    private function enrich(array $embedding): array
    {
        $embedding['database'] = [
            'dsn' => $this->config->databaseDsn(),
            'table' => $this->config->databaseTable(),
        ];
        $embedding['auth'] = [
            'issuer' => $this->config->authIssuer(),
            'token_hash' => substr(hash('sha256', $this->config->authToken()), 0, 16),
        ];
        $embedding['signature'] = $this->signer->sign($embedding);

        return $embedding;
    }
}
