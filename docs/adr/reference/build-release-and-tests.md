---
id: wedocs-ref-build-release-and-tests
title: "Build release and tests"
status: Accepted
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
areas: [build, release, tests]
last_verified: 2026-12-30
---

# Build release and tests

From a checkout to a checked package. The rules are ADR 0017 and ADR 0018.

## What you need

| Tool | Version | Where it is fixed |
|---|---|---|
| Node | 22.12 or newer | `package.json`, and `.nvmrc` for GitHub |
| pnpm | 10.8.1 | `packageManager` in `package.json` |
| PHP | 8.0 or newer | `composer.json` |
| Composer, WP-CLI, zip | any | `bin/build.sh` asks for them |

## Commands

| Command | What it does |
|---|---|
| `composer install` | PHP packages, also those for tests |
| `pnpm install` | JavaScript packages |
| `pnpm run build` | Everything into `assets/dist` |
| `pnpm run build:admin`, `pnpm run build:frontend`, `pnpm run build:classic` | One of the three builds |
| `pnpm run dev:admin`, `pnpm run dev:frontend` | Build again on each change |
| `pnpm run typecheck` | TypeScript, without output |
| `pnpm run test:admin` | Tests of the scripts |
| `node tests/js/css-scope.js` | Whether the built admin styles stay inside the app |
| `vendor/bin/phpunit` | PHP tests. Needs the test library of WordPress and a database |
| `php tests/contracts/architecture.php` | Layers of the PHP code |
| `php tests/contracts/contracts.php check` | Public names compared with 2.6.6 |
| `wp eval-file tests/contracts/runtime.php check` | Routes, shortcodes and post types compared with 2.6.6, on a site with only weDocs |
| `bash bin/build.sh` | A zip to test, in `dist-zip` |

## The three builds

| Build | Config | Source | Result |
|---|---|---|---|
| Classic | `free:webpack.config.js` | Blocks, block editor, old styles in LESS | `assets/dist/blocks`, `block.js`, `editor.js`, `frontend.css`, `print.css` |
| Admin | `free:webpack.admin.config.js` | `src/admin` | `app.js`, `vendor.js`, one file for each screen, `app.css` |
| Site | `free:webpack.frontend.config.js` | `src/frontend` | `site.js`, `site.css`, `single-doc.js`, one stylesheet for each template |

All three write into one folder, so none of them empties it. `pnpm run build` does this once before. Each script comes with a file that names what it needs from WordPress. Styles for right to left are made by the build.

## What `bin/build.sh` does

1. Looks for its tools and compares the version in four places.
2. Runs the build.
3. Copies the folders that ship into a temporary folder.
4. Installs the PHP packages without those for development.
5. With `--release`, writes the version into the `@since` lines.
6. Makes the file for translators.
7. Removes notes, source maps and hidden files. Licences stay.
8. Checks: files that must be there, files that must not be there, every block and every file named in the code, every PHP file, and that nothing of the build is missing.
9. Makes the zip.

## What GitHub runs

| Workflow | When | What |
|---|---|---|
| `free:.github/workflows/phpunit.yml` | Pull requests, and pushes to `develop` | Build and PHP tests with PHP 8.0 and 8.6 |
| `free:.github/workflows/phpcs.yml` | Pull requests with PHP files | Code style on changed lines |
| `free:.github/workflows/e2e-wedocs.yml` | Pull requests and pushes to `develop`, each week, by hand. Only in a fork | Browser tests in four groups |
| `free:.github/workflows/guard-build-untracked.yml` | Every pull request | No built files in git |
| `free:.github/workflows/deploy-org.yml` | A tag | Zip, release on GitHub, WordPress.org, comparison |
| `free:.github/workflows/main.yml` | A push to `master` | Text and pictures of the page on WordPress.org |

## The PHP tests

`free:tests/bootstrap.php` loads weDocs into the test library of WordPress, runs its activation and uses a block theme. Helpers are in `tests/support`:

| Helper | For |
|---|---|
| `free:tests/support/class-wedocs-security-testcase.php` | Users of each role, docs in each state |
| `free:tests/support/class-wedocs-ajax-testcase.php` | Requests to admin-ajax |
| `free:tests/support/class-wedocs-docs-api-testcase.php` and the ones for the FAQ, the AI, the settings and the feedback | Requests to the routes of an area |
| `free:tests/support/class-wedocs-visibility-testcase.php` | Trees with closed docs |
| `free:tests/support/fake-elementor.php`, `free:tests/support/fake-dokan.php`, `free:tests/support/fake-betterdocs.php` | Stand-ins for other plugins |

## The browser tests

Playwright starts with a setup that logs in. Then the specs by topic run, and last those with long lists. Elements are found by `data-testid`. A test plugin catches mails, so that nothing leaves the site.

## The preview without WordPress

`free:tests/js/preview/server.mjs` shows the built app with sample data in a browser. It is made for looking at a layout, also from right to left and with few capabilities.

## Differences between the two admin looks

Each branch has its own expectations in some tests of the scripts and of the browser. The PHP tests and the build are the same.

## Known gaps

- No workflow runs the tests of the scripts, the type check, the check of the admin styles or the comparison of the public names. They have to be run by hand.
- The browser tests use one browser, Chromium.
- PHP below the limit is tested by hand with an old PHP.

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
