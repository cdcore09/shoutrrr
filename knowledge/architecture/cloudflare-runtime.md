---
type: Architecture
title: How the on-demand Shoutrrr deployment works
description: One Worker routes browser and MCP traffic to the same Laravel container and keeps durable data outside its filesystem.
tags: [cloudflare, containers, laravel, worker]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:13Z" }
status: stable
governance: context
code_refs: [docker/cloudflare/cloudflare.config.ts, docker/cloudflare/src/index.ts, Dockerfile, docker/supervisord.conf]
---

## Request path

The public origin is `https://social.corderocore.com`. The Worker sends both the web UI and `/mcp` to the named Publisher Durable Object. It starts one Linux amd64 image on demand and waits for `/up` on port 8080. Concurrent requests share the startup promise. The Worker accepts the configured origin, removes incoming proxy headers and supplies the public HTTPS host and port. This matters for OAuth metadata and redirects.

The deployed instance requests 1 vCPU, 2048 MiB of memory and 6000 MB of disk. These are tested deployment settings, not measured application minimums. Supervisor runs FrankenPHP with Octane, one queue worker and Laravel's scheduler. The Worker, Durable Object and container are separate parts of the same deployment.

## Persistence

The Durable Object records owner status, activity and the next alarm in its own SQLite storage. PostgreSQL holds application state. Private R2 holds uploaded media. A replacement container must be able to boot with a fresh filesystem and the same application secrets. Local SQLite was useful for isolated tests.

Start with the [deployment commit](https://github.com/cdcore09/shoutrrr/commit/6ab7777) and check the current configuration before sizing or moving the app.

# Related Concepts
- [When the container wakes and scheduled posts run](wake-and-publish.md): Explains the timer and queue behavior behind on-demand hosting.
- [Why the shared cluster uses PlanetScale Postgres](../decisions/managed-postgres.md): Describes the application database and access model.
- [Private R2 storage for persistent media](media-storage.md): Explains how uploaded files survive container replacement.
