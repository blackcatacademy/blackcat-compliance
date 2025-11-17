<?php
declare(strict_types=1);

namespace BlackCat\Compliance\Checklists;

final class ChecklistItem
{
    /**
     * @param array<string,mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $description,
        public readonly string $severity,
        public readonly array $metadata = []
    ) {}
}
