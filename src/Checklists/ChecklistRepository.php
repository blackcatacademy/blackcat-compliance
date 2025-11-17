<?php
declare(strict_types=1);

namespace BlackCat\Compliance\Checklists;

final class ChecklistRepository
{
    /** @var Checklist[] */
    private array $checklists = [];

    public function __construct(string $directory)
    {
        if (!is_dir($directory)) {
            throw new \InvalidArgumentException("Checklist directory not found: {$directory}");
        }

        $files = glob(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.json') ?: [];

        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (!is_array($data)) {
                continue;
            }
            $items = array_map(
                static fn (array $item): ChecklistItem => new ChecklistItem(
                    id: (string) ($item['id'] ?? ''),
                    description: (string) ($item['description'] ?? ''),
                    severity: (string) ($item['severity'] ?? 'medium'),
                    metadata: $item['metadata'] ?? []
                ),
                $data['items'] ?? []
            );

            $this->checklists[] = new Checklist(
                id: (string) ($data['id'] ?? pathinfo($file, PATHINFO_FILENAME)),
                name: (string) ($data['name'] ?? ''),
                category: (string) ($data['category'] ?? 'general'),
                items: $items
            );
        }
    }

    /**
     * @return Checklist[]
     */
    public function all(): array
    {
        return $this->checklists;
    }

    public function find(string $id): ?Checklist
    {
        foreach ($this->checklists as $checklist) {
            if ($checklist->id === $id) {
                return $checklist;
            }
        }

        return null;
    }
}
