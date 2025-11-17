<?php

declare(strict_types=1);

namespace BlackCat\Ai\Embedding;

use BlackCat\Ai\Security\SignatureManager;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class EmbeddingBuilder
{
    public function __construct(
        private readonly Vectorizer $vectorizer,
        private readonly SignatureManager $signer
    ) {
    }

    /**
     * @param array<int,string> $extensions
     *
     * @return array<int,array<string,mixed>>
     */
    public function buildFromDirectory(string $directory, string $tag, array $extensions = []): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $normalizedExt = array_filter(array_map(static fn (string $ext): string => strtolower(trim($ext)), $extensions));

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
        );

        $embeddings = [];
        foreach ($iterator as $file) {
            if (!$file->isFile() || !$file->isReadable()) {
                continue;
            }

            $extension = strtolower($file->getExtension());
            if ($normalizedExt !== [] && !in_array($extension, $normalizedExt, true)) {
                continue;
            }

            $contents = file_get_contents($file->getPathname()) ?: '';
            if (trim($contents) === '') {
                continue;
            }

            $embeddings[] = $this->build($contents, $file->getPathname(), $tag);
        }

        return $embeddings;
    }

    /**
     * @return array<string,mixed>
     */
    public function build(string $contents, string $sourcePath, string $tag): array
    {
        $vector = $this->vectorizer->vectorize($contents);
        $summary = trim(substr($contents, 0, 200));

        $embedding = [
            'id' => sha1($sourcePath . '|' . $tag),
            'tag' => $tag,
            'source' => $this->relativePath($sourcePath),
            'summary' => $summary,
            'vector' => $vector,
            'metadata' => [
                'length' => strlen($contents),
                'checksum' => hash('sha256', $contents),
                'updated_at' => date(DATE_ATOM),
            ],
        ];

        $embedding['signature'] = $this->signer->sign($embedding);

        return $embedding;
    }

    private function relativePath(string $path): string
    {
        $root = getcwd();
        if (is_string($root)) {
            $length = strlen($root);
            if (strncmp($path, $root, $length) === 0) {
                return ltrim(substr($path, $length), DIRECTORY_SEPARATOR);
            }
        }

        return $path;
    }
}
