<?php

namespace WeDevs\WeDocs\Frontend;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\DocsHome;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Services\SingleDoc;
use WeDevs\WeDocs\Stores\DocListStore;

/**
 * The docs as Markdown, for AI tools and for who wants the plain text.
 *
 * Each doc answers at its own address with `.md` at the end, or to a request
 * that accepts `text/markdown`, and `/llms.txt` lists the docs. WordPress
 * finds the doc and every rule on who may read it has run before anything is
 * written here.
 *
 * @since WEDOCS_SINCE
 */
class MarkdownPages implements Hookable {

    /**
     * Most docs in the list.
     *
     * Shortcut: one list for the site. With more docs than this it needs one for each doc at the top.
     *
     * @var int
     */
    const MOST = 2000;

    /**
     * Who may read which doc.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Docs that are hidden because of one above them.
     *
     * @var DocVisibility
     */
    private $visibility;

    /**
     * What is below a doc.
     *
     * @var SingleDoc
     */
    private $single;

    /**
     * Docs home, which knows the short text of a doc.
     *
     * @var DocsHome
     */
    private $home;

    /**
     * Doc list store.
     *
     * @var DocListStore
     */
    private $store;

    /**
     * Analytics.
     *
     * @var Analytics
     */
    private $analytics;

    /**
     * Whether the address of this request ends with `.md`.
     *
     * @var bool
     */
    private $by_address = false;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocAccess     $access     Who may read which doc.
     * @param DocVisibility $visibility Docs that are hidden because of one above them.
     * @param SingleDoc     $single     What is below a doc.
     * @param DocsHome      $home       Docs home.
     * @param DocListStore  $store      Doc list store.
     * @param Analytics     $analytics  Analytics.
     */
    public function __construct( DocAccess $access, DocVisibility $visibility, SingleDoc $single, DocsHome $home, DocListStore $store, Analytics $analytics ) {
        $this->access     = $access;
        $this->visibility = $visibility;
        $this->single     = $single;
        $this->home       = $home;
        $this->store      = $store;
        $this->analytics  = $analytics;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_filter( 'do_parse_request', [ $this, 'find_doc' ], 1 );
        add_filter( 'redirect_canonical', [ $this, 'keep_address' ] );
        add_action( 'template_redirect', [ $this, 'skip_count' ], 9 );
        // Before WordPress looks for a post with a name like it. Nothing else has answered: it is a 404.
        add_action( 'template_redirect', [ $this, 'send_list' ], 9 );
        // The last thing before the page is drawn, after everything that may refuse it.
        add_filter( 'template_include', [ $this, 'send_doc' ], PHP_INT_MAX );
        add_action( 'wp_head', [ $this, 'print_link' ] );
    }

    /**
     * Whether the settings have it on.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_on(): bool {
        return 'on' === wedocs_get_general_settings( 'markdown', 'on' );
    }

    /**
     * Have WordPress look for the doc without the `.md`.
     *
     * Only when there is a doc at that address, so that nothing else with such an address changes.
     * For `do_parse_request`.
     *
     * @since WEDOCS_SINCE
     *
     * @param bool $parse Whether WordPress reads the address.
     *
     * @return bool
     */
    public function find_doc( $parse ) {
        $this->by_address = false;
        $address          = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

        if ( ! preg_match( '#^(/[^?]*[^/?])\.md(\?.*)?$#', $address, $match ) || ! $this->is_on() ) {
            return $parse;
        }

        // The path starts at the host, and home_url() can have a folder.
        $host = (string) preg_replace( '#^(https?://[^/]+).*$#', '$1', home_url() );

        // A vendor doc has such an address too; DocVisibility refuses it to the others, as its page.
        $with_vendor_docs = static function ( $query ) {
            $query->set( 'wedocs_include_vendor_docs', true );
        };

        add_action( 'pre_get_posts', $with_vendor_docs, 1 );
        $doc_id = url_to_postid( $host . user_trailingslashit( $match[1] ) );
        remove_action( 'pre_get_posts', $with_vendor_docs, 1 );

        if ( Doc::POST_TYPE === get_post_type( $doc_id ) ) {
            $this->by_address       = true;
            $_SERVER['REQUEST_URI'] = user_trailingslashit( $match[1] ) . ( $match[2] ?? '' );
        }

        return $parse;
    }

    /**
     * Do not send the reader from the `.md` to the page.
     *
     * For `redirect_canonical`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string|false $url Address WordPress would send them to.
     *
     * @return string|false
     */
    public function keep_address( $url ) {
        return $this->by_address ? false : $url;
    }

    /**
     * Whether this request asks for a doc as Markdown.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_asked(): bool {
        if ( ! is_singular( Doc::POST_TYPE ) || is_preview() || is_embed() || is_feed() ) {
            return false;
        }

        $accepted = isset( $_SERVER['HTTP_ACCEPT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';

        return $this->by_address || ( false !== stripos( $accepted, 'text/markdown' ) && $this->is_on() );
    }

    /**
     * Do not count a doc that is read as Markdown: the dashboard is about people on the page.
     *
     * For `template_redirect`, before Analytics.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function skip_count() {
        if ( $this->is_asked() ) {
            remove_action( 'template_redirect', [ $this->analytics, 'maybe_count_view' ] );
        }
    }

    /**
     * Answer with the doc as Markdown.
     *
     * For `template_include`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $template Template of the page.
     *
     * @return string
     */
    public function send_doc( $template ) {
        $doc = get_queried_object();

        if ( ! $this->is_asked() || ! $doc instanceof \WP_Post || ! $this->access->can_read( $doc->ID ) ) {
            return $template;
        }

        $locked = post_password_required( $doc );

        // Nobody else may get the text of a private doc, and a cache that does not
        // know about `Accept` would show Markdown to everybody.
        if ( ! $this->by_address || $locked || '' !== $doc->post_password || is_user_logged_in() ) {
            defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- the name that cache plugins know.
            nocache_headers();
        }

        if ( $locked ) {
            status_header( 403 );
        }

        header( 'Vary: Accept', false );
        header( sprintf( 'Link: <%s>; rel="canonical"', esc_url_raw( (string) get_permalink( $doc ) ) ), false );
        $this->send( $locked ? __( 'This doc asks for a password.', 'wedocs' ) : $this->doc( $doc ), 'text/markdown' );
    }

    /**
     * Answer `/llms.txt` with the list of docs, when the site has no such page or file.
     *
     * For `template_redirect`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function send_list() {
        $path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';

        if ( ! is_404() || wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH ) !== $path || ! $this->is_on() ) {
            return;
        }

        status_header( 200 );
        $this->send( $this->all(), 'text/plain' );
    }

    /**
     * Name the Markdown of a doc in the head of its page.
     *
     * For `wp_head`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function print_link() {
        $doc = get_queried_object();

        if ( is_singular( Doc::POST_TYPE ) && $doc instanceof \WP_Post && $this->is_on() && ! post_password_required( $doc ) && self::has_address( $doc ) ) {
            printf( '<link rel="alternate" type="text/markdown" href="%s" />' . "\n", esc_url( self::address( $doc ) ) );
        }
    }

    /**
     * Write a doc as Markdown: its title, its text and what is below it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post $doc Doc the reader may read.
     *
     * @return string
     */
    public function doc( \WP_Post $doc ): string {
        global $post;

        $before = $post;
        $post   = $doc; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- filters of the_content read it.
        setup_postdata( $post );

        /** This filter is documented in wp-includes/post-template.php */
        $html  = apply_filters( 'the_content', $doc->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        $post  = $before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
        $parts = [ '# ' . self::title( $doc ), Markdown::from_html( (string) $html, (string) get_permalink( $doc ) ) ];
        $rows  = array_map( fn( $row ) => $this->entry( $row['doc'], $row['text'] ), $this->single->rows( $doc->ID ) );

        if ( $rows ) {
            array_push( $parts, '## ' . __( 'Articles', 'wedocs' ), implode( "\n", $rows ) );
        }

        return implode( "\n\n", array_filter( $parts, 'strlen' ) );
    }

    /**
     * Write the list of the docs, as https://llmstxt.org describes it.
     *
     * The same for everybody: only what a visitor can read without a password.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function all(): string {
        $children = $this->store->open_docs( $this->visibility->restrict_query_args( [ 'posts_per_page' => self::MOST ], 0 ) );
        $parts    = [ '# ' . self::plain( get_bloginfo( 'name' ) ) ];
        $about    = self::plain( get_bloginfo( 'description' ) );

        if ( '' !== $about ) {
            $parts[] = "> $about";
        }

        foreach ( $children[0] ?? [] as $doc ) {
            $parts[] = '## ' . self::title( $doc );
            $parts[] = implode( "\n", $this->entries( $doc, $children ) );
        }

        return implode( "\n\n", $parts );
    }

    /**
     * Write a doc and everything below it as lines of a list.
     *
     * @param \WP_Post               $doc      Doc.
     * @param array<int, \WP_Post[]> $children Docs by the ID of the one above them.
     *
     * @return string[]
     */
    private function entries( \WP_Post $doc, array $children ): array {
        $lines = [ $this->entry( $doc, $this->home->summary( $doc ) ) ];

        foreach ( $children[ $doc->ID ] ?? [] as $child ) {
            array_push( $lines, ...$this->entries( $child, $children ) );
        }

        return $lines;
    }

    /**
     * Write a doc as a line of a list.
     *
     * @param \WP_Post $doc  Doc.
     * @param string   $text What it is about, '' for nothing.
     *
     * @return string
     */
    private function entry( \WP_Post $doc, string $text ): string {
        $text = self::plain( $text );

        return '- ' . Markdown::link( self::title( $doc ), self::address( $doc ) ) . ( '' === $text ? '' : ": $text" );
    }

    /**
     * Get the address of a doc as Markdown, or that of its page when the site has no addresses with names.
     *
     * @param \WP_Post $doc Doc.
     *
     * @return string
     */
    private static function address( \WP_Post $doc ): string {
        $address = (string) get_permalink( $doc );

        return self::has_address( $doc ) ? untrailingslashit( $address ) . '.md' : $address;
    }

    /**
     * Whether `.md` can stand at the end of the address of a doc.
     *
     * @param \WP_Post $doc Doc.
     *
     * @return bool
     */
    private static function has_address( \WP_Post $doc ): bool {
        return false === strpos( (string) get_permalink( $doc ), '?' );
    }

    /**
     * Get the title of a doc in one plain line.
     *
     * @param \WP_Post $doc Doc.
     *
     * @return string
     */
    private static function title( \WP_Post $doc ): string {
        $title = self::plain( get_the_title( $doc ) );

        /* translators: %d: ID of a doc without a title. */
        return '' === $title ? sprintf( __( '#%d (no title)', 'wedocs' ), $doc->ID ) : $title;
    }

    /**
     * Get text without tags, entities and line breaks.
     *
     * @param string $text Text.
     *
     * @return string
     */
    private static function plain( string $text ): string {
        return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
    }

    /**
     * Send text that is no page, and end the request.
     *
     * @param string $text Text.
     * @param string $type Type of it.
     *
     * @return void
     */
    private function send( string $text, string $type ) {
        header( "Content-Type: $type; charset=UTF-8" );
        // A browser must not take what is written in a doc for HTML, nor a search engine this for the page.
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Robots-Tag: noindex' );

        echo $text . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- no HTML, and the headers say so.
        exit;
    }
}
