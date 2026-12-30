<?php

namespace WeDevs\WeDocs\Frontend;

use WeDevs\WeDocs\Services\DocsHome;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Services\Voting;

/**
 * Prints the parts of the site frontend.
 *
 * A part is an element that already holds its first screen as HTML, with the
 * data of that screen beside it as JSON. src/frontend takes the element over
 * with React. Until then, and when a script is off or fails, the HTML is a
 * working page of its own.
 *
 * Nothing is loaded on a page without a part.
 *
 * @since WEDOCS_SINCE
 */
class Renderer {

    /**
     * Script and style handle of the runtime. A script that adds parts, or uses
     * `window.wedocs.frontend`, depends on it.
     *
     * @var string
     */
    const HANDLE = 'wedocs-frontend';

    /**
     * Docs home.
     *
     * @var DocsHome
     */
    private $docs_home;

    /**
     * Voting.
     *
     * @var Voting
     */
    private $voting;

    /**
     * Templates of the docs home and the single doc page.
     *
     * @var DocTemplates
     */
    private $templates;

    /**
     * Parts printed so far, by name.
     *
     * @var array<string, int>
     */
    private $printed = [];

    /**
     * Whether the header of the theme opened a <main>, which its footer closes.
     *
     * @var bool
     */
    private $in_main = false;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocsHome     $docs_home Docs home.
     * @param Voting       $voting    Voting.
     * @param DocTemplates $templates Templates.
     */
    public function __construct( DocsHome $docs_home, Voting $voting, DocTemplates $templates ) {
        $this->docs_home = $docs_home;
        $this->voting    = $voting;
        $this->templates = $templates;
    }

    /**
     * Whether a part may stand in for a template.
     *
     * Not when the file is another one than weDocs's own, because a theme or an
     * add-on overrides it; not in a feed, which has no use for scripts; and not
     * when the build is missing.
     *
     * @since WEDOCS_SINCE
     *
     * @param string[] $templates Name of each template of weDocs the part replaces => path of the file in use.
     *
     * @return bool
     */
    public function replaces( array $templates ): bool {
        foreach ( $templates as $name => $path ) {
            if ( wedocs()->template_path() . $name !== $path ) {
                return false;
            }
        }

        return ! is_feed() && is_readable( WEDOCS_PATH . '/assets/dist/site.asset.php' );
    }

    /**
     * Get the docs home.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of templates/shortcode.php.
     *
     * @return string '' when there are no docs, as the template.
     */
    public function docs_home( array $args ): string {
        if ( empty( $args['docs'] ) ) {
            return '';
        }

        $template = $this->templates->home( (string) ( $args['template'] ?? '' ) );
        $options  = $this->templates->options();
        // The options of Cards are older than the group of the templates.
        $tried = $this->templates->tried();

        $args['col'] = $tried['layout.column'] ?? $args['col'];

        if ( '' !== ( $args['heading'] ?? '' ) ) {
            $options['heading'] = $args['heading'];
        }

        foreach ( DocTemplates::OWN as $name ) {
            if ( in_array( $args[ $name ] ?? '', [ 'on', 'off' ], true ) ) {
                $options[ $name ] = $args[ $name ];
            }
        }

        // Articles come from the docs of this list only.
        $options['include'] = $args['include'] ?? '';
        $options['exclude'] = $args['exclude'] ?? '';

        $data = DocsHomePart::data( $args, $this->docs_home->articles( $args['docs'] ) );

        if ( isset( $tried['general.collapse_articles'] ) ) {
            $data['open'] = 'on' !== $tried['general.collapse_articles'];
        }

        $data = $template->data( $data, $args['docs'], $options, $this->docs_home );

        return $this->part( $template->part(), $data, $template->html( $data ), 'wedocs-shortcode-wrap ' . $template->css_class( $data ), $template->style() );
    }

    /**
     * Get the FAQs.
     *
     * @since WEDOCS_SINCE
     *
     * @param array  $faq_data  Groups with their FAQs, the arguments of templates/shortcode-faq.php.
     * @param string $css_class Another class for the element of the part.
     *
     * @return string
     */
    public function faq( array $faq_data, string $css_class = '' ): string {
        $data = FaqPart::data( $faq_data );

        return $this->part( 'faq', $data, FaqPart::html( $data, $faq_data ), "wedocs-faq-section $css_class" );
    }

    /**
     * Get the vote on a doc and the way to the help form.
     *
     * For a page that shows a doc outside its own page. The single doc page has
     * templates/content-feedback.php and content-modal.php.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return string '' when the reader may not give feedback on it, or the settings turn both off.
     */
    public function feedback( int $doc_id ): string {
        if ( true !== $this->voting->allowed( $doc_id ) ) {
            return '';
        }

        $data = FeedbackPart::data( $doc_id, $this->voting->counts( $doc_id ) );

        if ( ! $data['votes'] && ! $data['help'] ) {
            return '';
        }

        return $this->part( 'feedback', $data, FeedbackPart::html( $data ) );
    }

    /**
     * Print a part: its first screen and the data React draws the same from.
     *
     * Public for add-ons, which register the React side of their own parts with
     * `window.wedocs.frontend.register()`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name      Name of the part.
     * @param array  $data      Data of the first screen. The reader can see all of it in the page's source.
     * @param Html[] $html      First screen.
     * @param string $css_class More classes for the element.
     * @param string $style     Handle of a stylesheet of its own, which depends on HANDLE.
     *
     * @return string
     */
    public function part( string $name, array $data, array $html, string $css_class = '', string $style = '' ): string {
        $this->enqueue();

        if ( '' !== $style ) {
            wp_enqueue_style( $style );
        }

        $this->printed[ $name ] = ( $this->printed[ $name ] ?? 0 ) + 1;

        return $this->late_style( '' === $style ? self::HANDLE : $style ) . Html::el(
            'div',
            [
                // The same on every page of a list, so React finds the part in the page it loads.
                'id'               => "wedocs-$name-{$this->printed[ $name ]}",
                'class'            => trim( "wedocs-frontend $css_class" ),
                'data-wedocs-part' => $name,
            ],
            Html::el( 'div', [ 'class' => 'wedocs-fe-part' ], $html ),
            Html::el( 'script', [ 'type' => 'application/json' ], Html::raw( (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) ) )
        );
    }

    /**
     * Load the runtime and the stylesheet.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function enqueue(): void {
        $this->enqueue_style();
        wp_enqueue_script( self::HANDLE );
    }

    /**
     * Load the stylesheet alone: a block editor shows the parts, and does not run them.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function enqueue_style(): void {
        $this->register();

        wp_enqueue_style( self::HANDLE );
    }

    /**
     * Register the stylesheet of a template.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $handle Handle.
     * @param string $path   Folder of the build, with a slash at the end.
     * @param string $url    Address of that folder.
     * @param string $file   Name of the stylesheet there, without `.css`.
     * @param string $after  Handle of the stylesheet it adds to.
     *
     * @return string The handle, '' when the build is missing.
     */
    public static function template_style( string $handle, string $path, string $url, string $file, string $after = self::HANDLE ): string {
        if ( wp_style_is( $handle, 'registered' ) ) {
            return $handle;
        }

        if ( ! is_readable( "$path$file.asset.php" ) ) {
            return '';
        }

        $asset = require "$path$file.asset.php";

        wp_register_style( $handle, "$url$file.css", [ $after ], $asset['version'] );
        wp_style_add_data( $handle, 'rtl', 'replace' );

        return $handle;
    }

    /**
     * Get the tags that load the runtime, for an add-on that brings them into
     * the page when the reader first asks for its part.
     *
     * Without what the page has already, so call it when the scripts of the
     * footer are out.
     *
     * @since WEDOCS_SINCE
     *
     * @return string Link, style and script tags, '' when the runtime is on the page.
     */
    public function deferred_tags(): string {
        $this->register();

        ob_start();

        // Copies, so that WordPress does not take what is only written down here for printed.
        foreach ( [ clone wp_styles(), clone wp_scripts() ] as $files ) {
            $files->do_items( self::HANDLE );
        }

        return (string) ob_get_clean();
    }

    /**
     * Register the runtime and the stylesheet.
     *
     * Not on wp_enqueue_scripts: a block theme draws its content before that
     * hook runs.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    private function register(): void {
        if ( wp_script_is( self::HANDLE, 'registered' ) ) {
            return;
        }

        $asset = require WEDOCS_PATH . '/assets/dist/site.asset.php';

        wp_register_style( self::HANDLE, WEDOCS_ASSETS . '/dist/site.css', [], $asset['version'] );
        wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
        wp_add_inline_style( self::HANDLE, Colors::css() );

        wp_register_script(
            self::HANDLE,
            WEDOCS_ASSETS . '/dist/site.js',
            $asset['dependencies'],
            $asset['version'],
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );
        wp_add_inline_script( self::HANDLE, 'window.wedocsFrontend = ' . wp_json_encode( $this->config(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
    }

    /**
     * Print the header of a classic theme, and see whether the <main> of the page starts in it.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function theme_header(): void {
        ob_start();
        get_header();
        $header = (string) ob_get_clean();

        $this->in_main = substr_count( $header, '<main' ) > substr_count( $header, '</main' );

        echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the header of the theme.
    }

    /**
     * The element around the content of a page of weDocs. A page has one <main>.
     *
     * @since WEDOCS_SINCE
     *
     * @return string `main`, or `div` when the theme has opened one.
     */
    public function main_tag(): string {
        return $this->in_main ? 'div' : 'main';
    }

    /**
     * Load the look of the single doc page, which stays drawn by its template.
     *
     * @since WEDOCS_SINCE
     *
     * @param string[] $colors Colours picked for this page, see Colors::single_doc_css().
     *
     * @return void
     */
    public function enqueue_single_doc( array $colors = [] ): void {
        if ( ! is_readable( WEDOCS_PATH . '/assets/dist/single-doc.asset.php' ) ) {
            return;
        }

        $asset = require WEDOCS_PATH . '/assets/dist/single-doc.asset.php';

        wp_enqueue_style( 'wedocs-single-doc', WEDOCS_ASSETS . '/dist/single-doc.css', [ 'wedocs-styles' ], $asset['version'] );
        wp_style_add_data( 'wedocs-single-doc', 'rtl', 'replace' );
        wp_add_inline_style( 'wedocs-single-doc', $colors ? Colors::single_doc_css( $colors ) : Colors::css() );
        wp_enqueue_script(
            'wedocs-single-doc',
            WEDOCS_ASSETS . '/dist/single-doc.js',
            $asset['dependencies'],
            $asset['version'],
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );

        $template = $this->templates->article();
        $style    = $template->style();

        if ( '' !== $style ) {
            wp_enqueue_style( $style );
        }

        add_filter( 'body_class', static fn( $classes ) => array_merge( $classes, [ 'wedocs-article--' . $template->id() ] ) );

        // Inside the wrapper of the page, which opens at 10.
        add_action(
            'wedocs_before_main_content',
            static function () use ( $template ) {
                $doc = get_queried_object();

                if ( $doc instanceof \WP_Post ) {
                    echo $template->top( $doc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Html escapes every value.
                }
            },
            11
        );
    }

    /**
     * The stylesheet, right in front of the part, for a page whose head is
     * already out: a classic theme gets to a shortcode only then, and
     * WordPress would print the link in the footer, after an unstyled part.
     *
     * It stays enqueued too, because this content may never be shown: some
     * plugins draw a post only to cut an excerpt from it.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $handle Handle of the stylesheet. An add-on names its own,
     *                       which depends on this one.
     *
     * @return string '' when the page has it, or will have it in its head.
     */
    public function late_style( string $handle = self::HANDLE ): string {
        if ( ! did_action( 'wp_head' ) || doing_action( 'wp_head' ) || wp_style_is( $handle, 'done' ) ) {
            return '';
        }

        ob_start();
        wp_styles()->do_items( $handle );

        return (string) ob_get_clean();
    }

    /**
     * What the runtime needs besides the data of each part.
     *
     * The texts of the dialogs are here, because WordPress loads the
     * translations of a script only for the file it prints itself, and the
     * dialogs are in files that load later.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    private function config(): array {
        return [
            'assets' => esc_url_raw( WEDOCS_ASSETS . '/dist/' ),
            'rest'   => esc_url_raw( rest_url( 'wedocs/v1' ) ),
            // Only for a user. A visitor's page may come from a cache that outlives the nonce, and REST refuses an old one.
            'nonce'  => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
            'user'   => is_user_logged_in() ? [
                'name'  => wp_get_current_user()->display_name,
                'email' => wp_get_current_user()->user_email,
            ] : null,
            'text'   => array_map(
                [ Html::class, 'plain' ],
                [
                    'close'         => __( 'Close', 'wedocs' ),
                    'error'         => __( 'Something went wrong. Please try again.', 'wedocs' ),
                    'searchTitle'   => __( 'Search the documentation', 'wedocs' ),
                    'searchHint'    => __( 'Type at least two characters.', 'wedocs' ),
                    'searchEmpty'   => __( 'Your search didn\'t match any documents', 'wedocs' ),
                    /* translators: %d: number of docs found. */
                    'searchResults' => __( 'Results: %d', 'wedocs' ),
                    'placeholder'   => _x( 'Search for a topic or question', 'placeholder', 'wedocs' ),
                    'helpTitle'     => __( 'How can we help?', 'wedocs' ),
                    'name'          => __( 'Name', 'wedocs' ),
                    'email'         => __( 'Email', 'wedocs' ),
                    'subject'       => __( 'Subject', 'wedocs' ),
                    'message'       => __( 'Message', 'wedocs' ),
                    'send'          => __( 'Send', 'wedocs' ),
                    'sent'          => __( 'Thank you! Your message has been sent.', 'wedocs' ),
                ]
            ),
        ];
    }
}
