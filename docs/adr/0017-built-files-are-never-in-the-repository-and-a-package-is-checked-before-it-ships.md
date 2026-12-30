---
id: wedocs-adr-0017
title: "Built files are never in the repository and a package is checked before it ships"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: architecture
areas: [architecture, build, release]
related: [wedocs-adr-0001, wedocs-adr-0004, wedocs-adr-0015, wedocs-adr-0018]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/bin/build.sh
  - wedocs/bin/check-package.php
  - wedocs/bin/sanitize-dist.mjs
  - wedocs/webpack.config.js
  - wedocs/webpack.admin.config.js
  - wedocs/webpack.frontend.config.js
  - wedocs/.github/workflows/deploy-org.yml
  - wedocs/.github/workflows/guard-build-untracked.yml
trade_off: "A checkout does not run before it is built, and in return a release always holds exactly what its source gives."
risk: "A zip without a built file or without a package stops the sites that install it."
last_verified: 2026-12-30
---

# Built files are never in the repository and a package is checked before it ships

Status: Accepted

## Summary

Scripts and styles are built from the source and are not in git. One script makes the release zip and refuses to do so when something is missing or something is in it that should not ship. After a release the package on WordPress.org is compared with it.

## Context

A plugin with a build can go out incomplete: a file that is missing from the zip is seen only on a site. The reasons are written at the top of `free:bin/check-package.php`.

## Rule

- **[Free]** Everything built is in `assets/dist`. The folder is ignored by git, and `free:.github/workflows/guard-build-untracked.yml` fails when somebody adds it.
- **[Free]** `pnpm run build` empties the folder and runs three builds: the blocks with the editor and the old styles, the admin app, and the site. Each has a webpack file of its own.
- **[Free]** The last step is `free:bin/sanitize-dist.mjs`. It fails when a built file loads a script, style, font or image from another server. `::ALLOWED` names the exceptions: a video and the page of news, both in a frame.
- **[Free]** `free:bin/build.sh` makes the zip. It stops when the version differs in `package.json`, the header, the constant or the stable tag of `readme.txt`.
- **[Free]** It works in a temporary copy, installs only the packages that are needed to run, makes the file for translators and packs the folders listed in `::FILES`. A new top folder has to be added there.
- **[Free]** With `--release` it also turns the placeholder `WEDOCS_SINCE` into the version.
- **[Free]** It stops when a file that must be there is missing, when a file for development would ship, when a PHP file does not parse and when a built file is not in the zip.
- **[Free]** `free:bin/check-package.php` reads the code of the package: every file it names and every block it registers must be there with all its files.
- **[Free]** A tag starts `free:.github/workflows/deploy-org.yml`: the same script, a release on GitHub with the zip, the upload to WordPress.org from the unpacked zip, and then a comparison of what WordPress.org gives out with that zip.

## Settings that change it

None. The rule holds for every release.

## Worked example

Somebody adds a block and registers it in PHP, but the build does not find its folder. `bin/build.sh` runs to the check of the package. It prints that the block is registered and missing, ends with an error, and there is no zip. Nothing reaches a site.

## Edge cases

- `lib/packages` is in git although it is third-party code, because it is made with a tool and changes only with a new version. The packages in `vendor` are not in git.
- Without `vendor` or `lib/packages` weDocs shows a notice and does not load. See ADR 0004.
- WordPress.org can need some minutes to offer a new version. The comparison tries for up to 15 minutes.
- Files that Subversion would leave out by their name are reported by the check of the package.
- Fonts of the admin app ship with weDocs, together with their licence.

## Why

A built file in git is out of date as soon as somebody forgets to build. The code itself knows best which files it needs, so the check asks the code. The comparison at the end is there because everything before it can be right and the package still wrong.

## Consequences and risks

- A developer has to run `composer install`, `pnpm install` and `pnpm run build` before the plugin starts.
- A new address of another server in a script needs a decision and an entry in the list of exceptions.

## Recommendations

None for 3.0.0.

## Known gaps

The check of the package finds only names that stand in the code as a whole. A name that is put together from pieces is not found.

## Rules for agents

- Do run `bash bin/build.sh` after a change of a webpack file, of a folder that ships or of a package.
- Do raise the version in all four places together.
- Do write `@since WEDOCS_SINCE` for new code.
- Do not commit anything in `assets/dist` or `dist-zip`.
- Do not load a file from another server.

## Related

ADR 0001, ADR 0004, ADR 0015, ADR 0018. Reference pages: [build, release and tests](reference/build-release-and-tests.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
