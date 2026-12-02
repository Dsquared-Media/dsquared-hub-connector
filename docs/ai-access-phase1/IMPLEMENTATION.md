# AI Access phase one candidate

Status: Implemented, awaiting QA. Production and shared staging have not been changed by this work.

## Baselines and inventory

- Hub feature branch starts at current main `af65507d2db64788bf9d988d724259a961ab5daf`.
- Connector feature branch starts at default branch master `118cb4b`; this repository does not use a main branch.
- Published connector release is v1.21.3, published October 22, 2026, targeting `f27cfde0d5a60ee520e1bae2eb7250a59ca07c5a`. Candidate source is not a published plugin update; release version/package assignment remains pending.
- Hub already implements LLM generation, raw publishing, profile publishing, selected-site connection authorization, and live verification. Connector master already includes the versioned LLM editor, physical/dynamic delivery, content refresh, and authenticated module routes.
- No open PR identified as implementing AI Access ownership. Hub #1281 changes broad shell/AI presentation and needs deliberate integration. Connector #19/#18/#17/#16/#13/#12/#11 contain separate security/release work; this candidate does not supersede or include those branches.
- Production deployment observed as `768111cb-9eac-4f7f-a044-f46e0a91937d`; its metadata did not identify a commit. Do not use this observation as an exact rollback SHA.
- Official shared staging was receiving deployment `b258ff8b-5dd8-4822-9eab-3f032b32c1d7` during inventory. Do not overwrite another release's active acceptance work.

## Behavior and protocol

The Hub adds AI Access above the existing Platform Readiness states. It requests authenticated connector inventory and separately probes only public `llms.txt` and `llms-full.txt` on explicit Verify. No AI generation, credits, email, billing, booking, or public agent actions are introduced. LLM review stays in the existing LLM Generator tab.

The connector adds authenticated `GET /wp-json/dsquared-hub/v1/ai-access` and `POST /wp-json/dsquared-hub/v1/ai-access/publish`. Both use the existing API-key and AI Discovery entitlement boundary and are advertised only with that module. Status schema version 1 includes a configuration revision, observation time, per-endpoint provider/configuration, physical-file hashes, installed-Elementor signal, and prior-version availability. Public verification is deliberately not inferred by WordPress.

Hub routes use auth plus selected-website middleware and the existing database-backed connector authorizer. The connected hostname must match the authoritative selected website before dispatch. Connector keys remain server-side and cannot follow cross-origin redirects. Reports are projected onto an allowlist of fields and fixed paths.

Hub endpoints:

- `GET /api/plugin/ai-access`: private configuration inventory only.
- `POST /api/plugin/ai-access/verify`: free, bounded, public-file checks; no target URL accepted from the client.
- `POST /api/plugin/push-llms-txt`: requires reviewed `content`, `expected_revision`, and `operation_id`; uses the new connector publishing endpoint. Old connectors fail closed.
- `POST /api/plugin/ai-access/restore`: requires reviewed `expected_revision` and `operation_id`; restores the prior D2 files only and independently verifies both public responses.
- Legacy `/api/plugin/deploy-llms-txt` fails closed with review guidance instead of publishing an unreviewed profile.

The connector serializes writes locally, stages complete file contents before replacement, checks file hashes before each replacement, and retains one previous D2 version and editor settings. Repeated matching operation IDs return the existing acceptance without another write. Changed revisions, external edits, symlinks, unknown physical files, and unverified Elementor virtual ownership block takeover. Existing legacy D2 files can be recognized only when their bytes exactly match the local renderer; a marker alone is insufficient.

The local WordPress AI Discovery tab shows provider status and an admin/nonce-protected emergency disable action. It stops D2 dynamic AI Discovery output and removes only unchanged D2-owned physical LLM files, retaining their bytes locally. Other providers and other connector modules remain active. CDN/host caches are outside this control.

## Scope limits

- Elementor installation is detected; its individual settings remain Not confirmed. Provider-specific feature adapters and broader discovery probing are not included.
- Markdown generation, new discovery catalogs, bot-rule editing, WebMCP tools, authenticated AI editing, and provider takeover are deferred.
- Public observations currently live in the selected-site page state. Durable server-side observation history, cross-session stale evidence, and a portfolio summary remain future work.
- A legacy generated file that no longer exactly matches current source/settings is conservatively unknown. An explicit migration/review path is needed before publishing over that file.
- Local resume restores retained D2 bytes only when both endpoints remain free, no Elementor virtual owner is detected, and AI Discovery entitlement is available. Conflicting external files remain untouched.
- Plugin version stays at its baseline for draft review. Do not build/tag/distribute an update until release dependencies and a unique version are reconciled.

## Validation and release hold

See the evidence report for current totals and independent findings. No database schema migration is introduced; plugin state is additive under `dhc_ai_access_state_v1` and is not autoloaded. Do not remove it in a code rollback: it preserves ownership and prior-file evidence.

Deploy the reviewed connector candidate to a dedicated staging WordPress fixture first. Then deploy the exact Hub PR head to the official Hub staging environment once its current acceptance owner releases it. Older connectors report unsupported and cannot receive a new Hub write. Record both exact SHAs, staging deployment IDs, runtime source identity, focused/full results, role/tenant checks, desktop/tablet/mobile evidence, console/network results, independent Gate 3, remaining UNVERIFIED items, and verified rollback artifacts. Obtain direct owner approval naming each PR and exact SHA before any merge or production deployment.

## 12-02-2026 integration candidate

Combined exact AI Access source `5fb02480be690c54ac6fa7bd6a44c64ca2b88f57` with controlled security bundle `3b48036a8bd73b0d8062857c8cc882512c0930b1`. The combination preserves security upload hooks, destination-bound scanner transport and controlled auto-update/package workflows. Version 1.21.5 is reserved for this local review candidate: remote tags/releases were checked on 12-02-2026, released maximum is 1.21.3, security PR19 uses 1.21.4 and separate recovery PR13 uses 1.23.1. No tag, release, published ZIP or client installation is authorized. Recheck remote version availability before distribution. Preserve `dhc_ai_access_state_v1` for rollback ownership evidence.
