# Decisions
* [Why the shared cluster uses PlanetScale Postgres](managed-postgres.md) - The fork uses a dedicated PostgreSQL database and app role on a shared PlanetScale cluster so the stock Laravel drivers and migrations work.
* [How to estimate the incremental hosting cost](runtime-costs.md) - Budget for a shared database cluster plus usage above the existing Workers plan allowances, including maintenance wakes.
* [Keep the deployment lineage and upstream branch separate](fork-maintenance.md) - Use cordero as the fork integration branch while preserving main and the original deploy/cloudflare history.
