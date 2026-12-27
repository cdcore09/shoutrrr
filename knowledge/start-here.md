---
code_refs: ["README.md", "CONTRIBUTING.md"]
governance: context
type: Guide
title: Shoutrrr operator guide
description: "Start here for the Cloudflare fork, publishing workflow and tested fixes from the 2026-12-27 deployment."
tags: [shoutrrr, overview, operator]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:13Z" }
status: stable
---

## Choose a task

| Task | Read first | Follow up |
| --- | --- | --- |
| Work on the fork | [Branch and template conventions](decisions/fork-maintenance.md) | [Deployment checklist](facts/deployment-checklist.md) |
| Plan and schedule content | [Writing workflow](requirements/writing-workflow.md) | [Agent connections](facts/agent-connections.md) |
| Diagnose late jobs or idle costs | [Wake behavior](architecture/wake-and-publish.md) | [Cost model](decisions/runtime-costs.md) |
| Review persistence | [Postgres decision](decisions/managed-postgres.md) | [Media storage](architecture/media-storage.md) |
| Fix a rejected deploy | [Worker binding limit](bugs/worker-secret-size.md) | [Runtime architecture](architecture/cloudflare-runtime.md) |
| Resolve a sign-in failure | [Owner gate returns 403](bugs/owner-and-scheduler-environment.md) | [Consent fails to return to Codex](bugs/codex-oauth-callback.md) |

## What was proven

The first rollout served the public HTTPS origin, recognized its owner, read PostgreSQL, round-tripped a private R2 object, and issued a workspace-bound Codex grant. The final Worker suite had six passing tests. Neither a social post nor a bill was used to verify the design.

These are deployment observations from one date. Check live state before acting on an account, changing capacity or promising a delivery time. Keep the public history limited to reusable technical findings.
