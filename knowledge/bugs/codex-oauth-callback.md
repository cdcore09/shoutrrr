---
type: Bug
title: Why a valid Codex grant ended with a response_type error
description: The consent page must allow the specific dynamic loopback port used by the Codex OAuth callback.
tags: [oauth, codex, passport, csp, response_type, callback]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [docker/cloudflare/src/lifecycle.ts, docker/cloudflare/src/index.ts, docker/cloudflare/test/index.test.ts, app/Http/Middleware/SecurityHeaders.php, resources/views/oauth/authorize.blade.php]
---

## Distinguish a malformed request from a failed return trip

Opening `/oauth/authorize` without query parameters reproduces the missing `response_type` error. Codex had already sent `response_type=code`, state, PKCE and a redirect URI. The server had issued authorization codes after approval, but no access token existed. That evidence placed the failure between browser consent and token exchange. Adding a response type by hand cannot restore that flow.

## Deployment fix

The original form-action policy included HTTP localhost on port 8787. Codex used HTTP 127.0.0.1 with an ephemeral port and a callback path. The browser checks the redirect destination after a form POST. [7e7ca05](https://github.com/cdcore09/shoutrrr/commit/7e7ca05) extends form-action only for a successful HTML consent GET after Passport validates the request. It accepts a single matching loopback callback on an unprivileged port, preserves other directives, and marks the result private and non-cacheable.

Begin a fresh client login after deployment. Old tabs retain old policies and expired callback listeners. Review the workspace and access level on the consent screen. Verify the client reports OAuth and that its token is associated with the intended workspace. Never store complete authorization URLs, grants, cookies, codes or tokens in issues, logs or this bundle.

The successful retry produced a workspace-bound grant. The tests cover the allowed port and unrelated pages, wrong hosts, invalid paths and privileged ports.

# Related Concepts
- [Use the publishing MCP server from the writing workspace](../requirements/writing-workflow.md): Identifies the client scope and the expected workspace grant.
