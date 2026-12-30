---
id: wedocs-ref-ai
title: "AI"
status: Accepted
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
areas: [ai]
last_verified: 2026-12-30
---

# AI

How weDocs talks to an AI provider, who may use it, and what is kept. The rule is ADR 0047. Keys are the topic of ADR 0020, requests to other servers of ADR 0064.

## 1 Purpose and ownership

This part owns the settings for the providers, the only code that reads a key, the writer in the block editor and the summary of a doc. The code is in `includes/Services/Ai` and `src/editor`.

## 2 Entry points

| Way in | Where it starts |
|---|---|
| "AI Doc Writer" in the block editor | `free:src/editor/AiDocWriter.js` |
| Settings, AI Control | `free:includes/Settings/SettingsFields.php::ai_fields()` |
| Writing a text | `free:includes/REST/AiController.php::generate()` |
| Summary of a doc | `free:includes/REST/AiSummaryController.php::register_routes()` |

## 3 Key classes

| Class | Job |
|---|---|
| `free:includes/Services/Ai/Client.php::Client` | Reads the key, sends the request, puts failures into words |
| `free:includes/Contracts/AiProviderInterface.php::AiProviderInterface` | What a provider has to answer |
| `free:includes/Services/Ai/OpenAi.php::OpenAi`, `free:includes/Services/Ai/Anthropic.php::Anthropic`, `free:includes/Services/Ai/Google.php::Google` | The three providers |
| `free:includes/Services/Ai/DocWriter.php::DocWriter` | A text from a prompt, cleaned |
| `free:includes/Services/Ai/Summary.php::Summary` | The summary of a doc |
| `free:includes/Services/Ai/Models.php::Models` | The list of models |
| `free:includes/Services/Ai/Images.php::Images` | Pictures for a prompt, only with the Pro add-on |

### The providers

| | OpenAI | Anthropic | Google |
|---|---|---|---|
| ID | `openai` | `anthropic` | `google` |
| Model on a new site | `gpt-4o` | `claude-opus-4-5-20251101` | `gemini-2.5-flash` |
| Setting of the key | `ai.providers.openai.api_key` | `ai.providers.anthropic.api_key` | `ai.providers.google.api_key` |

The full lists of models are in [every setting](settings.md). With a key the list comes from the provider.

## 4 Flow

### Writing a doc

1. The author opens "AI Doc Writer" on a doc and gives a title and keywords. The instructions are written from them and can be changed. The text that is there is sent along, unless the author switches that off.
2. The server checks the right, the length and the limit.
3. The client takes the key and the model from the settings and asks the provider.
4. The answer is cleaned and shown.
5. The author puts it below the content or in place of it. The doc is saved when the author saves it.

### A summary

1. Somebody who may edit the doc asks for it, or a reader when the doc is published and open to the reader.
2. A stored summary is given at once.
3. Without one the text of the doc goes to the provider, the answer is cleaned and stored.
4. An editor can write, change or delete it.

### When it does not work

| Case | Status | What the user reads |
|---|---|---|
| Nothing set up, no key | 400 | That the provider or the key is missing |
| Limit reached | 429 | Too many requests |
| Key refused | 500 | To check the key in the settings |
| Model gone | 500 | To choose another model |
| Provider too slow | 500 | To try a shorter prompt |
| Provider down | 500 | To try again later |

## 5 Hooks

| Hook | Use |
|---|---|
| `wedocs_ai_provider_configs` | Names, addresses and models of the providers |
| `wedocs_ai_google_thinking_budget` | How long a model of Google may think |
| `wedocs_ai_doc_writer_modal_fields` | JavaScript: more fields in the window of the writer |
| `wedocs_ai_service_providers` | JavaScript: the providers that the editor offers |

## 6 Data

| What | Where |
|---|---|
| Provider, keys and models | `wedocs_settings`, group `ai` |
| Summary of a doc | Post meta `_wedocs_ai_summary` |
| List of models | Kept for one hour |
| Prompts and answers | Not stored |

## 7 REST

| Route | Who | Limit |
|---|---|---|
| `POST /ai/generate` | `edit_docs` | 60 in an hour for a user |
| `GET /ai/models/{provider}` | `edit_docs` | 60 in an hour for a user, when the provider is asked |
| `POST /ai/images` | `edit_docs` and `upload_files`, with the add-on | none |
| `GET /ai/summaries/{id}` | Who may read the doc | none |
| `POST /ai/summaries/{id}/generate` | Who may read the doc | 5 new ones in an hour for an address, for readers. They count for the 60 texts, too |
| `POST` and `DELETE /ai/summaries/{id}` | Who may edit the doc | none |

A doc that the caller may not read is answered with 404.

## 8 Permissions

- The keys and the provider: who may change the settings.
- Writing: who may edit docs.
- Nobody gets a key back, not even an administrator, see ADR 0020.
- A summary is as closed as its doc, also behind a password.

## 9 Differences between the two admin looks

None in what they do. The window in the block editor is the same.

## 10 Dependencies

- An account and a key at one of the three providers.
- A server that may send requests to them.

## 11 Extension points

- A provider is a class that implements `AiProviderInterface`. The client takes the ones that the container gives it, see ADR 0001.
- The block "AI Summary" draws on the site only with the Pro add-on. The routes work without it.

## Known gaps

- "Accept & Insert" puts the text at the end of the doc and not at the cursor.
- The limits count requests and not what they cost.

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
