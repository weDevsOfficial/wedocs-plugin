---
id: wedocs-ref-rest-routes
title: "Every REST route"
status: Accepted
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
areas: [rest, permissions]
last_verified: 2026-12-30
---

# Every REST route

This page is generated from the running plugin and its code. Do not edit it by hand. All of them are in the namespace `wedocs/v1`. "Permission check" is the method that answers who may call it.

| Route | Methods | Controller | Permission check | Arguments |
|---|---|---|---|---|
| `/wedocs/v1/ai/generate` | POST | `AiController::generate` | `AiController::generate_permissions_check` | `prompt`, `system_prompt`, `provider`, `model`, `max_tokens`, `temperature`, `images` |
| `/wedocs/v1/ai/images` | POST | `AiController::upload_image` | `AiController::upload_image_permissions_check` | none |
| `/wedocs/v1/ai/models/(?P<provider>[a-z0-9_-]+)` | GET | `AiController::get_models` | `AiController::get_models_permissions_check` | `provider`, `refresh` |
| `/wedocs/v1/ai/summaries/(?P<id>-?\d+)` | GET | `AiSummaryController::get_item` | `AiSummaryController::get_item_permissions_check` | `id` |
| `/wedocs/v1/ai/summaries/(?P<id>-?\d+)` | POST,PUT,PATCH | `AiSummaryController::update_item` | `AiSummaryController::update_item_permissions_check` | `id`, `summary` |
| `/wedocs/v1/ai/summaries/(?P<id>-?\d+)` | DELETE | `AiSummaryController::delete_item` | `AiSummaryController::delete_item_permissions_check` | `id` |
| `/wedocs/v1/ai/summaries/(?P<id>-?\d+)/generate` | POST | `AiSummaryController::generate_item` | `AiSummaryController::get_item_permissions_check` | `id` |
| `/wedocs/v1/analytics` | GET | `AnalyticsController::get_items` | `AnalyticsController::get_items_permissions_check` | `days` |
| `/wedocs/v1/analytics/view` | POST | `AnalyticsController::count_view` | `AnalyticsController::count_view_permissions_check` | `doc` |
| `/wedocs/v1/docs` | GET | `DocsController::get_items` | `DocsController::get_items_permissions_check` | `page`, `per_page`, `search`, `status` |
| `/wedocs/v1/docs` | POST | `DocsController::create_item` | `DocsController::create_item_permissions_check` | `title`, `status`, `slug`, `parent`, `menu_order`, `icon`, `meta` |
| `/wedocs/v1/docs/(?P<id>-?\d+)` | GET | `DocsController::get_item` | `DocsController::get_item_permissions_check` | `id` |
| `/wedocs/v1/docs/(?P<id>-?\d+)` | POST,PUT,PATCH | `DocsController::update_item` | `DocsController::update_item_permissions_check` | `id`, `title`, `status`, `slug`, `parent`, `menu_order`, `icon`, `meta`, `seen` |
| `/wedocs/v1/docs/(?P<id>-?\d+)` | DELETE | `DocsController::delete_item` | `DocsController::delete_item_permissions_check` | `id`, `force` |
| `/wedocs/v1/docs/(?P<id>-?\d+)/restore` | POST | `DocTrashController::restore_item` | `DocTrashController::item_permissions_check` | `id` |
| `/wedocs/v1/docs/(?P<id>-?\d+)/tree` | GET | `DocsController::get_tree` | `DocsController::get_item_permissions_check` | `id` |
| `/wedocs/v1/docs/board` | GET | `DocsController::get_board` | `DocsController::get_items_permissions_check` | `page`, `per_page` |
| `/wedocs/v1/docs/order` | POST | `DocsController::reorder_items` | `DocsController::reorder_items_permissions_check` | `ids`, `offset`, `seen` |
| `/wedocs/v1/docs/status` | POST | `DocsController::update_status` | `DocsController::update_status_permissions_check` | `ids`, `status` |
| `/wedocs/v1/docs/trash` | GET | `DocTrashController::get_items` | `DocTrashController::get_items_permissions_check` | `page`, `per_page` |
| `/wedocs/v1/docs/trash` | DELETE | `DocTrashController::delete_items` | `DocTrashController::get_items_permissions_check` | none |
| `/wedocs/v1/docs/trash/(?P<id>-?\d+)` | DELETE | `DocTrashController::delete_item` | `DocTrashController::item_permissions_check` | `id` |
| `/wedocs/v1/faq-groups` | GET | `FaqGroupsController::get_items` | `FaqGroupsController::manage_permissions_check` | `page`, `per_page` |
| `/wedocs/v1/faq-groups` | POST | `FaqGroupsController::create_item` | `FaqGroupsController::manage_permissions_check` | `name`, `icon`, `active` |
| `/wedocs/v1/faq-groups/(?P<id>-?\d+)` | POST,PUT,PATCH | `FaqGroupsController::update_item` | `FaqGroupsController::update_item_permissions_check` | `id`, `name`, `icon`, `active` |
| `/wedocs/v1/faq-groups/(?P<id>-?\d+)` | DELETE | `FaqGroupsController::delete_item` | `FaqGroupsController::delete_item_permissions_check` | `id` |
| `/wedocs/v1/faq-groups/(?P<id>-?\d+)/duplicate` | POST | `FaqGroupsController::duplicate_item` | `FaqGroupsController::duplicate_item_permissions_check` | `id` |
| `/wedocs/v1/faq-groups/order` | POST | `FaqGroupsController::reorder_items` | `FaqGroupsController::manage_permissions_check` | `ids` |
| `/wedocs/v1/faqs` | POST | `FaqsController::create_item` | `FaqsController::create_item_permissions_check` | `question`, `answer`, `groups`, `open` |
| `/wedocs/v1/faqs/(?P<id>-?\d+)` | GET | `FaqsController::get_item` | `FaqsController::update_item_permissions_check` | `id` |
| `/wedocs/v1/faqs/(?P<id>-?\d+)` | POST,PUT,PATCH | `FaqsController::update_item` | `FaqsController::update_item_permissions_check` | `id`, `question`, `answer`, `groups`, `open` |
| `/wedocs/v1/faqs/(?P<id>-?\d+)` | DELETE | `FaqsController::delete_item` | `FaqsController::delete_item_permissions_check` | `id` |
| `/wedocs/v1/faqs/order` | POST | `FaqsController::reorder_items` | `FaqsController::reorder_items_permissions_check` | `ids` |
| `/wedocs/v1/feedback/(?P<id>-?\d+)/mail` | POST | `FeedbackController::send_mail` | `FeedbackController::doc_permissions_check` | `id`, `name`, `email`, `subject`, `message` |
| `/wedocs/v1/feedback/(?P<id>-?\d+)/vote` | POST | `FeedbackController::vote` | `FeedbackController::doc_permissions_check` | `id`, `vote` |
| `/wedocs/v1/icons` | GET | `IconsController::get_items` | `IconsController::get_items_permissions_check` | none |
| `/wedocs/v1/migration` | GET | `MigrationController::get_item` | `MigrationController::admin_permissions_check` | none |
| `/wedocs/v1/migration` | POST | `MigrationController::start` | `MigrationController::admin_permissions_check` | `title` |
| `/wedocs/v1/migration/step` | POST | `MigrationController::step` | `MigrationController::admin_permissions_check` | none |
| `/wedocs/v1/promotion` | GET | `PromotionController::get_item` | `PromotionController::admin_permissions_check` | none |
| `/wedocs/v1/promotion/hide` | POST | `PromotionController::hide` | `PromotionController::admin_permissions_check` | `key` |
| `/wedocs/v1/search` | GET | `SearchController::get_items` | `SearchController::get_items_permissions_check` | `page`, `per_page`, `query`, `in` |
| `/wedocs/v1/search/count` | POST | `SearchController::count_search` | `SearchController::get_items_permissions_check` | `query`, `results` |
| `/wedocs/v1/search/quick` | GET | `SearchController::get_quick_results` | `SearchController::get_items_permissions_check` | `query`, `per_page`, `path`, `excerpt` |
| `/wedocs/v1/settings` | GET | `SettingsController::get_item` | `SettingsController::get_item_permissions_check` | none |
| `/wedocs/v1/settings` | POST,PUT,PATCH | `SettingsController::update_item` | `SettingsController::update_item_permissions_check` | `values` |
| `/wedocs/v1/shortcode-pages` | GET | `ShortcodePagesController::get_items` | `ShortcodePagesController::get_items_permissions_check` | none |
| `/wedocs/v1/upgrade` | GET | `UpgraderController::get_item` | `UpgraderController::get_item_permissions_check` | none |
| `/wedocs/v1/upgrade` | POST | `UpgraderController::start` | `UpgraderController::run_permissions_check` | none |
| `/wedocs/v1/upgrade/done` | POST | `UpgraderController::close` | `UpgraderController::run_permissions_check` | none |

50 handlers.

_Generated from free 9f6c92ed on 2026-12-30._
