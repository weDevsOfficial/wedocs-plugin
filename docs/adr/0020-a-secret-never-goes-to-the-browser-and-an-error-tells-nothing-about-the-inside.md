---
id: wedocs-adr-0020
title: "A secret never goes to the browser and an error tells nothing about the inside"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: architecture
areas: [architecture, security, ai]
related: [wedocs-adr-0002, wedocs-adr-0003, wedocs-adr-0011, wedocs-adr-0022, wedocs-adr-0042, wedocs-adr-0047]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/Settings.php
  - wedocs/includes/Services/Ai/Client.php
  - wedocs/includes/functions.php
  - wedocs/includes/Admin/App.php
  - wedocs/src/admin/shared/utils/request.ts
  - wedocs/tests/test-security-settings.php
trade_off: "An administrator cannot read back a key and sees a general sentence instead of the raw error, and in return neither can anybody else."
risk: "A key in the source of a page or in an error message can be used by whoever reads it."
last_verified: 2026-12-30
---

# A secret never goes to the browser and an error tells nothing about the inside

Status: Accepted

## Summary

The key of an AI provider stays on the server. The browser is told only whether there is one. When something fails, the answer is a sentence of weDocs and not the text of the database, of the network or of the provider.

## Context

A key costs money when somebody else uses it. The settings screen and the block editor need to know whether a key exists, not what it is.

## Rule

- **[Free]** A setting of the type `secret` never leaves the server. `free:includes/Services/Settings.php::present()` gives a separate list that says for each secret whether it is set.
- **[Free]** A key is a value of the option `wedocs_settings`, like every other setting.
- **[Free]** A secret that is sent empty changes nothing. Only an explicit null removes it: `::sanitize()`.
- **[Free]** The data for the block editor passes `free:includes/functions.php::wedocs_get_ai_settings_for_frontend()`. It takes the keys out and adds `has_api_key`.
- **[Free]** Only `free:includes/Services/Ai/Client.php::key()` reads a key to use it. The request to the provider goes from server to server.
- **[Free]** The address of the provider comes from the list in weDocs and never from a request or a setting. A request can name only the provider and the model: `::generate()`.
- **[Free]** What a provider or the network says about a failure stays in the client. `::failure()` turns it into one of a few sentences, because the original can name the key, the account or the server.
- **[Free]** A doc that could not be saved answers with a sentence of weDocs, not with the message of the database: `free:includes/Services/DocTree.php::saved()`.
- **[Free]** A doc that does not exist and a doc that is closed give the same answer to somebody who counts a view: `free:includes/REST/AnalyticsController.php::count_view_permissions_check()`.
- **[Free]** The start data of the admin app holds the name shown for the user and no login name or e-mail address: `free:includes/Admin/App.php::boot_data()`.
- **[Free]** The app words an error of the server itself when the answer is no proper one: `free:src/admin/shared/utils/request.ts::normalizeError()`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| API key of a provider | `ai.providers.openai.api_key` and the same for `anthropic` and `google` | empty | Without a key the AI features of this provider are off |

## Worked example

An administrator saves a key and opens the settings again. The field is empty and says that a key is saved. The source of the page has no part of it. Later the key expires. An editor asks the AI for a text and reads: "Invalid OpenAI API key. Please check your API key in the AI settings." The answer of the provider, which could show a piece of the key, is not in the response.

## Edge cases

- The list of models a provider offers is kept for an hour under a name that holds a short hash of the key, so a new key gets a new list: `free:includes/Stores/AiModelStore.php::name()`.
- The status of a failed AI request is 500 on purpose. Some proxies replace the body of a 502 or 504.
- The site frontend prints the name and address of the reader into the page, but only of the reader who is logged in and looks at it.
- An uploaded picture that WordPress refuses answers with the words of WordPress.

## Why

What is not sent cannot be read. A field that shows dots still has the key in the page. A general sentence that says what to do next helps an editor more than a raw error does.

## Consequences and risks

- Support cannot read the original error of a provider from the screen. The status codes 401, 404 and 429 have sentences of their own.
- A new secret has to be described with the type `secret`. The type makes the difference, not the name.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do use the type `secret` for a key, a token or a password.
- Do answer with a sentence of weDocs and a status when a service fails.
- Do extend the tests in `tests/test-security-settings.php` when a script gets new data.
- Do not pass a message of the database, of `wp_remote_post()` or of a provider on to the browser.
- Do not print `wedocs_settings` or a group of it into a page.

## Related

ADR 0002, ADR 0003, ADR 0011, ADR 0022, ADR 0042, ADR 0047. Reference pages: [the security model](reference/security-model.md), [every setting](reference/settings.md), [REST and permissions](reference/rest-and-permissions.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
