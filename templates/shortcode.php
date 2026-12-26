<?php
if ( $docs ) {
    $enable_doc_search = ! empty( $args['enable_search'] ) && $args['enable_search'] === 'on';
    $target_blank      = ! isset( $open_in_new_tab ) || $open_in_new_tab ? " target='_blank' rel='noopener noreferrer'" : '';
    $dashboard_base    = ! empty( $base_url ) ? trailingslashit( $base_url ) : '';

    ?>

<div class="wedocs-shortcode-wrap">

    <?php
    // Render documentation search form.
    if ( $enable_doc_search ) {
        wedocs_get_template_part( 'doc-search', 'form' );
    }
    ?>

    <ul class="wedocs-docs-list col-<?php echo $col; ?>">

        <?php foreach ( $docs as $main_doc ) { ?>
            <li class="wedocs-docs-single">
                <h3>
                    <?php
                    $main_doc_link = $dashboard_base
                        ? add_query_arg( 'doc_id', $main_doc['doc']->ID, $dashboard_base )
                        : get_permalink( $main_doc['doc']->ID );
                    ?>
                    <a href="<?php echo esc_url( $main_doc_link ); ?>"<?php echo $target_blank; ?>>
                        <?php echo esc_html( $main_doc['doc']->post_title ); ?>
                    </a>
                </h3>

                <div class="inside">
                    <?php if ( $main_doc['sections'] ) : ?>
                        <ul class="wedocs-doc-sections">
                            <?php
                            foreach ( $main_doc['sections'] as $section ) {
                                $article_args = array(
                                    'post_type'      => 'docs',
                                    'posts_per_page' => '-1',
                                    'orderby'        => 'menu_order',
                                    'order'          => 'ASC'
                                );

                                $article_args = apply_filters( 'wedocs_shortcode_page_section_args', $article_args );
                                $my_wp_query  = new WP_Query();
                                $all_wp_pages = $my_wp_query->query( $article_args );

                                // Direct articles only; their sub-articles are nested below each one.
                                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variable, included inside wedocs_get_template().
                                $children_docs = wedocs_get_direct_doc_children( $section->ID, $all_wp_pages );
                                $post_title    = wedocs_apply_short_content(
                                    __( $section->post_title, 'wedocs' ),
                                    $col > 1 ? 60 : 160
                                );

                                $collapse_section_articles = wedocs_get_general_settings( 'collapse_articles', 'off' );
                                ?>
                                <li>
                                    <?php
                                    $section_link = $dashboard_base
                                        ? add_query_arg( 'doc_id', $section->ID, $dashboard_base )
                                        : get_permalink( $section->ID );
                                    ?>
                                    <a class='icon-view' href="<?php echo esc_url( $section_link ); ?>"<?php echo $target_blank; ?>>
                                        <?php echo esc_html( $post_title ); ?>
                                    </a>
                                    <?php if ( $children_docs ) : ?>
                                        <svg
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke-width="2"
                                            stroke="#acb8c4"
                                            class='<?php echo esc_attr( $collapse_section_articles !== 'on' ? 'active' : '' ); ?>'
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    <?php endif; ?>
                                </li>
                                <?php if ( $children_docs ) : ?>
                                    <ul
                                        class='children has-icon <?php echo esc_attr( $collapse_section_articles !== 'on' ? 'active' : '' ); ?>'
                                    >
                                        <?php foreach ( $children_docs as $article ) : ?>
                                            <li>
                                                <?php
                                                $article_link = $dashboard_base
                                                    ? add_query_arg( 'doc_id', $article->ID, $dashboard_base )
                                                    : get_permalink( $article->ID );
                                                ?>
                                                <a href="<?php echo esc_url( $article_link ); ?>"<?php echo $target_blank; ?>>
                                                    <?php echo esc_html( wedocs_apply_short_content( $article->post_title, $col > 1 ? 60 : 160 ) ); ?>
                                                </a>
                                                <?php
                                                wedocs_shortcode_render_sub_articles(
                                                    $article->ID,
                                                    $all_wp_pages,
                                                    [
                                                        'dashboard_base' => $dashboard_base,
                                                        'new_tab'        => '' !== $target_blank,
                                                        'title_length'   => $col > 1 ? 60 : 160,
                                                    ]
                                                );
                                                ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            <?php } ?>
                        </ul>
                    <?php else : ?>
                        <span>
                            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"
                                ></path>
                            </svg>
                            <?php esc_html_e( 'This document has no sections yet. Check back later or wait for the author to add content.', 'wedocs' ); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <hr class='divider' />

                <div class="wedocs-doc-link">
                    <?php
                    $view_details_link = $dashboard_base
                        ? add_query_arg( 'doc_id', $main_doc['doc']->ID, $dashboard_base )
                        : get_permalink( $main_doc['doc']->ID );
                    ?>
                    <a class="wedocs-view-details-btn" href="<?php echo esc_url( $view_details_link ); ?>"<?php echo $target_blank; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute string built at the top of this template. ?>><?php echo esc_html( $more ); ?></a>
                </div>
            </li>
        <?php } ?>
    </ul>

    <?php
    // Render FAQ section if enabled.
    if ( ! empty( $args['show_faq'] ) && $args['show_faq'] === 'on' ) {
        \WeDevs\WeDocs\Shortcode::wedocs_faq();
    }
    ?>

    <?php if ( ! empty( $total_pages ) && $total_pages > 1 ) : ?>
        <nav class="wedocs-pagination">
            <?php if ( $current_page > 1 ) : ?>
                <a href="<?php echo esc_url( wedocs_escape_shortcodes( add_query_arg( 'wedocs_page', $current_page - 1 ) ) ); ?>" class="wedocs-pagination__prev">
                    &larr; <?php esc_html_e( 'Previous', 'wedocs' ); ?>
                </a>
            <?php else : ?>
                <span class="wedocs-pagination__prev wedocs-pagination__disabled">
                    &larr; <?php esc_html_e( 'Previous', 'wedocs' ); ?>
                </span>
            <?php endif; ?>

            <span class="wedocs-pagination__info">
                <?php printf( esc_html__( 'Page %1$d of %2$d', 'wedocs' ), $current_page, $total_pages ); ?>
            </span>

            <?php if ( $current_page < $total_pages ) : ?>
                <a href="<?php echo esc_url( wedocs_escape_shortcodes( add_query_arg( 'wedocs_page', $current_page + 1 ) ) ); ?>" class="wedocs-pagination__next">
                    <?php esc_html_e( 'Next', 'wedocs' ); ?> &rarr;
                </a>
            <?php else : ?>
                <span class="wedocs-pagination__next wedocs-pagination__disabled">
                    <?php esc_html_e( 'Next', 'wedocs' ); ?> &rarr;
                </span>
            <?php endif; ?>
        </nav>

        <style>
            .wedocs-pagination {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 16px;
                margin-top: 30px;
                padding: 12px 0;
            }
            .wedocs-pagination__prev,
            .wedocs-pagination__next {
                display: inline-flex;
                align-items: center;
                padding: 8px 18px;
                border-radius: 6px;
                text-decoration: none;
                font-size: 14px;
                font-weight: 500;
                border: 1px solid currentColor;
                color: inherit;
                transition: opacity 0.2s ease;
            }
            .wedocs-pagination__prev:hover,
            .wedocs-pagination__next:hover {
                opacity: 0.75;
            }
            .wedocs-pagination__disabled {
                opacity: 0.4;
                pointer-events: none;
                cursor: default;
            }
            .wedocs-pagination__info {
                font-size: 14px;
                color: inherit;
                opacity: 0.7;
            }
        </style>
    <?php endif; ?>

</div>

<?php }
