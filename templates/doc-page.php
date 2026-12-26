<?php
/**
 * The doc of the loop with everything around it, between the header and the footer of the theme.
 *
 * Drawn by single-docs.php and the block "weDocs Doc Page".
 *
 * To customize this template, create a folder in your current theme named "wedocs" and copy it there.
 *
 * @since WEDOCS_SINCE
 */
global $post;

$wedocs_skip_sidebar = ( get_post_meta( $post->ID, 'skip_sidebar', true ) == 'yes' ) ? true : false;
?>
<div class="wedocs-single-wrap wedocs-frontend wedocs-docpage" data-testid="wedocs-doc">

    <?php if ( ! $wedocs_skip_sidebar ) { ?>
        <?php wedocs_get_template_part( 'docs', 'sidebar', [ 'post' => $post ] ); ?>
    <?php } ?>

    <div class="wedocs-single-content">
        <?php wedocs_get_template_part( 'doc', 'top' ); ?>

        <article id="post-<?php the_ID(); ?>" <?php post_class(); ?> itemscope itemtype="http://schema.org/Article" data-testid="wedocs-doc-article">
            <header class="entry-header">
                <?php wedocs_get_template_part( 'doc', 'label' ); ?>
                <?php the_title( '<h1 class="entry-title" itemprop="headline">', '</h1>' ); ?>
            </header><!-- .entry-header -->

            <div class="entry-content" itemprop="articleBody" data-testid="wedocs-doc-content">
                <?php
                    the_content( sprintf(
                        /* translators: %s: Name of current post. */
                        wp_kses( __( 'Continue reading %s <span class="meta-nav">&rarr;</span>', 'wedocs' ), [ 'span' => [ 'class' => [] ] ] ),
                        the_title( '<span class="screen-reader-text">"', '"</span>', false )
                    ) );

                    wp_link_pages( [
                        'before' => '<div class="page-links">' . esc_html__( 'Docs:', 'wedocs' ),
                        'after'  => '</div>',
                    ] );

                    wedocs_get_template_part( 'doc', 'children' );

                    $wedocs_tags_list = wedocs_get_the_doc_tags( $post->ID, '', ', ' );

                    if ( $wedocs_tags_list ) {
                        printf( '<span class="tags-links" data-testid="wedocs-doc-tags"><span class="screen-reader-text">%1$s </span>%2$s</span>',
                            esc_html_x( 'Tags', 'Used before tag names.', 'wedocs' ),
                            $wedocs_tags_list // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- links of WordPress.
                        );
                    }
                ?>
            </div><!-- .entry-content -->

	                  <?php wedocs_doc_nav(); ?>

            <footer class="entry-footer wedocs-entry-footer">
                <?php if ( wedocs_get_general_settings( 'email', 'on' ) === 'on' ) { ?>
                    <div class='help-content wedocs-hide-mobile'>
                        <div class='help-panel'>
                            <span class='help-icon'>
                                <svg width="26" height="25" fill="none" class='wedocs-icon'>
                                    <path
                                        d="M1.429 21.292V9.924c0-.851.425-1.646 1.134-2.118l8.911-5.941c.855-.57 1.969-.57 2.825 0l8.911 5.941c.708.472 1.134 1.267 1.134 2.118v11.367m-22.914 0c0 1.406 1.14 2.546 2.546 2.546h17.822c1.406 0 2.546-1.14 2.546-2.546m-22.914 0l8.593-5.728m14.321 5.728l-8.593-5.728M1.429 9.835l8.593 5.728m14.321-5.728l-8.593 5.728m0 0l-1.452.968c-.855.57-1.969.57-2.825 0l-1.452-.968"
                                        stroke="#9559ff"
                                        stroke-width="1.67"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                            <span class="wedocs-help-link wedocs-hide-print wedocs-hide-mobile">
                                <?php printf( '%s <a id="wedocs-stuck-modal" href="%s" data-testid="wedocs-doc-help">%s</a>', esc_html__( 'Still stuck? ', 'wedocs' ), '#', esc_html__( 'How can we help?', 'wedocs' ) ); ?>

                                <div class="wedocs-article-author" itemprop="author" itemscope itemtype="https://schema.org/Person">
                                    <meta itemprop="name" content="<?php echo esc_attr( get_the_author() ); ?>" />
                                    <meta itemprop="url" content="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>" />
                                </div>

                                <meta itemprop="datePublished" content="<?php echo esc_attr( get_the_time( 'c' ) ); ?>"/>
                                <time itemprop="dateModified" datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>"><?php printf( /* translators: %s: date. */ esc_html__( 'Updated on %s', 'wedocs' ), esc_html( get_the_modified_date() ) ); ?></time>
                            </span>
                        </div>
                    </div>
                <?php } ?>

                <?php if ( wedocs_get_general_settings( 'helpful', 'on' ) === 'on' ) { ?>
                    <div class='feedback-content'>
                        <?php wedocs_get_template_part( 'content', 'feedback' ); ?>
                    </div>
                <?php } ?>
            </footer>

            <?php if ( wedocs_get_general_settings( 'email', 'on' ) === 'on' ) { ?>
                <?php wedocs_get_template_part( 'content', 'modal' ); ?>
            <?php } ?>

            <?php if ( wedocs_get_general_settings( 'comments', 'off' ) === 'on' ) { ?>
                <?php if ( comments_open() || get_comments_number() ) { ?>
                    <div class="wedocs-comments-wrap" data-testid="wedocs-doc-comments">
                        <?php wedocs_comments_template(); ?>
                    </div>
                <?php } ?>
            <?php } ?>

        </article><!-- #post-## -->
    </div><!-- .wedocs-single-content -->
</div><!-- .wedocs-single-wrap -->
