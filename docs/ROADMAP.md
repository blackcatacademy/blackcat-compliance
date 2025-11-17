# Compliance – Roadmap

## Stage 1 – Checklist Catalog ✅
- Konfigurovatelné prostředí (`config/example.compliance.php`), CLI `compliance <config>` s příkazy `checklists`, `audit`, `feed`.
- Persistovaný audit feed (`var/audit.ndjson`), telemetrie + napojení na integrity/messaging/orchestrátor.
- Smoke test a dokumentace (README) popisující integrace.

## Stage 2 – Automation Hooks ✅
- CLI rozšířeno o `feed:tail`, `feed:export` (podklad pro installer/AI flows).
- Audit feed přetrvává v NDJSON + exportuje metriky, automaticky posílá eventy do `blackcat-integrity`, `blackcat-messaging`, `blackcat-orchestrator`.
- Konfigurace podporuje `config_profile` (přes `blackcat-config`) pro sdílení secrets/env mezi repozitáři.

## Stage 3 – AI Assistant
- AI prompts pro kontrolu checklistů, generování templátů pro governance.

## Stage 4 – Cross-Ecosystem Automation
- Wire blackcat-compliance services into installer/orchestrator pipelines for push-button deployments.
- Expand contract tests covering dependencies listed in ECOSYSTEM.md.
- Publish metrics/controls so observability, security, and governance repos can reason about blackcat-compliance automatically.

## Stage 5 – Continuous AI Augmentation
- Ship AI-ready manifests/tutorials enabling GPT installers to compose blackcat-compliance stacks autonomously.
- Add self-healing + policy feedback loops leveraging blackcat-agent, blackcat-governance, and marketplace signals.
- Feed anonymized adoption data to blackcat-usage and reward contributors via blackcat-payout.
