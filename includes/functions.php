<?php
// This file calls WordPress functions at file scope: wedocs_is_plugin_active()
// below, plus add_action() and add_filter() further down, so it must not run
// outside WordPress. A top-level return ends just this include rather than the
// calling process the way exit would.
if ( ! defined( 'ABSPATH' ) ) {
    return;
}

/**
 * Get template part implementation for wedocs.
 * Looks at the theme directory first.
 *
 * @since 2.0.0
 *
 * @param string $slug
 * @param string $name
 * @param array  $args
 *
 * @return void
 */
function wedocs_get_template_part( $slug, $name = '', $args = array() ) {
    $defaults = array(
        'pro' => false,
    );

    $args = wp_parse_args( $args, $defaults );
    if ( $args && is_array( $args ) ) {
        extract( $args ); // phpcs:ignore
    }

    $template = wedocs_locate_template_part( $slug, $name, $args );

    if ( $template ) {
        include $template;
    }
}

/**
 * Find the file that wedocs_get_template_part() includes.
 *
 * @since WEDOCS_SINCE
 *
 * @param string $slug
 * @param string $name
 * @param array  $args
 *
 * @return string Path, '' when there is none.
 */
function wedocs_locate_template_part( $slug, $name = '', $args = array() ) {
    $wedocs   = ! empty( $args['pro'] ) && true === $args['pro'] ? WeDocs_Pro::init() : WeDocs::init();
    $template = '';

    // Look in yourtheme/wedocs/slug-name.php and yourtheme/wedocs/slug.php.
    $template_path = ! empty( $name ) ? "{$slug}-{$name}.php" : "{$slug}.php";
    $template      = locate_template( [ $wedocs->theme_dir_path() . $template_path ] );

    $template_path = apply_filters( 'wedocs_set_template_path', $wedocs->plugin_path() . '/templates', $template, $args );

    // Get default slug-name.php.
    if ( ! $template && $name && file_exists( $template_path . "/{$slug}-{$name}.php" ) ) {
        $template = $template_path . "/{$slug}-{$name}.php";
    }

    if ( ! $template && ! $name && file_exists( $template_path . "/{$slug}.php" ) ) {
        $template = $template_path . "/{$slug}.php";
    }

    // Allow 3rd party plugin filter template file from their plugin
    $template = apply_filters( 'wedocs_get_template_part', $template, $slug, $name );

    return (string) $template;
}

/**
 * Include a template by precedance.
 *
 * Looks at the theme directory first
 *
 * @param string $template_name
 * @param array  $args
 *
 * @return void
 */
function wedocs_get_template( $template_name, $args = [] ) {
    $wedocs_template = wedocs_locate_template( $template_name, $args );

    if ( $args && is_array( $args ) ) {
        extract( $args );
    }

    if ( file_exists( $wedocs_template ) ) {
        include $wedocs_template;
    }
}

/**
 * Find the file that wedocs_get_template() includes.
 *
 * @since WEDOCS_SINCE
 *
 * @param string $template_name
 * @param array  $args
 *
 * @return string Path, which may not exist.
 */
function wedocs_locate_template( $template_name, $args = [] ) {
    $wedocs = ! empty( $args['pro'] ) && true === $args['pro'] ? WeDocs_Pro::init() : WeDocs::init();

    $template = locate_template( [
        $wedocs->theme_dir_path . $template_name,
        $template_name,
    ] );

    return $template ? $template : $wedocs->template_path() . $template_name;
}

/**
 * Control display content length.
 *
 * @since 2.0.0
 *
 * @param string $content
 * @param int    $max_content_number
 *
 * @return string
 */
function wedocs_apply_short_content( $content, $max_content_number ) {
    // Control content length by substr.
    return ( mb_strlen( $content ) > $max_content_number ) ? mb_substr( $content, 0, $max_content_number ) . '...' : $content;
}

/**
 * Get the direct children of a doc from an already queried list of docs.
 *
 * Unlike get_page_children(), which returns every descendant flattened, this
 * keeps only the first level, so sub-articles can be nested under their own
 * parent article instead of being listed beside it.
 *
 * @since 2.6.1
 *
 * @param int       $parent_id Parent doc ID.
 * @param WP_Post[] $docs      Docs to pick from, already in display order.
 *
 * @return WP_Post[]
 */
function wedocs_get_direct_doc_children( $parent_id, $docs ) {
    return array_values( wp_list_filter( (array) $docs, [ 'post_parent' => (int) $parent_id ] ) );
}

/**
 * Render the nested sub-articles of an article in the docs shortcode.
 *
 * Outputs one `ul.children.nested` per level, matching the nesting the single
 * doc sidebar shows, so the free and pro shortcode templates list sub-articles
 * under their parent article.
 *
 * @since 2.6.1
 *
 * @param int       $parent_id Article whose sub-articles are rendered.
 * @param WP_Post[] $docs      All docs the shortcode queried, in display order.
 * @param array     $args {
 *     Optional. Rendering options.
 *
 *     @type string $dashboard_base Base URL to link docs through, as `?doc_id=`.
 *     @type bool   $new_tab        Whether links open in a new tab.
 *     @type int    $title_length   Maximum title length before it is shortened.
 * }
 *
 * @return void
 */
function wedocs_shortcode_render_sub_articles( $parent_id, $docs, $args = [] ) {
    $args = wp_parse_args(
        $args,
        [
            'dashboard_base' => '',
            'new_tab'        => true,
            'title_length'   => 160,
        ]
    );

    $children = wedocs_get_direct_doc_children( $parent_id, $docs );

    if ( empty( $children ) ) {
        return;
    }
    ?>
    <ul class="children nested active">
        <?php foreach ( $children as $child ) : ?>
            <?php
            $child_link = $args['dashboard_base']
                ? add_query_arg( 'doc_id', $child->ID, $args['dashboard_base'] )
                : get_permalink( $child->ID );
            ?>
            <li>
                <a href="<?php echo esc_url( $child_link ); ?>"<?php echo $args['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                    <?php echo esc_html( wedocs_apply_short_content( $child->post_title, (int) $args['title_length'] ) ); ?>
                </a>
                <?php
                wedocs_shortcode_render_sub_articles( $child->ID, $docs, $args );
                ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
}

if ( ! function_exists( 'wedocs_get_doc_breadcrumb_trail' ) ) {

    /**
     * Build the ordered breadcrumb trail for a single doc post.
     *
     * Produces the default ("before_doc") trail: Docs hub crumb (if set),
     * then the full ancestor chain root-first, then the current doc.
     *
     * Pro (or any third-party) can reorder the trail via the
     * `wedocs_doc_breadcrumb_trail` filter — that's how the "after_doc"
     * ordering is applied when the Pro URL structure feature is active.
     *
     * Each returned item is an array:
     *   - type:  'doc_ancestor' | 'docs_home' | 'current'
     *   - title: string (short-trimmed for ancestors)
     *   - url:   string permalink, or null for the current crumb
     *   - post:  WP_Post for doc-ancestor and current items, null for docs_home
     *
     * Does NOT include the "Home" crumb — callers render that themselves so
     * they can keep their own home icon/link wrapping conventions.
     *
     * @since 2.2.2
     *
     * @param WP_Post|null $post Current doc post. Falls back to global $post.
     *
     * @return array<int, array<string, mixed>>
     */
    function wedocs_get_doc_breadcrumb_trail( $post = null ) {
        if ( ! $post ) {
            $post = get_post();
        }

        if ( ! $post || 'docs' !== $post->post_type ) {
            return [];
        }

        $docs_home = wedocs_get_general_settings( 'docs_home' );

        // Walk the ancestor chain bottom-up, then reverse to root-first order.
        $ancestors = [];
        $parent_id = (int) $post->post_parent;

        while ( $parent_id ) {
            $parent = get_post( $parent_id );
            if ( ! $parent ) {
                break;
            }
            $ancestors[] = $parent;
            $parent_id   = (int) $parent->post_parent;
        }

        $ancestors = array_reverse( $ancestors );
        $trail     = [];

        if ( $docs_home ) {
            $trail[] = [
                'type'  => 'docs_home',
                'title' => __( 'Docs', 'wedocs' ),
                'url'   => get_permalink( $docs_home ),
                'post'  => null,
            ];
        }

        foreach ( $ancestors as $ancestor ) {
            $trail[] = [
                'type'  => 'doc_ancestor',
                'title' => $ancestor->post_title,
                'url'   => get_permalink( $ancestor->ID ),
                'post'  => $ancestor,
            ];
        }

        $trail[] = [
            'type'  => 'current',
            'title' => $post->post_title,
            'url'   => null,
            'post'  => $post,
        ];

        return apply_filters( 'wedocs_doc_breadcrumb_trail', $trail, $post );
    }
}

if ( !function_exists( 'wedocs_breadcrumbs' ) ) {

    /**
     * Docs breadcrumb.
     *
     * @return void
     */
    function wedocs_breadcrumbs() {
        global $post;

        $html = '';
        $args = apply_filters( 'wedocs_breadcrumbs', [
            'delimiter' => '<li class="delimiter"><i class="wedocs-icon wedocs-icon-angle-right"></i></li>',
            'home'      => __( 'Home', 'wedocs' ),
            'before'    => '<li><span class="current">',
            'after'     => '</span></li>',
        ] );

        $breadcrumb_position = 1;
        $trail               = wedocs_get_doc_breadcrumb_trail( $post );

        $html .= '<ol class="wedocs-breadcrumb" itemscope itemtype="http://schema.org/BreadcrumbList">';
        $html .= '<li><i class="wedocs-icon wedocs-icon-home"></i></li>';
        $html .= wedocs_get_breadcrumb_item( $args['home'], home_url( '/' ), $breadcrumb_position );
        $html .= $args['delimiter'];

        $last_index = count( $trail ) - 1;
        foreach ( $trail as $index => $crumb ) {
            if ( 'current' === $crumb['type'] ) {
                $html .= ' ' . $args['before'] . esc_html( $crumb['title'] ) . $args['after'];
            } else {
                ++$breadcrumb_position;
                $html .= wedocs_get_breadcrumb_item( $crumb['title'], $crumb['url'], $breadcrumb_position );
            }

            // Append a delimiter after every crumb except the last, regardless of order.
            if ( $index !== $last_index ) {
                // Preserve the existing whitespace quirk for ancestor delimiters (not the hub).
                $html .= 'doc_ancestor' === $crumb['type'] ? ' ' . $args['delimiter'] . ' ' : $args['delimiter'];
            }
        }

        $html .= '</ol>';

        echo apply_filters( 'wedocs_breadcrumbs_html', $html, $args );
    }
}

if ( !function_exists( 'wedocs_get_breadcrumb_item' ) ) {

    /**
     * Schema.org breadcrumb item wrapper for a link.
     *
     * @param string $label
     * @param string $permalink
     * @param int    $position
     *
     * @return string
     */
    function wedocs_get_breadcrumb_item( $label, $permalink, $position = 1 ) {
        $breadcrumb_label = wedocs_apply_short_content( $label, 25 );

        return apply_filters(
            'wedocs_breadcrumbs_items',
            '<li itemprop="itemListElement" itemscope itemtype="http://schema.org/ListItem">
	            <a itemprop="item" href="' . esc_attr( $permalink ) . '">
	            <span itemprop="name">' . esc_html( $breadcrumb_label ) . '</span></a>
	            <meta itemprop="position" content="' . $position . '" />
            </li>'
        );
    }
}

/**
 * Find the top-level (root) doc ancestor for a given doc.
 *
 * WeDocs docs form a tree: parent doc -> sections -> articles. The root is
 * the ancestor whose post_parent is 0.
 *
 * @since 2.2.7
 *
 * @param int $post_id Doc post ID.
 *
 * @return int Root doc ID (returns $post_id itself if already top-level).
 */
function wedocs_get_doc_root_id( $post_id ) {
    $post_id = (int) $post_id;
    $visited = [];

    while ( $post_id ) {
        if ( isset( $visited[ $post_id ] ) ) {
            return 0;
        }
        $visited[ $post_id ] = true;

        $parent = (int) wp_get_post_parent_id( $post_id );
        if ( ! $parent ) {
            break;
        }
        $post_id = $parent;
    }

    return $post_id;
}

/**
 * Build the full reading order of a doc tree as a flat list.
 *
 * Walks the tree depth-first (parent, then each child's subtree in
 * menu_order) so the result matches the order a reader sees in the sidebar
 * — the same order a book reads. This lets next/prev cross section
 * boundaries instead of being trapped among same-parent siblings.
 *
 * @since 2.2.7
 *
 * @param int $root_id Top-level doc ID.
 *
 * @return array List of post objects ( ID, post_title ) in reading order.
 */
function wedocs_get_doc_tree_order( $root_id ) {
    global $wpdb;

    $root_id = (int) $root_id;
    if ( ! $root_id ) {
        return [];
    }

    // Pull every published doc once, then assemble the tree in PHP.
    // No user input in this query; table name comes from $wpdb.
    //
    // Order must mirror the sidebar exactly. The sidebar renders via
    // wp_list_pages( order=menu_order ), whose effective sort is
    // ( menu_order ASC, post_title ASC ). Matching that here keeps next/prev
    // perfectly in step with the visible nav at every nesting level — equal
    // menu_order values (e.g. all 0, never drag-reordered) fall back to
    // alphabetical title, just like the sidebar.
    $rows = $wpdb->get_results(
        "SELECT ID, post_title, post_parent, menu_order
         FROM {$wpdb->posts}
         WHERE post_type = 'docs' AND post_status = 'publish'
         ORDER BY menu_order ASC, post_title ASC"
    );

    // Group children by parent.
    $children = [];
    foreach ( $rows as $row ) {
        $children[ (int) $row->post_parent ][] = $row;
    }

    $order = [];

    $walk = function ( $id ) use ( &$walk, &$order, $children ) {
        if ( empty( $children[ $id ] ) ) {
            return;
        }
        foreach ( $children[ $id ] as $child ) {
            $order[] = $child;
            $walk( (int) $child->ID );
        }
    };

    // Seed with the root node itself, then descend.
    $root_post = get_post( $root_id );
    if ( $root_post && 'docs' === $root_post->post_type && 'publish' === $root_post->post_status ) {
        $order[] = (object) [
            'ID'         => $root_post->ID,
            'post_title' => $root_post->post_title,
        ];
    }
    $walk( $root_id );

    return $order;
}

/**
 * Get next and previous document posts for navigation.
 *
 * Tree-aware: navigates the entire doc tree in reading order, so next/prev
 * cross section boundaries (e.g. last article of a section links to the
 * first article of the next section) instead of dead-ending on a section
 * with a single article.
 *
 * @param WP_Post $post Current post object
 * @return array Array with 'next' and 'prev' keys containing post objects or null
 */
function wedocs_get_doc_navigation_posts( $post ) {
    if ( ! $post || $post->post_type !== 'docs' ) {
        return [ 'next' => null, 'prev' => null ];
    }

    $root_id = wedocs_get_doc_root_id( $post->ID );
    $order   = wedocs_get_doc_tree_order( $root_id );

    $next_post = null;
    $prev_post = null;

    foreach ( $order as $index => $node ) {
        if ( (int) $node->ID === (int) $post->ID ) {
            if ( $index > 0 ) {
                $prev_post = $order[ $index - 1 ];
            }
            if ( $index < count( $order ) - 1 ) {
                $next_post = $order[ $index + 1 ];
            }
            break;
        }
    }

    return [
        'next' => $next_post,
        'prev' => $prev_post,
    ];
}

/**
 * Next, previous post navigation for a single doc.
 *
 * @return void
 */
function wedocs_doc_nav() {
    global $post;

    // Use the improved navigation function
    $navigation_posts = wedocs_get_doc_navigation_posts($post);
    $next_post = $navigation_posts['next'];
    $prev_post = $navigation_posts['prev'];

    if ( $next_post || $prev_post ) {
        echo '<nav class="wedocs-doc-nav wedocs-hide-print" data-testid="wedocs-doc-nav">';
        echo '<h3 class="assistive-text screen-reader-text">' . __( 'Doc navigation', 'wedocs' ) . '</h3>';

        // The stylesheet of the single doc page shows the label, and hides the arrow.
        if ( $prev_post ) {
            echo '<span class="nav-prev" data-label="' . esc_attr__( 'Previous', 'wedocs' ) . '"><a data-testid="wedocs-doc-nav-prev" href="' . esc_url( get_permalink( $prev_post->ID ) ) . '"><span class="wedocs-doc-nav__arrow">&larr; </span>' . wp_kses_post( apply_filters( 'wedocs_translate_text', $prev_post->post_title ) ) . '</a></span>';
        }

        if ( $next_post ) {
            echo '<span class="nav-next" data-label="' . esc_attr__( 'Next', 'wedocs' ) . '"><a data-testid="wedocs-doc-nav-next" href="' . esc_url( get_permalink( $next_post->ID ) ) . '">' . wp_kses_post( apply_filters( 'wedocs_translate_text', $next_post->post_title ) ) . '<span class="wedocs-doc-nav__arrow"> &rarr;</span></a></span>';
        }

        echo '</nav>';
    }
}

if ( !function_exists( 'wedocs_get_posts_children' ) ) {

    /**
     * Recursively fetch child posts.
     *
     * @param int    $parent_id
     * @param string $post_type
     *
     * @return array
     */
    function wedocs_get_posts_children( $parent_id, $post_type = 'page', $custom_args = array() ) {
        $children = array();

        $default = array(
            'numberposts'      => -1,
            'post_status'      => 'publish',
            'post_type'        => $post_type,
            'post_parent'      => $parent_id,
            'suppress_filters' => false,
        );

        // Parse posts arguments.
        $args = wp_parse_args( $custom_args, $default );

        // grab the posts children
        $posts = get_posts( $args );

        // now grab the grand children
        foreach ( $posts as $child ) {
            // recursion!! hurrah
            $gchildren = wedocs_get_posts_children( $child->ID, $post_type );

            // merge the grand children into the children array
            if ( !empty( $gchildren ) ) {
                $children = array_merge( $children, $gchildren );
            }
        }

        // merge in the direct descendants we found earlier
        $children = array_merge( $children, $posts );

        return $children;
    }
}

/**
 * Retrieve the tags for a doc formatted as a string.
 *
 * @param string $before Optional. Before tags.
 * @param string $sep    Optional. Between tags.
 * @param string $after  Optional. After tags.
 * @param int    $id     Optional. Post ID. Defaults to the current post.
 *
 * @return string|false|WP_Error a list of tags on success, false if there are no terms, WP_Error on failure
 */
function wedocs_get_the_doc_tags( $post_id, $before = '', $sep = '', $after = '' ) {
    return get_the_term_list( $post_id, 'doc_tag', $before, $sep, $after );
}

// Check if QTranslate plugin is active before function declaration
$is_qtranslate = wedocs_is_plugin_active( 'qtranslate-x/qtranslate.php' );

if ( $is_qtranslate ) {
    /**
     * Translate dynamic text with QTranslate X plugin.
     *
     * @param string $text the multilingual text
     *
     * @return string the translated text
     */
    function wedocs_translate_text_with_qtranslate( $text ) {
        return apply_filters( 'translate_text', $text );
    }

    add_filter( 'wedocs_translate_text', 'wedocs_translate_text_with_qtranslate', 10, 1 );
}

/**
 * Check if a plugin is active.
 *
 * @param string $plugin_path_and_name the plugin relative path and filename of the plugin main file
 *
 * @return bool whether the plugin is active or not
 */
function wedocs_is_plugin_active( $plugin_path_and_name ) {
    if ( ! function_exists( 'is_plugin_active' ) ) {
        include_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    return is_plugin_active( $plugin_path_and_name );
}

/**
 * Get the value of a settings field.
 *
 * @param string $option  settings field name
 * @param string $section the section name this field belongs to
 * @param string $default default text if it's not found
 *
 * @return mixed
 */
function wedocs_get_option( $option, $section, $default = '' ) {
    $options = get_option( $section );

    if ( isset( $options[ $option ] ) ) {
        return $options[ $option ];
    }

    return $default;
}

/**
 * Get the value of general settings.
 *
 * @since 2.0.0
 *
 * @param string $field_name general settings field name.
 * @param string $default    default data if settings not found.
 *
 * @return mixed
 */
function wedocs_get_general_settings( $field_name = '', $default = '' ) {
    $general_settings  = wedocs_get_option( 'general', 'wedocs_settings', [] );

    if ( ! empty( $field_name ) ) {
        $wedocs_field_data = wedocs_get_option( $field_name, 'wedocs_settings', $default );

        // Check from general settings if not found then collect data from wedocs_settings.
        return ! empty( $general_settings[ $field_name ] ) ? $general_settings[ $field_name ] : $wedocs_field_data;
    }

    return $general_settings;
}

/**
 * Get a clients IP address.
 *
 * @return string
 */
function wedocs_get_ip_address() {
    $ipaddress = '';

    if ( isset( $_SERVER['HTTP_CLIENT_IP'] ) ) {
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    } elseif ( isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif ( isset( $_SERVER['HTTP_X_FORWARDED'] ) ) {
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    } elseif ( isset( $_SERVER['HTTP_FORWARDED_FOR'] ) ) {
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    } elseif ( isset( $_SERVER['HTTP_FORWARDED'] ) ) {
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    } elseif ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    } else {
        $ipaddress = 'UNKNOWN';
    }

    return $ipaddress;
}

/**
 * Send email feedback on a document.
 *
 * @param int    $doc_id
 * @param string $author
 * @param string $email
 * @param string $subject
 * @param string $message
 *
 * @since 1.2
 *
 * @return bool Whether the mail was sent.
 */
function wedocs_doc_feedback_email( $doc_id, $author, $email, $subject, $message ) {
    $wp_email = 'wordpress@' . preg_replace( '#^www\.#', '', strtolower( $_SERVER['SERVER_NAME'] ) );
    $blogname = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
    $document = get_post( $doc_id );

    // Collect feedback sending email address & prepare body.
    $email_to = wedocs_get_general_settings( 'email_to', get_option( 'admin_email' ) );
    $subject  = sprintf( __( '[%1$s] New Doc Feedback: "%2$s"', 'wedocs' ), $blogname, $subject );

    $doc_title  = $document ? $document->post_title : '';
    // translators: %s: doc title.
    $email_body = sprintf( __( 'New feedback on your doc "%s"', 'wedocs' ), apply_filters( 'wedocs_translate_text', $doc_title ) ) . "\r\n";
    $email_body .= sprintf( __( 'Author: %1$s (IP: %2$s)', 'wedocs' ), $author, wedocs_get_ip_address() ) . "\r\n";
    $email_body .= sprintf( __( 'Email: %s', 'wedocs' ), $email ) . "\r\n";
    $email_body .= sprintf( __( 'Feedback: %s', 'wedocs' ), "\r\n" . $message ) . "\r\n\r\n";
    $email_body .= sprintf( __( 'Doc Permalink: %s', 'wedocs' ), get_permalink( $document ) ) . "\r\n";
    $email_body .= sprintf( __( 'Edit Doc: %s', 'wedocs' ), admin_url( 'post.php?action=edit&post=' . $doc_id ) ) . "\r\n";

    $from     = "From: $author <$wp_email>";
    $reply_to = "Reply-To: $email <$email>";

    $message_headers = "$from\n"
            . 'Content-Type: text/plain; charset ="' . get_option( 'blog_charset' ) . "\"\n";
    $message_headers .= $reply_to . "\n";

    $email_to        = apply_filters( 'wedocs_email_feedback_to', $email_to, $doc_id, $document );
    $subject         = apply_filters( 'wedocs_email_feedback_subject', $subject, $doc_id, $document, $_POST );
    $email_body      = apply_filters( 'wedocs_email_feedback_body', $email_body, $doc_id, $document, $_POST );
    $message_headers = apply_filters( 'wedocs_email_feedback_headers', $message_headers, $doc_id, $document, $_POST );

    // Return the result so callers can tell the reader when nothing was sent.
    return (bool) wp_mail( $email_to, wp_specialchars_decode( $subject ), $email_body, $message_headers );
}

/**
 * Get the publishing capability for weDocs admin.
 *
 * @since 1.3
 *
 * @return string
 */
function wedocs_get_publish_cap() {
    return apply_filters( 'wedocs_publish_cap', 'manage_categories' );
}

if ( ! function_exists( 'wedocs_template_wrapper_start' ) ) {

    /**
     * Template start wrapper.
     *
     * @since 1.4
     *
     * @return void
     */
    function wedocs_template_wrapper_start() {
        echo '<div id="primary" class="content-area">';
        echo 'main' === wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\Renderer::class )->main_tag() ? '<main id="main" class="site-main" role="main">' : '<div class="site-main">';
    }
}

if ( !function_exists( 'wedocs_template_wrapper_end' ) ) {

    /**
     * Template end wrapper.
     *
     * @since 1.4
     *
     * @return void
     */
    function wedocs_template_wrapper_end() {
        echo '</' . wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\Renderer::class )->main_tag() . '><!-- .site-main -->'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- `main` or `div`.
        echo '</div><!-- .content-area -->';
    }
}

add_action( 'wedocs_before_main_content', 'wedocs_template_wrapper_start', 10 );
add_action( 'wedocs_after_main_content', 'wedocs_template_wrapper_end', 10 );

/**
 * Sidebar open/closed status css classes.
 *
 * @param array   $css_class
 * @param WP_Post $page
 * @param int     $depth
 * @param array   $args
 * @param int     $current_page
 *
 * @return array
 */
function wedocs_sidebar_page_status_class( $css_class, $page, $depth, $args, $current_page ) {
    if ( 'docs' != $page->post_type ) {
        return $css_class;
    }

    if ( 0 == $depth ) {
        if ( in_array( 'current_page_item', $css_class ) ) {
            $css_class[] = 'wd-state-open';
        } else {
            $css_class[] = 'wd-state-closed';
        }
    } elseif ( isset( $args['pages_with_children'][ $page->ID ] ) ) {
        // Articles with sub-articles start expanded, and get a state so their
        // caret shows and can collapse them like a section.
        $css_class[] = 'wd-state-open';
    }

    return $css_class;
}

add_filter( 'page_css_class', 'wedocs_sidebar_page_status_class', 20, 5 );

/**
 * Add weDocs documentation handling capabilities for users.
 *
 * @since 1.0.0
 *
 * @return void
 */
function wedocs_user_documentation_handling_capabilities() {
    global $wp_roles;

    if ( class_exists( 'WP_Roles' ) && ! isset( $wp_roles ) ) {
        $wp_roles = new \WP_Roles(); // @codingStandardsIgnoreLine
    }

    $permitted_roles = array( 'administrator', 'editor' );
    $all_roles       = $wp_roles->get_names();
    $capabilities    = array( 'edit_docs', 'publish_docs', 'edit_others_docs', 'read_private_docs', 'edit_private_docs', 'edit_published_docs' );

    // First, remove capabilities from unauthorized roles (cleanup for existing installations)
    foreach ( $capabilities as $capability ) {
        foreach ( array_keys( $all_roles ) as $role_key ) {
            $role = $wp_roles->get_role( $role_key );
            if ( $role && $role->has_cap( $capability ) && ! in_array( $role_key, $permitted_roles, true ) ) {
                $wp_roles->remove_cap( $role_key, $capability );
            }
        }
    }

    // Push documentation handling access ONLY to permitted roles.
    foreach ( $capabilities as $capability ) {
        foreach ( $permitted_roles as $role_key ) {
            if ( $wp_roles->is_role( $role_key ) ) {
                $wp_roles->add_cap( $role_key, $capability );
            }
        }
    }
}

/**
 * Get the files of the active plugins, with those that are on for a whole network.
 *
 * @since WEDOCS_SINCE
 *
 * @return string[] Relative to the plugins folder.
 */
function wedocs_active_plugins(): array {
    $network = is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', [] ) ) : [];

    return array_merge( (array) get_option( 'active_plugins', [] ), $network );
}

/**
 * Check premium version
 * availability.
 *
 * @since 2.0.0
 *
 * @return bool
 */
function wedocs_pro_exists() {
    if ( ! class_exists( 'WeDocs_Pro' ) || \WeDevs\WeDocs\Core\ProGuard::pro_needs_update() ) {
        return false;
    }

    // Check weDocs pro plugin domain availability.
    foreach ( wedocs_active_plugins() as $plugin ) {
        $plugin_data        = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin );
        $plugin_text_domain = ! empty( $plugin_data[ 'TextDomain' ] ) ? sanitize_key( $plugin_data[ 'TextDomain' ] ) : '';

        if ( $plugin_text_domain === 'wedocs-pro' ) {
            return true;
        }
    }

     return false;
}

/**
 * Collect active layout colors.
 *
 * @since 2.0.2
 *
 * @return array
 */
function wedocs_get_search_modal_active_colors() {
    return apply_filters(
        'wedocs_search_modal_active_colors',
        array(
            'active_primary_color' => '#3B82F6',
            'active_shade_color'   => '#D9EBFF',
            'active_font_color'    => '#fff',
        )
    );
}

/**
 * Control displaying content length.
 *
 * @since 2.1.1
 *
 * @param string $content
 * @param int    $max_content_number
 *
 * @return string
 */
function wedocs_apply_extracted_content( $content, $max_content_number ) {
    // Control content length by substr.
    return ( mb_strlen( $content ) > $max_content_number ) ? mb_substr( $content, 0, $max_content_number ) . '...' : $content;
}

/**
 * Convert UTC Time zone to EST timezone
 *
 * @param string $date_time
 * @return string
 */
function wedocs_convert_utc_to_est() {
	$current_time = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
	$current_time->setTimezone( new DateTimeZone( 'EST' ) );

	return $current_time->format( 'Y-m-d H:i:s T' );
}

/**
 * Get AI provider configurations.
 *
 * Returns configuration for all supported AI providers including their models
 * and vision capabilities for image analysis support.
 *
 * @since 2.1.15
 * @since 2.2.0 Added vision capability metadata for image analysis support.
 *
 * @return array Provider configurations with models and capabilities.
 */
function wedocs_get_ai_provider_configs() {
	$provider_configs = [
		'openai'    => [
			'name'         => 'OpenAI',
			'endpoint'     => 'https://api.openai.com/v1/chat/completions',
			'models'       => [
				'gpt-4o'        => [
					'name'   => 'GPT-4o - Most Capable Multimodal',
					'vision' => true,
				],
				'gpt-4o-mini'   => [
					'name'   => 'GPT-4o Mini - Efficient & Fast',
					'vision' => true,
				],
				'gpt-4-turbo'   => [
					'name'   => 'GPT-4 Turbo - High Performance',
					'vision' => true,
				],
				'gpt-4'         => [
					'name'   => 'GPT-4 - Advanced Reasoning',
					'vision' => false,
				],
				'gpt-3.5-turbo' => [
					'name'   => 'GPT-3.5 Turbo - Fast & Affordable',
					'vision' => false,
				],
			],
			'requires_key' => true,
		],
		'anthropic' => [
			'name'         => 'Anthropic Claude',
			'endpoint'     => 'https://api.anthropic.com/v1/messages',
			'models'       => [
				'claude-opus-4-5-20251101'   => [
					'name'   => 'Claude Opus 4.5 - Most Capable',
					'vision' => true,
				],
				'claude-opus-4-20250514'     => [
					'name'   => 'Claude Opus 4 - Best Coding Model',
					'vision' => true,
				],
				'claude-sonnet-4-20250514'   => [
					'name'   => 'Claude Sonnet 4 - Advanced Reasoning',
					'vision' => true,
				],
				'claude-3-7-sonnet-20250219' => [
					'name'   => 'Claude 3.7 Sonnet - Hybrid Reasoning',
					'vision' => true,
				],
				'claude-3-5-sonnet-20241022' => [
					'name'   => 'Claude 3.5 Sonnet Latest',
					'vision' => true,
				],
				'claude-3-5-sonnet-20240620' => [
					'name'   => 'Claude 3.5 Sonnet',
					'vision' => true,
				],
				'claude-3-5-haiku-20241022'  => [
					'name'   => 'Claude 3.5 Haiku',
					'vision' => true,
				],
				'claude-3-opus-20240229'     => [
					'name'   => 'Claude 3 Opus',
					'vision' => true,
				],
				'claude-3-haiku-20240307'    => [
					'name'   => 'Claude 3 Haiku',
					'vision' => true,
				],
			],
			'requires_key' => true,
		],
		'google'    => [
			'name'         => 'Google Gemini',
			'endpoint'     => 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent',
			'models'       => [
				'gemini-2.5-flash'          => [
					'name'   => 'Gemini 2.5 Flash - Latest Stable',
					'vision' => true,
				],
				'gemini-2.5-pro'            => [
					'name'   => 'Gemini 2.5 Pro - Most Capable',
					'vision' => true,
				],
				'gemini-2.5-flash-lite'     => [
					'name'   => 'Gemini 2.5 Flash-Lite - Efficient',
					'vision' => true,
				],
				'gemini-flash-latest'       => [
					'name'   => 'Gemini Flash Latest - Auto-Updated',
					'vision' => true,
				],
				'gemini-pro-latest'         => [
					'name'   => 'Gemini Pro Latest - Auto-Updated',
					'vision' => true,
				],
			],
			'requires_key' => true,
		],
	];

	return apply_filters( 'wedocs_ai_provider_configs', $provider_configs );
}

/**
 * Check if a specific AI model supports vision/image analysis.
 *
 * @since 2.2.0
 *
 * @param string $provider The provider key (openai, anthropic, google).
 * @param string $model    The model identifier.
 *
 * @return bool True if the model supports vision, false otherwise.
 */
function wedocs_model_supports_vision( $provider, $model ) {
	$configs = wedocs_get_ai_provider_configs();

	// 1. Check the static config first — cheapest path.
	if ( isset( $configs[ $provider ]['models'][ $model ] ) ) {
		$model_config = $configs[ $provider ]['models'][ $model ];
		if ( is_array( $model_config ) ) {
			return ! empty( $model_config['vision'] );
		}
		return false;
	}

	// 2. Model not in the static list — check the transient cached by the dynamic
	//    model endpoint (wedocs_ai_models_{provider}_{key_hash}).
	$all_settings = get_option( 'wedocs_settings', [] );
	$ai_settings  = is_array( $all_settings['ai'] ?? null ) ? $all_settings['ai'] : [];
	$api_key      = $ai_settings['providers'][ $provider ]['api_key'] ?? '';

	if ( $api_key ) {
		$cache_key     = 'wedocs_ai_models_' . $provider . '_' . substr( md5( $api_key ), 0, 8 );
		$cached_models = get_transient( $cache_key );

		if ( is_array( $cached_models ) ) {
			foreach ( $cached_models as $m ) {
				if ( ( $m['id'] ?? '' ) === $model ) {
					return ! empty( $m['vision'] );
				}
			}
		}
	}

	// 3. Pattern-based fallback for models unknown to both sources.
	return wedocs_model_has_vision_by_pattern( $provider, $model );
}

/**
 * Detect vision support by matching well-known model ID patterns.
 *
 * Used as a last resort when a model is absent from both the static config and
 * the cached dynamic model list (e.g. a brand-new model released after the
 * cache was last populated).
 *
 * @since 2.2.1
 *
 * @param string $provider Provider key (openai | anthropic | google).
 * @param string $model    Model identifier.
 *
 * @return bool
 */
function wedocs_model_has_vision_by_pattern( $provider, $model ) {
	switch ( $provider ) {
		case 'openai':
			return (
				strpos( $model, 'gpt-4o' ) !== false      ||
				strpos( $model, 'gpt-4-turbo' ) !== false ||
				strpos( $model, 'gpt-4-vision' ) !== false ||
				strpos( $model, 'chatgpt-4o' ) !== false  ||
				preg_match( '/^o[1-9][-_]/', $model ) === 1
			);
		case 'anthropic':
			// claude-3 and all claude-4 families expose multimodal input.
			return preg_match( '/^claude-(3|3-[57]|opus-4|sonnet-4|haiku-4)/', $model ) === 1;
		case 'google':
			// Nearly all Gemini models support vision; AQA is text-only.
			return strpos( $model, 'gemini' ) !== false && strpos( $model, 'aqa' ) === false;
		default:
			return false;
	}
}

/**
 * Get the display name of an AI model.
 *
 * @since 2.2.0
 *
 * @param string $provider The provider key (openai, anthropic, google).
 * @param string $model    The model identifier.
 *
 * @return string The model display name.
 */
function wedocs_get_model_name( $provider, $model ) {
	$configs = wedocs_get_ai_provider_configs();

	if ( ! isset( $configs[ $provider ]['models'][ $model ] ) ) {
		return $model;
	}

	$model_config = $configs[ $provider ]['models'][ $model ];

	// Handle both old string format and new array format for backward compatibility.
	if ( is_array( $model_config ) ) {
		return $model_config['name'] ?? $model;
	}

	return $model_config;
}

/**
 * Get AI settings safe for frontend localization.
 *
 * Strips sensitive fields such as API keys and secrets from the AI
 * settings array so they are never exposed via wp_localize_script.
 *
 * @since 2.2.1
 *
 * @return array Sanitized AI settings without sensitive data.
 */
function wedocs_get_ai_settings_for_frontend() {
	$ai_settings = wedocs_get_option( 'ai', 'wedocs_settings', [] );

	// Fields that must never be sent to the frontend.
	$sensitive_fields = [ 'api_key', 'api_secret', 'secret_key', 'access_token' ];

	// Fetch once before the loop so we don't hit the options table on every iteration.
	$original_config = wedocs_get_option( 'ai', 'wedocs_settings', [] );

	if ( ! empty( $ai_settings['providers'] ) && is_array( $ai_settings['providers'] ) ) {
		foreach ( $ai_settings['providers'] as $provider => &$config ) {
			if ( ! is_array( $config ) ) {
				continue;
			}

			foreach ( $sensitive_fields as $field ) {
				unset( $config[ $field ] );
			}

			// Let the frontend know whether a key has been configured.
			$config['has_api_key'] = ! empty( $original_config['providers'][ $provider ]['api_key'] );
		}
		unset( $config );
	}

	return $ai_settings;
}

/**
 * Escape the brackets in links that repeat the address of the request: WordPress,
 * or a page builder, looks for shortcodes in them afterwards.
 *
 * Not as HTML entities, which Elementor decodes before WordPress looks.
 *
 * @since WEDOCS_SINCE
 *
 * @param string $links An address, or HTML whose only brackets are in addresses.
 *
 * @return string
 */
function wedocs_escape_shortcodes( $links ) {
	return str_replace( [ '[', ']' ], [ '%5B', '%5D' ], (string) $links );
}

/**
 * Check if weDocs Pro is active.
 *
 * @since 2.1.15
 *
 * @return bool True if Pro is active, false otherwise.
 */
function wedocs_is_pro_active() {
	// A Pro that weDocs did not start has defined its constant all the same.
	return defined( 'WEDOCS_PRO_VERSION' ) && ! \WeDevs\WeDocs\Core\ProGuard::pro_needs_update();
}

/**
 * Get the meta_query clauses to exclude vendor docs from queries
 *
 * @since 2.2.7
 *
 * @return array
 */
function wedocs_exclude_vendor_doc_meta_query() {
    return array(
        'relation' => 'OR',
        array(
            'key'     => '_is_vendor_doc',
            'value'   => '1',
            'compare' => '!=',
        ),
        array(
            'key'     => '_is_vendor_doc',
            'compare' => 'NOT EXISTS',
        ),
    );
}

/**
 * Get the upgrade popup content for Free to Pro promotion.
 *
 * This function provides the default content for the upgrade popup and allows
 * developers to customize it via filters for campaigns and promotions.
 *
 * @since 2.1.19
 *
 * @return array {
 *     Array of popup content data.
 *
 *     @type string $title               Popup title text.
 *     @type string $subtitle            Popup subtitle text.
 *     @type array  $features            Array of feature items.
 *     @type string $button_text         Upgrade button text.
 *     @type string $button_url          Upgrade button URL.
 *     @type array  $footer_features     Array of footer feature texts.
 * }
 */
function wedocs_get_upgrade_popup_content() {
	$default_content = array(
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
				'description' => sprintf( 
					/* translators: Full sentence combining: Customize with design widgets, colors, and pre-built options for an appealing interface. */
					__( '%1$s %2$s %3$s', 'wedocs' ),
					__( 'Customize with', 'wedocs' ),
					__( 'design widgets, colors, and pre-built options', 'wedocs' ),
					__( 'for an appealing interface.', 'wedocs' )
				),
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
	);

	/**
	 * Filters the upgrade popup content.
	 *
	 * Use this filter to customize the popup content for campaigns and promotions.
	 *
	 * @since 2.1.19
	 *
	 * @param array $content {
	 *     Array of popup content data.
	 *
	 *     @type string $title               Popup title text.
	 *     @type string $subtitle            Popup subtitle text.
	 *     @type array  $features            Array of feature items with 'title' and 'description' keys.
	 *     @type string $button_text         Upgrade button text.
	 *     @type string $button_url          Upgrade button URL.
	 *     @type array  $footer_features     Array of footer feature texts.
	 * }
	 *
	 * @example
	 * add_filter( 'wedocs_upgrade_popup_content', function( $content ) {
	 *     // Customize for a campaign
	 *     $content['title'] = 'Special Offer!';
	 *     $content['subtitle'] = 'Get 30% OFF weDocs Pro - Limited Time!';
	 *     $content['button_text'] = 'Claim Your Discount Now';
	 *     $content['button_url'] = 'https://wedocs.co/pricing/?discount=CAMPAIGN30';
	 *     
	 *     // Update features
	 *     $content['features'] = array(
	 *         array(
	 *             'title' => 'Role-Based Permission Management',
	 *             'description' => '',
	 *         ),
	 *         array(
	 *             'title' => 'Docs Duplicator',
	 *             'description' => '',
	 *         ),
	 *         array(
	 *             'title' => '7-layer hierarchical article creation',
	 *             'description' => '',
	 *         ),
	 *         array(
	 *             'title' => 'Social Sharing Options',
	 *             'description' => '',
	 *         ),
	 *         array(
	 *             'title' => 'Floating Contact form',
	 *             'description' => '',
	 *         ),
	 *     );
	 *     
	 *     return $content;
	 * } );
	 */
	return apply_filters( 'wedocs_upgrade_popup_content', $default_content );
}

/**
 * Resolve which renderer should handle the single doc page.
 *
 * Single source of truth for the template/builder competition. Every
 * renderer (classic, block, Elementor, and any future editor) must gate
 * itself on this value so only one of them ever renders a single doc.
 *
 * Resolution order:
 *   1. Explicit `single_doc_template` setting, when the user has chosen one.
 *   2. Back-compat: legacy boolean `use_legacy_template` ('on' => legacy),
 *      consulted only when no `single_doc_template` setting is stored.
 *   3. Auto-detect: Elementor template present => elementor; block theme => block.
 *   4. Fallback: legacy.
 *
 * @since 2.2.7
 *
 * @return string One of: 'legacy', 'block', 'elementor'.
 */
function wedocs_get_single_doc_renderer() {
    $general_settings = wedocs_get_option( 'general', 'wedocs_settings', [] );
    $valid            = [ 'legacy', 'block', 'elementor' ];

    // 1. Explicit modern setting wins.
    if ( ! empty( $general_settings['single_doc_template'] )
        && in_array( $general_settings['single_doc_template'], $valid, true ) ) {
        $renderer = $general_settings['single_doc_template'];

        // 'elementor' only works while Elementor can render the template; otherwise fall through.
        if ( 'elementor' !== $renderer || wedocs_elementor_can_render_single_doc() ) {
            return apply_filters( 'wedocs_single_doc_renderer', wedocs_usable_single_doc_renderer( $renderer ) );
        }
    }

    // 2. Back-compat with the old binary flag. Also reached when Elementor was
    //    chosen but cannot render, since choosing it saved the flag as 'off'.
    if ( ( empty( $general_settings['single_doc_template'] ) || 'elementor' === $general_settings['single_doc_template'] )
        && isset( $general_settings['use_legacy_template'] ) ) {
        $renderer = 'on' === $general_settings['use_legacy_template'] ? 'legacy' : 'block';

        return apply_filters( 'wedocs_single_doc_renderer', wedocs_usable_single_doc_renderer( $renderer ) );
    }

    // 3. No explicit choice yet — auto-detect a sensible default.
    if ( wedocs_elementor_can_render_single_doc() && wedocs_has_elementor_single_doc_template() ) {
        $renderer = 'elementor';
    } elseif ( wp_is_block_theme() ) {
        $renderer = wedocs_usable_single_doc_renderer( 'block' );
    } else {
        // Pre-2.1.19 classic installs default to legacy.
        $current_version = get_option( 'wedocs_version', '2.0.0' );
        $renderer = version_compare( $current_version, '2.1.19', '<' ) ? 'legacy' : 'legacy';
    }

    return apply_filters( 'wedocs_single_doc_renderer', $renderer );
}

/**
 * The block template only renders on themes that use block templates.
 *
 * On a classic theme without block-template support it leaves the theme's
 * plain single page with no weDocs layout, so use the classic template there.
 *
 * @since 2.6.3
 *
 * @param string $renderer Chosen renderer.
 *
 * @return string
 */
function wedocs_usable_single_doc_renderer( $renderer ) {
    // WordPress 6.6 cannot register a plugin's block template.
    if ( 'block' === $renderer && ( ! function_exists( 'register_block_template' ) || ( ! wp_is_block_theme() && ! current_theme_supports( 'block-templates' ) ) ) ) {
        return 'legacy';
    }

    return $renderer;
}

/**
 * Whether Elementor can render the weDocs single-doc template.
 *
 * The template is applied through Elementor Pro's Theme Builder conditions.
 * With only the free Elementor plugin nothing replaces the page, so choosing
 * Elementor (or auto-detecting it) left doc pages without any weDocs layout.
 *
 * @since 2.6.3
 *
 * @return bool
 */
function wedocs_elementor_can_render_single_doc() {
    $can_render = did_action( 'elementor/loaded' ) && class_exists( '\\ElementorPro\\Modules\\ThemeBuilder\\Module' );

    return (bool) apply_filters( 'wedocs_elementor_can_render_single_doc', $can_render );
}

/**
 * Whether an imported Elementor single-doc template exists.
 *
 * @since 2.2.7
 *
 * @return bool
 */
function wedocs_has_elementor_single_doc_template() {
    $templates = get_posts( [
        'post_type'      => 'elementor_library',
        'meta_key'       => '_wedocs_template',
        'meta_value'     => true,
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ] );

    return ! empty( $templates );
}

/**
 * Back-compat shim. Prefer wedocs_get_single_doc_renderer().
 *
 * @return bool True when the classic (legacy) renderer should be used.
 */
function use_wedocs_legacy_template() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- public API, renaming would break callers.
    return 'legacy' === wedocs_get_single_doc_renderer();
}

if ( ! function_exists( 'wedocs_rate_limit_ok' ) ) {
    /**
     * Simple per-IP transient rate limiter.
     *
     * Allows up to $max hits from a single IP within $window seconds for a
     * given bucket. Used to bound abuse of unauthenticated endpoints.
     *
     * @since 2.3.2
     *
     * @param string $bucket Logical action name.
     * @param int    $max    Max allowed hits per window.
     * @param int    $window Window length in seconds.
     *
     * @return bool True when the request is within the limit.
     */
    function wedocs_rate_limit_ok( $bucket, $max, $window ) {
        $ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $key  = 'wedocs_rl_' . $bucket . '_' . md5( $ip );
        $data = get_transient( $key );

        // First request in the window — start a fresh fixed window.
        if ( false === $data || ! is_array( $data ) ) {
            set_transient( $key, array( 'count' => 1, 'start' => time() ), $window );
            return true;
        }

        $count = (int) ( isset( $data['count'] ) ? $data['count'] : 0 );
        if ( $count >= $max ) {
            return false;
        }

        // Preserve the original window expiry instead of sliding the TTL forward.
        $start     = (int) ( isset( $data['start'] ) ? $data['start'] : time() );
        $remaining = max( 1, $window - ( time() - $start ) );
        set_transient( $key, array( 'count' => $count + 1, 'start' => $start ), $remaining );

        return true;
    }
}

if ( ! function_exists( 'wedocs_get_vote_ip_key' ) ) {
    /**
     * Build the transient key that records an anonymous vote for a doc.
     *
     * Anonymous votes used to be stored as one permanent postmeta row per
     * unique IP per doc (`wedocs_helpful_vote_ip_<md5>`), which grew without
     * bound on a busy site. They are now kept in an expiring transient keyed
     * by a salted hash, so the address is not recoverable from the stored key.
     *
     * @since 2.3.2
     *
     * @param int    $post_id Doc post id.
     * @param string $ip      Client IP address.
     *
     * @return string Transient key, or an empty string when the IP is unusable.
     */
    function wedocs_get_vote_ip_key( $post_id, $ip ) {
        $post_id = (int) $post_id;

        if ( ! $post_id || empty( $ip ) ) {
            return '';
        }

        return 'wedocs_vote_' . md5( $post_id . '|' . wp_salt( 'nonce' ) . '|' . $ip );
    }
}

if ( ! function_exists( 'wedocs_has_anonymous_voted' ) ) {
    /**
     * Check whether an anonymous visitor already voted on a doc.
     *
     * Reads the current transient store and falls back to the legacy postmeta
     * row so visitors who voted before the upgrade stay de-duplicated.
     *
     * @since 2.3.2
     *
     * @param int    $post_id Doc post id.
     * @param string $ip      Client IP address.
     *
     * @return string|false The recorded vote, or false when none exists.
     */
    function wedocs_has_anonymous_voted( $post_id, $ip ) {
        $key = wedocs_get_vote_ip_key( $post_id, $ip );

        if ( empty( $key ) ) {
            return false;
        }

        $vote = get_transient( $key );

        if ( ! empty( $vote ) ) {
            return $vote;
        }

        // Legacy store, still honoured for votes cast before the upgrade.
        $legacy = get_post_meta( (int) $post_id, 'wedocs_helpful_vote_ip_' . md5( $ip ), true );

        return ! empty( $legacy ) ? $legacy : false;
    }
}

if ( ! function_exists( 'wedocs_record_anonymous_vote' ) ) {
    /**
     * Record an anonymous vote so it cannot be repeated.
     *
     * @since 2.3.2
     *
     * @param int    $post_id Doc post id.
     * @param string $ip      Client IP address.
     * @param string $vote    Either 'yes' or 'no'.
     *
     * @return void
     */
    function wedocs_record_anonymous_vote( $post_id, $ip, $vote ) {
        $key = wedocs_get_vote_ip_key( $post_id, $ip );

        if ( empty( $key ) ) {
            return;
        }

        /**
         * Filters how long an anonymous vote is remembered.
         *
         * @since 2.3.2
         *
         * @param int $ttl Lifetime in seconds.
         */
        $ttl = (int) apply_filters( 'wedocs_anonymous_vote_ttl', MONTH_IN_SECONDS );

        set_transient( $key, $vote, $ttl );
    }
}

if ( ! function_exists( 'wedocs_get_client_ip' ) ) {
    /**
     * Resolve the client IP address used for rate limiting and vote de-duplication.
     *
     * Only REMOTE_ADDR is trusted by default, because forwarded headers are
     * attacker-controlled unless a known proxy sits in front of the site.
     * Sites behind a trusted reverse proxy or CDN can opt in via the filter.
     *
     * @since 2.3.2
     *
     * @return string Validated IP address, or an empty string.
     */
    function wedocs_get_client_ip() {
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

        /**
         * Filters the resolved client IP address.
         *
         * @since 2.3.2
         *
         * @param string $ip Client IP resolved from REMOTE_ADDR.
         */
        $ip = apply_filters( 'wedocs_client_ip', $ip );

        return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
    }
}

/**
 * Get the IDs of every section and article below a doc, at any depth.
 *
 * @since 2.6.2
 *
 * @param int $doc_id Doc ID.
 *
 * @return int[]
 */
function wedocs_get_doc_descendant_ids( $doc_id ) {
    $descendants = [];
    $parents     = [ absint( $doc_id ) ];

    while ( ! empty( $parents ) ) {
        $children = get_posts(
            [
                'post_type'       => 'docs',
                'post_status'     => 'any',
                'post_parent__in' => $parents,
                'posts_per_page'  => -1,
                'fields'          => 'ids',
                'no_found_rows'   => true,
            ]
        );

        $children    = array_diff( array_map( 'intval', $children ), $descendants );
        $descendants = array_merge( $descendants, $children );
        $parents     = $children;
    }

    return $descendants;
}

/**
 * Print the comment list and form on a classic doc template.
 *
 * Block themes such as Twenty Twenty-Five ship no comments.php, and calling
 * comments_template() there makes WordPress fall back to its theme-compat
 * file and log a deprecation notice on every article view. Render the core
 * Comments block instead in that case.
 *
 * @since 2.6.2
 *
 * @return void
 */
function wedocs_comments_template() {
    if ( locate_template( 'comments.php' ) || ! function_exists( 'do_blocks' ) ) {
        comments_template();
        return;
    }

    $markup = '<!-- wp:comments --><div class="wp-block-comments">'
        . '<!-- wp:comments-title /-->'
        . '<!-- wp:comment-template -->'
        . '<!-- wp:avatar {"size":40} /-->'
        . '<!-- wp:comment-author-name /-->'
        . '<!-- wp:comment-date /-->'
        . '<!-- wp:comment-content /-->'
        . '<!-- wp:comment-reply-link /-->'
        . '<!-- /wp:comment-template -->'
        . '<!-- wp:comments-pagination -->'
        . '<!-- wp:comments-pagination-previous /-->'
        . '<!-- wp:comments-pagination-numbers /-->'
        . '<!-- wp:comments-pagination-next /-->'
        . '<!-- /wp:comments-pagination -->'
        . '<!-- wp:post-comments-form /-->'
        . '</div><!-- /wp:comments -->';

    echo do_blocks( $markup ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

if ( ! function_exists( 'wedocs_sanitize_tag_name' ) ) {
    /**
     * Validate an HTML tag name against a whitelist.
     *
     * Neither esc_html() nor esc_attr() is a safe escaper for tag names: a value
     * like "img src=x onerror=alert(1)" has no < > or quotes, survives both,
     * and turns into an element with attributes once printed after "<".
     * Only a strict whitelist is safe here.
     *
     * @since 2.3.1
     * @since 2.6.5 Moved to includes/functions.php, added $allowed.
     *
     * @param mixed    $tag      The raw tag name.
     * @param string   $fallback Fallback tag when not whitelisted.
     * @param string[] $allowed  Optional list of allowed tag names.
     *
     * @return string A safe, whitelisted tag name.
     */
    function wedocs_sanitize_tag_name( $tag, $fallback = 'h3', $allowed = [] ) {
        if ( empty( $allowed ) || ! is_array( $allowed ) ) {
            $allowed = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ];
        }

        $tag = is_string( $tag ) ? strtolower( trim( $tag ) ) : '';

        return in_array( $tag, $allowed, true ) ? $tag : $fallback;
    }
}
