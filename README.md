# BlackCat Compliance & Governance

Centrální místo pro bezpečnostní a compliance checklisty (PCI, SOC2, GDPR) a auditní logy. Integruje se s:
- `blackcat-security` (scany, hardening)
- `blackcat-governance` (policy enforcement)
- `blackcat-commerce`/`blackcat-billing` (KYC/AML)
- `blackcat-integrity`, `blackcat-messaging`, `blackcat-orchestrator`

## Stage 1 – Foundation ✅

- **Konfigurace** – `config/example.compliance.php` s cestami pro checklisty, audit log, telemetrii, napojení na integrity/messaging/orchestrátor. Podporuje `${env:}` / `${file:}` placeholders.
- **Runtime / CLI** – `bin/compliance <config>` zvládá `checklists`, `audit`, `feed`. Audit zápis vrací JSON (s `id`, timestamp) a při dostupnosti automaticky:
  - zapisuje do `var/audit.ndjson`,
  - exportuje Prometheus metriky (`compliance_audit_total{action=…}`),
  - předává event do `blackcat-integrity`/`blackcat-messaging`,
  - spouští workflow `compliance.review` v `blackcat-orchestrator`.
- **Testing** – `tests/SmokeTest.php` ověřuje načtení checklistů i zápis auditu.

```bash
export BLACKCAT_COMPLIANCE_CONFIG=blackcat-compliance/config/example.compliance.php

php bin/compliance $BLACKCAT_COMPLIANCE_CONFIG checklists
php bin/compliance $BLACKCAT_COMPLIANCE_CONFIG audit pci.review '{"owner":"billing","finding":"missing-2fa"}'
php bin/compliance $BLACKCAT_COMPLIANCE_CONFIG feed
php bin/compliance $BLACKCAT_COMPLIANCE_CONFIG feed:tail 5
php bin/compliance $BLACKCAT_COMPLIANCE_CONFIG feed:export payout var/payout-feed.json
```

Audit log (`var/audit.ndjson`) lze dál zpracovat (upload do `blackcat-integrity`, cross-check s `blackcat-security`). CLI výstup je optimalizovaný pro AI agenty i lidi.

## Stage 2 – Integration ✅

- **Config profily** – `config_profile` načte sdílené env ze `blackcat-config`, takže placeholdery `${env:}` jsou konzistentní s ostatními repozitáři.
- **Rozšířený audit feed** – CLI `feed:tail` + `feed:export <format>` (např. `payout`) umožňuje rychle získat poslední záznamy nebo export pro marketplace/payout scénáře.
- **Telemetrie & integrace** – audit feed se připojuje k `blackcat-integrity`, messagingu a orchestrátoru stejně jako dříve, ale vše je přetrvávající (NDJSON) a připravené pro automatizaci.

## Roadmap
Viz `docs/ROADMAP.md`.
