---
name: release
description: Use for a requested versioned release of the Shoutrrr fork.
---

# Release

1. Confirm the intended version, target commit on `cordero`, and release
   destination. Check existing tags and inspect the changes since the base
   release. Keep upstream tags intact.
2. Check the working tree, local branch and remote. Run the project and
   application checks in CONTRIBUTING.md for the affected components.
3. Prepare release notes covering changes, migrations, compatibility and
   rollback. Use `.github/release.yml` for the categories.
4. When publication is requested, target `cdcore09/shoutrrr` explicitly.
   Publishing a GitHub release triggers `.github/workflows/release.yml` to push
   container images. Verify the run and resulting artifacts.
5. A Cloudflare deployment requires a separate deployment from
   `docker/cloudflare/`. Consult `pixi run okf search "deployment"` before
   performing one. Keep secret files outside the repository.
