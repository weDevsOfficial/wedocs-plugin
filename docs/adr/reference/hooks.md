---
id: wedocs-ref-hooks
title: "Every PHP and JavaScript hook"
status: Accepted
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
areas: [hooks]
last_verified: 2026-12-30
---

# Every PHP and JavaScript hook

This page is generated from the running plugin and its code. Do not edit it by hand. It holds the hooks this plugin fires. Hooks of WordPress, Dokan and the licence library are left out.

## Filters

| Hook | Fired in | What it is for |
|---|---|---|
| `wedocs_ai_google_thinking_budget` | `includes/Services/Ai/Google.php` | Filters the thinking budget of a request to Google. |
| `wedocs_ai_provider_configs` | `includes/functions.php` |  |
| `wedocs_anonymous_vote_ttl` | `includes/functions.php` | Filters how long an anonymous vote is remembered. |
| `wedocs_breadcrumbs` | `includes/functions.php` |  |
| `wedocs_breadcrumbs_html` | `includes/functions.php` |  |
| `wedocs_breadcrumbs_items` | `includes/functions.php` | Schema.org breadcrumb item wrapper for a link. |
| `wedocs_can_read_vendor_docs` | `includes/Services/DocAccess.php` | Filters whether a user may read the docs of Dokan vendors outside the vendor dashboard. |
| `wedocs_client_ip` | `includes/functions.php` | Filters the resolved client IP address. |
| `wedocs_current_user_can_manage_settings` | `includes/Services/Settings.php` | Filters who may read and save the weDocs settings. |
| `wedocs_dashboard_stats` | `includes/Services/Analytics.php` | Filters the numbers of the dashboard. An add-on puts its own lists here. |
| `wedocs_display_admin_footer_text` | `includes/Admin/Admin.php` |  |
| `wedocs_doc_breadcrumb_trail` | `includes/functions.php` |  |
| `wedocs_doc_delete_roles` | `includes/Capability.php` | Filters the roles that may delete docs. |
| `wedocs_doc_page` | `includes/Frontend/DocPageBlock.php` | Filters what loads the look of the doc page and prints the page, for an add-on with a page of its own. |
| `wedocs_docs_home_open_in_new_tab` | `includes/Shortcode.php` | Filters whether docs home links open in a new tab. Defaults to the shortcode's new_tab attribute, and without it to the settings. |
| `wedocs_docs_home_templates` | `includes/Services/DocTemplates.php` | Filters the templates of the docs home. |
| `wedocs_elementor_can_render_single_doc` | `includes/functions.php` | Whether Elementor can render the weDocs single-doc template. The template is applied through Elementor Pro's Theme Builder conditions. With only the free Elementor plugin nothing replaces the page, so choosing Elementor (or auto-detecting it) left doc pages without any weDocs layout. |
| `wedocs_email_feedback_body` | `includes/Services/FeedbackMail.php` |  |
| `wedocs_email_feedback_headers` | `includes/Services/FeedbackMail.php` |  |
| `wedocs_email_feedback_subject` | `includes/Services/FeedbackMail.php` |  |
| `wedocs_email_feedback_to` | `includes/Services/FeedbackMail.php` |  |
| `wedocs_faq_post_type` | `includes/Post_Types.php` |  |
| `wedocs_faq_shortcode_query_args` | `includes/Services/Faqs.php` | Filter the FAQ query arguments for a specific group. |
| `wedocs_get_doc_listing_template_args` | `includes/Shortcode.php` | Handle single doc template arguments. |
| `wedocs_get_doc_listing_template_dir` | `includes/Shortcode.php` | Handle single docs template directory. |
| `wedocs_get_faq_listing_template_args` | `includes/Shortcode.php` | Filter the FAQ shortcode template arguments. |
| `wedocs_get_faq_listing_template_dir` | `includes/Shortcode.php` | Filter the FAQ shortcode template path. |
| `wedocs_get_template_part` | `includes/functions.php` |  |
| `wedocs_is_pro_exists` | `includes/Core/Plugin.php` | Filters whether weDocs Pro is running. |
| `wedocs_menu_position` | `includes/Admin/Menu.php` | Get the admin menu position. |
| `wedocs_migration_management_capabilities` | `includes/Admin/App.php`, `includes/Admin/Menu.php` |  |
| `wedocs_need_help_recipient` | `includes/Services/FeedbackMail.php` | Filters the address a "Need More Help" widget mails to. |
| `wedocs_post_type` | `includes/Post_Types.php` |  |
| `wedocs_prerender_docs` | `includes/Frontend/Prerender.php` | Filters whether the next doc is loaded before its link is clicked. |
| `wedocs_pro_lock` | `includes/functions.php` | Filters why weDocs Pro keeps its features back. Pro answers it. |
| `wedocs_publish_cap` | `includes/functions.php` | Get the publishing capability for weDocs admin. |
| `wedocs_replaced_admin_pages` | `includes/Admin/App.php` | Filters the screens that took the place of admin pages. |
| `wedocs_request_can_render_blocks` | `includes/Assets.php` | Filters whether weDocs block stylesheets should stay enqueued on this request. Return true for requests that render weDocs blocks in a way the plugin cannot detect. |
| `wedocs_rest_controllers` | `includes/REST/Manager.php` | Filters the REST controllers of weDocs. |
| `wedocs_search_excerpt` | `includes/Services/SearchExcerpt.php` | Filters the piece of a doc that a search shows. Return '' to show none, for example of a doc that a membership plugin closes. |
| `wedocs_search_modal_active_colors` | `includes/functions.php` | Collect active layout colors. |
| `wedocs_set_template_path` | `includes/functions.php` |  |
| `wedocs_settings_data` | `includes/Services/Settings.php` |  |
| `wedocs_settings_data_rest_response` | `includes/Services/Settings.php` |  |
| `wedocs_settings_groups` | `includes/Settings/SettingsFields.php` | Filters the groups and fields of the weDocs settings. Only a described field can be read or saved through `wedocs/v1/settings`. |
| `wedocs_settings_management_capabilities` | `includes/Admin/Menu.php` |  |
| `wedocs_shortcode_page_parent_args` | `includes/Services/DocsHome.php` |  |
| `wedocs_shortcode_page_section_args` | `includes/Services/DocsHome.php`, `templates/shortcode.php` |  |
| `wedocs_show_promotional_notice` | `includes/Services/Promotion.php` | Whether to show the remote upgrade promo. weDocs Pro turns it off while its licence is active, so paying customers are not asked to buy Premium. |
| `wedocs_single_doc_renderer` | `includes/functions.php` |  |
| `wedocs_single_doc_templates` | `includes/Services/DocTemplates.php` | Filters the templates of the single doc page. |
| `wedocs_submenu` | `includes/Admin/Menu.php` |  |
| `wedocs_theme_color` | `includes/Frontend/Colors.php` | Filters the colour the docs take from the theme. |
| `wedocs_theme_dir_path` | `wedocs.php` | Initialize the plugin. |
| `wedocs_translate_text` | `includes/functions.php`, `includes/Elementor/Widgets/DocNavigation.php`, `includes/Services/FeedbackMail.php`, `src/blocks/DocNavigation/render.php` |  |
| `wedocs_unlisted_doc_ids` | `includes/Services/DocTree.php` | Filters the docs that are left out of the list for the current user. |
| `wedocs_upgrade_popup_content` | `includes/functions.php` |  |
| `wedocs_user_can_create_docs` | `includes/Services/DocAccess.php` | Filters who may start a new doc. |
| `wedocs_user_can_list_docs` | `includes/Services/DocAccess.php` | Filters who may open the list of docs. An add-on that lets more users in names the docs they must not see with `wedocs_unlisted_doc_ids`. |

59 in all.

## Actions

| Hook | Fired in | What it is for |
|---|---|---|
| `wedocs_after_main_content` | `includes/Frontend/DocPageBlock.php`, `templates/single-docs.php` |  |
| `wedocs_before_main_content` | `includes/Frontend/DocPageBlock.php`, `templates/single-docs.php` |  |
| `wedocs_doc_created` | `includes/Services/DocTree.php` | Fires when a doc, section or article was created in the admin app. |
| `wedocs_helpful_feedback_voted` | `includes/Services/Voting.php` | Fires when the vote of a reader was counted. |
| `wedocs_load_faq_page` | `includes/Admin/App.php` |  |
| `wedocs_loaded` | `includes/Core/Plugin.php` | Fires when weDocs has added its hooks. |
| `wedocs_settings_data_updated` | `includes/Services/Settings.php` |  |

7 in all.

## JavaScript hooks

| Hook | Fired in | What it is for |
|---|---|---|
| `wedocs_ai_doc_writer_modal_fields` | `src/editor/AiDocWriterModal.js` |  |
| `wedocs_ai_service_providers` | `src/editor/aiService.js` |  |
| `wedocs_pro_loaded` | `src/editor/ProPreviews.js` |  |

3 in all.


_Generated from free 9f6c92ed on 2026-12-30._
