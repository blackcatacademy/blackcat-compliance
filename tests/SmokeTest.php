<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Compliance\ComplianceService;
use BlackCat\Compliance\Config\ComplianceConfig;

$config = ComplianceConfig::fromFile(__DIR__ . '/../config/example.compliance.php');
$service = ComplianceService::boot($config);

$checklists = $service->checklists();
assert(is_array($checklists));

$entry = $service->audit('smoke.test', ['foo' => 'bar']);
assert(isset($entry['id']));

$feed = $service->auditFeed();
assert(count($feed) >= 1);

$tail = $service->auditTail(1);
assert(count($tail) >= 1);
$export = $service->export('payout');
assert(is_array($export));

echo "Compliance smoke test ok\n";
