---
type: Bug
title: Root Oxlint needs both Bun workspaces
description: The lint job must install docker/cloudflare dependencies before running the root type-aware frontend check.
tags: [ci, bun, typescript, oxlint, tsconfig]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:36:08Z" }
status: stable
governance: context
code_refs: [.github/workflows/lint.yml, docker/cloudflare/tsconfig.json, docker/cloudflare/bun.lock, .oxlintrc.json]
---

The first push to `cordero` triggered the fork's CI. GitHub only reported “Invalid tsconfig.” A clean export of the same revision with root dependencies installed reproduced the failure and identified the missing `@cloudflare/vitest-plugin/types` declaration in the Worker workspace. Local development had already installed both dependency trees.

Install both Bun lockfiles independently before running `bun run lint:check` from the root. Include both lockfiles in the CI cache key. The root check passed on a clean export with the Worker dependencies installed even without generated Worker types. Use `bun run check` inside `docker/cloudflare` for its own generated types and checks.

The [Composer audit](https://github.com/cdcore09/shoutrrr/actions/runs/52174691706) is independent of this TypeScript issue. On 2026-12-27 it reported 17 advisories across four packages in the unchanged application lockfile. Recheck the current audit before dependency maintenance. Track upgrades independently and keep the audit enabled.

# Related Concepts
- [Deploy and verify a fork revision](../facts/deployment-checklist.md): Run the separate Worker checks before deployment.
