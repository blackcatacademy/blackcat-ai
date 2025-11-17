<?php

declare(strict_types=1);

namespace BlackCat\Ai;

/**
 * Auto-generated descriptor stub to anchor blackcat-ai source tree.
 * Populate orchestrators/services per docs/ROADMAP.md.
 */
final class Manifest
{
    public const REPOSITORY = 'blackcat-ai';

    public static function describe(): array
    {
        return [
            'repository' => self::REPOSITORY,
            'role' => 'AI/ML services.',
            'integrations' => 'Embeddings, inference endpoints, agent workflows.',
            'status' => 'stage-1-embeddings',
        ];
    }
}
