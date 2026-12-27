---
type: Fact
title: Separate deployment access from publishing access
description: "The Cloudflare CLI, Cloudflare MCP, Shoutrrr MCP and PlanetScale CLI have distinct authorization and verification steps."
tags: [claude, chatgpt, codex, cloudflare, planetscale, oauth]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [routes/ai.php, docker/cloudflare/cloudflare.config.ts]
---

## Snapshot from 2026-12-27

| Client | What was verified |
| --- | --- |
| Cloudflare CLI | The project CLI authenticated through a browser callback after device requests expired. It deployed the Worker. |
| Cloudflare MCP in Codex | The user-level server at `https://mcp.cloudflare.com/mcp` reported enabled with OAuth. The Cloudflare skills inventory was checked. |
| Shoutrrr MCP in Codex | The writing project reported enabled with OAuth, and the application recorded a workspace grant. |
| PlanetScale CLI | The authenticated CLI provisioned application access and verified migrations. |
| Claude Desktop and Claude Code | Setup links were prepared for Cloudflare and Shoutrrr. Both account connections still needed verification at handoff. |
| ChatGPT | A private plugin pointing to Cloudflare's official MCP endpoint was created. User consent and use in the desktop app were unverified. |

## Reconnect deliberately

Use the [Cloudflare guide](https://developers.cloudflare.com/agent-setup/prompt.md) for the current agent. The browser callback option `cf auth login --no-device` worked on a local machine. Check the selected account and permissions with `cf auth whoami`. The CLI's deployment permissions did not include live Worker observability. A denied log request did not establish an application outage.

For Claude, use the verified Cloudflare connector and the custom Shoutrrr MCP URL on the same account used in Desktop and Code. Review consent separately. Check the [Claude connector instructions](https://code.claude.com/docs/en/mcp) before adding a second local entry that could mask an account connector.

A plugin manifest, an installed skill, a successful CLI login and a working OAuth grant are different checkpoints. Verify each target client independently. Refresh this dated status after new approvals.

# Related Concepts
- [Why a valid Codex grant ended with a response_type error](../bugs/codex-oauth-callback.md): Use this diagnosis when approval never reaches the local client.
