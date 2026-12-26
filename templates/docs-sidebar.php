<?php
// On a phone the list opens as a drawer. Only the stylesheet of single-docs.php can show a popover beside the text.
$wedocs_drawer = wp_style_is( 'wedocs-single-doc' );

if ( $wedocs_drawer ) {
    ?>
    <button type="button" class="wedocs-docpage__open wedocs-hide-print" popovertarget="wedocs-docpage-menu" data-testid="wedocs-doc-menu-open">
        <?php esc_html_e( 'Browse this doc', 'wedocs' ); ?>
    </button>
    <?php
}
?>
<div class="wedocs-sidebar wedocs-hide-mobile"<?php echo $wedocs_drawer ? ' id="wedocs-docpage-menu" popover' : ''; ?> data-testid="wedocs-doc-menu">
    <?php if ( $wedocs_drawer ) { ?>
        <button type="button" class="wedocs-docpage__close" popovertarget="wedocs-docpage-menu" popovertargetaction="hide" data-testid="wedocs-doc-menu-close" aria-label="<?php esc_attr_e( 'Close', 'wedocs' ); ?>"></button>
    <?php } ?>
    <?php
    if ( $wedocs_drawer ) {
        wedocs_get_template_part( 'list', 'handle' );
    }
    ?>
    <?php
    $ancestors = [];
    $root      = $parent = false;

    if ( ! empty( $post->post_parent ) ) {
        $ancestors = get_post_ancestors( $post->ID );
        $root      = count( $ancestors ) - 1;
        $parent    = $ancestors[$root];
    } else {
        $parent = ! empty( $post->ID ) ? $post->ID : '';
    }

    // var_dump( $parent, $ancestors, $root );
    $walker   = new WeDevs\WeDocs\Walker();
    $children = wp_list_pages( [
        'title_li'    => '',
        'order'       => 'menu_order',
        'child_of'    => $parent,
        'echo'        => false,
        'post_type'   => 'docs',
        'walker'      => $walker,
        // Private sections and articles are listed only for users who can read them.
        'post_status' => current_user_can( 'read_private_docs' ) ? [ 'publish', 'private' ] : [ 'publish' ],
    ] );
    ?>

    <?php if ( $wedocs_drawer ) { ?>
        <?php wedocs_get_template_part( 'doc', 'picker', [ 'doc_id' => (int) $parent ] ); ?>
    <?php } else { ?>
        <h3 class="widget-title"><?php echo wp_kses_post( get_post_field( 'post_title', $parent, 'display' ) ); ?></h3>
    <?php } ?>

    <div class='wedocs-single-search-input'>
        <input
            name='s'
            readonly
            type='search'
            class='search-field'
            value='<?php get_search_query(); ?>'
            aria-label='<?php echo esc_attr_x( 'Search the documentation', 'aria-label', 'wedocs' ); ?>'
            placeholder='<?php echo esc_attr_x( 'Quick search...', 'placeholder', 'wedocs' ); ?>'
            data-testid='wedocs-doc-search-field'
        />
        <button type='button' class='search-submit' aria-label='<?php esc_attr_e( 'Search', 'wedocs' ); ?>' data-testid='wedocs-doc-search-submit'>
            <svg width='15' height='16' fill='#95a4b9'>
                <path
                    fill='#95a4b9'
                    fill-rule='evenodd'
                    d='M11.856 10.847l2.883 2.883a.89.89 0 0 1 0 1.257c-.173.174-.401.261-.629.261s-.455-.087-.629-.261l-2.883-2.883c-1.144.874-2.532 1.353-3.996 1.353a6.56 6.56 0 0 1-4.671-1.935c-2.576-2.575-2.576-6.765 0-9.341C3.179.934 4.839.247 6.603.247s3.424.687 4.671 1.935a6.56 6.56 0 0 1 1.935 4.67 6.55 6.55 0 0 1-1.353 3.995zM3.189 3.439c-1.882 1.882-1.882 4.945 0 6.827.912.912 2.124 1.414 3.414 1.414s2.502-.502 3.414-1.414 1.414-2.124 1.414-3.413-.502-2.502-1.414-3.413-2.124-1.414-3.414-1.414-2.502.502-3.414 1.414z'
                />
            </svg>
        </button>
        <div class='short-key'>⌘K</div>
    </div>

    <?php if ( $children ) { ?>
        <ul class="doc-nav-list" data-testid="wedocs-doc-menu-list">
            <?php echo $children; ?>
        </ul>
    <?php } ?>
</div>
