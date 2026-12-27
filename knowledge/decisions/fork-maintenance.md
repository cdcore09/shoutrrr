---
type: Decision
title: Keep the deployment lineage and upstream branch separate
description: Use cordero as the fork integration branch while preserving main and the original deploy/cloudflare history.
tags: [git, template, okf, fork, pixi]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:36:08Z" }
status: stable
governance: context
code_refs: [AGENTS.md, CLAUDE.md, pixi.toml, .pre-commit-config.yaml, .github/workflows/tests.yml]
---

The integration branch `cordero` starts at `7e7ca05`, the deployed head of `deploy/cloudflare`. At setup, `main` contained a separate upstream application change. Pulling it into the deployment would change the tested baseline. Review that difference explicitly during an upstream update. Do not force-push either lineage.

The project tools come from `cdcore09/project-template` revision `4298e70`. The application retains its Apache license, Laravel instructions, Composer and Bun workspaces. The imported scaffolding retains its BSD notice. Pixi runs repository checks and the OKF CLI. The development container is a tooling environment. The production image uses the root Dockerfile.

From the repository root, run `pixi install --locked` and `pixi run pre-commit-install` on a fresh checkout. Search with `pixi run okf search --for-path <path>`, then show the matching concept. Update an existing concept when the evidence changes, link related decisions, and run `pixi run okf validate --strict --drift` and `pixi run pre-commit-all`.

This is a public fork. Keep personal memory, account identifiers, authorization links and secret values out of project history. A new default branch changes the starting point for clones and fork contributions. It does not switch the running Worker to a new image.

# Related Concepts
- [Shoutrrr operator guide](../start-here.md): Maps the operational topics and the original verification boundary.
- [Root Oxlint needs both Bun workspaces](../bugs/clean-checkout-lint.md): Both Bun workspaces must be installed for fork CI.
