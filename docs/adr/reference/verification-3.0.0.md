---
id: wedocs-ref-verification
title: "Claims checked against the code (3.0.0)"
status: Accepted
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
areas: [verification]
last_verified: 2026-12-30
---

# Claims checked against the code (3.0.0)

Every citation of this folder was looked up in the code at free 86a00fd8. Line numbers stand only here, because they move.

## How it was checked

1. A script looks up every cited file and symbol, every setting, hook, route and key named in the records, and every link. It has to report nothing.
2. A second reader who did not write the records compared the 67 records and the reference pages with the code: about 1,070 statements, of them 669 rules and rows, 59 settings, 67 examples and 276 edge cases. This was reading and not a browser test. The inner code of most Elementor widgets was not opened again, and most sentences about version 2.6.6 rest on its code and not on a run.
3. The same reader answered the 80 test questions: 73 were right at once and 7 were corrected. The reader knew the expected answers, so the run was not blind.
4. ADR 0067 was tried in a browser: the font of 19 blocks in the editor, and every text of 15 blocks and of a whole doc page on the site.

## What the second reading corrected

| Record | What changed |
|---|---|
| 0003, 0012, 0021, 0024 | Default of the search, the feedback part, who moves deeper articles, what a password leaves visible |
| 0022, 0023, 0025 | Comments feed, vendor docs on the docs home, which kind of delete the rule covers |
| 0027, 0028, 0030, 0031, 0032 | Which moves are compared with the server, dates and addresses after a change, cut titles, the letters of Directory, options of the Help desk parts |
| 0039, 0040, 0041, 0042, 0044 | Drafts in the search window, where a comment can be asked for, whose searches count, names in a message, cut breadcrumbs |
| 0045, 0053 | Plain addresses and `/llms.txt` |
| 0046, 0047, 0048, 0050, 0052 | Links for agents, what is sent to the AI, dates after a migration, age of the vendor mark, the menu |
| 0055, 0056, 0057, 0058, 0061, 0064 | What a refusal sends, saving after making a page, values in the browser, limits, the old list, data in a request of WordPress |
| 0008, 0011, 0039, 0052, 0066 | Behaviour that was missing: the site menu, the search in the settings, links in new tabs, links in the plugin list, the limit of the Quick Search block |


## Citations

614 places in the code are cited, 867 times, and all of them exist.

| Place | Line | Cited in |
|---|---|---|
| `free:.github/workflows/deploy-org.yml` | 1 | 0017, build-release-and-tests |
| `free:.github/workflows/e2e-wedocs.yml` | 1 | build-release-and-tests |
| `free:.github/workflows/guard-build-untracked.yml` | 1 | 0017, build-release-and-tests |
| `free:.github/workflows/main.yml` | 1 | build-release-and-tests |
| `free:.github/workflows/phpcs.yml` | 1 | build-release-and-tests |
| `free:.github/workflows/phpunit.yml` | 1 | 0018, build-release-and-tests |
| `free:assets/js/frontend.js` | 1 | single-doc-page |
| `free:assets/js/frontend.js::getSearchDocs()` | 344 | eval/business-questions |
| `free:assets/js/frontend.js::loadSingleDocSearchModal()` | 43 | 0039, engagement |
| `free:assets/js/frontend.js::printArticle()` | 37 | 0044 |
| `free:bin/build.sh` | 1 | 0017 |
| `free:bin/build.sh::FILES` | 18 | 0017 |
| `free:bin/check-package.php` | 1 | 0017 |
| `free:bin/phpcs-changed-lines.php` | 1 | 0018 |
| `free:bin/sanitize-dist.mjs` | 1 | 0017 |
| `free:bin/sanitize-dist.mjs::ALLOWED` | 22 | 0017, security-model |
| `free:includes/API.php::set_pagination()` | 50 | 0023 |
| `free:includes/API/API.php::delete_item()` | 46 | 0003 |
| `free:includes/API/API.php::delete_item_permissions_check()` | 47 | rest-and-permissions |
| `free:includes/Abstracts/BaseModel.php::get_prop()` | 75 | 0002 |
| `free:includes/Admin.php::handle_plugin_activate_redirection()` | 96 | 0059 |
| `free:includes/Admin.php::init_appsero()` | 97 | 0055 |
| `free:includes/Admin.php::plugin_instalation_page_link()` | 68 | 0052 |
| `free:includes/Admin.php::trashed_docs_redirect()` | 65 | 0008, 0061 |
| `free:includes/Admin/Admin.php::admin_footer_text()` | 61 | 0061 |
| `free:includes/Admin/Admin.php::fix_tag_menu()` | 59 | 0008 |
| `free:includes/Admin/App.php::app_capabilities()` | 186 | admin-app |
| `free:includes/Admin/App.php::boot_data()` | 151 | 0008, 0020, admin-app |
| `free:includes/Admin/App.php::enqueue()` | 43 | 0054, admin-app |
| `free:includes/Admin/App.php::open()` | 42 | 0005, 0007 |
| `free:includes/Admin/App.php::redirect_old_page()` | 45 | 0008 |
| `free:includes/Admin/App.php::render()` | 117 | 0008, admin-app |
| `free:includes/Admin/Docs_List_Table.php::docs_list_columns_row()` | 40 | 0061 |
| `free:includes/Admin/Docs_List_Table.php::helpfulness_metabox()` | 59 | 0061 |
| `free:includes/Admin/Docs_List_Table.php::register_hooks()` | 38 | eval/business-questions, docs-and-sections |
| `free:includes/Admin/Docs_List_Table.php::sort_docs()` | 132 | 0061, eval/business-questions |
| `free:includes/Admin/Menu.php::add_admin_menu()` | 26 | admin-app |
| `free:includes/Admin/Menu.php::add_admin_submenu()` | 27 | 0007, 0008, 0052, 0063, admin-app |
| `free:includes/Admin/Migrate.php::forget()` | 86 | 0048 |
| `free:includes/Admin/Migrate.php::reset_documentation_page()` | 44 | 0048 |
| `free:includes/Ajax.php::handle_helpful_vote()` | 114 | 0002 |
| `free:includes/Ajax.php::register_hooks()` | 82 | 0003 |
| `free:includes/Appsero/Client.php::send_request()` | 192 | 0055 |
| `free:includes/Appsero/Insights.php::deactivation_cleanup()` | 140 | 0055 |
| `free:includes/Appsero/Insights.php::get_tracking_data()` | 209 | 0055, eval/business-questions |
| `free:includes/Appsero/Insights.php::send_tracking_data()` | 185 | 0055 |
| `free:includes/Appsero/Insights.php::send_tracking_skipped_request()` | 548 | 0055 |
| `free:includes/Appsero/Insights.php::uninstall_reason_submission()` | 181 | 0055 |
| `free:includes/Appsero/License.php` | 1 | 0055 |
| `free:includes/Assets.php::dequeue_block_styles_when_unused()` | 25 | 0015, 0062 |
| `free:includes/Assets.php::request_can_render_blocks()` | 56 | 0062, eval/business-questions |
| `free:includes/Capability.php::grant_delete_capability_to_specific_roles()` | 19 | 0026, rest-and-permissions |
| `free:includes/Contracts/AiProviderInterface.php::AiProviderInterface` | 13 | ai |
| `free:includes/Contracts/DataStoreInterface.php::DataStoreInterface` | 15 | 0002 |
| `free:includes/Core/Blocks.php::Blocks` | 12 | bootstrap-and-container |
| `free:includes/Core/Blocks.php::apply_font()` | 25 | 0067 |
| `free:includes/Core/Blocks.php::gate_pro_blocks()` | 24 | 0019, 0052, eval/business-questions |
| `free:includes/Core/Blocks.php::print_font_style()` | 141 | 0067 |
| `free:includes/Core/Blocks.php::register_blocks()` | 22 | 0062, blocks-shortcodes-and-elementor |
| `free:includes/Core/LegacyServices.php::LegacyServices` | 32 | bootstrap-and-container |
| `free:includes/Core/LegacyServices.php::get()` | 63 | 0001 |
| `free:includes/Core/LegacyServices.php::init_classes()` | 49 | 0001, bootstrap-and-container |
| `free:includes/Core/Localization.php::Localization` | 12 | bootstrap-and-container |
| `free:includes/Core/Localization.php::add_lazy_texts()` | 30 | 0054 |
| `free:includes/Core/Localization.php::localization_setup()` | 29 | 0054, eval/business-questions |
| `free:includes/Core/Plugin.php::Plugin` | 15 | bootstrap-and-container |
| `free:includes/Core/Plugin.php::boot()` | 51 | 0001, bootstrap-and-container |
| `free:includes/Core/Plugin.php::is_pro_exists()` | 103 | 0019 |
| `free:includes/Core/ProGuard.php::MIN_PRO_PLATFORM` | 23 | 0005 |
| `free:includes/Core/ProGuard.php::MIN_PRO_VERSION` | 28 | 0005 |
| `free:includes/Core/ProGuard.php::ProGuard` | 18 | 0005, bootstrap-and-container |
| `free:includes/Core/ProGuard.php::drop_pro_rewrite_rules()` | 40 | 0005 |
| `free:includes/Core/ProGuard.php::is_outdated()` | 76 | 0005 |
| `free:includes/Core/ProGuard.php::pro_update_notice()` | 38 | 0005 |
| `free:includes/Core/ProGuard.php::stop_outdated_pro()` | 110 | 0005, bootstrap-and-container |
| `free:includes/Core/ProGuard.php::update_offer()` | 136 | 0005 |
| `free:includes/Core/ProGuard.php::update_pro_now()` | 39 | 0005 |
| `free:includes/Core/Widgets.php::Widgets` | 12 | bootstrap-and-container |
| `free:includes/Core/Widgets.php::register_widget()` | 22 | blocks-shortcodes-and-elementor |
| `free:includes/DependencyManagement/BaseServiceProvider.php::BaseServiceProvider` | 18 | bootstrap-and-container |
| `free:includes/DependencyManagement/BaseServiceProvider.php::register()` | 31 | 0001 |
| `free:includes/DependencyManagement/BaseServiceProvider.php::share_for_later()` | 97 | 0001 |
| `free:includes/DependencyManagement/BaseServiceProvider.php::share_with_implements_tags()` | 62 | 0001 |
| `free:includes/Dokan/VendorDashboard.php::add_docs_vendor_dashboard_menu()` | 42 | 0050 |
| `free:includes/Dokan/VendorDashboard.php::load_vendor_docs_template()` | 44 | docs-and-sections |
| `free:includes/Elementor.php::fix_existing_template_conditions()` | 138 | 0049 |
| `free:includes/Elementor.php::import_default_templates()` | 116 | 0006, 0049, eval/business-questions |
| `free:includes/Elementor.php::register_widgets()` | 20 | 0049, blocks-shortcodes-and-elementor |
| `free:includes/Elementor/Widgets/WasThisHelpful.php` | 1 | 0040 |
| `free:includes/Framework/Contracts/Hookable.php::Hookable` | 14 | 0001 |
| `free:includes/Frontend.php::docs_search_filter()` | 69 | engagement |
| `free:includes/Frontend.php::exclude_vendor_docs()` | 72 | 0023, data-and-stores |
| `free:includes/Frontend.php::hide_doc_comments_feed_link()` | 75 | 0023 |
| `free:includes/Frontend.php::template_loader()` | 86 | 0013, 0034, single-doc-page, site-frontend |
| `free:includes/Frontend/Colors.php::Colors` | 14 | single-doc-page, site-frontend |
| `free:includes/Frontend/Colors.php::READABLE` | 21 | 0037 |
| `free:includes/Frontend/Colors.php::READABLE_DEFAULT` | 36 | 0037 |
| `free:includes/Frontend/Colors.php::css()` | 45 | 0015 |
| `free:includes/Frontend/Colors.php::darken()` | 84 | 0037 |
| `free:includes/Frontend/Colors.php::of_theme()` | 103 | 0037 |
| `free:includes/Frontend/Colors.php::text_on()` | 84 | 0037, eval/business-questions |
| `free:includes/Frontend/DocPageBlock.php::render()` | 86 | 0013, 0034, single-doc-page, site-frontend |
| `free:includes/Frontend/DocsGridBlock.php::render()` | 104 | 0030, docs-home-and-templates, site-frontend |
| `free:includes/Frontend/DocsHomePart.php::DocsHomePart` | 10 | site-frontend |
| `free:includes/Frontend/DocsHomePart.php::entry()` | 28 | 0030 |
| `free:includes/Frontend/FaqPart.php::FaqPart` | 12 | site-frontend |
| `free:includes/Frontend/FeedbackPart.php::FeedbackPart` | 11 | site-frontend |
| `free:includes/Frontend/Html.php::Html` | 17 | site-frontend |
| `free:includes/Frontend/Html.php::el()` | 41 | 0012, security-model |
| `free:includes/Frontend/Html.php::raw()` | 13 | 0012 |
| `free:includes/Frontend/Icons.php::HUGEICONS` | 18 | 0029 |
| `free:includes/Frontend/Icons.php::Icons` | 11 | docs-and-sections |
| `free:includes/Frontend/Icons.php::has()` | 55 | eval/business-questions |
| `free:includes/Frontend/Icons.php::shapes()` | 38 | 0029 |
| `free:includes/Frontend/Kit.php::Kit` | 13 | site-frontend |
| `free:includes/Frontend/Kit.php::icon()` | 38 | 0054 |
| `free:includes/Frontend/Markdown.php::from_html()` | 61 | 0045 |
| `free:includes/Frontend/MarkdownPages.php::MOST` | 32 | 0045 |
| `free:includes/Frontend/MarkdownPages.php::all()` | 264 | 0023, 0024 |
| `free:includes/Frontend/MarkdownPages.php::is_asked()` | 186 | 0045 |
| `free:includes/Frontend/MarkdownPages.php::print_link()` | 110 | 0045 |
| `free:includes/Frontend/MarkdownPages.php::register_hooks()` | 102 | single-doc-page, site-frontend |
| `free:includes/Frontend/MarkdownPages.php::send_doc()` | 109 | 0024, 0045, eval/business-questions |
| `free:includes/Frontend/MarkdownPages.php::send_list()` | 107 | 0045 |
| `free:includes/Frontend/MarkdownPages.php::skip_count()` | 105 | 0045 |
| `free:includes/Frontend/PageBlock.php::draw()` | 23 | site-frontend |
| `free:includes/Frontend/PageFrame.php::BESIDE` | 35 | 0035 |
| `free:includes/Frontend/PageFrame.php::PageFrame` | 17 | docs-home-and-templates, single-doc-page, site-frontend |
| `free:includes/Frontend/PageFrame.php::SELECTORS` | 24 | 0036 |
| `free:includes/Frontend/PageFrame.php::SIDEBARS` | 49 | 0035 |
| `free:includes/Frontend/PageFrame.php::drop_part()` | 121 | 0036 |
| `free:includes/Frontend/PageFrame.php::drop_template()` | 123 | 0036 |
| `free:includes/Frontend/PageFrame.php::drop_title()` | 122 | 0036 |
| `free:includes/Frontend/PageFrame.php::is_at_top()` | 247 | 0035 |
| `free:includes/Frontend/PageFrame.php::is_docs_home()` | 97 | 0035 |
| `free:includes/Frontend/PageFrame.php::start()` | 84 | 0001, 0035, 0036, eval/business-questions |
| `free:includes/Frontend/PageFrame.php::widen_block()` | 107 | 0035 |
| `free:includes/Frontend/PageFrame.php::widen_shortcode()` | 106 | 0035 |
| `free:includes/Frontend/Prerender.php::ASKED_FOR` | 44 | 0046 |
| `free:includes/Frontend/Prerender.php::LEFT_OUT` | 36 | 0046 |
| `free:includes/Frontend/Prerender.php::LINKS` | 28 | 0046 |
| `free:includes/Frontend/Prerender.php::Prerender` | 17 | single-doc-page, site-frontend |
| `free:includes/Frontend/Prerender.php::addresses()` | 103 | 0046 |
| `free:includes/Frontend/Prerender.php::print_count()` | 73 | 0046 |
| `free:includes/Frontend/Prerender.php::print_rules()` | 72 | 0046, eval/business-questions |
| `free:includes/Frontend/Renderer.php::Renderer` | 21 | site-frontend |
| `free:includes/Frontend/Renderer.php::config()` | 340 | security-model |
| `free:includes/Frontend/Renderer.php::enqueue()` | 209 | 0012 |
| `free:includes/Frontend/Renderer.php::enqueue_single_doc()` | 380 | 0013, 0054 |
| `free:includes/Frontend/Renderer.php::enqueue_style()` | 238 | 0054, eval/business-questions |
| `free:includes/Frontend/Renderer.php::feedback()` | 178 | site-frontend |
| `free:includes/Frontend/Renderer.php::late_style()` | 217 | 0012 |
| `free:includes/Frontend/Renderer.php::main_tag()` | 367 | 0013 |
| `free:includes/Frontend/Renderer.php::part()` | 147 | 0012, 0019, site-frontend |
| `free:includes/Frontend/Renderer.php::replaces()` | 90 | 0012, 0016 |
| `free:includes/Frontend/Renderer.php::template_style()` | 268 | 0014 |
| `free:includes/Frontend/Templates/ArticleTemplate.php::ArticleTemplate` | 16 | 0014, single-doc-page |
| `free:includes/Frontend/Templates/ArticleTemplate.php::top()` | 67 | 0014 |
| `free:includes/Frontend/Templates/Cards.php::has_dark()` | 24 | 0031 |
| `free:includes/Frontend/Templates/Cards.php::options()` | 38 | eval/business-questions |
| `free:includes/Frontend/Templates/Directory.php::letter()` | 66 | eval/business-questions |
| `free:includes/Frontend/Templates/HelpDesk.php::CARDS` | 24 | 0032 |
| `free:includes/Frontend/Templates/HelpDesk.php::data()` | 64 | eval/business-questions |
| `free:includes/Frontend/Templates/HomeTemplate.php::HomeTemplate` | 18 | 0014, docs-home-and-templates |
| `free:includes/Frontend/Templates/HomeTemplate.php::data()` | 13 | 0014, 0032 |
| `free:includes/Frontend/Templates/HomeTemplate.php::fallback_icon()` | 126 | 0029 |
| `free:includes/Frontend/Templates/Tiles.php::fallback_icon()` | 61 | 0029 |
| `free:includes/Frontend/icon-list-hugeicons.php` | 1 | 0029 |
| `free:includes/Frontend/icon-list.php` | 1 | 0029 |
| `free:includes/Installer.php::maybe_create_docs_page()` | 19 | 0053, 0059, eval/business-questions, bootstrap-and-container |
| `free:includes/Installer.php::run()` | 18 | 0059, bootstrap-and-container, docs-and-sections |
| `free:includes/Installer.php::timestamps()` | 22 | 0059 |
| `free:includes/Models/Doc.php::Doc` | 15 | data-and-stores, docs-and-sections, security-model |
| `free:includes/Models/Doc.php::LISTED_STATUSES` | 29 | 0022 |
| `free:includes/Models/Doc.php::MAX_LEVELS` | 36 | 0021, eval/business-questions |
| `free:includes/Models/Doc.php::POST_TYPE` | 22 | 0021 |
| `free:includes/Models/Faq.php::Faq` | 12 | data-and-stores |
| `free:includes/Models/FaqGroup.php::FaqGroup` | 12 | data-and-stores |
| `free:includes/Post_Types.php::Post_Types` | 13 | docs-and-sections |
| `free:includes/Post_Types.php::register_faq_post_type()` | 67 | 0043 |
| `free:includes/Post_Types.php::register_post_type()` | 57 | 0021, 0053, 0061, eval/business-questions |
| `free:includes/Post_Types.php::register_taxonomy()` | 58 | 0053, 0063, eval/business-questions |
| `free:includes/REST/AiController.php::AiController` | 14 | rest-and-permissions |
| `free:includes/REST/AiController.php::generate()` | 69 | ai |
| `free:includes/REST/AiController.php::register_routes()` | 66 | 0047 |
| `free:includes/REST/AiSummaryController.php::AiSummaryController` | 15 | rest-and-permissions |
| `free:includes/REST/AiSummaryController.php::register_routes()` | 49 | ai |
| `free:includes/REST/AnalyticsController.php::AnalyticsController` | 15 | rest-and-permissions |
| `free:includes/REST/AnalyticsController.php::count_view_permissions_check()` | 79 | 0020 |
| `free:includes/REST/DocTrashController.php::DocTrashController` | 15 | rest-and-permissions |
| `free:includes/REST/DocTrashController.php::register_routes()` | 49 | docs-and-sections |
| `free:includes/REST/DocsController.php::DocsController` | 19 | rest-and-permissions |
| `free:includes/REST/DocsController.php::delete_item_permissions_check()` | 159 | 0025, security-model |
| `free:includes/REST/DocsController.php::doc_permission()` | 346 | 0026 |
| `free:includes/REST/DocsController.php::field_args()` | 95 | 0028 |
| `free:includes/REST/DocsController.php::publish_permission()` | 422 | 0026 |
| `free:includes/REST/DocsController.php::register_routes()` | 80 | docs-and-sections |
| `free:includes/REST/DocsController.php::title_error()` | 530 | 0028 |
| `free:includes/REST/DocsController.php::validate_icon()` | 232 | 0029 |
| `free:includes/REST/FaqGroupsController.php::FaqGroupsController` | 14 | rest-and-permissions |
| `free:includes/REST/FaqsController.php::FaqsController` | 13 | rest-and-permissions |
| `free:includes/REST/FeedbackController.php::FeedbackController` | 23 | rest-and-permissions |
| `free:includes/REST/FeedbackController.php::send_mail()` | 90 | 0042 |
| `free:includes/REST/IconsController.php::IconsController` | 13 | rest-and-permissions |
| `free:includes/REST/IconsController.php::get_items_permissions_check()` | 52 | 0029 |
| `free:includes/REST/Manager.php::register_routes()` | 23 | 0003, 0019, bootstrap-and-container, rest-and-permissions |
| `free:includes/REST/MigrationController.php::MigrationController` | 12 | rest-and-permissions |
| `free:includes/REST/MigrationController.php::admin_permissions_check()` | 51 | 0048 |
| `free:includes/REST/PromotionController.php::PromotionController` | 12 | rest-and-permissions |
| `free:includes/REST/RestController.php::$namespace` | 33 | 0003 |
| `free:includes/REST/RestController.php::RestController` | 19 | 0002, rest-and-permissions |
| `free:includes/REST/RestController.php::get_collection_params()` | 116 | 0003 |
| `free:includes/REST/RestController.php::id_arg()` | 82 | 0003 |
| `free:includes/REST/RestController.php::ids_arg()` | 99 | 0003 |
| `free:includes/REST/RestController.php::paginated()` | 152 | 0003 |
| `free:includes/REST/RestController.php::permission_cap()` | 45 | 0003 |
| `free:includes/REST/SearchController.php::SearchController` | 17 | rest-and-permissions |
| `free:includes/REST/SearchController.php::get_collection_params()` | 62 | 0003 |
| `free:includes/REST/SettingsController.php::SettingsController` | 12 | rest-and-permissions |
| `free:includes/REST/SettingsController.php::get_item_permissions_check()` | 51 | 0003 |
| `free:includes/REST/ShortcodePagesController.php::ShortcodePagesController` | 15 | rest-and-permissions |
| `free:includes/REST/UpgraderController.php::UpgraderController` | 14 | rest-and-permissions |
| `free:includes/Services/Ai/Anthropic.php::Anthropic` | 12 | ai |
| `free:includes/Services/Ai/Client.php::Client` | 18 | ai |
| `free:includes/Services/Ai/Client.php::TEXTS_PER_HOUR` | 25 | 0047 |
| `free:includes/Services/Ai/Client.php::failure()` | 161 | 0020, 0047 |
| `free:includes/Services/Ai/Client.php::generate()` | 113 | 0020, 0064, eval/business-questions, security-model |
| `free:includes/Services/Ai/Client.php::key()` | 75 | 0020, 0047 |
| `free:includes/Services/Ai/Client.php::models()` | 187 | 0064 |
| `free:includes/Services/Ai/DocWriter.php::ALLOWED_HTML` | 17 | 0047, security-model |
| `free:includes/Services/Ai/DocWriter.php::DocWriter` | 10 | ai |
| `free:includes/Services/Ai/Google.php::Google` | 12 | ai |
| `free:includes/Services/Ai/Images.php::Images` | 13 | ai |
| `free:includes/Services/Ai/Images.php::TYPES` | 20 | security-model |
| `free:includes/Services/Ai/Images.php::load()` | 150 | security-model |
| `free:includes/Services/Ai/Models.php::Models` | 13 | ai |
| `free:includes/Services/Ai/Models.php::get()` | 71 | 0047 |
| `free:includes/Services/Ai/OpenAi.php::OpenAi` | 12 | ai |
| `free:includes/Services/Ai/Summary.php::Summary` | 17 | ai |
| `free:includes/Services/Ai/Summary.php::can_read()` | 96 | 0024 |
| `free:includes/Services/Ai/Summary.php::generate()` | 163 | 0047 |
| `free:includes/Services/Analytics.php::Analytics` | 17 | engagement |
| `free:includes/Services/Analytics.php::KEPT_DAYS` | 31 | 0041, data-and-stores |
| `free:includes/Services/Analytics.php::PERSONAL` | 51 | 0041, eval/business-questions |
| `free:includes/Services/Analytics.php::SEARCHES_PER_HOUR` | 43 | 0041 |
| `free:includes/Services/Analytics.php::VIEWS_PER_HOUR` | 42 | 0041 |
| `free:includes/Services/Analytics.php::count_search()` | 240 | 0041 |
| `free:includes/Services/Analytics.php::count_view()` | 178 | 0041, 0057, eval/business-questions |
| `free:includes/Services/Analytics.php::start_counting()` | 131 | 0006 |
| `free:includes/Services/Analytics.php::stats()` | 65 | eval/business-questions |
| `free:includes/Services/DocAccess.php::DocAccess` | 18 | data-and-stores, docs-and-sections |
| `free:includes/Services/DocAccess.php::can_create()` | 107 | 0019, 0026 |
| `free:includes/Services/DocAccess.php::can_list()` | 87 | 0026 |
| `free:includes/Services/DocAccess.php::can_place()` | 128 | 0019, 0026 |
| `free:includes/Services/DocAccess.php::can_read()` | 62 | 0019, 0022, 0045, README, eval/business-questions, security-model |
| `free:includes/Services/DocAccess.php::can_read_vendor_doc()` | 64 | 0022, 0050, eval/business-questions |
| `free:includes/Services/DocAccess.php::check_place()` | 46 | 0021, docs-and-sections, security-model |
| `free:includes/Services/DocAccess.php::is_too_deep()` | 222 | 0021, eval/business-questions |
| `free:includes/Services/DocTemplates.php::DocTemplates` | 26 | docs-home-and-templates, single-doc-page, site-frontend |
| `free:includes/Services/DocTemplates.php::OPTIONS` | 49 | 0014, 0031 |
| `free:includes/Services/DocTemplates.php::OWN` | 72 | 0014, 0030, 0032 |
| `free:includes/Services/DocTemplates.php::PREVIEW` | 79 | 0051 |
| `free:includes/Services/DocTemplates.php::article()` | 267 | 0014, 0033, 0051 |
| `free:includes/Services/DocTemplates.php::articles()` | 55 | 0014, 0033, eval/business-questions |
| `free:includes/Services/DocTemplates.php::home()` | 237 | 0014, 0031, 0051, eval/business-questions |
| `free:includes/Services/DocTemplates.php::homes()` | 193 | 0014, 0031, eval/business-questions |
| `free:includes/Services/DocTemplates.php::max_width()` | 297 | 0035, eval/business-questions |
| `free:includes/Services/DocTemplates.php::options()` | 315 | 0014 |
| `free:includes/Services/DocTemplates.php::part()` | 284 | 0036 |
| `free:includes/Services/DocTemplates.php::tried()` | 93 | 0051, eval/business-questions, security-model |
| `free:includes/Services/DocTemplates.php::use_theme_color()` | 130 | 0037 |
| `free:includes/Services/DocTrash.php::DocTrash` | 18 | docs-and-sections |
| `free:includes/Services/DocTrash.php::EMPTY_BATCH` | 25 | 0025 |
| `free:includes/Services/DocTrash.php::delete_descendants()` | 66 | 0025 |
| `free:includes/Services/DocTrash.php::keep_previous_status()` | 65 | 0025, eval/business-questions |
| `free:includes/Services/DocTrash.php::listing()` | 152 | 0021, 0025, eval/business-questions |
| `free:includes/Services/DocTrash.php::register_hooks()` | 62 | 0025 |
| `free:includes/Services/DocTrash.php::restore()` | 207 | eval/business-questions |
| `free:includes/Services/DocTrash.php::restore_slug()` | 322 | 0025 |
| `free:includes/Services/DocTrash.php::trash_descendants()` | 63 | 0025 |
| `free:includes/Services/DocTrash.php::untrash_descendants()` | 64 | 0025, eval/business-questions |
| `free:includes/Services/DocTree.php::DocTree` | 14 | docs-and-sections |
| `free:includes/Services/DocTree.php::board()` | 116 | 0065, data-and-stores |
| `free:includes/Services/DocTree.php::changed_since()` | 186 | 0027 |
| `free:includes/Services/DocTree.php::create()` | 148 | docs-and-sections |
| `free:includes/Services/DocTree.php::neighbours()` | 413 | 0044, eval/business-questions |
| `free:includes/Services/DocTree.php::reading_order()` | 371 | 0023 |
| `free:includes/Services/DocTree.php::reorder()` | 284 | 0026, 0027, eval/business-questions |
| `free:includes/Services/DocTree.php::saved()` | 162 | 0020 |
| `free:includes/Services/DocTree.php::set_status()` | 320 | 0026, 0028 |
| `free:includes/Services/DocTree.php::spread_vendor_flag()` | 219 | 0050 |
| `free:includes/Services/DocTree.php::take_vendor_flag()` | 262 | 0050 |
| `free:includes/Services/DocTree.php::update()` | 190 | 0027 |
| `free:includes/Services/DocVisibility.php::DocVisibility` | 24 | data-and-stores, docs-and-sections |
| `free:includes/Services/DocVisibility.php::exclude_comments_from_feed()` | 84 | 0023 |
| `free:includes/Services/DocVisibility.php::exclude_comments_from_rest()` | 83 | 0023 |
| `free:includes/Services/DocVisibility.php::exclude_from_main_query()` | 79 | 0023 |
| `free:includes/Services/DocVisibility.php::exclude_from_oembed()` | 85 | 0023, eval/business-questions |
| `free:includes/Services/DocVisibility.php::exclude_from_rest_query()` | 76 | 0023 |
| `free:includes/Services/DocVisibility.php::exclude_from_rest_search()` | 77 | 0023 |
| `free:includes/Services/DocVisibility.php::exclude_from_sitemap()` | 80 | 0023, eval/business-questions |
| `free:includes/Services/DocVisibility.php::guard_rest_item()` | 81 | 0022, rest-and-permissions |
| `free:includes/Services/DocVisibility.php::hidden_ids()` | 98 | 0022, eval/business-questions |
| `free:includes/Services/DocVisibility.php::hide_single_doc()` | 75 | 0022, eval/business-questions, security-model |
| `free:includes/Services/DocVisibility.php::hide_vendor_flag()` | 82 | 0050 |
| `free:includes/Services/DocVisibility.php::register_hooks()` | 74 | security-model |
| `free:includes/Services/DocVisibility.php::restrict_query_args()` | 193 | 0023 |
| `free:includes/Services/DocVisibility.php::unlisted_ids()` | 138 | 0023 |
| `free:includes/Services/DocsHome.php::DocsHome` | 14 | docs-home-and-templates |
| `free:includes/Services/DocsHome.php::page()` | 65 | 0030, eval/business-questions, data-and-stores |
| `free:includes/Services/DocsHome.php::popular()` | 265 | 0032 |
| `free:includes/Services/DocsHome.php::readable()` | 85 | 0023 |
| `free:includes/Services/DocsHome.php::summary()` | 235 | 0024, 0031, eval/business-questions |
| `free:includes/Services/DocsHome.php::within()` | 267 | 0032, eval/business-questions |
| `free:includes/Services/Faqs.php::Faqs` | 16 | engagement |
| `free:includes/Services/Faqs.php::clean()` | 233 | 0043 |
| `free:includes/Services/Faqs.php::create()` | 232 | 0043 |
| `free:includes/Services/Faqs.php::delete_group()` | 354 | 0043, eval/business-questions |
| `free:includes/Services/Faqs.php::duplicate_group()` | 373 | 0043, eval/business-questions |
| `free:includes/Services/Faqs.php::for_page()` | 120 | eval/business-questions |
| `free:includes/Services/FeedbackMail.php::FeedbackMail` | 17 | engagement |
| `free:includes/Services/FeedbackMail.php::MAILS_PER_HOUR` | 24 | 0042 |
| `free:includes/Services/FeedbackMail.php::help_recipient()` | 220 | 0042 |
| `free:includes/Services/FeedbackMail.php::mail_feedback()` | 102 | 0042 |
| `free:includes/Services/FeedbackMail.php::send()` | 77 | 0042, eval/business-questions |
| `free:includes/Services/FeedbackMail.php::send_help()` | 175 | security-model |
| `free:includes/Services/Migration.php::BATCH` | 23 | 0048 |
| `free:includes/Services/Migration.php::Migration` | 16 | docs-and-sections |
| `free:includes/Services/Migration.php::is_source_active()` | 69 | 0048 |
| `free:includes/Services/Migration.php::state()` | 58 | 0048 |
| `free:includes/Services/Migration.php::step()` | 19 | 0048, eval/business-questions |
| `free:includes/Services/Promotion.php::current()` | 50 | 0052, security-model |
| `free:includes/Services/Promotion.php::latest()` | 64 | 0064 |
| `free:includes/Services/RateLimiter.php::RateLimiter` | 15 | engagement |
| `free:includes/Services/RateLimiter.php::hit()` | 51 | 0058, eval/business-questions, rest-and-permissions, security-model |
| `free:includes/Services/Search.php::SEARCHES_PER_MINUTE` | 26 | 0039 |
| `free:includes/Services/Search.php::Search` | 17 | engagement |
| `free:includes/Services/Search.php::find()` | 112 | 0039 |
| `free:includes/Services/Search.php::grid_cards()` | 256 | 0049 |
| `free:includes/Services/Search.php::modal_docs()` | 204 | 0039 |
| `free:includes/Services/Search.php::quick()` | 166 | 0039, eval/business-questions |
| `free:includes/Services/Search.php::vendor_modal_docs()` | 224 | 0050 |
| `free:includes/Services/SearchExcerpt.php::LENGTH` | 19 | eval/business-questions |
| `free:includes/Services/SearchExcerpt.php::SearchExcerpt` | 12 | engagement |
| `free:includes/Services/SearchExcerpt.php::around()` | 50 | 0024, 0039, eval/business-questions |
| `free:includes/Services/Settings.php::ADMIN_GROUPS` | 29 | 0011, 0026, security-model |
| `free:includes/Services/Settings.php::clean()` | 181 | 0051 |
| `free:includes/Services/Settings.php::current_user_can_manage()` | 74 | 0011, 0026, eval/business-questions |
| `free:includes/Services/Settings.php::get()` | 121 | 0011 |
| `free:includes/Services/Settings.php::present()` | 122 | 0020, 0047, eval/business-questions |
| `free:includes/Services/Settings.php::sanitize()` | 138 | 0020 |
| `free:includes/Services/Settings.php::save()` | 137 | 0007, 0011 |
| `free:includes/Services/Settings.php::shown_value()` | 304 | 0011 |
| `free:includes/Services/ShortcodePages.php::BLOCKS` | 19 | 0056 |
| `free:includes/Services/ShortcodePages.php::ShortcodePages` | 12 | docs-home-and-templates |
| `free:includes/Services/ShortcodePages.php::all()` | 50 | 0056 |
| `free:includes/Services/ShortcodePages.php::drawn_elsewhere()` | 90 | 0056 |
| `free:includes/Services/SingleDoc.php::SingleDoc` | 12 | single-doc-page |
| `free:includes/Services/SingleDoc.php::WORDS_PER_MINUTE` | 19 | eval/business-questions |
| `free:includes/Services/SingleDoc.php::label()` | 151 | 0044, 0063, eval/business-questions |
| `free:includes/Services/SingleDoc.php::minutes()` | 130 | 0024, 0044, eval/business-questions |
| `free:includes/Services/SingleDoc.php::other_docs()` | 107 | 0038 |
| `free:includes/Services/SingleDoc.php::rows()` | 64 | 0021, eval/business-questions |
| `free:includes/Services/Upgrader.php::run()` | 11 | 0006 |
| `free:includes/Services/Upgrader.php::state()` | 50 | upgrades-and-guards |
| `free:includes/Services/Voting.php::COMMENT_LENGTH` | 34 | 0040 |
| `free:includes/Services/Voting.php::VOTES_PER_HOUR` | 20 | 0040 |
| `free:includes/Services/Voting.php::Voting` | 13 | engagement |
| `free:includes/Services/Voting.php::allowed()` | 107 | 0002, 0040 |
| `free:includes/Services/Voting.php::vote()` | 148 | 0002, 0040, eval/business-questions |
| `free:includes/Settings/SettingsFields.php::ai_fields()` | 102 | ai |
| `free:includes/Settings/SettingsFields.php::groups()` | 87 | 0011 |
| `free:includes/Settings/TemplateFields.php::all()` | 25 | 0011, docs-home-and-templates |
| `free:includes/Settings/TemplateFields.php::template()` | 31 | 0052 |
| `free:includes/Shortcode.php::faq_shortcode()` | 25 | engagement, site-frontend |
| `free:includes/Shortcode.php::register_hooks()` | 23 | blocks-shortcodes-and-elementor |
| `free:includes/Shortcode.php::shortcode()` | 24 | docs-home-and-templates, site-frontend |
| `free:includes/Shortcode.php::wedocs()` | 24 | 0016, 0030, eval/business-questions |
| `free:includes/Shortcode.php::wedocs_faq()` | 25 | 0016, 0043 |
| `free:includes/Stores/AiModelStore.php::AiModelStore` | 13 | data-and-stores |
| `free:includes/Stores/AiModelStore.php::name()` | 8 | 0020 |
| `free:includes/Stores/AiSummaryStore.php::AiSummaryStore` | 12 | data-and-stores |
| `free:includes/Stores/AnalyticsStore.php::AnalyticsStore` | 14 | data-and-stores |
| `free:includes/Stores/AnalyticsStore.php::add_view()` | 51 | data-and-stores |
| `free:includes/Stores/AnalyticsStore.php::has_viewed()` | 33 | 0041 |
| `free:includes/Stores/DocListStore.php::DocListStore` | 14 | data-and-stores, docs-home-and-templates |
| `free:includes/Stores/DocListStore.php::below()` | 177 | 0021 |
| `free:includes/Stores/DocListStore.php::docs()` | 37 | 0023 |
| `free:includes/Stores/DocListStore.php::open_articles()` | 59 | 0024 |
| `free:includes/Stores/DocListStore.php::sample_article()` | 129 | 0024, 0051 |
| `free:includes/Stores/DocStore.php::DocStore` | 14 | 0002, data-and-stores, docs-and-sections |
| `free:includes/Stores/DocStore.php::ICON_META` | 35 | 0029 |
| `free:includes/Stores/DocStore.php::TRASHED_WITH_META` | 21 | 0025 |
| `free:includes/Stores/DocStore.php::VENDOR_META` | 28 | 0050 |
| `free:includes/Stores/DocStore.php::child_parents()` | 273 | 0027 |
| `free:includes/Stores/DocStore.php::descendant_counts()` | 320 | 0021 |
| `free:includes/Stores/DocStore.php::find()` | 73 | README |
| `free:includes/Stores/DocStore.php::find_many()` | 110 | data-and-stores |
| `free:includes/Stores/DocStore.php::name()` | 683 | README |
| `free:includes/Stores/DocStore.php::next_position()` | 362 | 0027, eval/business-questions |
| `free:includes/Stores/DocStore.php::published_rows()` | 555 | 0027, eval/business-questions |
| `free:includes/Stores/DocStore.php::query()` | 202 | 0027 |
| `free:includes/Stores/FaqStore.php::FaqStore` | 16 | 0002, data-and-stores |
| `free:includes/Stores/FeedbackStore.php::COMMENTS_KEPT` | 51 | 0040 |
| `free:includes/Stores/FeedbackStore.php::COUNT_META` | 20 | 0040 |
| `free:includes/Stores/FeedbackStore.php::FeedbackStore` | 13 | data-and-stores, engagement |
| `free:includes/Stores/FeedbackStore.php::mail_recipient()` | 215 | 0042, eval/business-questions |
| `free:includes/Stores/FeedbackStore.php::remember_vote()` | 124 | 0057, eval/business-questions |
| `free:includes/Stores/HousekeepingStore.php::HousekeepingStore` | 12 | data-and-stores |
| `free:includes/Stores/MigrationStore.php::MigrationStore` | 16 | data-and-stores |
| `free:includes/Stores/MigrationStore.php::categories()` | 233 | 0048, eval/business-questions |
| `free:includes/Stores/MigrationStore.php::move_article()` | 327 | 0048 |
| `free:includes/Stores/MigrationStore.php::one_at_a_time()` | 389 | 0048 |
| `free:includes/Stores/PageStore.php::MOST` | 17 | 0056 |
| `free:includes/Stores/PageStore.php::PageStore` | 10 | data-and-stores |
| `free:includes/Stores/SearchStore.php::SearchStore` | 14 | data-and-stores |
| `free:includes/Stores/SearchStore.php::matches()` | 26 | eval/business-questions |
| `free:includes/Stores/SettingsStore.php::FLAT_KEYS` | 27 | 0006 |
| `free:includes/Stores/SettingsStore.php::SettingsStore` | 13 | data-and-stores |
| `free:includes/Stores/SettingsStore.php::changed_groups()` | 83 | 0006 |
| `free:includes/Stores/SettingsStore.php::effective()` | 9 | 0006 |
| `free:includes/Stores/SettingsStore.php::one_at_a_time()` | 120 | 0011 |
| `free:includes/Stores/StatsStore.php::MAX_TERMS` | 38 | 0041 |
| `free:includes/Stores/StatsStore.php::StatsStore` | 15 | data-and-stores, engagement |
| `free:includes/Stores/StatsStore.php::create_tables()` | 79 | 0041, 0059, data-and-stores, upgrades-and-guards |
| `free:includes/Stores/StatsStore.php::is_current()` | 67 | 0006 |
| `free:includes/Stores/TemplateStore.php::TemplateStore` | 10 | data-and-stores |
| `free:includes/Stores/WidgetStore.php::WidgetStore` | 10 | data-and-stores |
| `free:includes/Templates/SingleDocTemplate.php::output_article_schema()` | 41 | 0024, 0034 |
| `free:includes/Templates/SiteTemplates.php::register()` | 49 | 0014, 0034, blocks-shortcodes-and-elementor, docs-home-and-templates |
| `free:includes/Templates/SiteTemplates.php::use_chosen()` | 140 | 0034, eval/business-questions |
| `free:includes/Templates/TemplateManager.php::maybe_reset_db_template()` | 100 | 0006, 0034 |
| `free:includes/Theme/Astra.php::page_layout()` | 20 | 0060, eval/business-questions |
| `free:includes/Theme/Twenty_Fifteen.php::wrapper_start()` | 25 | 0060 |
| `free:includes/Theme/Twenty_Seventeen.php::body_classes()` | 20 | 0060 |
| `free:includes/Theme_Support.php::theme_support()` | 43 | 0013, 0060 |
| `free:includes/Upgrader/Abstracts/UpgradeHandler.php::UpgradeHandler` | 11 | upgrades-and-guards |
| `free:includes/Upgrader/Upgrades/Upgrades.php::$class_list` | 12 | 0006, upgrades-and-guards |
| `free:includes/Upgrader/Upgrades/V_2_0_2.php::handle_upgrade()` | 29 | upgrades-and-guards |
| `free:includes/Upgrader/Upgrades/V_2_1_17.php::handle_upgrade()` | 30 | upgrades-and-guards |
| `free:includes/Widget.php::widget()` | 25 | 0039, engagement |
| `free:includes/functions.php::wedocs_breadcrumbs()` | 291 | 0044, single-doc-page |
| `free:includes/functions.php::wedocs_comments_template()` | 1528 | 0013 |
| `free:includes/functions.php::wedocs_doc_nav()` | 418 | single-doc-page |
| `free:includes/functions.php::wedocs_elementor_can_render_single_doc()` | 1267 | 0034, eval/business-questions |
| `free:includes/functions.php::wedocs_escape_shortcodes()` | 1076 | security-model |
| `free:includes/functions.php::wedocs_get_ai_provider_configs()` | 841 | 0047 |
| `free:includes/functions.php::wedocs_get_ai_settings_for_frontend()` | 1031 | 0020 |
| `free:includes/functions.php::wedocs_get_client_ip()` | 1475 | 0058, security-model |
| `free:includes/functions.php::wedocs_get_general_settings()` | 244 | 0002 |
| `free:includes/functions.php::wedocs_get_option()` | 544 | 0002 |
| `free:includes/functions.php::wedocs_get_publish_cap()` | 637 | 0008 |
| `free:includes/functions.php::wedocs_get_search_note()` | 1594 | 0039 |
| `free:includes/functions.php::wedocs_get_single_doc_renderer()` | 1257 | 0013, 0034, eval/business-questions, single-doc-page |
| `free:includes/functions.php::wedocs_get_template_part()` | 22 | 0013 |
| `free:includes/functions.php::wedocs_get_the_doc_tags()` | 498 | 0063, single-doc-page |
| `free:includes/functions.php::wedocs_has_anonymous_voted()` | 1409 | eval/business-questions |
| `free:includes/functions.php::wedocs_is_pro_active()` | 1087 | 0005 |
| `free:includes/functions.php::wedocs_locate_template()` | 86 | 0016 |
| `free:includes/functions.php::wedocs_pro_exists()` | 766 | 0005 |
| `free:includes/functions.php::wedocs_pro_lock()` | 1089 | 0052 |
| `free:includes/functions.php::wedocs_record_anonymous_vote()` | 1443 | 0040 |
| `free:includes/functions.php::wedocs_sanitize_tag_name()` | 1554 | security-model |
| `free:includes/functions.php::wedocs_template_wrapper_end()` | 656 | 0060 |
| `free:includes/functions.php::wedocs_template_wrapper_start()` | 641 | 0060 |
| `free:includes/functions.php::wedocs_usable_single_doc_renderer()` | 1268 | 0034 |
| `free:includes/functions.php::wedocs_user_documentation_handling_capabilities()` | 714 | 0026, eval/business-questions, bootstrap-and-container |
| `free:phpcs.xml.dist` | 1 | security-model |
| `free:phpunit.xml.dist` | 1 | 0018 |
| `free:src/admin/app/Providers.tsx::tokens` | 17 | 0009 |
| `free:src/admin/app/SiteSwitcher.tsx::SiteSwitcher()` | 15 | 0008 |
| `free:src/admin/app/router.tsx::HomePage()` | 162 | 0008 |
| `free:src/admin/app/router.tsx::baseRoutes()` | 174 | 0008, admin-app |
| `free:src/admin/app/router.tsx::wrap()` | 231 | 0010 |
| `free:src/admin/app/useMenuMode.ts::useMenuMode()` | 40 | 0009 |
| `free:src/admin/features/dashboard/DashboardScreen.tsx` | 1 | engagement |
| `free:src/admin/features/docs/EntryDialog.tsx` | 1 | 0028, eval/business-questions |
| `free:src/admin/features/docs/extras.tsx` | 1 | docs-and-sections |
| `free:src/admin/features/docs/index.tsx` | 1 | docs-and-sections |
| `free:src/admin/features/docs/model.ts::FREE_LEVELS` | 43 | 0021, eval/business-questions |
| `free:src/admin/features/docs/model.ts::visibleDocs()` | 64 | 0065 |
| `free:src/admin/features/faq/FaqScreen.tsx` | 1 | engagement |
| `free:src/admin/features/migration/MigrationSteps.tsx` | 1 | docs-and-sections |
| `free:src/admin/features/notices/Notices.tsx::ProUpdateNotice` | 154 | 0005 |
| `free:src/admin/features/settings/PageCheck.tsx::PageCheck` | 16 | 0056, eval/business-questions |
| `free:src/admin/features/settings/SettingsSearch.tsx::findSettings()` | 36 | 0011 |
| `free:src/admin/features/settings/ShortcodeHelp.tsx` | 1 | docs-home-and-templates |
| `free:src/admin/features/settings/panels.ts::SETTINGS_PANELS` | 46 | 0011, 0052 |
| `free:src/admin/features/settings/shortcodes.ts::writeShortcode()` | 248 | 0056 |
| `free:src/admin/features/trash/TrashScreen.tsx` | 1 | 0025, docs-and-sections |
| `free:src/admin/index.tsx::mount()` | 36 | 0010, admin-app |
| `free:src/admin/shared/components/CapabilityGate.tsx::CapabilityGate()` | 21 | 0008 |
| `free:src/admin/shared/components/Pager.tsx::PER_PAGE` | 16 | 0065, eval/business-questions |
| `free:src/admin/shared/components/Pager.tsx::usePages()` | 35 | admin-app |
| `free:src/admin/shared/components/ViewSwitch.tsx::useView()` | 22 | 0009, 0065 |
| `free:src/admin/shared/components/WhatsNew.tsx::WhatsNew` | 24 | 0064 |
| `free:src/admin/shared/filters/index.ts::FILTERS` | 10 | 0010, 0019, admin-app |
| `free:src/admin/shared/nav/index.ts::PRO_PREVIEWS` | 118 | 0052 |
| `free:src/admin/shared/nav/index.ts::useNav()` | 212 | 0009 |
| `free:src/admin/shared/nav/index.ts::visibleGroups()` | 183 | 0010 |
| `free:src/admin/shared/runtime/expose.ts::exposeRuntime()` | 37 | 0010 |
| `free:src/admin/shared/utils/request.ts::normalizeError()` | 60 | 0020 |
| `free:src/admin/shared/utils/request.ts::request()` | 4 | 0010 |
| `free:src/admin/shared/utils/writes.ts::createWrites()` | 10 | admin-app |
| `free:src/admin/stores/docs/index.ts::PER_PAGE` | 101 | 0065, eval/business-questions |
| `free:src/admin/stores/docs/index.ts::moveSection()` | 285 | 0027 |
| `free:src/admin/stores/docs/index.ts::saveEntry()` | 310 | 0027 |
| `free:src/admin/stores/settings/index.ts::addToPage()` | 376 | 0056 |
| `free:src/admin/stores/settings/index.ts::requestPosts` | 240 | admin-app |
| `free:src/admin/styles/fullscreen.css` | 1 | 0061 |
| `free:src/blocks/Breadcrumb/render.php` | 1 | 0066, eval/business-questions |
| `free:src/blocks/DocNavigation/render.php` | 1 | 0066 |
| `free:src/blocks/DocsGrid/render.php` | 1 | docs-home-and-templates |
| `free:src/blocks/HelpfulFeedback/render.php` | 1 | 0066 |
| `free:src/blocks/HelpfulModal/render.php` | 1 | 0066 |
| `free:src/blocks/LastUpdated/render.php` | 1 | 0066 |
| `free:src/blocks/PrintButton/render.php` | 1 | 0066 |
| `free:src/blocks/QuickSearch/render.php` | 1 | 0066, eval/business-questions |
| `free:src/blocks/QuickSearch/style.css` | 1 | 0067 |
| `free:src/blocks/ReadingProgress/block.json` | 1 | 0067 |
| `free:src/blocks/Search/save.js` | 1 | 0066 |
| `free:src/blocks/Sidebar/render.php` | 1 | 0066 |
| `free:src/blocks/components/docsOnly.js::BLOCKS` | 10 | 0062 |
| `free:src/blocks/index.js` | 1 | blocks-shortcodes-and-elementor |
| `free:src/editor/AiDocWriter.js` | 1 | ai |
| `free:src/editor/AiDocWriterModal.js` | 1 | 0047 |
| `free:src/frontend/dialogs/Help.tsx` | 1 | engagement |
| `free:src/frontend/dialogs/Search.tsx` | 1 | 0039, engagement |
| `free:src/frontend/dialogs/open.tsx::openHelp()` | 40 | 0012 |
| `free:src/frontend/dialogs/open.tsx::openSearch()` | 36 | 0012 |
| `free:src/frontend/index.ts::frontend` | 5 | 0019, engagement, site-frontend |
| `free:src/frontend/list-handle.ts::KEY` | 6 | 0038, 0057 |
| `free:src/frontend/list-handle.ts::STEP` | 7 | 0038 |
| `free:src/frontend/list-handle.ts::startListHandle` | 29 | 0038, eval/business-questions |
| `free:src/frontend/mount.tsx::Fallback` | 32 | 0012 |
| `free:src/frontend/mount.tsx::loaders` | 13 | 0012 |
| `free:src/frontend/mount.tsx::mount()` | 78 | 0012 |
| `free:src/frontend/mount.tsx::register()` | 95 | site-frontend |
| `free:src/frontend/pages.ts::usePartPages()` | 24 | 0012 |
| `free:src/frontend/parts/docs-home.tsx` | 1 | site-frontend |
| `free:src/frontend/parts/faq.tsx` | 1 | site-frontend |
| `free:src/frontend/parts/feedback.tsx` | 1 | site-frontend |
| `free:src/frontend/parts/home/directory.tsx` | 1 | site-frontend |
| `free:src/frontend/parts/home/help-desk.tsx` | 1 | site-frontend |
| `free:src/frontend/parts/home/tiles.tsx` | 1 | site-frontend |
| `free:src/frontend/postcss.config.js::scopeToFrontend` | 17 | 0015 |
| `free:src/frontend/request.ts::request()` | 19 | 0012 |
| `free:src/frontend/search.ts::LIMIT` | 25 | 0039 |
| `free:src/frontend/single-doc.ts` | 1 | single-doc-page |
| `free:src/frontend/single-doc.ts::LIST` | 111 | 0038, 0057 |
| `free:src/frontend/styles/article-compact.css` | 1 | 0033 |
| `free:src/frontend/styles/article-reader.css` | 1 | 0033 |
| `free:src/frontend/styles/colors.css` | 1 | 0015, 0037 |
| `free:src/frontend/styles/doc-drawer-phone.css` | 1 | 0038 |
| `free:src/frontend/styles/site/kit.css` | 1 | 0015 |
| `free:templates/block-templates/single-docs.html` | 1 | single-doc-page |
| `free:templates/content-feedback.php` | 1 | 0002, engagement, single-doc-page |
| `free:templates/content-modal.php` | 1 | engagement, single-doc-page |
| `free:templates/doc-children.php` | 1 | 0021, single-doc-page |
| `free:templates/doc-label.php` | 1 | single-doc-page |
| `free:templates/doc-page.php` | 1 | 0013, 0024, 0033, eval/business-questions, single-doc-page |
| `free:templates/doc-top.php` | 1 | single-doc-page |
| `free:templates/docs-sidebar.php` | 1 | 0038, eval/business-questions, single-doc-page |
| `free:templates/list-handle.php` | 1 | 0038, single-doc-page |
| `free:templates/single-docs.php` | 1 | 0013, single-doc-page |
| `free:templates/vendor-docs.php` | 1 | 0050 |
| `free:templates/vendor-single-doc.php` | 1 | 0050 |
| `free:tests/bootstrap.php` | 1 | build-release-and-tests |
| `free:tests/contracts/allowed-removals.txt` | 1 | 0007 |
| `free:tests/contracts/architecture.php` | 1 | 0001, 0002, 0018, security-model |
| `free:tests/contracts/architecture.php::architecture_layer_of()` | 16 | 0002 |
| `free:tests/contracts/contracts.php` | 1 | 0007, 0018 |
| `free:tests/contracts/runtime.php` | 1 | 0007, 0018 |
| `free:tests/js/css-scope.js::FULL_SCREEN` | 69 | 0015 |
| `free:tests/js/feedback.test.tsx` | 1 | 0012 |
| `free:tests/js/preview/server.mjs` | 1 | build-release-and-tests |
| `free:tests/js/runtime.test.ts` | 1 | 0007, 0010 |
| `free:tests/js/source-rules.test.ts` | 1 | 0007, 0010, 0015, 0018 |
| `free:tests/support/boot-probe.php` | 1 | bootstrap-and-container |
| `free:tests/support/class-wedocs-ajax-testcase.php` | 1 | build-release-and-tests |
| `free:tests/support/class-wedocs-docs-api-testcase.php` | 1 | build-release-and-tests |
| `free:tests/support/class-wedocs-process-guard.php::WeDocs_Process_Guard` | 33 | 0018 |
| `free:tests/support/class-wedocs-security-testcase.php` | 1 | build-release-and-tests |
| `free:tests/support/class-wedocs-visibility-testcase.php` | 1 | build-release-and-tests |
| `free:tests/support/fake-betterdocs.php` | 1 | build-release-and-tests |
| `free:tests/support/fake-dokan.php` | 1 | build-release-and-tests |
| `free:tests/support/fake-elementor.php` | 1 | build-release-and-tests |
| `free:tests/support/guard-runner.php` | 1 | 0004 |
| `free:tests/test-boot-guards.php::test_the_floor_is_the_same_everywhere_it_is_written()` | 80 | 0004 |
| `free:tests/test-core-boot.php::test_boot_added_the_hooks_of_each_service_in_the_old_order()` | 94 | bootstrap-and-container |
| `free:tests/test-db-version.php` | 1 | upgrades-and-guards |
| `free:tests/test-doc-visibility.php` | 1 | 0023 |
| `free:tests/test-pro-guard.php::test_private_docs_stay_hidden_from_visitors_while_pro_is_stopped()` | 323 | 0005 |
| `free:tests/test-security-block-settings.php` | 1 | security-model |
| `free:tests/test-security-blocks-hidden-docs.php` | 1 | 0023 |
| `free:tests/test-security-elementor-settings.php` | 1 | security-model |
| `free:tests/test-security-hidden-doc-addresses.php` | 1 | security-model |
| `free:tests/test-security-route-registry.php` | 1 | security-model |
| `free:tests/test-security-route-registry.php::OPEN_READS` | 42 | 0003 |
| `free:tests/test-security-route-registry.php::OPEN_WRITES` | 30 | 0003 |
| `free:tests/test-security-route-registry.php::passes()` | 66 | 0018 |
| `free:tests/test-security-settings.php` | 1 | security-model |
| `free:webpack.admin.config.js` | 1 | build-release-and-tests |
| `free:webpack.config.js` | 1 | build-release-and-tests |
| `free:webpack.frontend.config.js` | 1 | build-release-and-tests |
| `free:wedocs.php` | 1 | 0005, 0006 |
| `free:wedocs.php::WeDocs` | 173 | bootstrap-and-container |
| `free:wedocs.php::__get()` | 270 | 0001 |
| `free:wedocs.php::define_constants()` | 223 | bootstrap-and-container |
| `free:wedocs.php::init_action_scheduler()` | 228 | bootstrap-and-container |
| `free:wedocs.php::init_actions()` | 224 | bootstrap-and-container |
| `free:wedocs.php::init_classes()` | 316 | 0001 |
| `free:wedocs.php::wedocs_check_environment()` | 85 | 0004, bootstrap-and-container |
| `free:wedocs.php::wedocs_get_container()` | 271 | 0001, bootstrap-and-container |

_Generated from free 86a00fd8 on 2026-12-30._
