<?php

declare(strict_types=1);

namespace BlackCat\Ai\Integration;

final class MessagePublisher
{
    private readonly string $path;

    public function __construct(private readonly string $topic, string $storageDir)
    {
        if (!is_dir($storageDir) && !@mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
            throw new \RuntimeException("Cannot initialize storage dir {$storageDir}");
        }

        $this->path = rtrim($storageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'ai-messages.ndjson';
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function publish(string $event, array $payload): void
    {
        $record = [
            'topic' => $this->topic,
            'event' => $event,
            'payload' => $payload,
            'timestamp' => date(DATE_ATOM),
        ];

        file_put_contents(
            $this->path,
            json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND
        );
    }
}
