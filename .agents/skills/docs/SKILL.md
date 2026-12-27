---
name: docs
description:
    Use for changes to Shoutrrr setup, operator or contributor documentation.
---

# Update documentation

1. Review the diff and identify what a reader must do differently.
2. Put user-facing setup in README.md, development steps in CONTRIBUTING.md and
   navigation in .agents/rules/repository-map.md.
3. Use the okf-memory skill for architecture, decisions and debugging history.
   Link to a concept when the rationale would otherwise be duplicated.
4. Verify paths, commands and relative links. Use example credentials only.
   Preserve the upstream setup paths and identify fork-specific behavior.
5. Stage the intended files and run `pixi run pre-commit-all`. Also run
   `pixi run okf validate --strict --drift` for project memory.
