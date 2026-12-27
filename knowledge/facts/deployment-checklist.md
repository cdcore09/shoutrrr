---
type: Fact
title: Deploy and verify a fork revision
description: "Build from a reviewed fork revision, inject private settings at deploy time and separately verify readiness, OAuth and the publishing schedule."
tags: [deployment, testing, docker, wrangler, cf]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [Dockerfile, .dockerignore, docker/cloudflare/package.json, docker/cloudflare/test/index.test.ts, docker/cloudflare/cloudflare.config.ts]
---

## Build and deploy

1. Confirm the intended fork commit and a clean working tree. The initial image used Shoutrrr 1.6.0 at `b779fe2` on Linux amd64. Use the repository root Dockerfile and build context. Keep the Pixi environment, development container, Git metadata, secrets and OKF out of the production image.
2. In `docker/cloudflare`, use Bun with the frozen lockfile, Docker and the local `cf` CLI. The project uses `cloudflare.config.ts`. Run `bun run check` and `bun run test --run`. Review skipped tests. The container integration case requires disposable test bindings with SQLite and a setup key. Never provide production secrets to tests.
3. Confirm the CLI account, the database migration plan, private bucket, origin and domain ownership. Use `bun run cf deploy --dry-run --secrets-file "$SECRETS_FILE"` with an absolute path outside the repo. Inspect the target before performing an authorized deploy without the dry-run flag. A push to GitHub alone does not deploy the site.
4. Image preparation took several minutes. A Worker-only revision can use `SHOUTRRR_IMAGE` with a previously prepared immutable registry digest when the application image has not changed. Rebuild when app code, dependencies or runtime settings baked into the image change.

## Acceptance checks

The final deployment passed six Worker tests including isolated startup. Check `/up`, `/login`, `/.well-known/oauth-authorization-server` and `/.well-known/oauth-protected-resource/mcp`. Verify the public HTTPS issuer and an unauthenticated POST challenge. A browser GET to `/mcp` serves a landing page. It cannot verify a client grant.

Check the private media upload and signed-read path with a disposable object. Check scheduled triggers and alarm timing separately. Before replacing a known working version, retain the last Worker revision, image digest and compatible database migration state privately.

# Related Concepts
- [Deployment failed because one Worker secret exceeded the size limit](../bugs/worker-secret-size.md): Explains why a dry run can pass before an upload fails.
- [Owner setup stayed pending after registration](../bugs/owner-and-scheduler-environment.md): Distinguishes application health from a successful owner check.
- [Keep the deployment lineage and upstream branch separate](../decisions/fork-maintenance.md): Identifies the fork branch and its relationship to production.
