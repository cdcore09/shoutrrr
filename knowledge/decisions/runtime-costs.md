---
type: Decision
title: How to estimate the incremental hosting cost
description: "Budget for a shared database cluster plus usage above the existing Workers plan allowances, including maintenance wakes."
tags: [cost, workers, pricing, idle, planetscale]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [docker/cloudflare/src/lifecycle.ts, docker/cloudflare/cloudflare.config.ts]
---

## Planning assumptions from 2026-12-27

The operator already had a paid Workers plan. The planning figure for the small, single-node Postgres cluster was about USD 5 per month for the cluster. This was a sizing assumption, not a bill or a guarantee of a particular price for every database. The whole cluster remains billable when the app sleeps.

## Estimate from the configuration

There are 96 quarter-hour starts and two extra daily starts. At 115 seconds each, 98 isolated maintenance windows amount to about 3.13 hours per day or 94 hours in a 30-day month. At 2 GiB that represents roughly 188 GiB-hours of provisioned memory. This simple model ignores startup, overlapping interactive sessions, alarm wakes, retries, traffic and extensions of the timeout. CPU utilization cannot be inferred from the configured vCPU limit.

Check actual usage across the whole account before quoting a marginal total. Compare container memory, disk and CPU usage, Workers and Durable Object requests, and R2 storage and operations against current allowances. Measure the effect of monitoring, since polling the health endpoint can prevent sleep.

Review [Cloudflare Containers pricing](https://developers.cloudflare.com/containers/pricing/) and [PlanetScale pricing](https://planetscale.com/pricing) before changing capacity or making a cost commitment.

# Related Concepts
- [Why the shared cluster uses PlanetScale Postgres](managed-postgres.md): The shared cluster is a separate cost from Worker usage.
