<?php

declare(strict_types=1);

return [
    'config_profile' => [
        'file' => dirname(__DIR__) . '/../blackcat-config/config/profiles.php',
        'environment' => 'development',
    ],
    'checklists_dir' => __DIR__ . '/../checklists',
    'audit_log' => __DIR__ . '/../var/audit.ndjson',
    'telemetry' => [
        'prometheus_file' => __DIR__ . '/../var/metrics.prom',
    ],
    'integrity' => [
        'config' => '${env:BLACKCAT_INTEGRITY_CONFIG}',
        'type' => 'compliance.audit',
    ],
    'messaging' => [
        'topic' => 'compliance.audit.events',
    ],
    'orchestrator' => [
        'workflow' => 'compliance.review',
    ],
];
