---
type: Bug
title: Deployment failed because one Worker secret exceeded the size limit
description: Split the Passport private key out of the application JSON and restore it in the runtime environment before boot.
tags: [passport, secrets, cloudflare, 10054]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [docker/cloudflare/cloudflare.config.ts, docker/cloudflare/src/index.ts]
---

A successful dry run and successful image preparation did not guarantee that the Worker bindings would upload. The deployment API returned error 10054 for a 5.5 KB text binding against its reported 5.1 KB limit.

Keep `APP_ENV_JSON`, `PASSPORT_PRIVATE_KEY` and `SETUP_KEY` as separate encrypted bindings. The Worker reconstructs the environment in memory. The largest of the three values measured 3268 bytes after the split. Check byte lengths without logging the values when adding settings.

Keep a protected copy of the application key, Passport key pair and credentials outside the checkout. Retain the same keys across starts and redeployments. Losing them can break encrypted data or active grants. Never add the secret file to the Docker context or to Git.

The fix in [fd86a15](https://github.com/cdcore09/shoutrrr/commit/fd86a15) allowed deployment with the already prepared image digest.

# Related Concepts
- [How the on-demand Shoutrrr deployment works](../architecture/cloudflare-runtime.md): The Worker reconstructs the runtime settings from separate bindings.
