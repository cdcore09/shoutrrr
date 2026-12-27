---
type: Architecture
title: When the container wakes and scheduled posts run
description: "Interactive traffic extends the idle window to ten minutes, while cron and Durable Object alarms wake the app for background work."
tags: [scheduler, alarms, cron, queue, sleep]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [docker/cloudflare/src/index.ts, docker/cloudflare/src/lifecycle.ts, docker/cloudflare/cloudflare.config.ts, routes/console.php, docker/worker-command.sh]
---

An agent can call the MCP endpoint at any time. A browser visit, a health probe or a request from an agent can also keep the app warm. The first observed cold start exceeded 30 seconds. The writing client allows 90 seconds for startup. This is an allowance, not a latency guarantee.

## Maintenance and exact timing

- The Worker starts the container at minutes 14, 29, 44 and 59 of every UTC hour and at 02:09 and 02:19 UTC. These starts precede quarter-hour, hourly and daily Laravel tasks. A maintenance wake gives the app at least 115 seconds, preserving any longer interactive window.
- Laravel checks for due posts each minute while running. A write or maintenance tick inspects the earliest scheduled post and queued job. The Durable Object requests an alarm 45 seconds before the earliest due time, with a minimum delay of 45 seconds. An earlier pending alarm takes precedence. Overdue work is checked again.
- If an alarm is missed, the next maintenance run can recover due work late. Long starts, long jobs and external database changes can affect timing. The optional five-minute sync reconciliation cannot run every five minutes while asleep.

## Verification boundary

Unit tests cover alarm arithmetic. Container tests cover cold start and the maintenance path. End-to-end delivery after sleep still needs a controlled test with a connected social account and explicit approval to publish. Use a post between maintenance windows to distinguish an alarm wake from cron. Avoid frequent health polling when evaluating sleep.

# Related Concepts
- [How to estimate the incremental hosting cost](../decisions/runtime-costs.md): The maintenance windows drive the baseline runtime estimate.
- [Owner setup stayed pending after registration](../bugs/owner-and-scheduler-environment.md): The same subprocess checks upcoming jobs and ownership.
