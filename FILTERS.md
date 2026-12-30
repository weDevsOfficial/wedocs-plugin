# weDocs Filters Documentation

This document describes the available filters in weDocs that developers can use to customize the plugin's behavior.

- [What changed in 3.0](#what-changed-in-30)
- [Actions and filters added in 3.0](#actions-and-filters-added-in-30)
- [Adding to the admin app](#adding-to-the-admin-app)
- [`wedocs_upgrade_popup_content`](#wedocs_upgrade_popup_content)

The REST routes are in [REST-API.md](REST-API.md).

## What changed in 3.0

- Every PHP action and filter of 2.6 is still there, with the same name and arguments.
- The admin is a new app, so the JavaScript hooks of the old one are gone: `wedocs_register_menu_routes`, `wedocs_settings_menu`, `wedocs_settings_page_templates`, `wedocs_settings_page_footer`, `wedocs_dashboard_pro_section` and the other names that were used with `wp.hooks` on the weDocs admin page. The app has [filters of its own](#adding-to-the-admin-app). The hooks of the block editor (`wedocs_ai_doc_writer_modal_fields`, `wedocs_ai_service_providers`, `wedocs_pro_loaded`) did not change.
- The script handles `wedocs-app-script`, `wedocs-faq-script`, `wedocs-shared-script`, `wedocs-store-js` and `wedocs-upsell-script`, and the style handles `wedocs-app-style` and `wedocs-faq-style`, no longer exist.
- The routes under `wp/v2/docs/` that weDocs added are now under `wedocs/v1`. The routes of WordPress itself for docs (`wp/v2/docs`, `wp/v2/docs/{id}`) did not change. See [REST-API.md](REST-API.md#where-the-old-routes-went).
- weDocs needs PHP 8.0 and WordPress 6.6.

## Actions and filters added in 3.0

| Name | Arguments | What it does |
|------|-----------|--------------|
| `wedocs_loaded` (action) | none | weDocs has added its hooks. |
| `wedocs_doc_created` (action) | `int $id`, `int $parent` | A doc, section or article was created in the admin app. `$parent` is 0 for a doc. |
| `wedocs_user_can_create_docs` | `bool $can_create` | Who may start a new doc. The user also needs `edit_docs`. |
| `wedocs_user_can_list_docs` | `bool $can_list` | Who may open the list of docs. |
| `wedocs_can_read_vendor_docs` | `bool $can_read`, `int $user_id` | Whether a user may read the docs of Dokan vendors outside the vendor dashboard. |
| `wedocs_unlisted_doc_ids` | `int[] $ids`, `string[] $statuses` | Docs that are left out of the list for the current user. |
| `wedocs_rest_controllers` | `RestRoute[] $controllers` | The REST controllers of `wedocs/v1`. |
| `wedocs_settings_groups` | `array[] $groups` | The groups and fields of the settings. Only a field that is described here can be read or saved through `wedocs/v1/settings`. |
| `wedocs_docs_home_templates` | `HomeTemplate[] $templates` | More templates for the docs home. Each extends `WeDevs\WeDocs\Frontend\Templates\HomeTemplate`. |
| `wedocs_single_doc_templates` | `ArticleTemplate[] $templates` | More templates for the single doc page. Each extends `WeDevs\WeDocs\Frontend\Templates\ArticleTemplate`. |
| `wedocs_prerender_docs` | `bool $prerender` | Whether the browser loads a doc or the docs home before its link is clicked, when the pointer rests on it. An element with the class `no-prerender` keeps its links out, one with `wedocs-prerender` adds them. Return false on a server that has no room for more requests. |
| `wedocs_theme_color` | `string $color` | The colour the docs take from the theme, when the settings say so. Return a hex colour for a theme that keeps its colours where WordPress does not know them. |
| `wedocs_replaced_admin_pages` | `array $pages` | The screen of the app by the slug of the admin page it replaced. |
| `wedocs_is_pro_exists` | `bool $exists` | Whether weDocs Pro has booted. |

Two filters decide only what is offered, not what is allowed. Who may open one doc is still decided by the capabilities of WordPress (`edit_post`, `read_post`):

```php
// Writers do not start new docs, and do not see the doc with the ID 42.
add_filter( 'wedocs_user_can_create_docs', fn( $can ) => $can && current_user_can( 'manage_options' ) );

add_filter( 'wedocs_unlisted_doc_ids', function ( $ids ) {
    return current_user_can( 'manage_options' ) ? $ids : array_merge( $ids, [ 42 ] );
} );
```

## Adding to the admin app

The names are in `src/admin/shared/filters/index.ts`. Add your filters in a script that depends on the handle of the app, before `DOMContentLoaded`. weDocs Pro is built this way.

| Filter | Value | Second argument |
|--------|-------|-----------------|
| `wedocs.routes` | `AppRoute[]`: `path`, `element`, `caps` | none |
| `wedocs.nav.groups` | `NavGroup[]`: the menu | none |
| `wedocs.settings.panels` | `SettingsGroup[]`: the menu of the settings | none |
| `wedocs.settings.panel_after` | `ReactNode[]` under the form of a panel | ID of the panel |
| `wedocs.settings.panel_preview` | `ReactNode` beside the options of a panel: a picture of what they do | ID of the panel |
| `wedocs.settings.shortcodes` | `Shortcode[]` that the Shortcodes panel explains | none |
| `wedocs.docs.row_actions` | `DocAction[]` in the menu of a doc, a section or an article | `DocItem` |
| `wedocs.docs.tree_badges` | `ReactNode[]` beside its title | `DocItem` |
| `wedocs.dashboard.sections` | `DashboardSection[]` | none |

`window.wedocs` has what a screen is made of: `components`, `filters`, `hooks`, `icons`, `router`, `ui` and `utils`. Use these and do not bundle your own copy: a second router or toaster does not know the first one. Names are added to it, never changed or removed.

`caps` only hides a screen. Check the capability again in the `permission_callback` of your REST route.

## `wedocs_upgrade_popup_content`

Filters the content displayed in the "Free to Pro" upgrade popup.

**Since:** 2.1.19

### Description

This filter allows you to customize the popup content for various campaigns and promotions. You can change the title, subtitle, features list, button text, button URL, and footer features dynamically without modifying the plugin's source code.

### Parameters

- **$content** (array) - Array of popup content data with the following structure:
  - **title** (string) - Popup title text.
  - **subtitle** (string) - Popup subtitle text.
  - **features** (array) - Array of feature items. Each item contains:
    - **title** (string) - Feature title (bold text).
    - **description** (string) - Feature description text.
  - **button_text** (string) - Upgrade button text.
  - **button_url** (string) - Upgrade button URL.
  - **footer_features** (array) - Array of footer feature texts.

### Default Values

```php
array(
    'title'    => __( 'Upgrade to', 'wedocs' ),
    'subtitle' => __( 'to experience even more Powerful features 🎉', 'wedocs' ),
    'features' => array(
        array(
            'title'       => __( 'Role based permission management ', 'wedocs' ),
            'description' => __( 'or viewing, managing, and configuring permission settings.', 'wedocs' ),
        ),
        array(
            'title'       => __( 'Arrange content automatically or manually ', 'wedocs' ),
            'description' => __( 'giving you full control over its presentation.', 'wedocs' ),
        ),
        array(
            'title'       => __( 'Personalize messaging tab with custom titles ', 'wedocs' ),
            'description' => __( 'and messages for seamless communication.', 'wedocs' ),
        ),
        array(
            'title'       => '',
            'description' => __( 'Customize with ', 'wedocs' ) . __( 'design widgets, colors, and pre-built options ', 'wedocs' ) . __( 'for an appealing interface.', 'wedocs' ),
        ),
        array(
            'title'       => __( 'Get assisted by A.I. Powered Chatbot ', 'wedocs' ),
            'description' => __( '24/7 with updated information and support.', 'wedocs' ),
        ),
    ),
    'button_text' => __( 'Get weDocs Pro', 'wedocs' ),
    'button_url'  => 'https://wedocs.co/pricing/?utm_source=wp-admin&utm_medium=freemium&utm_campaign=upgrade-popup',
    'footer_features' => array(
        __( '10,000+ successful businesses', 'wedocs' ),
        __( '14 days no questions asked refund policy', 'wedocs' ),
        __( 'Industry leading 24x7 support', 'wedocs' ),
    ),
)
```

### Example 1: Campaign Promotion

Customize the popup for a special discount campaign:

```php
add_filter( 'wedocs_upgrade_popup_content', function( $content ) {
    // Update title and subtitle for campaign
    $content['title'] = 'Special Black Friday Offer! 🎉';
    $content['subtitle'] = 'Get 30% OFF weDocs Pro - Limited Time Only!';
    
    // Update button text and URL with campaign tracking
    $content['button_text'] = 'Claim Your 30% Discount Now';
    $content['button_url'] = 'https://wedocs.co/pricing/?discount=BLACKFRIDAY30';
    
    return $content;
} );
```

### Example 2: Custom Features List

Show specific features relevant to your promotion:

```php
add_filter( 'wedocs_upgrade_popup_content', function( $content ) {
    $content['title'] = 'Unlock Premium Features';
    $content['subtitle'] = 'Take your documentation to the next level!';
    
    // Replace features with custom list
    $content['features'] = array(
        array(
            'title' => 'Role-Based Permission Management',
            'description' => '',
        ),
        array(
            'title' => 'Docs Duplicator',
            'description' => '',
        ),
        array(
            'title' => '7-layer hierarchical article creation',
            'description' => '',
        ),
        array(
            'title' => 'Social Sharing Options',
            'description' => '',
        ),
        array(
            'title' => 'Floating Contact Form',
            'description' => '',
        ),
    );
    
    return $content;
} );
```

### Example 3: Seasonal Campaign

Change content based on the current date/season:

```php
add_filter( 'wedocs_upgrade_popup_content', function( $content ) {
    $current_month = (int) date( 'n' );
    
    // December holiday campaign
    if ( 12 === $current_month ) {
        $content['title'] = 'Holiday Special! 🎄';
        $content['subtitle'] = 'End the year with powerful documentation tools - 25% OFF!';
        $content['button_text'] = 'Get Holiday Deal';
        $content['button_url'] = 'https://wedocs.co/pricing/?discount=HOLIDAY25';
    }
    // Summer campaign (June-August)
    elseif ( $current_month >= 6 && $current_month <= 8 ) {
        $content['title'] = 'Summer Sale! ☀️';
        $content['subtitle'] = 'Hot deals on weDocs Pro - Save 20%!';
        $content['button_text'] = 'Get Summer Deal';
        $content['button_url'] = 'https://wedocs.co/pricing/?discount=SUMMER20';
    }
    
    return $content;
} );
```

### Example 4: A/B Testing

Randomly show different variants for testing:

```php
add_filter( 'wedocs_upgrade_popup_content', function( $content ) {
    $variant = rand( 1, 2 );
    
    if ( $variant === 1 ) {
        // Variant A: Focus on features
        $content['title'] = 'Upgrade to Pro';
        $content['subtitle'] = 'Unlock powerful documentation features';
    } else {
        // Variant B: Focus on benefits
        $content['title'] = 'Save Time & Impress Users';
        $content['subtitle'] = 'Professional documentation made easy';
    }
    
    return $content;
} );
```

### Example 5: User-Specific Content

Show different content based on user roles or capabilities:

```php
add_filter( 'wedocs_upgrade_popup_content', function( $content ) {
    $current_user = wp_get_current_user();
    
    // For agency/developers
    if ( in_array( 'administrator', $current_user->roles ) ) {
        $content['features'] = array(
            array(
                'title' => 'White-label Documentation',
                'description' => 'for your clients',
            ),
            array(
                'title' => 'Advanced Permissions',
                'description' => 'for team management',
            ),
            array(
                'title' => 'Unlimited Sites',
                'description' => 'with agency license',
            ),
        );
        $content['button_text'] = 'Get Agency License';
        $content['button_url'] = 'https://wedocs.co/pricing/?plan=agency';
    }
    
    return $content;
} );
```

### Notes

- All text should be properly translated using WordPress internationalization functions (`__()`, `_e()`, etc.) when appropriate.
- The popup content is cached in the JavaScript layer, so changes will take effect on the next page load.
- Make sure to test your custom content in the popup to ensure it displays correctly.
- Keep feature descriptions concise to maintain a good user experience.
