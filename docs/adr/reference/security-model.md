---
id: wedocs-ref-security-model
title: "The security model"
status: Accepted
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
areas: [security, architecture]
last_verified: 2026-12-30
---

# The security model

The rules that keep closed docs closed and the site safe, in one place. Each one is written as what holds today. The records with the details are ADR 0002, ADR 0003, ADR 0020, ADR 0022, ADR 0023, ADR 0024 and ADR 0026.

## Who is who

| Group | May |
|---|---|
| Visitor | Read published docs, search, vote, send a message, ask for a summary |
| User with a low role | The same, and what an administrator opens for them |
| Editor | Write, publish, order and delete docs and questions, see the numbers, use the AI writer |
| Administrator | Everything, with settings, migration and updates |
| Vendor of Dokan | Read docs for vendors in the vendor dashboard |

## The rules

### Reading

- **[Free]** A doc is open only when it and every doc above it is published or readable for this user: `free:includes/Services/DocAccess.php::can_read()`.
- **[Free]** A closed doc is left out of pages, lists, search, feeds, the sitemap of WordPress, REST and previews on other sites: `free:includes/Services/DocVisibility.php::register_hooks()`.
- **[Free]** An address of a closed doc answers like one that does not exist: `::hide_single_doc()`.
- **[Free]** The model of a doc holds no text, so an answer built from it cannot give it away: `free:includes/Models/Doc.php::Doc`.

### Writing

- **[Free]** Every change of one doc asks `edit_post` with its ID, also in a request with many docs.
- **[Free]** Deleting a doc needs the right to edit everything that goes with it: `free:includes/REST/DocsController.php::delete_item_permissions_check()`.
- **[Free]** A new doc or a move is checked for its new place, in the routes of weDocs and in those of WordPress: `free:includes/Services/DocAccess.php::check_place()`.
- **[Free]** What the app hides is not a protection. The route decides.

### Input

- **[Free]** Every argument of a route has a schema. A setting is held against the schema of its field.
- **[Free]** An ID that is not a positive whole number refuses the request. It is not repaired.
- **[Free]** SQL with values is prepared, and only stores hold SQL.
- **[Free]** A text of the AI passes a list of allowed HTML before it is returned: `free:includes/Services/Ai/DocWriter.php::ALLOWED_HTML`.
- **[Free]** A picture for the AI must be a PNG, JPEG or WebP, and the user must own it or be an administrator: `free:includes/Services/Ai/Images.php::TYPES`, `::load()`.

### Output

- **[Free]** On the site every value goes through `free:includes/Frontend/Html.php::el()`, which escapes texts and addresses.
- **[Free]** Data for scripts is written as JSON with `<`, `>` and `&` turned into codes, so that it cannot end the script element.
- **[Free]** In the app, React escapes texts. HTML from the server is turned into text first.
- **[Free]** A tag name that a block or widget lets the owner choose must be on a list: `free:includes/functions.php::wedocs_sanitize_tag_name()`.
- **[Free]** An address that repeats what a visitor sent has its brackets coded, so that no shortcode starts in it: `::wedocs_escape_shortcodes()`.

### Requests

- **[Free]** Each admin-ajax action checks its nonce. REST uses the nonce of WordPress for users who are logged in.
- **[Free]** A page for visitors carries no REST nonce, because it can come from a cache: `free:includes/Frontend/Renderer.php::config()`.
- **[Free]** Everything a visitor can send or that costs money has a limit: `free:includes/Services/RateLimiter.php::hit()`. The numbers are in [REST and permissions](rest-and-permissions.md).
- **[Free]** The address of a visitor is the one the server sees. A header that the visitor can write is not trusted: `free:includes/functions.php::wedocs_get_client_ip()`.
- **[Free]** The receiver of a mail comes from the settings or the saved widget and never from the request: `free:includes/Services/FeedbackMail.php::send_help()`.
- **[Free]** The address of an AI provider comes from weDocs and never from the request: `free:includes/Services/Ai/Client.php::generate()`.

### Settings and secrets

- **[Free]** Settings are for administrators and for whom an add-on lets in. The groups that decide who gets access stay with administrators: `free:includes/Services/Settings.php::ADMIN_GROUPS`.
- **[Free]** A secret never goes to the browser: ADR 0020.
- **[Free]** A preview of settings works only with a nonce and for somebody who may save them: `free:includes/Services/DocTemplates.php::tried()`.

### Other servers

- **[Free]** The browser loads no script, style or font from another server. Two pages may open in a frame: an introduction video and the news. The build fails for anything else: `free:bin/sanitize-dist.mjs::ALLOWED`.
- **[Free]** The server calls an AI provider only when somebody uses the AI, and reads the offer of the day from a file of weDevs for administrators: `free:includes/Services/Promotion.php::current()`.
- **[Free]** Usage data is sent only after an administrator agrees: ADR 0055.

## What is stored about readers

| What | Where | How long |
|---|---|---|
| That an address voted on a doc, as a salted hash | Transient | 30 days, `wedocs_anonymous_vote_ttl` |
| That a browser saw a doc, as a hash of address and browser | Transient | 6 hours |
| How often an address called, as a hash | Transient | The window of the limit |
| The vote of a user who is logged in | Meta of the doc and of the user | Until it is deleted |
| A comment with a vote, with the IP address | Meta of the doc | The last 100 of each doc |
| Search words. The words of a search with a mail address, or with six digits or more in a row, are not kept | Table | 400 days after they were used last |

## How it is guarded

| Guard | What it finds |
|---|---|
| `free:tests/test-security-route-registry.php` | A new route that is open and not on the list |
| Tests with `roles` in their name | A role that gets another answer than the table says |
| `free:tests/test-security-hidden-doc-addresses.php` | An address that shows something of a closed doc |
| `free:tests/test-security-block-settings.php`, `free:tests/test-security-elementor-settings.php` | A setting of a block or widget that is printed as it is |
| `free:tests/test-security-settings.php` | A key in the data of a script |
| `free:tests/contracts/architecture.php` | A query outside of a store |
| `free:phpcs.xml.dist` | Output without escaping, on changed lines |

## Rules for agents

- Do check the object and not only the role: `edit_post` with the ID.
- Do ask `DocAccess` or `DocVisibility` before a doc leaves the server.
- Do add a limit to everything a visitor can send.
- Do escape where you print, for the place where it stands.
- Do not trust an ID, a role, an address or a price that the browser sends.
- Do not write a rule of access into a template, a block or a component.

## Known gaps

None that a site owner has to act on. The table above says what is stored about readers.

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
