---
id: wedocs-adr-readme
title: "Architecture decision records of weDocs"
status: Accepted
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
areas: [overview]
last_verified: 2026-12-30
---

# Architecture decision records of weDocs

This folder says which rules weDocs 3.0.0 follows and why. It is written for people who change the plugin, and for coding agents. Nothing in it is needed to run weDocs.

## What is in here

| Place | What it holds |
|---|---|
| `0001` to `0020` | How the plugin is built: boot, layers, REST, admin app, site, build, tests |
| `0021` to `0067` | What the plugin does: docs, access, docs home, doc page, search, FAQ, AI, other plugins |
| [Reference pages](reference/README.md) | How the parts work together, by topic |
| [Decisions index](decisions-index.md) | All records in one list |

## The version

The records describe weDocs 3.0.0 at commit `7bc2e39c`. "Before" means 2.6.6. Most rules were decided while the plugin was rewritten and were written down afterwards. The status of such a record says "retroactive". When the code and a record differ, the code is right and the record needs a correction.

## How to read a record

1. **Summary** says the rule in a few sentences.
2. **Rule** has the details. Each line names the place in the code, such as `free:includes/Services/DocAccess.php::can_read()`. [How to read a citation](reference/README.md) explains the form.
3. **Settings that change it** and **Edge cases** say when it looks different.
4. **Why** and **Consequences and risks** say what a change would cost.
5. **Known gaps** are things that are missing or not proved. They are not hidden rules.
6. **Rules for agents** are short orders for whoever edits this area.

A line with **[Free] new look** or **[Free] classic look** is true for one of the two looks of the admin only. ADR 0009 explains why there are two.

## Start here by task

| You want to | Read first | Then |
|---|---|---|
| Understand the whole plugin | [The whole system](reference/overview.md) | ADR 0001, ADR 0002 |
| Add a class or a service | ADR 0001, ADR 0002 | [Bootstrap and container](reference/bootstrap-and-container.md) |
| Add or change a REST route | ADR 0003 | [REST and permissions](reference/rest-and-permissions.md) |
| Change who may read or edit | ADR 0022, ADR 0023, ADR 0026 | [The security model](reference/security-model.md) |
| Fix a security report | [The security model](reference/security-model.md) | ADR 0003, ADR 0020 |
| Add a screen to the admin | ADR 0008, ADR 0010 | [The admin app](reference/admin-app.md) |
| Add a setting | ADR 0011 | ADR 0051, [every setting](reference/settings.md) |
| Change the docs home | ADR 0030, ADR 0031, ADR 0012 | [The site frontend](reference/site-frontend.md) |
| Add a template | ADR 0014 | ADR 0031, ADR 0033 |
| Change the page of a doc | ADR 0013, ADR 0033, ADR 0034 | ADR 0044 |
| Change styles on the site | ADR 0015 | ADR 0035, ADR 0037 |
| Find out why a theme draws something else | ADR 0016 | ADR 0034 |
| Change the search | ADR 0039 | ADR 0023 |
| Change votes, views or messages | ADR 0040, ADR 0041, ADR 0042 | [Data and stores](reference/data-and-stores.md) |
| Work on the AI | ADR 0047 | ADR 0020 |
| Change stored data | ADR 0006 | [Upgrades and guards](reference/upgrades-and-guards.md) |
| Rename or remove a hook | ADR 0007 | [every hook](reference/hooks.md) |
| Write an add-on | ADR 0019 | ADR 0005, ADR 0007 |
| Make a release | ADR 0017 | [Build, release and tests](reference/build-release-and-tests.md) |

## Index

A script fills this list from the records.

<!-- index:start -->
### Architecture decisions

| No | Title | Status | Look |
|---|---|---|---|
| 0001 | [One container starts every service and a service adds its hooks in one method only](0001-one-container-starts-every-service-and-a-service-adds-its-hooks-in-one-method-only.md) | Accepted | both |
| 0002 | [A controller asks a service and a service asks a store and only a store touches the data](0002-a-controller-asks-a-service-and-a-service-asks-a-store-and-only-a-store-touches-the-data.md) | Accepted | both |
| 0003 | [Every route of weDocs lives in one namespace behind a named permission check](0003-every-route-of-wedocs-lives-in-one-namespace-behind-a-named-permission-check.md) | Accepted | both |
| 0004 | [weDocs does not load below its lowest PHP and WordPress versions and switches itself off](0004-wedocs-does-not-load-below-its-lowest-php-and-wordpress-versions-and-switches-itself-off.md) | Accepted | both |
| 0005 | [weDocs and its Pro add-on run only as a matching pair](0005-wedocs-and-its-pro-add-on-run-only-as-a-matching-pair.md) | Accepted | both |
| 0006 | [Data of an older weDocs keeps its shape and an update runs only the steps that are needed](0006-data-of-an-older-wedocs-keeps-its-shape-and-an-update-runs-only-the-steps-that-are-needed.md) | Accepted | both |
| 0007 | [PHP hooks are a promise and a contract check guards every public name](0007-php-hooks-are-a-promise-and-a-contract-check-guards-every-public-name.md) | Accepted | both |
| 0008 | [The admin is one app on one page and every screen has an address of its own](0008-the-admin-is-one-app-on-one-page-and-every-screen-has-an-address-of-its-own.md) | Accepted | both |
| 0009 | [Two looks of the admin are kept on two branches and only the admin source and the tests differ](0009-two-looks-of-the-admin-are-kept-on-two-branches-and-only-the-admin-source-and-the-tests-differ.md) | Accepted (open: one look is dropped before the release) | both |
| 0010 | [The admin is built from one shared kit and an add-on uses that kit from the running app](0010-the-admin-is-built-from-one-shared-kit-and-an-add-on-uses-that-kit-from-the-running-app.md) | Accepted | both |
| 0011 | [A setting is described once in PHP and the screen draws itself from that](0011-a-setting-is-described-once-in-php-and-the-screen-draws-itself-from-that.md) | Accepted | both |
| 0012 | [PHP prints the whole first screen of the site and React takes it over](0012-php-prints-the-whole-first-screen-of-the-site-and-react-takes-it-over.md) | Accepted | both |
| 0013 | [A single doc page is drawn in PHP and a template file of the theme wins](0013-a-single-doc-page-is-drawn-in-php-and-a-template-file-of-the-theme-wins.md) | Accepted | both |
| 0014 | [A template is a class with a stylesheet of its own and an add-on can add one](0014-a-template-is-a-class-with-a-stylesheet-of-its-own-and-an-add-on-can-add-one.md) | Accepted | both |
| 0015 | [Site styles stay inside weDocs and never restyle the theme](0015-site-styles-stay-inside-wedocs-and-never-restyle-the-theme.md) | Accepted | both |
| 0016 | [A template file in the theme turns React off for that part](0016-a-template-file-in-the-theme-turns-react-off-for-that-part.md) | Accepted | both |
| 0017 | [Built files are never in the repository and a package is checked before it ships](0017-built-files-are-never-in-the-repository-and-a-package-is-checked-before-it-ships.md) | Accepted | both |
| 0018 | [Tests and contract checks guard the plugin and a deprecation fails the run](0018-tests-and-contract-checks-guard-the-plugin-and-a-deprecation-fails-the-run.md) | Accepted | both |
| 0019 | [An add-on extends weDocs only through hooks and published names](0019-an-add-on-extends-wedocs-only-through-hooks-and-published-names.md) | Accepted | both |
| 0020 | [A secret never goes to the browser and an error tells nothing about the inside](0020-a-secret-never-goes-to-the-browser-and-an-error-tells-nothing-about-the-inside.md) | Accepted | both |

### Business rules

| No | Title | Status | Look |
|---|---|---|---|
| 0021 | [A doc a section and an article are posts of one type told apart by their level](0021-a-doc-a-section-and-an-article-are-posts-of-one-type-told-apart-by-their-level.md) | Accepted (retroactive: documents existing code) | both |
| 0022 | [A doc can be read when it and every doc above it is published or readable for the user](0022-a-doc-can-be-read-when-it-and-every-doc-above-it-is-published-or-readable-for-the-user.md) | Accepted | both |
| 0023 | [A closed doc stays out of every list search feed sitemap and link of the site](0023-a-closed-doc-stays-out-of-every-list-search-feed-sitemap-and-link-of-the-site.md) | Accepted | both |
| 0024 | [A doc with a password shows its title and nothing of its text until the password is given](0024-a-doc-with-a-password-shows-its-title-and-nothing-of-its-text-until-the-password-is-given.md) | Accepted | both |
| 0025 | [A doc goes to Trash with everything in it and comes back the same way](0025-a-doc-goes-to-trash-with-everything-in-it-and-comes-back-the-same-way.md) | Accepted (retroactive: documents existing code) | both |
| 0026 | [Administrators and editors work on the docs and each doc is asked for its own rights](0026-administrators-and-editors-work-on-the-docs-and-each-doc-is-asked-for-its-own-rights.md) | Accepted | both |
| 0027 | [The order of the docs is stored on each doc and a window that is out of date moves nothing](0027-the-order-of-the-docs-is-stored-on-each-doc-and-a-window-that-is-out-of-date-moves-nothing.md) | Accepted | both |
| 0028 | [The list of docs can rename move and publish an entry without opening the editor](0028-the-list-of-docs-can-rename-move-and-publish-an-entry-without-opening-the-editor.md) | Accepted | both |
| 0029 | [A doc or a section can have an icon that is stored as a name from a fixed list](0029-a-doc-or-a-section-can-have-an-icon-that-is-stored-as-a-name-from-a-fixed-list.md) | Accepted | both |
| 0030 | [The docs home is a shortcode or a block and one parameter list decides what it holds](0030-the-docs-home-is-a-shortcode-or-a-block-and-one-parameter-list-decides-what-it-holds.md) | Accepted (retroactive: documents existing code) | both |
| 0031 | [The docs home has four looks and each look follows only its own options](0031-the-docs-home-has-four-looks-and-each-look-follows-only-its-own-options.md) | Accepted | both |
| 0032 | [Help desk is made of parts that an owner switches on for the site or for one page](0032-help-desk-is-made-of-parts-that-an-owner-switches-on-for-the-site-or-for-one-page.md) | Accepted | both |
| 0033 | [The page of a doc has three looks that share one markup](0033-the-page-of-a-doc-has-three-looks-that-share-one-markup.md) | Accepted | both |
| 0034 | [A theme or an owner decides whether PHP blocks or Elementor draw the page of a doc](0034-a-theme-or-an-owner-decides-whether-php-blocks-or-elementor-draw-the-page-of-a-doc.md) | Accepted (retroactive: documents existing code) | both |
| 0035 | [The docs fill the window or keep a width that the owner chooses while the theme keeps the rest](0035-the-docs-fill-the-window-or-keep-a-width-that-the-owner-chooses-while-the-theme-keeps-the-rest.md) | Accepted | both |
| 0036 | [The header the footer and the page title of the theme can be left out on the pages of docs](0036-the-header-the-footer-and-the-page-title-of-the-theme-can-be-left-out-on-the-pages-of-docs.md) | Accepted | both |
| 0037 | [The colours of the docs follow a pick or the theme and the text on them stays readable](0037-the-colours-of-the-docs-follow-a-pick-or-the-theme-and-the-text-on-them-stays-readable.md) | Accepted | both |
| 0038 | [The list beside an article can be made wider and becomes a drawer on a small screen](0038-the-list-beside-an-article-can-be-made-wider-and-becomes-a-drawer-on-a-small-screen.md) | Accepted | both |
| 0039 | [A search of the docs shows only what the reader may read with a short piece around the words](0039-a-search-of-the-docs-shows-only-what-the-reader-may-read-with-a-short-piece-around-the-words.md) | Accepted | both |
| 0040 | [A reader votes once on a doc and every vote counts for everybody to see](0040-a-reader-votes-once-on-a-doc-and-every-vote-counts-for-everybody-to-see.md) | Accepted | both |
| 0041 | [The dashboard counts what readers do and not who they are](0041-the-dashboard-counts-what-readers-do-and-not-who-they-are.md) | Accepted | both |
| 0042 | [A message from a reader goes by mail to the owner and never to an address from the request](0042-a-message-from-a-reader-goes-by-mail-to-the-owner-and-never-to-an-address-from-the-request.md) | Accepted | both |
| 0043 | [FAQ are questions in groups that a page shows with one shortcode or block](0043-faq-are-questions-in-groups-that-a-page-shows-with-one-shortcode-or-block.md) | Accepted (retroactive: documents existing code) | both |
| 0044 | [Around the text of a doc stand the parts that lead on and each has a rule of its own](0044-around-the-text-of-a-doc-stand-the-parts-that-lead-on-and-each-has-a-rule-of-its-own.md) | Accepted (retroactive: documents existing code) | both |
| 0045 | [Every doc also answers as Markdown under the same reading rules as its page](0045-every-doc-also-answers-as-markdown-under-the-same-reading-rules-as-its-page.md) | Accepted | both |
| 0046 | [The browser may load the next doc before the click and that load changes nothing](0046-the-browser-may-load-the-next-doc-before-the-click-and-that-load-changes-nothing.md) | Accepted | both |
| 0047 | [AI writes only with the key of the site and only what a person asks for](0047-ai-writes-only-with-the-key-of-the-site-and-only-what-a-person-asks-for.md) | Accepted | both |
| 0048 | [BetterDocs articles move into one doc with a section for each category](0048-betterdocs-articles-move-into-one-doc-with-a-section-for-each-category.md) | Accepted (retroactive: documents existing code) | both |
| 0049 | [Elementor gets widgets for the parts of the docs and one ready template for the page](0049-elementor-gets-widgets-for-the-parts-of-the-docs-and-one-ready-template-for-the-page.md) | Accepted (retroactive: documents existing code) | both |
| 0050 | [A doc can be for Dokan vendors only and then shows in their dashboard and nowhere else](0050-a-doc-can-be-for-dokan-vendors-only-and-then-shows-in-their-dashboard-and-nowhere-else.md) | Accepted (retroactive: documents existing code) | both |
| 0051 | [The settings show a live preview and nothing changes on the site before it is saved](0051-the-settings-show-a-live-preview-and-nothing-changes-on-the-site-before-it-is-saved.md) | Accepted | both |
| 0052 | [Without the Pro add-on its features are named in the admin and never shown to readers](0052-without-the-pro-add-on-its-features-are-named-in-the-admin-and-never-shown-to-readers.md) | Accepted | both |
| 0053 | [The address of an article holds its doc and its section and there is no archive](0053-the-address-of-an-article-holds-its-doc-and-its-section-and-there-is-no-archive.md) | Accepted (retroactive: documents existing code) | both |
| 0054 | [The docs can be read in any language in both directions and without a mouse](0054-the-docs-can-be-read-in-any-language-in-both-directions-and-without-a-mouse.md) | Accepted | both |
| 0055 | [Data about the use of a site is sent only after an administrator agrees](0055-data-about-the-use-of-a-site-is-sent-only-after-an-administrator-agrees.md) | Accepted (retroactive: documents existing code) | both |
| 0056 | [The settings know which pages show the docs and can put a shortcode on a page](0056-the-settings-know-which-pages-show-the-docs-and-can-put-a-shortcode-on-a-page.md) | Accepted | both |
| 0057 | [The browser of a reader keeps only what the reader did and nothing for tracking](0057-the-browser-of-a-reader-keeps-only-what-the-reader-did-and-nothing-for-tracking.md) | Accepted | both |
| 0058 | [Every open request has a limit for one address and a full limit answers 429](0058-every-open-request-has-a-limit-for-one-address-and-a-full-limit-answers-429.md) | Accepted | both |
| 0059 | [The first activation makes a page for the docs gives the rights and opens weDocs once](0059-the-first-activation-makes-a-page-for-the-docs-gives-the-rights-and-opens-wedocs-once.md) | Accepted (retroactive: documents existing code) | both |
| 0060 | [Three themes get a wrapper of their own and every other theme gets the general one](0060-three-themes-get-a-wrapper-of-their-own-and-every-other-theme-gets-the-general-one.md) | Accepted (retroactive: documents existing code) | both |
| 0061 | [The list of docs that WordPress has stays open beside the screen of weDocs](0061-the-list-of-docs-that-wordpress-has-stays-open-beside-the-screen-of-wedocs.md) | Accepted (retroactive: documents existing code) | both |
| 0062 | [Blocks load their stylesheets only where they stand and a block about a doc says so elsewhere](0062-blocks-load-their-stylesheets-only-where-they-stand-and-a-block-about-a-doc-says-so-elsewhere.md) | Accepted | both |
| 0063 | [Docs have tags of their own that lead across sections](0063-docs-have-tags-of-their-own-that-lead-across-sections.md) | Accepted (retroactive: documents existing code) | both |
| 0064 | [weDocs talks to another server only for a reason that is on this list](0064-wedocs-talks-to-another-server-only-for-a-reason-that-is-on-this-list.md) | Accepted | both |
| 0065 | [The docs screen loads every doc once and lets a user look at it in three ways](0065-the-docs-screen-loads-every-doc-once-and-lets-a-user-look-at-it-in-three-ways.md) | Accepted | both |
| 0066 | [A single block draws one part of the docs and its author sets how it looks](0066-a-single-block-draws-one-part-of-the-docs-and-its-author-sets-how-it-looks.md) | Accepted (retroactive: documents existing code) | both |
| 0067 | [Every block with a text offers the fonts of WordPress and all its text follows](0067-every-block-with-a-text-offers-the-fonts-of-wordpress-and-all-its-text-follows.md) | Accepted | both |
<!-- index:end -->

## Words used here

| Word | Meaning |
|---|---|
| Doc | An entry at the top of the tree, a post of the type `docs` without a parent |
| Section | An entry right below a doc |
| Article | An entry below a section |
| Closed doc | A doc that this user may not read, because it or a doc above it is not published for them |
| Docs home | The page with the list of all docs |
| Doc page | The page of one doc, section or article |
| Part | A piece of the site that PHP draws and React takes over, such as the docs home |
| Template | One way the docs home or a doc page looks. The owner chooses it |
| Template file | A PHP file in `templates` that a theme can replace |
| Look | One of the two designs of the admin |
| Board | The view of the admin with columns and cards |
| Store | In PHP the class that reads and writes the database. In the admin app the place that keeps the data of a screen |
| Service | A PHP class that holds rules |
| Controller | A PHP class that answers REST requests |
| Provider | A class that tells the container how to build others. With the AI: the company whose model is used |
| Start data | What PHP prints for the admin app: user, capabilities, addresses |
| Seam | A place where an add-on can hook in |
| Add-on | A plugin that builds on weDocs. "The Pro add-on" is the one of weDevs |
| Vendor doc | A doc that only vendors of Dokan see in their dashboard |

## How to add a record

1. Take the next free number. Write the title as one sentence that states the rule.
2. Name the file after the number and the title in small letters with hyphens.
3. Keep the sections and their order as in the other records.
4. Prove each rule with a place in the code. What cannot be proved goes to "Known gaps".
5. When a rule changes, write a new record that names the old one as superseded. Do not rewrite history in the old one.

_Verified against free `7bc2e39c` on 2026-12-30._
