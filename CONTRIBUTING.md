# Contributing to Shoutrrr

Thank you for your interest in contributing to **Shoutrrr**! This guide provides
step-by-step instructions to set up the project locally. Follow these guidelines
to get started.

Read our [Code of Conduct](CODE_OF_CONDUCT.md) to keep our community
approachable and respectable.

## Working on this fork

Base changes on `cdcore09/shoutrrr:cordero`. Keep upstream changes separate. Use
`pixi install --locked` to set up repository tools. See the
[application setup](README.md#development) for PHP and JavaScript dependencies.
Before running `composer ci:check`, run `bun install --frozen-lockfile` in both
the root and `docker/cloudflare`. Oxlint reads both TypeScript configurations.
In `docker/cloudflare`, run `bun run check` and `bun run test --run`. The
cold-start integration test needs Docker and disposable SQLite test settings.
Keep production settings out of test files.

Search project memory with `pixi run okf search "deployment"`. Record reusable
decisions with the [OKF skill](.agents/skills/okf-memory/SKILL.md), then run
`pixi run okf validate --strict --drift`. All project memory is public.

## Pull Requests

We welcome contributions! Please follow these guidelines when submitting a Pull
Request:

-   It may be helpful to review
    [this tutorial](https://www.dataschool.io/how-to-contribute-on-github/) on
    how to contribute to open source projects. A typical task workflow is:

    -   [Fork](https://docs.github.com/en/get-started/quickstart/fork-a-repo)
        the code repository specified in the task and
        [clone](https://docs.github.com/en/repositories/creating-and-managing-repositories/cloning-a-repository)
        it locally.
    -   Review the repo's README.md and CONTRIBUTING.md files to understand what
        is required to run and modify this code.
    -   Create a branch in your local repo to implement the task.
    -   Commit your changes to the branch and push it to the remote repo.
    -   Create a pull request, adding the task owner as the reviewer.

-   Please follow the
    [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/)
    naming for pull request titles.

Your contributions make this project better—thank you for your support! 🚀

## Development

### Prerequisites

#### Install Pixi

Pixi is used in this project to manage dependencies and environments and to set
up some convenient ways to run code and tools within those environments.

To get started, install [Pixi](https://pixi.sh/latest/) using either the
[instructions on their website](https://pixi.sh/latest/#installation), or the
commands below:

**macOS/Linux:**

```bash
curl -fsSL https://pixi.sh/install.sh | sh
```

The lockfile supports Apple Silicon and Linux on x86-64 and ARM64.

### Configure pre-commit

Use [pre-commit](https://pre-commit.com/) to check repository files locally.

#### Configure pre-commit to run on every commit

Then, once Pixi is installed, run the following command to set up pre-commit
checks on every commit

```
pixi run pre-commit-install
```

#### Manually run pre-commit on non-committed files

```
pixi run pre-commit
```

#### Manually run pre-commit on all files

```
pixi run pre-commit-all
```
