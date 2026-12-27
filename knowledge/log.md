## 2026-12-27
* **Update**: Updated concept `bugs/clean-checkout-lint.md`.
* **Update**: Linked `bugs/clean-checkout-lint.md` to `facts/deployment-checklist.md` (Run the separate Worker checks before deployment.).
* **Update**: Linked `decisions/fork-maintenance.md` to `bugs/clean-checkout-lint.md` (Both Bun workspaces must be installed for fork CI.).
* **Creation**: Documented concept `bugs/clean-checkout-lint.md` (Root Oxlint needs both Bun workspaces).
* **Update**: Linked `decisions/fork-maintenance.md` to `start-here.md` (Maps the operational topics and the original verification boundary.).
* **Update**: Linked `facts/deployment-checklist.md` to `decisions/fork-maintenance.md` (Identifies the fork branch and its relationship to production.).
* **Update**: Linked `facts/deployment-checklist.md` to `bugs/owner-and-scheduler-environment.md` (Distinguishes application health from a successful owner check.).
* **Update**: Linked `facts/deployment-checklist.md` to `bugs/worker-secret-size.md` (Explains why a dry run can pass before an upload fails.).
* **Update**: Linked `facts/agent-connections.md` to `bugs/codex-oauth-callback.md` (Use this diagnosis when approval never reaches the local client.).
* **Update**: Linked `requirements/writing-workflow.md` to `architecture/wake-and-publish.md` (Scheduled delivery continues after the client session ends.).
* **Update**: Linked `requirements/writing-workflow.md` to `facts/agent-connections.md` (Separates the publisher from platform administration.).
* **Update**: Linked `bugs/codex-oauth-callback.md` to `requirements/writing-workflow.md` (Identifies the client scope and the expected workspace grant.).
* **Update**: Linked `bugs/owner-and-scheduler-environment.md` to `bugs/codex-oauth-callback.md` (Check consent redirects only after discovery is publicly reachable.).
* **Update**: Linked `bugs/worker-secret-size.md` to `architecture/cloudflare-runtime.md` (The Worker reconstructs the runtime settings from separate bindings.).
* **Update**: Linked `architecture/media-storage.md` to `facts/deployment-checklist.md` (Includes the storage checks that should follow a deployment.).
* **Update**: Linked `decisions/runtime-costs.md` to `decisions/managed-postgres.md` (The shared cluster is a separate cost from Worker usage.).
* **Update**: Linked `decisions/managed-postgres.md` to `bugs/owner-and-scheduler-environment.md` (The certificate path must also reach the scheduling process.).
* **Update**: Linked `architecture/wake-and-publish.md` to `bugs/owner-and-scheduler-environment.md` (The same subprocess checks upcoming jobs and ownership.).
* **Update**: Linked `architecture/wake-and-publish.md` to `decisions/runtime-costs.md` (The maintenance windows drive the baseline runtime estimate.).
* **Update**: Linked `architecture/cloudflare-runtime.md` to `architecture/media-storage.md` (Explains how uploaded files survive container replacement.).
* **Update**: Linked `architecture/cloudflare-runtime.md` to `decisions/managed-postgres.md` (Describes the application database and access model.).
* **Update**: Linked `architecture/cloudflare-runtime.md` to `architecture/wake-and-publish.md` (Explains the timer and queue behavior behind on-demand hosting.).
* **Creation**: Documented concept `start-here.md` (Shoutrrr operator guide).
* **Creation**: Documented concept `decisions/fork-maintenance.md` (Keep the deployment lineage and upstream branch separate).
* **Creation**: Documented concept `facts/deployment-checklist.md` (Deploy and verify a fork revision).
* **Creation**: Documented concept `facts/agent-connections.md` (Separate deployment access from publishing access).
* **Creation**: Documented concept `requirements/writing-workflow.md` (Use the publishing MCP server from the writing workspace).
* **Creation**: Documented concept `bugs/codex-oauth-callback.md` (Why a valid Codex grant ended with a response_type error).
* **Creation**: Documented concept `bugs/owner-and-scheduler-environment.md` (Owner setup stayed pending after registration).
* **Creation**: Documented concept `bugs/worker-secret-size.md` (Deployment failed because one Worker secret exceeded the size limit).
* **Creation**: Documented concept `architecture/media-storage.md` (Private R2 storage for persistent media).
* **Creation**: Documented concept `decisions/runtime-costs.md` (How to estimate the incremental hosting cost).
* **Creation**: Documented concept `decisions/managed-postgres.md` (Why the shared cluster uses PlanetScale Postgres).
* **Creation**: Documented concept `architecture/wake-and-publish.md` (When the container wakes and scheduled posts run).
* **Creation**: Documented concept `architecture/cloudflare-runtime.md` (How the on-demand Shoutrrr deployment works).
* **Creation**: Initialized OKF v0.2 knowledge bundle.
