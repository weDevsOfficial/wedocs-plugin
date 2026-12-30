---
id: wedocs-ref-blocks-and-data
title: "Blocks, shortcodes, post types, options and meta keys"
status: Accepted
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
areas: [blocks, storage]
last_verified: 2026-12-30
---

# Blocks, shortcodes, post types, options and meta keys

This page is generated from the running plugin and its code. Do not edit it by hand.

## Blocks

| Block | Title | Drawn by PHP | Attributes |
|---|---|---|---|
| `wedocs/ai-summary` | weDocs AI-Powered Summary | no | `blockId`, `postId`, `title`, `content`, `isCollapsible`, `isOpenByDefault`, `showIcon`, `iconType`, `backgroundColor`, `textColor`, `titleColor`, `titleFontSize`, `titleFontWeight`, `contentFontSize`, `borderRadius`, `borderStyle`, `borderWidth`, `borderColor`, `padding`, `margin`, `align`, `className`, `style`, `fontFamily`, `anchor` |
| `wedocs/block-need-more-help-contact-modal` | weDocs Need More Help - Contact Modal | yes | `layout`, `triggerStyle`, `triggerButtonBgColor`, `triggerButtonTextColor`, `triggerButtonBorderRadius`, `triggerButtonPadding`, `mainText`, `buttonText`, `showLastUpdated`, `modalTitle`, `nameLabel`, `emailLabel`, `messageLabel`, `emailPlaceholder`, `submitButtonText`, `showSubjectField`, `subjectLabel`, `successMessage`, `errorMessage`, `containerBackgroundColor`, `containerPadding`, `containerMargin`, `containerBorder`, `containerBorderRadius`, `containerBoxShadow`, `iconType`, `iconColor`, `iconBgColor`, `iconSize`, `textColor`, `textTypography`, `linkColor`, `linkTypography`, `textAlignment`, `modalWidth`, `modalHeight`, `modalHeadingColor`, `modalHeadingTypography`, `modalHeadingAlignment`, `labelColor`, `labelTypography`, `buttonBackgroundColor`, `buttonTextColor`, `buttonTypography`, `buttonWidth`, `buttonPadding`, `buttonAlignment`, `successTextColor`, `successTypography`, `successAlignment`, `errorTextColor`, `errorTypography`, `errorAlignment`, `customClassName`, `analyticsEvent`, `className`, `style`, `backgroundColor`, `gradient`, `fontSize`, `fontFamily`, `borderColor` |
| `wedocs/breadcrumbs` | weDocs Breadcrumbs | yes | `separator`, `hideHomeIcon`, `alignment`, `breadcrumbSeparator`, `truncateTitle`, `maxTitleLength`, `collapseBreadcrumbs`, `maxVisibleItems`, `className`, `style`, `backgroundColor`, `textColor`, `fontSize`, `fontFamily`, `shadow` |
| `wedocs/contributors` | weDocs Doc Contributors | yes | `showTitle`, `title`, `titleColor`, `contributorDisplayMode`, `selectedContributors`, `showLastUpdated`, `dateFormat`, `customDateFormat`, `datePrefix`, `backgroundType`, `backgroundColor`, `backgroundGradient`, `backgroundImage`, `padding`, `margin`, `borderStyle`, `borderWidth`, `borderColor`, `borderRadius`, `boxShadow`, `showAvatar`, `avatarType`, `avatarSize`, `avatarShape`, `avatarBorderStyle`, `avatarBorderColor`, `avatarBorderRadius`, `avatarHoverEffect`, `nameColor`, `nameTypography`, `nameHoverColor`, `contributorTitleColor`, `contributorTitleTypography`, `contributorTitleHoverColor`, `dateColor`, `dateTypography`, `additionalCssClass`, `enableSchema`, `linkBehavior`, `customLinkUrl`, `avatarPadding`, `avatarMargin`, `avatarBorderWidth`, `avatarBoxShadow`, `namePadding`, `nameMargin`, `datePadding`, `dateMargin`, `contributorGap`, `titlePadding`, `titleMargin`, `align`, `className`, `style`, `fontFamily`, `anchor` |
| `wedocs/doc-actions` | weDocs Documentation Actions | yes | `blockId`, `showCopyMarkdown`, `showChatGPT`, `showClaude`, `showGemini`, `buttonStyle`, `buttonSize`, `alignment`, `spacing`, `backgroundColor`, `textColor`, `borderColor`, `borderWidth`, `borderRadius`, `hoverBackgroundColor`, `hoverTextColor`, `fontSize`, `padding`, `margin`, `promptTemplate`, `align`, `className`, `style`, `fontFamily`, `anchor` |
| `wedocs/doc-navigation` | weDocs Doc Navigation | yes | `seoLinks`, `navPadding`, `navMargin`, `navBorderStyle`, `navBorderRadius`, `navBorderWidth`, `navBorderColor`, `navShadow`, `customShadowHorizontal`, `customShadowVertical`, `customShadowBlur`, `customShadowSpread`, `customShadowColor`, `customShadowOpacity`, `customShadowInset`, `navigationTextColor`, `navigationTextHoverColor`, `navigationFontSize`, `navigationFontWeight`, `navigationFontStyle`, `arrowSize`, `arrowColor`, `arrowBackgroundColor`, `arrowPadding`, `arrowMargin`, `className`, `style`, `backgroundColor`, `textColor`, `fontFamily` |
| `wedocs/doc-page` | weDocs Doc Page | yes | `template`, `align`, `className`, `style`, `fontFamily`, `anchor` |
| `wedocs/faq` | weDocs FAQ | yes | `group`, `limit`, `align`, `className`, `style`, `fontFamily`, `anchor` |
| `wedocs/font-size-switcher` | weDocs Font Size Switcher | no | `blockId`, `displayStyle`, `showLabel`, `labelText`, `buttonStyle`, `alignment`, `showCurrentSize`, `contentSelector`, `fontSizeOptions`, `defaultSize`, `backgroundColor`, `textColor`, `activeColor`, `borderColor`, `borderRadius`, `spacing`, `padding`, `margin`, `className`, `style`, `fontFamily` |
| `wedocs/helpful-feedback` | weDocs Helpful Feedback | yes | `questionText`, `layout`, `inlineLayout`, `alignment`, `showVoteCount`, `allowAnonymous`, `yesButtonText`, `noButtonText`, `thankYouMessage`, `containerBgColor`, `containerBgHoverColor`, `containerPadding`, `containerMargin`, `containerBorderStyle`, `containerBorderColor`, `containerBorderWidth`, `containerBorderRadius`, `containerBoxShadow`, `titleColor`, `titleFontSize`, `titleFontWeight`, `titleLineHeight`, `titleLetterSpacing`, `titlePadding`, `titleMargin`, `titleAlignment`, `yesButtonColor`, `yesButtonHoverColor`, `yesButtonActiveColor`, `noButtonColor`, `noButtonHoverColor`, `noButtonActiveColor`, `buttonTextColor`, `buttonTextHoverColor`, `iconWidth`, `iconHeight`, `iconColor`, `iconHoverColor`, `innerIconColor`, `innerIconHoverColor`, `buttonBorderStyle`, `buttonBorderColor`, `buttonBorderHoverColor`, `buttonBorderWidth`, `buttonBorderRadius`, `buttonBoxShadow`, `additionalCssClass`, `dataAttributes`, `align`, `className`, `style`, `backgroundColor`, `textColor`, `fontSize`, `fontFamily`, `anchor` |
| `wedocs/last-updated` | weDocs Last Updated Date | yes | `blockId`, `showIcon`, `iconType`, `prefix`, `dateFormat`, `textColor`, `fontSize`, `fontWeight`, `textAlign`, `padding`, `margin`, `align`, `className`, `style`, `backgroundColor`, `fontFamily`, `anchor` |
| `wedocs/print-button` | weDocs Print Button | yes | `layout`, `buttonText`, `showIcon`, `padding`, `margin`, `backgroundColor`, `textColor`, `hoverBackgroundColor`, `hoverTextColor`, `borderRadius`, `borderWidth`, `borderColor`, `borderStyle`, `fontSize`, `fontWeight`, `additionalClasses`, `className`, `style`, `fontFamily` |
| `wedocs/quick-search` | weDocs Quick Search | yes | `searchBoxPlaceholder`, `modalPlaceholder`, `modalDocsSource`, `sectionIds`, `articleIds`, `helpfulDocsCount`, `resultImageType`, `searchBoxStyles`, `modalStyles`, `className`, `style`, `fontFamily` |
| `wedocs/reading-progress` | weDocs Reading Progress Bar | no | `blockId`, `position`, `height`, `barColor`, `backgroundColor`, `showPercentage`, `showReadingTime`, `percentagePosition`, `animationSpeed`, `contentSelector`, `wordsPerMinute`, `borderRadius`, `showShadow`, `zIndex`, `className`, `style` |
| `wedocs/sidebar` | weDocs Sidebar | yes | `excludeSections`, `sectionsOrderBy`, `sectionsOrder`, `articleOrderBy`, `articleOrder`, `enableNestedArticles`, `sectionTitleTag`, `articleTitleTag`, `className`, `containerStyles`, `sectionStyles`, `titleStyles`, `countBadgeStyles`, `docListStyles`, `treeStyles`, `style`, `backgroundColor`, `fontFamily` |
| `wedocs/social-share` | weDocs Social Share | yes | `labelText`, `showLabel`, `enabledPlatforms`, `buttonStyle`, `buttonSize`, `buttonShape`, `layout`, `alignment`, `spacing`, `labelColor`, `labelFontSize`, `labelFontWeight`, `buttonBgColor`, `buttonBgHoverColor`, `buttonIconColor`, `buttonIconHoverColor`, `useIndividualColors`, `facebookColor`, `twitterColor`, `linkedinColor`, `pinterestColor`, `containerPadding`, `containerMargin`, `containerBorderStyle`, `containerBorderColor`, `containerBorderWidth`, `containerBorderRadius`, `containerBgColor`, `additionalCssClass`, `className`, `style`, `fontFamily`, `anchor` |
| `wedocs/table-of-contents` | weDocs Dynamic Table of Contents | yes | `blockId`, `colorsControls`, `tocTitle`, `supportedHeadings`, `showHierarchy`, `showNumbering`, `collapsibleOnMobile`, `containerBackgroundColor`, `containerWidth`, `containerPadding`, `containerMargin`, `containerBorderStyle`, `containerBorderWidth`, `containerBorderColor`, `containerBorderRadius`, `titleColor`, `titleFontSize`, `titleFontWeight`, `titlePadding`, `listColor`, `listHoverColor`, `listFontSize`, `smoothScroll`, `stickyMode`, `additionalCssClass`, `align`, `className`, `style`, `backgroundColor`, `textColor`, `fontSize`, `fontFamily`, `borderColor`, `anchor` |
| `wedocs/wedocs-docs-grid` | weDocs Docs Grid | yes | `template`, `heading`, `trending`, `recent`, `products`, `darkTopics`, `categories`, `showHeading`, `docStyle`, `docsPerPage`, `excludeDocs`, `order`, `orderBy`, `sectionsPerDoc`, `articlesPerSection`, `showDocArticle`, `keepArticlesCollapsed`, `showViewDetails`, `gridPadding`, `gridMargin`, `docTitleColor`, `docChildrenActiveColor`, `borderWidth`, `borderColor`, `borderType`, `borderRadius`, `buttonBorderRadius`, `buttonPadding`, `buttonMargin`, `buttonColor`, `buttonHoverColor`, `buttonText`, `buttonTextColor`, `buttonHoverTextColor`, `paginationTextColor`, `paginationTextHoverColor`, `paginationBackgroundColor`, `paginationHoverColor`, `paginationBorderColor`, `titleFontSize`, `titleFontWeight`, `titleFontFamily`, `titleLineHeight`, `buttonFontSize`, `buttonFontWeight`, `buttonFontFamily`, `buttonLineHeight`, `paginationFontSize`, `paginationFontWeight`, `paginationFontFamily`, `paginationLineHeight`, `titleLetterSpacing`, `titleTextDecoration`, `titleTextTransform`, `buttonLetterSpacing`, `buttonTextDecoration`, `buttonTextTransform`, `paginationLetterSpacing`, `paginationTextDecoration`, `paginationTextTransform`, `align`, `className`, `style`, `backgroundColor`, `textColor`, `fontFamily`, `anchor` |
| `wedocs/wedocs-search` | weDocs Searchbar | no | `hideSearch`, `searchWidth`, `placeholder`, `alignment`, `buttonText`, `showButton`, `buttonPosition`, `buttonBackgroundColor`, `buttonTextColor`, `buttonHoverBackgroundColor`, `buttonHoverTextColor`, `buttonBorderRadius`, `buttonPadding`, `inputBorderRadius`, `iconSize`, `align`, `className`, `style`, `backgroundColor`, `textColor`, `fontSize`, `fontFamily`, `borderColor`, `anchor` |

## Shortcodes

| Shortcode | Drawn by |
|---|---|
| `[wedocs]` | `Shortcode::shortcode` |
| `[wedocs_faq]` | `Shortcode::faq_shortcode` |

## Post types and taxonomies

| Name | Kind | Details |
|---|---|---|
| `docs` | post type | public, with levels, in REST; capability to edit others `edit_others_docs` |
| `wedocs_faq` | post type | not public, flat, in REST; capability to edit others `edit_others_docs` |
| `doc_tag` | taxonomy | for `docs`, in REST |
| `wedocs_faq_group` | taxonomy | for `wedocs_faq`, in REST |

## Options read or written by name

| Key | In |
|---|---|
| `wedocs_activation_redirect` | `wedocs.php` |
| `wedocs_changelog_cpt_rewrite_v2` | `includes/Core/ProGuard.php` |
| `wedocs_elementor_templates_import_lock` | `includes/Elementor.php` |
| `wedocs_elementor_templates_imported` | `includes/Elementor.php` |
| `wedocs_elementor_templates_repaired` | `includes/Elementor.php` |
| `wedocs_installed` | `includes/Installer.php` |
| `wedocs_settings` | `includes/Installer.php`, `includes/Upgrader/Upgrades/V_2_0_2.php` |
| `wedocs_version` | `includes/functions.php`, `includes/Installer.php`, `includes/Stores/HousekeepingStore.php` |

## Meta keys read or written by name

| Key | In |
|---|---|
| `_doc_order` | `includes/Stores/MigrationStore.php` |
| `_docs_order` | `includes/Stores/MigrationStore.php` |
| `_edit_last` | `includes/Stores/DocStore.php` |
| `_elementor_conditions` | `includes/Elementor.php` |
| `_elementor_data` | `includes/Elementor.php` |
| `_elementor_page_settings` | `includes/Elementor.php` |
| `_faq_open_by_default` | `templates/shortcode-faq.php` |
| `_wedocs_icon` | `src/blocks/Sidebar/render.php` |
| `_wp_trash_meta_time` | `includes/Stores/DocStore.php` |
| `doc_category_order` | `includes/Stores/MigrationStore.php` |
| `icon` | `templates/shortcode-faq.php` |
| `negative` | `includes/Elementor/Widgets/WasThisHelpful.php`, `templates/content-feedback.php`, `src/blocks/QuickSearch/render.php`, `src/blocks/HelpfulFeedback/render.php` |
| `positive` | `includes/Elementor/Widgets/WasThisHelpful.php`, `templates/content-feedback.php`, `src/blocks/QuickSearch/render.php`, `src/blocks/HelpfulFeedback/render.php` |
| `skip_sidebar` | `templates/doc-page.php` |
| `wedocs_helpful_vote_ip_` | `includes/functions.php` |
| `wedocs_hide_beta_notice` | `includes/Upgrader/Upgrades/V_2_0_2.php` |

## Transients

| Key | In |
|---|---|
| `update_plugins` | `includes/Core/ProGuard.php` |
| `wedocs_rl_` | `includes/Stores/HousekeepingStore.php` |
| `wedocs_view_` | `includes/Stores/AnalyticsStore.php` |

## Keys, handles and names kept in class constants

| Value | Constant |
|---|---|
| `_is_vendor_doc` | `includes/Stores/DocStore.php::VENDOR_META` |
| `_wedocs_ai_summary` | `includes/Stores/AiSummaryStore.php::META` |
| `_wedocs_helpful_feedback` | `includes/Stores/FeedbackStore.php::COMMENTS_META` |
| `_wedocs_icon` | `includes/Stores/DocStore.php::ICON_META` |
| `_wedocs_trashed_with` | `includes/Stores/DocStore.php::TRASHED_WITH_META` |
| `toplevel_page_wedocs` | `includes/Admin/App.php::HOOK_SUFFIX` |
| `wedocs` | `includes/Admin/App.php::SLUG`, `includes/Templates/TemplateManager.php::PLUGIN_SLUG` |
| `wedocs-app` | `includes/Admin/App.php::HANDLE` |
| `wedocs-doc-page-` | `includes/Templates/SiteTemplates.php::DOC` |
| `wedocs-docs-home-` | `includes/Templates/SiteTemplates.php::HOME` |
| `wedocs-frontend` | `includes/Frontend/Renderer.php::HANDLE` |
| `wedocs-page-` | `includes/Templates/SiteTemplates.php::PAGE` |
| `wedocs_activation_redirect` | `includes/Stores/HousekeepingStore.php::ACTIVATED_OPTION` |
| `wedocs_admin_footer_text_rated` | `includes/Stores/HousekeepingStore.php::RATED_OPTION` |
| `wedocs_canvas` | `includes/Frontend/DocPageBlock.php::CANVAS` |
| `wedocs_db_version` | `includes/Stores/StatsStore.php::VERSION_OPTION` |
| `wedocs_faq` | `includes/Models/Faq.php::POST_TYPE` |
| `wedocs_faq_group` | `includes/Models/FaqGroup.php::TAXONOMY` |
| `wedocs_helpful_vote_user_` | `includes/Stores/FeedbackStore.php::USER_VOTE_META` |
| `wedocs_migrated_article_ids` | `includes/Stores/MigrationStore.php::ARTICLES_OPTION` |
| `wedocs_migrated_categories` | `includes/Stores/MigrationStore.php::SECTIONS_OPTION` |
| `wedocs_migrated_default_parent_doc` | `includes/Stores/MigrationStore.php::PARENT_OPTION` |
| `wedocs_migration_run` | `includes/Stores/MigrationStore.php::RUN_OPTION` |
| `wedocs_need_migration` | `includes/Stores/MigrationStore.php::STATE_OPTION` |
| `wedocs_need_reset_documentation_page` | `includes/Stores/MigrationStore.php::ADDRESSES_OPTION` |
| `wedocs_preview` | `includes/Services/DocTemplates.php::PREVIEW` |
| `wedocs_response` | `includes/Stores/FeedbackStore.php::VOTED_DOCS` |
| `wedocs_settings` | `includes/Stores/SettingsStore.php::OPTION` |
| `wedocs_stats_since` | `includes/Stores/StatsStore.php::SINCE_OPTION` |
| `wedocs_template_version_` | `includes/Stores/TemplateStore.php::VERSION_OPTION` |
| `wedocs_upgrader` | `includes/Services/Upgrader.php::GROUP` |
| `wedocs_upgrader_runner` | `includes/Stores/HousekeepingStore.php::UPGRADE_OPTION`, `includes/Services/Upgrader.php::ACTION` |
| `wedocs_views` | `includes/Stores/AnalyticsStore.php::VIEWS_META` |

## Templates a theme can replace

- `templates/content-feedback.php`
- `templates/content-modal.php`
- `templates/doc-children.php`
- `templates/doc-label.php`
- `templates/doc-page-canvas.php`
- `templates/doc-page.php`
- `templates/doc-picker.php`
- `templates/doc-search-form.php`
- `templates/doc-top.php`
- `templates/docs-sidebar.php`
- `templates/list-handle.php`
- `templates/modals/search-modal.php`
- `templates/shortcode-faq.php`
- `templates/shortcode.php`
- `templates/single-docs.php`
- `templates/vendor-docs.php`
- `templates/vendor-single-doc.php`

_Generated from free b012db53 on 2026-12-30._
