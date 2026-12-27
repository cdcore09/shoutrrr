---
type: Decision
title: Why the shared cluster uses PlanetScale Postgres
description: The fork uses a dedicated PostgreSQL database and app role on a shared PlanetScale cluster so the stock Laravel drivers and migrations work.
tags: [planetscale, postgres, d1, neon, laravel]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [config/database.php, database/migrations, config/queue.php, config/session.php]
---

## Decision

The deployment used a single-node PlanetScale Postgres cluster in US East and a separate `shoutrrr` database on the cluster's primary branch. The cluster can host other logical databases. Do not assume a second logical database requires provisioning another paid cluster. Review current provider limits and pricing before expanding.

The app already runs PostgreSQL through Laravel. D1 exposes a SQLite-compatible service through Cloudflare APIs. It would require a compatible integration and validation of migrations, transactions, sessions and queue behavior. Hyperdrive can connect to an existing database. It was not used here. Neon was another managed Postgres option. Choosing a shared cluster kept provisioning and billing together for this deployment.

## Bootstrap and verification

Use the PlanetScale CLI for cluster and role administration. Create the database with an administrative identity, revoke broad public database access there, and grant the dedicated non-admin role connection, temporary-table and public-schema usage and creation privileges within this database. Execute migrations as the app role. Verify effective permissions separately before sharing a cluster with other workloads.

The container connects directly on port 5432 using `DB_SSLMODE=verify-full` and `PGSSLROOTCERT=/etc/ssl/certs/ca-certificates.crt`. Database-backed sessions, cache and queued jobs survive restarts. A fresh 1.6.0 setup recorded 46 migrations. The extra completed line in the console created the migration table. Count rows in `migrations` when checking the bootstrap.

The [PlanetScale setup guide](https://planetscale.com/docs/agent-setup/prompt.md) was consulted. CLI authentication was verified. The hosted database-administration MCP server is separate from the publishing MCP server.

# Related Concepts
- [Owner setup stayed pending after registration](../bugs/owner-and-scheduler-environment.md): The certificate path must also reach the scheduling process.
