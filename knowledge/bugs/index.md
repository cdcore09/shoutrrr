# Bugs
* [Deployment failed because one Worker secret exceeded the size limit](worker-secret-size.md) - Split the Passport private key out of the application JSON and restore it in the runtime environment before boot.
* [Owner setup stayed pending after registration](owner-and-scheduler-environment.md) - The scheduler subprocess needs explicit environment settings to read the same protected Postgres database as the running app.
* [Why a valid Codex grant ended with a response_type error](codex-oauth-callback.md) - The consent page must allow the specific dynamic loopback port used by the Codex OAuth callback.
* [Root Oxlint needs both Bun workspaces](clean-checkout-lint.md) - The lint job must install docker/cloudflare dependencies before running the root type-aware frontend check.
