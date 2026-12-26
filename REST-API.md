# weDocs REST API

All routes are under `wedocs/v1`. Authentication is that of WordPress: the cookie with a nonce, or an application password. A refused request answers 401 without a login and 403 with one. A list takes `page` and `per_page` and answers with `X-WP-Total` and `X-WP-TotalPages`.

These routes came with 3.0. The arguments of each one, with types and limits, are in its schema: `OPTIONS /wp-json/wedocs/v1/docs`.

## Docs

A doc, a section and an article are the same kind of post at different depths.

| Route | What it does | Who |
|-------|--------------|-----|
| `GET /docs` | List. `status`, `search`. | Who can open the list of docs. `status=trash` needs `edit_docs`. |
| `POST /docs` | Create. `title`, `status`, `slug`, `parent`, `menu_order`, `icon`, `meta`. | `edit_docs`, and the capability to publish for `publish` and `private` |
| `GET /docs/board` | The docs with their sections and articles, as the admin shows them. | As the list |
| `GET /docs/{id}` | One doc. | Who may edit it |
| `GET /docs/{id}/tree` | A doc with everything below it. | Who may edit it |
| `POST /docs/{id}` | Change some values. The others stay. | Who may edit it, and the place it goes to |
| `DELETE /docs/{id}` | Move it and what is below it to Trash. `force` deletes for good. | Who may edit it and everything below it |
| `GET /docs/trash` | What was moved to Trash by itself, the latest first: `id`, `title` as plain text, `type`, `parent`, `trashed_at` and `deleted_at` in UTC, and `entries`, the number of sections and articles that went along. | `edit_docs`. A doc is left out when the user may not edit it and everything that went along. |
| `DELETE /docs/trash` | Empty it, 50 entries with each request. Answers `deleted` and `left`: repeat it while something is left and something was deleted. | The same |
| `DELETE /docs/trash/{id}` | Delete one for good, with what went along. 409 when it is not in Trash. | Who may edit it and everything that went along |
| `POST /docs/{id}/restore` | Take it out of Trash, with what went along. 409 when it is not in Trash, or when a doc above it is. | The same |
| `POST /docs/order` | Store an order. `ids`, first to last, and `offset`. | `edit_docs`. A doc the user may not edit is left out. |
| `GET /icons` | The icons a doc can have: name, words that find it, shapes. | `edit_docs`, or the capability to publish |
| `POST /docs/status` | Publish docs or make them private. `ids`, `status`. | The capability to publish. A doc the user may not edit is left out. |

`POST /docs/{id}` and `POST /docs/order` take `seen`: what the client shows below a doc now, as `[ { "parent": 12, "ids": [ 3, 4 ] } ]`. When the order or the place of one of them was changed meanwhile, the answer is 409 `wedocs_docs_changed` and nothing is written. Without `seen` there is no such check.

## Settings

| Route | What it does | Who |
|-------|--------------|-----|
| `GET /settings` | The settings. A secret, such as an API key, is never in the answer, only whether it is set. | Who may manage the settings (`wedocs_current_user_can_manage_settings`) |
| `POST /settings` | Save `values`, by their place, for example `general.docs_home`. The others stay. | The same. Some fields need an administrator. |

## FAQ

| Route | What it does | Who |
|-------|--------------|-----|
| `GET /faq-groups` | The groups with their questions. | `edit_docs` |
| `POST /faq-groups` | Create. `name`, `icon`, `active`. | `edit_docs` |
| `POST /faq-groups/{id}` | Change. | Who may edit the group |
| `DELETE /faq-groups/{id}` | Delete it with the questions that are in no other group. | Who may delete the group and each question in it |
| `POST /faq-groups/{id}/duplicate` | Copy it with its questions. | Who may edit each question and publish |
| `POST /faq-groups/order` | Store an order. `ids`. | `edit_docs` |
| `POST /faqs` | Create. `question`, `answer`, `groups`, `open`. | `edit_docs` and the capability to publish |
| `GET /faqs/{id}` | One question with its answer. | Who may edit it |
| `POST /faqs/{id}` | Change. | Who may edit it |
| `DELETE /faqs/{id}` | Delete. | Who may delete it |
| `POST /faqs/order` | Store an order. `ids`. | `edit_docs`. A question the user may not edit is left out. |

## For readers

These answer without a login. They only give what the caller can read, and each has a limit per address, which answers 429.

| Route | What it does | Limit |
|-------|--------------|-------|
| `GET /search` | Docs with `query` in them. `in` keeps to one doc. | 300 a minute |
| `GET /search/quick` | Titles for the search dialog. | 300 a minute |
| `POST /analytics/view` | Count the view of a doc that the browser had loaded before its link was clicked. `doc`. | 600 an hour, and one visitor once in six hours |
| `POST /search/count` | Count a search for the dashboard. `query`, `results`. | 120 an hour |
| `POST /feedback/{id}/vote` | Vote `yes` or `no`, once for each doc. | 60 an hour |
| `POST /feedback/{id}/mail` | Send a message about a doc. | 5 an hour |
| `GET /ai/summaries/{id}` | The A.I. summary of a doc. | none |
| `POST /ai/summaries/{id}/generate` | Have one made. | 5 an hour for a reader |

## The rest

| Route | What it does | Who |
|-------|--------------|-----|
| `GET /analytics` | The numbers of the dashboard. `days` is 7, 30 or 90. | Who sees the dashboard. Docs the user cannot read are left out. |
| `POST /ai/generate` | Have a text written. | `edit_docs`. 60 an hour. |
| `GET /ai/models/{provider}` | The models of a provider. | `edit_docs` |
| `POST /ai/images` | Upload an image for a prompt. | `edit_docs` and `upload_files` |
| `POST, DELETE /ai/summaries/{id}` | Save or delete a summary. | Who may edit the doc |
| `GET, POST /migration` | The migration from BetterDocs, and its start. | Administrator |
| `POST /migration/step` | Its next step. | Administrator |
| `GET /upgrade` | How far the update of the data is. | Who sees the admin app |
| `POST /upgrade, /upgrade/done` | Start it, close its notice. | Administrator |
| `GET /promotion, POST /promotion/hide` | The notice about an offer. | Administrator |

## Where the old routes went

The first column is under `wp/v2/docs/`.

| Until 2.6 | Now under `wedocs/v1` |
|-----------|-----------------------|
| `settings` | `settings` |
| `search` | `search` |
| `{id}/helpfullness` | `feedback/{id}/vote` |
| `{id}/feedback` | `feedback/{id}/mail` |
| `{id}/ai-summary`, `{id}/ai-summary/generate` | `ai/summaries/{id}`, `ai/summaries/{id}/generate` |
| `ai/generate`, `ai/models/{provider}`, `ai/upload-image` | `ai/generate`, `ai/models/{provider}`, `ai/images` |
| `dashboard-stats` | `analytics` |
| `listing`, `children`, `{id}/parents`, `contributors` | `docs`, `docs/board`, `docs/{id}/tree` |
| `update_docs_status` | `docs/status` |
| `sorting_status`, `need_sorting_status` | `docs/order` |
| `upgrade`, `upgrade/done` | `upgrade`, `upgrade/done` |
| `promotion-notice`, `hide-promotion-notice` | `promotion`, `promotion/hide` |
| `helpfulness`, `settings/turnstile-site-key` | gone, nothing used them |
