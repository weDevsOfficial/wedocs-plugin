---
id: wedocs-ref-rest-and-permissions
title: "REST and permissions"
status: Accepted
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
areas: [rest, permissions]
last_verified: 2026-12-30
---

# REST and permissions

Who may call what, and what an answer looks like. The rule is ADR 0003. All routes with their arguments are in [every REST route](rest-routes.md).

## 1 Purpose and ownership

The routes of `wedocs/v1` serve the admin app, the site and the block editor. A controller checks who asks and what was sent, and then asks one service.

## 2 Entry points

`free:includes/REST/Manager.php::register_routes()` registers every controller on `rest_api_init`. Log in is that of WordPress: a cookie with a nonce, or an application password.

## 3 The controllers

| Controller | Routes | Who may call |
|---|---|---|
| `free:includes/REST/DocsController.php::DocsController` | `docs`, `docs/board`, `docs/order`, `docs/status`, one doc and its tree | Lists: who may open the list of docs. A new doc: `edit_docs`, and the right to start one at the top. One doc: `edit_post` for this doc, and it must be visible. Status: the capability to publish too |
| `free:includes/REST/DocTrashController.php::DocTrashController` | `docs/trash`, restore | `edit_docs`, and `edit_post` for the doc and everything that went along |
| `free:includes/REST/FaqGroupsController.php::FaqGroupsController` | `faq-groups` | `edit_docs`, and the right over the group and its questions |
| `free:includes/REST/FaqsController.php::FaqsController` | `faqs` | `edit_docs`, and `edit_post` or `delete_post` for the question |
| `free:includes/REST/SettingsController.php::SettingsController` | `settings` | Who may manage the settings. Some groups only for administrators |
| `free:includes/REST/ShortcodePagesController.php::ShortcodePagesController` | `shortcode-pages` | Who may manage the settings |
| `free:includes/REST/IconsController.php::IconsController` | `icons` | Who may open the list of docs |
| `free:includes/REST/AnalyticsController.php::AnalyticsController` | `analytics`, `analytics/view` | Numbers: `manage_categories` or `edit_docs`. View: who may read the doc |
| `free:includes/REST/SearchController.php::SearchController` | `search`, `search/quick`, `search/count` | Everybody. The service leaves out what the caller may not see |
| `free:includes/REST/FeedbackController.php::FeedbackController` | `feedback` with vote and mail | Who may read the doc |
| `free:includes/REST/AiController.php::AiController` | `ai/generate`, `ai/models`, `ai/images` | `edit_docs`. Pictures: `upload_files` too, and the Pro add-on |
| `free:includes/REST/AiSummaryController.php::AiSummaryController` | `ai/summaries` | Read and make: who may read the doc. Save and delete: `edit_post` |
| `free:includes/REST/MigrationController.php::MigrationController` | `migration` | `manage_options` |
| `free:includes/REST/UpgraderController.php::UpgraderController` | `upgrade` | See: who opens the app. Run: `manage_options` |
| `free:includes/REST/PromotionController.php::PromotionController` | `promotion` | `manage_options` |

Under `wp/v2` there is one route of weDocs: DELETE of a doc, `free:includes/API/API.php::delete_item_permissions_check()`. The routes WordPress makes for docs follow the rules of ADR 0022 and ADR 0023: `free:includes/Services/DocVisibility.php::guard_rest_item()`.

## 4 Flow of a request

1. WordPress checks the login.
2. The permission method answers true or an error.
3. WordPress holds each argument against its schema.
4. The controller calls the service.
5. The service checks each doc in a list again, and leaves out what this user may not change.

### Answers

| Status | When |
|---|---|
| 200, 201 | Done |
| 204 | Counted or not, the caller is not told |
| 400 | A value does not fit. The answer names it |
| 401 | Not allowed, and nobody is logged in |
| 403 | Not allowed for this user |
| 404 | There is no such doc, question or group |
| 409 | The state is another one: already in Trash, already voted, the order was changed in another window |
| 429 | Too many calls. The older ajax actions mostly answer with a sentence alone. `retry_after` in the data holds the seconds |
| 500 | It could not be stored, or a provider failed |
| 501 | The site lacks what is needed, for example Trash |
| 503 | Somebody else is saving right now |

### Limits

| What | Limit | For each |
|---|---|---|
| Searches | 300 a minute | IP address |
| Counted views | 600 an hour | IP address |
| Counted searches | 120 an hour | IP address |
| Votes | 60 an hour | IP address |
| Comments with a vote | 5 an hour | IP address |
| Mails about a doc, and mails of the help widget | 5 an hour each | IP address |
| Summaries a reader has made, not those that are stored | 5 an hour | IP address |
| Texts of the AI | 60 an hour | user, or IP address of a visitor |
| Questions for the list of models | 60 an hour | user |

`free:includes/Services/RateLimiter.php::hit()` counts in a window that starts with the first call. A route and an admin-ajax action with the same purpose share one count. The address is the one the server sees. A site behind a proxy names the real one with the filter `wedocs_client_ip`.

## 5 Hooks

`wedocs_rest_controllers` adds a controller. `wedocs_user_can_list_docs`, `wedocs_user_can_create_docs`, `wedocs_unlisted_doc_ids`, `wedocs_current_user_can_manage_settings` and `wedocs_publish_cap` change who gets in.

## 6 Data

The answers hold plain titles, statuses, addresses and numbers. The text of a doc is never in an answer of `wedocs/v1`, apart from the short piece around a found word.

## 7 admin-ajax

These actions stay for the scripts of the doc page, blocks and Elementor widgets. Each checks a nonce first.

| Action | For | Asks |
|---|---|---|
| `wedocs_get_docs`, `wedocs_quick_search` | Search dialogs | Search |
| `wedocs_get_vendor_docs` | Search in the vendor dashboard, for users who are logged in | Search, after a check of the role |
| `wedocs_ajax_feedback`, `wedocs_helpful_feedback_vote`, `wedocs_helpful_vote` | Votes | Voting |
| `wedocs_helpful_feedback` | Comment with a vote | Voting |
| `wedocs_contact_feedback`, `wedocs_need_help_submit` | Help forms | Mail |
| `wedocs_load_more_docs` | Next cards of an Elementor grid | Search |
| `wedocs_rated`, `wedocs_dismiss_promotional_offer_notice` | Notices in wp-admin | Offer |

## 8 Capabilities

| Capability | Who has it |
|---|---|
| `edit_docs`, `publish_docs`, `edit_others_docs`, `read_private_docs`, `edit_private_docs`, `edit_published_docs` | Administrator and editor, given on activation |
| `delete_docs` and the others for deleting | Not stored. Given while they are asked for, to administrator and editor: `free:includes/Capability.php::grant_delete_capability_to_specific_roles()` |
| `manage_categories` | Opens the page of weDocs, unless `wedocs_publish_cap` says otherwise |
| `manage_options` | Settings, migration, update, offer |

## 9 Differences between the two admin looks

None. Both call the same routes.

## 10 Dependencies

The REST server of WordPress. Nothing else.

## 11 How to add a route

1. Extend `free:includes/REST/RestController.php::RestController` and set the base.
2. Give each route a permission method. Use `permission_cap()` with the ID of the object.
3. Describe each argument with a schema. Leave out `sanitize_callback`.
4. Call one service and return its answer. An error of the service already has its status.
5. Add the controller to `RestServiceProvider`.
6. Write a test with a table of roles, and run the route test.

## Known gaps

- There is no `Retry-After` header with a 429.
- The document `REST-API.md` in the plugin folder is written by hand. The route for pages with a shortcode, `shortcode-pages`, is missing there.

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
