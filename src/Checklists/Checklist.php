<?php
declare(strict_types=1);

namespace BlackCat\Compliance\Checklists;

final class Checklist
{
    /**
     * @param list<ChecklistItem> $items
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $category,
        public readonly array $items
    ) {}
}
