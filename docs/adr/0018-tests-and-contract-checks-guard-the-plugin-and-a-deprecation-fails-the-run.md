---
id: wedocs-adr-0018
title: "Tests and contract checks guard the plugin and a deprecation fails the run"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: architecture
areas: [architecture, tests]
related: [wedocs-adr-0002, wedocs-adr-0003, wedocs-adr-0007, wedocs-adr-0012, wedocs-adr-0017, wedocs-adr-0023]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/tests
  - wedocs/phpunit.xml.dist
  - wedocs/phpcs.xml.dist
  - wedocs/tests/contracts
  - wedocs/tests/js
  - wedocs/tests/e2e-playwright
  - wedocs/tests/support/class-wedocs-process-guard.php
  - wedocs/.github/workflows/phpunit.yml
trade_off: "A change takes longer to get through, and a mistake is found before a site finds it."
risk: "A test that is skipped, or a run that ends early without a result, looks like a pass."
last_verified: 2026-12-30
---

# Tests and contract checks guard the plugin and a deprecation fails the run

Status: Accepted

## Summary

Four kinds of checks guard weDocs: PHP tests, tests of the admin and site scripts, tests in a real browser, and scripts that compare names and layers. A PHP deprecation counts as a failure.

## Context

2.6.6 had four files with PHP tests. A rewrite without tests keeps old behaviour only by luck. So 3.0.0 has its behaviour written down as tests.

## Rule

- **[Free]** The PHP tests are the files `tests/test-*.php`. They run in a real WordPress with a database. `free:phpunit.xml.dist` turns notices, warnings and deprecations into failures, and also fails on a skipped or a risky test.
- **[Free]** `free:tests/support/class-wedocs-process-guard.php::WeDocs_Process_Guard` makes the run fail when PHP ends before the result is printed.
- **[Free]** `free:.github/workflows/phpunit.yml` runs them with PHP 8.0 and 8.6 after a full build, for every pull request that changes more than Markdown files.
- **[Free]** Tests with `security` in their name hold the rules on access. `free:tests/test-security-route-registry.php::passes()` asks WordPress for every route and tries it as a visitor and as three low roles.
- **[Free]** Tests with `roles` in their name have a table of roles and expected answers for each route.
- **[Free]** The tests of the scripts are in `tests/js` and run with `pnpm run test:admin`. `free:tests/js/source-rules.test.ts` also reads the source and checks the layers of the app.
- **[Free]** The browser tests are in `tests/e2e-playwright/tests`, in folders by topic: docs, faq, frontend, paging, settings, setup and shortcodes.
- **[Free]** `free:tests/contracts/architecture.php` checks the layers of the PHP code. A PHP test calls it, so it runs with the others.
- **[Free]** `free:tests/contracts/contracts.php` and `free:tests/contracts/runtime.php` compare public names with those of 2.6.6. See ADR 0007.
- **[Free]** The code style is checked for each pull request, and only on lines it changed: `free:bin/phpcs-changed-lines.php`. Errors fail, warnings do not.

## Settings that change it

None. The rule holds for every change.

## Worked example

A developer adds a route that lists comments and forgets to think about visitors. The route test finds a new address that a visitor may read and that is not in its list, and fails with the name of the route. The developer either adds a check or puts the route on the list on purpose, where a reviewer sees it.

## Edge cases

- The browser tests in GitHub run only in a fork and not in the main repository, because they start a WordPress for each group.
- The PHP tests need the built files. Without them the run stops with a sentence that says what to do.
- The case of a PHP version below the limit needs an old PHP and is run by hand.
- A test that ends the request, for example with a JSON answer, gets an exception in its place and goes on.

## Why

A deprecation of today is a fatal error of the next PHP version, and sites log it on every page. A skipped test is a test that nobody misses until it is needed. Lists of open routes and allowed removals turn a silent change into a line in a review.

## Consequences and risks

- A new route, hook name or block needs its entry in the right list.
- The tests of the browser need marks in the markup. Attributes with the name `data-testid` are part of the templates and must stay.

## Recommendations

Run the tests of the scripts and the comparison of the public names in GitHub too.

## Known gaps

No workflow runs `pnpm run test:admin`, the type check or `contracts.php`. They are commands to run by hand. The coverage of the lines is not measured.

## Rules for agents

- Do write a test that fails without your change.
- Do run the tests of the area you changed and `php tests/contracts/architecture.php` before you hand over.
- Do add an open route to the list in the route test only with a limit and a check of the doc.
- Do not skip a test, and do not weaken an expectation to get a green run.

## Related

ADR 0002, ADR 0003, ADR 0007, ADR 0012, ADR 0017, ADR 0023. Reference pages: [build, release and tests](reference/build-release-and-tests.md), [the security model](reference/security-model.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
