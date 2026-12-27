---
type: Bug
title: Owner setup stayed pending after registration
description: The scheduler subprocess needs explicit environment settings to read the same protected Postgres database as the running app.
tags: [owner, setup, exec, ssl, alarms, 403]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [docker/cloudflare/src/index.ts, docker/cloudflare/test/index.test.ts]
---

## Symptom and diagnosis

The database contained one owner, yet public OAuth discovery returned HTTP 403 with “Owner setup pending.” The site health check still returned 200. The Worker learns about ownership through the same PHP subprocess that checks the publishing schedule. An owner check failure can therefore indicate a scheduling problem.

Cloudflare [exec processes](https://developers.cloudflare.com/containers/guides/execute-commands/) do not inherit the application environment from container startup. Local SQLite testing did not expose the production database environment dependency.

## Repair and safe retry

[4bc7f41](https://github.com/cdcore09/shoutrrr/commit/4bc7f41) uses the absolute PHP path, supplies the same environment including the database CA path, and awaits the first ownership refresh. An authorized setup retry checks the database before offering registration again. The original owner stayed intact.

The unclaimed deployment must reject anonymous registration. A local setup form sends a private key to `/_setup` via POST to obtain a short-lived secure cookie. The Worker strips the cookie before proxying the request. Once an owner exists, a successful refresh records the claimed state. Leave public registration disabled.

Verify using the public hostname without the setup cookie. The login page and OAuth discovery should return 200, registration should redirect to login, and an unauthenticated MCP POST should return a bearer challenge. An anonymous health check alone cannot prove these conditions.

# Related Concepts
- [Why a valid Codex grant ended with a response_type error](codex-oauth-callback.md): Check consent redirects only after discovery is publicly reachable.
