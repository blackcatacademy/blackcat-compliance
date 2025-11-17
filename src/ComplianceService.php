<?php
declare(strict_types=1);

namespace BlackCat\Compliance;

use BlackCat\Compliance\Checklists\ChecklistRepository;
use BlackCat\Compliance\Config\ComplianceConfig;
use BlackCat\Compliance\Feeds\AuditFeed;
use BlackCat\Compliance\Integration\IntegrityBridge;
use BlackCat\Compliance\Integration\MessagingBridge;
use BlackCat\Compliance\Integration\OrchestratorBridge;
use BlackCat\Compliance\Telemetry\MetricsEmitter;

final class ComplianceService
{
    public function __construct(
        private readonly ChecklistRepository $checklists,
        private readonly AuditFeed $feed,
        private readonly MetricsEmitter $metrics,
        private readonly ?IntegrityBridge $integrity = null,
        private readonly ?MessagingBridge $messaging = null,
        private readonly ?OrchestratorBridge $orchestrator = null,
    ) {}

    public static function boot(ComplianceConfig $config): self
    {
        $checklists = new ChecklistRepository($config->checklistDir());
        $feed = new AuditFeed($config->auditLog());
        $metrics = new MetricsEmitter($config->telemetryFile());
        $integrity = IntegrityBridge::boot($config->integrityConfig(), $config->integrityType());
        $messaging = MessagingBridge::boot($config->messagingTopic());
        $orchestrator = OrchestratorBridge::boot($config->orchestratorWorkflow());

        return new self($checklists, $feed, $metrics, $integrity, $messaging, $orchestrator);
    }

    public function checklists(): array
    {
        $data = [];
        foreach ($this->checklists->all() as $checklist) {
            $data[] = [
                'id' => $checklist->id,
                'name' => $checklist->name,
                'category' => $checklist->category,
                'items' => array_map(
                    static fn ($item) => [
                        'id' => $item->id,
                        'description' => $item->description,
                        'severity' => $item->severity,
                        'metadata' => $item->metadata,
                    ],
                    $checklist->items
                ),
            ];
        }

        return $data;
    }

    public function audit(string $action, array $context): array
    {
        $entry = $this->feed->record($action, $context);
        $this->metrics->counter('compliance_audit_total', ['action' => $action])->inc();
        $this->integrity?->record($entry);
        $this->messaging?->publish($entry);
        $this->orchestrator?->dispatch($entry);

        return $entry;
    }

    public function auditFeed(): array
    {
        return $this->feed->all();
    }

    public function auditTail(int $limit = 20): array
    {
        return $this->feed->tail($limit);
    }

    public function export(string $format): array
    {
        $entries = $this->auditFeed();
        return match ($format) {
            'payout' => $this->formatPayout($entries),
            default => $entries,
        };
    }

    /**
     * @param array<int,array<string,mixed>> $entries
     * @return array<int,array<string,mixed>>
     */
    private function formatPayout(array $entries): array
    {
        $stats = [];
        foreach ($entries as $entry) {
            $meta = $entry['context'] ?? [];
            if (!is_array($meta)) {
                continue;
            }
            $component = $meta['component_id'] ?? $meta['component'] ?? null;
            if (!is_string($component) || $component === '') {
                continue;
            }
            $tenant = $meta['tenant_id'] ?? ($meta['tenant'] ?? 'unknown');
            $stats[$component]['events'] = ($stats[$component]['events'] ?? 0) + 1;
            $stats[$component]['tenants'] = $stats[$component]['tenants'] ?? [];
            $stats[$component]['tenants'][$tenant] = true;
        }

        $result = [];
        foreach ($stats as $component => $row) {
            $events = $row['events'] ?? 0;
            $tenants = isset($row['tenants']) ? count($row['tenants']) : 0;
            $result[] = [
                'component_id' => $component,
                'events' => $events,
                'tenants' => $tenants,
                'avg_per_tenant' => $tenants > 0 ? round($events / $tenants, 2) : $events,
            ];
        }

        return $result;
    }
}
