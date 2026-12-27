# Repository map

Use this map to find the code, tests, documentation and workflows for the
`cordero` branch of `cdcore09/shoutrrr`.

| Area                      | Entry points                                                                                  |
| ------------------------- | --------------------------------------------------------------------------------------------- |
| Laravel and the HTTP API  | `app/`, `config/`, `database/`, `routes/`, `tests/`                                           |
| MCP and consent           | `routes/ai.php`, `app/Mcp/`, `resources/views/oauth/`                                         |
| React and Inertia         | `resources/js/`, `resources/css/`, `vite.config.ts`                                           |
| Container                 | `Dockerfile`, `docker/supervisord.conf`, `docker/worker-command.sh`                           |
| Worker and Durable Object | `docker/cloudflare/cloudflare.config.ts`, `docker/cloudflare/src/`, `docker/cloudflare/test/` |
| Repository tooling        | `pixi.toml`, `pixi.lock`, `.pre-commit-config.yaml`, `.devcontainer/`                         |
| Project memory            | `knowledge/` and `.agents/skills/okf-memory/`                                                 |

The development container provides the template's Pixi environment and agent
CLIs. Use the root Dockerfile for the production runtime. The app uses Composer
and Bun. The Worker has its own Bun lockfile. Each imported skill under
`.claude/skills/` links to its counterpart in `.agents/skills/`. Existing
Laravel skills remain in their original locations.

The GitHub workflows check app tests, linting and security on `cordero` and the
upstream branches. The Copilot environment uses the same Pixi release as the
development container. Zizmor reports workflow findings. The release workflow
publishes GHCR images on a published release or manual dispatch. Cloudflare
deployment is separate. A Git push does not update production.
