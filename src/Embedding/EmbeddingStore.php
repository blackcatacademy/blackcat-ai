<?php

declare(strict_types=1);

namespace BlackCat\Ai\Embedding;

final class EmbeddingStore
{
    private readonly string $path;

    public function __construct(string $storageDir)
    {
        if (!is_dir($storageDir) && !@mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
            throw new \RuntimeException("Unable to initialize storage dir {$storageDir}");
        }

        $this->path = rtrim($storageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'embeddings.ndjson';
    }

    /**
     * @param array<string,mixed> $embedding
     */
    public function persist(array $embedding): void
    {
        $payload = json_encode($embedding, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            throw new \RuntimeException('Failed to encode embedding payload.');
        }

        file_put_contents($this->path, $payload . PHP_EOL, FILE_APPEND);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function all(): array
    {
        if (!is_file($this->path)) {
            return [];
        }

        $rows = [];
        foreach (file($this->path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $rows[] = $decoded;
            }
        }

        return $rows;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function find(string $id): ?array
    {
        foreach ($this->all() as $embedding) {
            if (($embedding['id'] ?? null) === $id) {
                return $embedding;
            }
        }

        return null;
    }

    public function storageFile(): string
    {
        return $this->path;
    }
}
