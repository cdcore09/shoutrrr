---
type: Requirement
title: Use the publishing MCP server from the writing workspace
description: Keep the Shoutrrr client in the writing project and use workspace consent and write approval for scheduling.
tags: [mcp, writing, codex, oauth, social, scheduling]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [routes/ai.php, app/Mcp/Servers/ShoutrrrServer.php, app/Http/Middleware/CaptureMcpWorkspaceSelection.php]
---

## Purpose and scope

Use a writing session to develop posts and plan a week of content. The remote publishing server is `https://social.corderocore.com/mcp` over Streamable HTTP. Use the MCP URL, not the OAuth endpoint. Browser access and the publishing client use the same application.

The client entry lives in the separate writing project's `.codex/config.toml`. The deployment repository's existing development MCP settings stay independent. The writing project enables Shoutrrr with a 90-second startup timeout and `default_tools_approval_mode = "writes"`. Keep credentials in the client's secure login store. The authorized workspace and access level are selected at consent time.

## Working sequence

1. Confirm the intended workspace, connected channels and calendar timezone. Inspect existing scheduled content before drafting.
2. Review text, media, target accounts and publication times with the user. Obtain approval before scheduling or publishing. Verify scheduled entries through a read after a write.
3. Let server-side jobs handle later delivery. Closing the writing session does not cancel queued work.

The initial setup proved Codex authentication and the workspace grant. It did not establish that every social provider was connected or prove publication. No social post was created as a test.

# Related Concepts
- [Separate deployment access from publishing access](../facts/agent-connections.md): Separates the publisher from platform administration.
- [When the container wakes and scheduled posts run](../architecture/wake-and-publish.md): Scheduled delivery continues after the client session ends.
