<?php

declare(strict_types=1);

namespace BlackCat\Ai\Integration;

final class DatabaseManifest
{
    private readonly string $directory;

    public function __construct(string $storageDir)
    {
        $this->directory = rtrim($storageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'database';
    }

    /**
     * @param array<int,array<string,mixed>> $records
     */
    public function sync(array $records, string $table, string $dsn): string
    {
        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0775, true);
        }

        $file = $this->directory . DIRECTORY_SEPARATOR . $table . '.sql';
        $lines = [];
        $lines[] = '-- Generated for ' . $dsn;
        $lines[] = 'CREATE TABLE IF NOT EXISTS ' . $table . ' (';
        $lines[] = '  id VARCHAR(64) PRIMARY KEY,';
        $lines[] = '  tag VARCHAR(64),';
        $lines[] = '  summary TEXT,';
        $lines[] = '  metadata JSONB,';
        $lines[] = '  vector JSONB,';
        $lines[] = '  signature VARCHAR(128)';
        $lines[] = ');';
        $lines[] = '';

        foreach ($records as $record) {
            $jsonVector = json_encode($record['vector'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $jsonMeta = json_encode($record['metadata'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $lines[] = sprintf(
                "INSERT INTO %s (id, tag, summary, metadata, vector, signature) VALUES ('%s','%s','%s','%s','%s','%s');",
                $table,
                addslashes((string)($record['id'] ?? '')),
                addslashes((string)($record['tag'] ?? '')),
                addslashes((string)($record['summary'] ?? '')),
                addslashes($jsonMeta ?: '[]'),
                addslashes($jsonVector ?: '[]'),
                addslashes((string)($record['signature'] ?? ''))
            );
        }

        file_put_contents($file, implode("\n", $lines));

        return $file;
    }
}
