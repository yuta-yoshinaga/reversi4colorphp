# Reversi4colorPHP

## Overview

Reversi4colorPHP is a plain PHP four-color Reversi web application (black, white, blue, and red). `composer.json` requires `ext-mbstring` and configures PHPUnit for development tests. Static analysis and formatting tooling are not configured.

The page files (`index.html`, `manifest.json`, `js/`, `css/`, `images/`, and `fonts/`) are copied from [reversigo](https://github.com/yuta-yoshinaga/reversigo); the pinned version is in `.claude/scripts/shared-page.version`. Do not edit these files here: fix them in reversigo, then import with `bash .claude/scripts/shared-page.sh sync <tag>`. Only `index.html` differs: the script changes the startup line, title, descriptions and `og:image`, and adds the version to the addresses of scripts and styles. CI's Shared Page job checks the copy. Shared Page Update runs weekly and on demand, and opens a pull request from `chore/shared-page`; closing it skips that version.

The page sends POST requests to `scripts/Controller/index.php` for `setSetting`, `resume`, `reset`, `redraw`, `undo`, and `reversiPlay`. `ReversiWebController` interprets requests and coordinates `ReversiInteractor`, `ReversiJsonPresenter`, and `ReversiSession`; the interactor depends on the model and the output interface, while the JSON presenter implements that interface. `LayersTest` checks these dependency directions and keeps HTTP and session access at the controller boundary. The presenter returns delegate events as JSON `callbacks`: `ViewMsgDlg`, `DrawSingle`, `CurColMsg`, `CurStsMsg`, `Wait`, `LastMove`, `Moves`, and `GameResult`. What the page and the server say to each other is described in reversigo's `docs/page-server-contract.md`; this server speaks the older form with four colors (1 black, 2 white, 3 blue, 4 red). A tie for the most stones is a draw, except that a human against the CPU who does not share it has lost: `GameResult` then names the lowest color that shares it. `ReversiSetting::fromRequest()` validates incoming setting values and leaves invalid values at their defaults.

`ReversiSearch` chooses the move that wins the most random playouts. Its work per move is a fixed number of tried squares, halved after every three CPU moves within one reply, because one reply can hold more than 100 CPU moves when the human cannot move. The numbers are a third to a half of the Java version’s: Render gives this service about a tenth of a CPU. Measure strength and reply time again before changing them.

The page keeps the settings in `localStorage` as `appSetting-php4color` and the record against the CPU as `record-php4color`. `ReversiPlay::__sleep()` defines what is saved in the PHP session; review it when adding properties. Model classes are `ReversiPlay` (turns and the weak and normal CPU), `ReversiSearch` (random playouts for the strong and fairly strong CPU), `Reversi` (board rules), `ReversiAnz` (analysis values), `ReversiSetting`, `ReversiConst`, `ReversiPoint`, `ReversiHistory`, and `Delegate`.

## Commands and tests

```sh
bash .claude/scripts/composer.sh install
bash .claude/scripts/lint.sh
bash .claude/scripts/run-tests.sh
bash .claude/scripts/coverage.sh  # line coverage; output in coverage/html
for t in .claude/hooks/*.test.sh .agents/hooks/*.test.sh; do bash "$t" || exit $?; done
bash scripts/shared-hooks.sh check
bash .claude/scripts/shared-page.sh check
PORT=8080 bash .claude/scripts/serve.sh
docker pull php:8.5-cli-alpine
bash .claude/scripts/container-test.sh  # requires Docker
```

Use `.claude/scripts/php.sh` as the PHP entry point. It uses host PHP when present, otherwise the local Docker image `php:8.5-cli-alpine`. It never pulls automatically; install that image with `docker pull php:8.5-cli-alpine`. If neither host PHP nor the image is available, it exits 127. To use another PHP image, set `REVERSI4COLORPHP_PHP_IMAGE=php:8.4-cli-alpine`.

Run `bash .claude/scripts/composer.sh install` first; when using Docker, first run `docker pull composer:2`. Run all tests with `bash .claude/scripts/run-tests.sh`; run one file with `bash .claude/scripts/run-tests.sh ReversiPlayTest.php`, or select tests by name with `--filter`. Add tests as `final class XxxTest extends TestCase` in `scripts/Test/XxxTest.php`; PHPUnit discovers them automatically. Write expected values directly instead of deriving them from application constants. Tests that use randomness must call `srand()` themselves. Warnings and tests without assertions fail.

`bash .claude/scripts/coverage.sh` runs the tests with PCOV, lists the uncovered lines per file, writes HTML to `coverage/html`, and fails when line coverage is below 80.00%. Coverage takes three to five minutes; the regular test run takes about 30 seconds. Without PHP with PCOV it uses the local image `reversi4colorphp-coverage`; build it once with `docker build -t reversi4colorphp-coverage - < .claude/scripts/coverage.Dockerfile`. CI runs it on PHP 8.5 in place of `run-tests.sh` and puts the table in the job summary. Line coverage does not show whether a test would notice a bug: use `mutation-proof` for that.

Make targets `test`, `lint`, `hooks-test`, `check`, `shared-page`, `coverage`, and `run` are optional aliases; Make may not be installed in every environment.

Hooks require `jq` and `python3`. Hook helper scripts run with `python3 -I`.

Run `git commit` as its own command, not after `cd` or `&&`: commit-time checks only inspect commands that start with `git commit`.

## Development rules

- Keep tests deterministic. CPU moves use `rand()`. Arrange board states directly with `Reversi::setMasuStsForcibly()` instead of relying on random play.
- The whole-game test `WholeGameTest` fixes the random seed with `srand()`.
- Preserve tab indentation, `///` comment headers, and each file's current line endings. Check line endings with `git ls-files --eol`; many PHP files use CRLF.
- `scripts/` contains application code. The only exceptions are `scripts/shared-hooks.sh` and `scripts/shared-hooks.conf`; put development helpers under `.claude/scripts/`.
- Files in `.claude/hooks/shared-hooks.manifest` must be exact copies of the corresponding files at the commit recorded in `scripts/shared-hooks.conf` in `repo-standards`. A mismatch fails CI. Fix shared hooks in `repo-standards`, then run `bash scripts/shared-hooks.sh sync <SHA>`. Put PHP-specific checks in `php-syntax-guard.sh`.
- API documentation is generated from `Doxygen/Doxyfile.doxy` by `.github/workflows/api-docs.yml` and published on every push to `develop`. It leaves out `scripts/Test`, and a class, member or parameter without a description fails the build, so give every new one a `/// @brief` line. Do not commit generated `_site/`. Published API documentation: https://yuta-yoshinaga.github.io/reversi4colorphp/
- CodeQL checks JavaScript and GitHub Actions; it does not support PHP.

## Git

The default branch and pull request target are `develop`. Render automatically deploys `master` to production `reversi4colorphp` from the Dockerfile, without waiting for CI results. `develop` is not deployed; the Container job in CI builds the same image and checks it on every pull request. Game state is stored in the PHP session. A cookie with the moves lets the server rebuild the game when a redeployment or 15 minutes without activity clears the session. When no game exists, `reset`, `redraw`, `undo` and `reversiPlay` return 409. `resume` continues an unfinished game when mode, type, player and board size match, and applies the other settings to it; otherwise it starts a new game. Requests from other sites get 403. The service uses these build filters: `Dockerfile`, `.dockerignore`, `index.html`, `manifest.json`, `js/**`, `css/**`, `images/**`, `fonts/**`, `scripts/Controller/**`, `scripts/Model/**`. Its health check path is `/`. If the Dockerfile copies a new path, update the build filters. Pushes and merges require explicit user instruction in the current session.

Use Conventional Commits: `<type>[optional scope]: <description>`.

The Renovate configuration is in `renovate.json`. It configures pull requests targeting `develop` on Mondays from 00:00 to 09:00 Asia/Tokyo, for versions at least seven days old. Automatic merging is disabled. Renovate tracks the Doxygen release tag in `.github/workflows/api-docs.yml` and groups its updates as `doxygen`; its pull request changes the release and `DOXYGEN_SHA256` together.

`GET /version` returns the deployed `RENDER_GIT_COMMIT` (or `unknown`) as plain text without caching or creating a session. `bash .claude/scripts/verify-deploy.sh <base-url> <commit-sha>` checks Render after deployment; its site file list must match the Render build filters. CI runs reversigo's live browser test through `.claude/scripts/browser-test.sh` after the container test.

Pull request checks cannot try the "release actions" Renovate group. A push to `master` runs `release-tag.yml`, which creates the next tag (without `v`, after 1.0.5) and a GitHub Release from the Conventional Commits since the last tag.

## Skill routing

- Pull request preparation and landing: `land-pr`.
- Mutation testing: `mutation-proof`.
- Review tests for assertions that can pass without checking behavior: `vacuous-test-hunter` agent.
- The PHP 8.5 CI job fails when line coverage is below 80%.
