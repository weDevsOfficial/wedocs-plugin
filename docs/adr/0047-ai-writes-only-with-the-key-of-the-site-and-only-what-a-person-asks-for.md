---
id: wedocs-adr-0047
title: "AI writes only with the key of the site and only what a person asks for"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [ai]
related: [wedocs-adr-0020, wedocs-adr-0024, wedocs-adr-0026, wedocs-adr-0045, wedocs-adr-0052, wedocs-adr-0058]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/Ai
  - wedocs/includes/Contracts/AiProviderInterface.php
  - wedocs/includes/REST/AiController.php
  - wedocs/includes/REST/AiSummaryController.php
  - wedocs/includes/Settings/SettingsFields.php
  - wedocs/includes/Services/Settings.php
  - wedocs/includes/functions.php
  - wedocs/src/editor
  - wedocs/tests/test-ai-rest-roles.php
  - wedocs/tests/test-ai-rest-routes.php
trade_off: "The owner chooses the provider and pays it directly, at the cost of getting a key first."
risk: "A route without a limit or a right would spend the money of the site."
last_verified: 2026-12-30
---

# AI writes only with the key of the site and only what a person asks for

Status: Accepted

## Summary

weDocs has no AI of its own. The owner stores the key of OpenAI, Anthropic or Google in the settings. People who may edit docs can then have a text written in the block editor. The key never leaves the server except in the request to that provider.

## Context

Writing a first draft and summing up a long text are work that a model does well. The feature was there in 2.6.6. In 3.0.0 it has routes of its own, limits and one place that knows the keys.

## Rule

- **[Free]** Providers are `openai`, `anthropic` and `google`: `free:includes/functions.php::wedocs_get_ai_provider_configs()`. The filter `wedocs_ai_provider_configs` can change models and addresses. The address of a provider never comes from a request.
- **[Free]** `openai` is the default. Each provider keeps its own key and model.
- **[Free]** Only `free:includes/Services/Ai/Client.php::key()` reads a key. The settings screen gets the news that a key is stored, not the key: `free:includes/Services/Settings.php::present()`. The secrets are the topic of ADR 0020.
- **[Free]** `POST /wedocs/v1/ai/generate` needs `edit_docs`. The prompt can have 200000 letters, the instructions 20000. The answer is up to 2000 tokens by default and 8000 at most, with a temperature of 0.7 by default, from 0 to 2: `free:includes/REST/AiController.php::register_routes()`.
- **[Free]** One user can have 60 texts in an hour: `free:includes/Services/Ai/Client.php::TEXTS_PER_HOUR`. Summaries count, too. For a visitor the address counts.
- **[Free]** The answer of the model is cleaned: only headings, text, lists, links, images, code and tables stay: `free:includes/Services/Ai/DocWriter.php::ALLOWED_HTML`.
- **[Free]** The list of models comes from the provider and is kept for one hour. Without a key, or when the provider does not answer, the list of the plugin is used: `free:includes/Services/Ai/Models.php::get()`.
- **[Free]** In the block editor "AI Doc Writer" is there for docs only. It asks for a title and keywords, writes the instructions from them, which the author can change, shows the text, and puts it at the end or in place of the content. The text that the doc has already is sent along while "Use existing post content" is on, which is the default: `free:src/editor/AiDocWriterModal.js`. Nothing is saved before the author saves the doc.
- **[Free]** The summary of a doc is kept in `_wedocs_ai_summary`. Who may edit the doc may read it, and readers may when the doc is published and open to them. A reader who asks for one gets the stored text; without one a new text is made, at most 5 in an hour for one address: `free:includes/Services/Ai/Summary.php::generate()`.
- **[Free]** The block "AI Summary" that shows it, and pictures in a prompt, need the Pro add-on. A request with pictures answers 403 without it.
- **[Free]** When a request fails, the user reads a sentence of weDocs, not the answer of the provider: `free:includes/Services/Ai/Client.php::failure()`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `ai.default_provider` | Settings, AI Control | `openai` | Who writes |
| `ai.providers.openai.api_key` and the keys of the others | Settings, AI Control | empty | Without a key the AI cannot be used |
| `ai.providers.openai.selected_model` | Settings, AI Control | `gpt-4o` | The model of OpenAI |
| `ai.providers.anthropic.selected_model` | Settings, AI Control | `claude-opus-4-5-20251101` | The model of Anthropic |
| `ai.providers.google.selected_model` | Settings, AI Control | `gemini-2.5-flash` | The model of Google |

## Worked example

An editor opens a new doc, chooses "AI Doc Writer", writes the title "Refunds" and the keywords "partial, bank, days". After some seconds a draft stands in the window. "Accept & Insert" puts it below the content. In the same hour the editor can ask 59 more times; the next request answers with the status 429.

## Edge cases

- No key: the answer is `wedocs_ai_provider_not_configured` with 400, or `wedocs_ai_not_configured` when the AI settings were never saved.
- A key that the provider refuses: "Invalid OpenAI API key. Please check your API key in the AI settings.".
- A request can take 60 seconds, with pictures 120. After that the user is asked to try a shorter prompt.
- A model that the provider has taken away: the user is told to choose another one.
- Saving the settings with an empty field for the key keeps the stored key. Removing it is a button of its own.

## Why

A key of the site means that the owner knows who gets the texts and what they cost. A person starts each text and reads it before it is published.

## Consequences and risks

- The text of a doc goes to the provider when a summary is made, and when the writer uses the text that is there. An owner of secret docs has to know that.
- The limit counts requests, not money. A limit on the money is set at the provider.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do send every request through `generate()` of `Client`.
- Do ask for `edit_docs` before a route spends money, or limit it per address.
- Do not print or log a key or the answer of a provider that failed.
- Do not publish a generated text without a person.

## Related

ADR 0020, ADR 0024, ADR 0026, ADR 0045, ADR 0052, ADR 0058; [AI](reference/ai.md), [REST routes](reference/rest-routes.md), [settings](reference/settings.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
