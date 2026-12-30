<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Frontend\Colors;
use WeDevs\WeDocs\Frontend\Templates\ArticleTemplate;
use WeDevs\WeDocs\Frontend\Templates\Cards;
use WeDevs\WeDocs\Frontend\Templates\Classic;
use WeDevs\WeDocs\Frontend\Templates\Compact;
use WeDevs\WeDocs\Frontend\Templates\Directory;
use WeDevs\WeDocs\Frontend\Templates\HelpDesk;
use WeDevs\WeDocs\Frontend\Templates\HomeTemplate;
use WeDevs\WeDocs\Frontend\Templates\Reader;
use WeDevs\WeDocs\Frontend\Templates\Tiles;

/**
 * Which templates there are for the docs home and the single doc page, and
 * what the settings, a shortcode or a preview choose.
 *
 * They are for the pages weDocs draws itself. Blocks, the block template and
 * Elementor have a look of their own.
 *
 * @since WEDOCS_SINCE
 */
class DocTemplates implements Hookable {

    /**
     * Group in the option `wedocs_settings`.
     *
     * @var string
     */
    const GROUP = 'templates';

    /**
     * The width of the docs in pixels while a site has a width of its own but no number, and the limits of it.
     *
     * @var int
     */
    const WIDTH     = 1440;
    const MIN_WIDTH = 600;
    const MAX_WIDTH = 3000;

    /**
     * Options a template of the docs home can follow, with their defaults.
     *
     * @var array<string, string|int>
     */
    const OPTIONS = [
        'show_heading' => 'on',
        'heading'      => '',
        'popular'      => 'on',
        'pattern'      => 'on',
        'columns'      => 3,
        'articles'     => 3,
        'icons'        => 'on',
        'text'         => 'on',
        'count'        => 'on',
        'one_color'    => 'off',
        'trending'     => 'off',
        'recent'       => 'off',
        'products'     => 'on',
        'categories'   => 'off',
        'dark_topics'  => 'off',
    ];

    /**
     * Options that a shortcode or a block can say for itself, with `on` or `off`.
     *
     * @var string[]
     */
    const OWN = [ 'show_heading', 'trending', 'recent', 'products', 'dark_topics', 'categories' ];

    /**
     * Name of the parameter with the settings a preview tries out, and action of its nonce.
     *
     * @var string
     */
    const PREVIEW = 'wedocs_preview';

    /**
     * Settings.
     *
     * @var Settings
     */
    private $settings;

    /**
     * Values of a preview by path, once they are read.
     *
     * @var array<string, mixed>|null
     */
    private $tried = null;

    /**
     * Template that the page itself names for its doc.
     *
     * @var string
     */
    private $chosen = '';

    /**
     * Colour of the theme, once it is read.
     *
     * @var string|null
     */
    private $theme_color = null;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Settings $settings Settings.
     */
    public function __construct( Settings $settings ) {
        $this->settings = $settings;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_filter( 'show_admin_bar', [ $this, 'hide_admin_bar' ] );
        // After the colours that are picked for the docs.
        add_filter( 'wedocs_search_modal_active_colors', [ $this, 'use_theme_color' ], 20 );
    }

    /**
     * Give the docs the colour of the theme, where the settings say so.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $colors Colours, see wedocs_get_search_modal_active_colors().
     *
     * @return array
     */
    public function use_theme_color( $colors ) {
        $color = $this->theme_color();

        if ( '' === $color ) {
            return $colors;
        }

        return [
            'active_primary_color' => $color,
            'active_shade_color'   => $color . '33',
            'active_font_color'    => Colors::readable_on( $color ),
        ] + (array) $colors;
    }

    /**
     * Get the colour the docs take from the theme.
     *
     * @since WEDOCS_SINCE
     *
     * @return string As `#rrggbb`, '' while the docs have their own.
     */
    public function theme_color(): string {
        if ( 'on' !== $this->value( 'theme_color', 'off' ) ) {
            return '';
        }

        $this->theme_color ??= Colors::of_theme();

        return $this->theme_color;
    }

    /**
     * Show a preview without the admin bar.
     *
     * @since WEDOCS_SINCE
     *
     * @param bool $show Whether the bar shows.
     *
     * @return bool
     */
    public function hide_admin_bar( $show ) {
        return $show && ! $this->tried();
    }

    /**
     * Get the templates of the docs home.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, HomeTemplate> By ID, the default first.
     */
    public static function homes(): array {
        /**
         * Filters the templates of the docs home.
         *
         * @since WEDOCS_SINCE
         *
         * @param HomeTemplate[] $templates Templates. Cards stays, whatever is returned.
         */
        $templates = (array) apply_filters( 'wedocs_docs_home_templates', [ new HelpDesk(), new Tiles(), new Directory() ] );

        return self::by_id( new Cards(), $templates, HomeTemplate::class );
    }

    /**
     * Get the templates of the single doc page.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, ArticleTemplate> By ID, the default first.
     */
    public static function articles(): array {
        /**
         * Filters the templates of the single doc page.
         *
         * @since WEDOCS_SINCE
         *
         * @param ArticleTemplate[] $templates Templates. Classic stays, whatever is returned.
         */
        $templates = (array) apply_filters( 'wedocs_single_doc_templates', [ new Reader(), new Compact() ] );

        return self::by_id( new Classic(), $templates, ArticleTemplate::class );
    }

    /**
     * Get the template of the docs home.
     *
     * One that is not there, because weDocs Pro is off, counts as no choice.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $chosen Choice of the shortcode, '' for none.
     *
     * @return HomeTemplate
     */
    public function home( string $chosen = '' ): HomeTemplate {
        $templates = self::homes();
        // A preview shows what is being chosen, also on a page with a choice of its own.
        $setting = (string) $this->value( 'home', '' );

        return $templates[ isset( $this->preview()['home'] ) ? $setting : $chosen ] ?? $templates[ $setting ] ?? reset( $templates );
    }

    /**
     * Show the single doc page in another template than that of the settings.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $id Template, '' for the one of the settings.
     *
     * @return void
     */
    public function choose_article( string $id ): void {
        $this->chosen = $id;
    }

    /**
     * Get the template of the single doc page.
     *
     * One that is not there, because weDocs Pro is off, counts as no choice.
     *
     * @since WEDOCS_SINCE
     *
     * @return ArticleTemplate
     */
    public function article(): ArticleTemplate {
        $templates = self::articles();
        $setting   = (string) $this->value( 'article', '' );

        return $templates[ isset( $this->preview()['article'] ) ? $setting : $this->chosen ] ?? $templates[ $setting ] ?? reset( $templates );
    }

    /**
     * Whether the pages of docs show a part.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name     `site_header`, `site_footer` or `page_title`, or a part an add-on has.
     * @param string $fallback on or off, while nothing valid is stored.
     *
     * @return string on or off.
     */
    public function part( string $name, string $fallback = 'on' ): string {
        $value = $this->value( $name, $fallback );

        return in_array( $value, [ 'on', 'off' ], true ) ? $value : $fallback;
    }

    /**
     * Get how wide the docs may be.
     *
     * @since WEDOCS_SINCE
     *
     * @return string A CSS value for `max-width`, '' to leave it to the theme.
     */
    public function max_width(): string {
        switch ( $this->value( 'width', 'full' ) ) {
            case 'theme':
                return '';
            case 'custom':
                return min( self::MAX_WIDTH, max( self::MIN_WIDTH, (int) $this->value( 'max_width', self::WIDTH ) ) ) . 'px';
            default:
                return 'none';
        }
    }

    /**
     * Get the options of the docs home.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, string|int> Each of OPTIONS.
     */
    public function options(): array {
        $options = [];

        foreach ( self::OPTIONS as $name => $fallback ) {
            $value            = $this->value( $name, $fallback );
            $options[ $name ] = is_int( $fallback ) ? (int) $value : (string) $value;
        }

        // A value that was written past the settings must not break a class name or a layout.
        $options['columns']  = min( 4, max( 2, $options['columns'] ) );
        $options['articles'] = min( 8, max( 1, $options['articles'] ) );

        return $options;
    }

    /**
     * Get a value of the group: of the preview, else as it is saved.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name     Name in the group.
     * @param mixed  $fallback Value while none is stored.
     *
     * @return mixed
     */
    private function value( string $name, $fallback ) {
        $saved = (array) wedocs_get_option( self::GROUP, 'wedocs_settings', [] );
        $value = $this->preview()[ $name ] ?? $saved[ $name ] ?? $fallback;

        return is_scalar( $value ) ? $value : $fallback;
    }

    /**
     * Get the templates and options a preview tries out.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, mixed> Values by name in the group. None on every other page.
     */
    public function preview(): array {
        $preview = [];

        foreach ( $this->tried() as $path => $value ) {
            if ( 0 === strpos( $path, self::GROUP . '.' ) ) {
                $preview[ substr( $path, strlen( self::GROUP ) + 1 ) ] = $value;
            }
        }

        return $preview;
    }

    /**
     * Read what a preview tries out, for the picture beside the settings.
     *
     * Only for who may change these settings, and only from the settings
     * screen, so that no link can show a site other than it is.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, mixed> Values by the path of their setting, as `layout.column`. None on every other page.
     */
    public function tried(): array {
        if ( null !== $this->tried ) {
            return $this->tried;
        }

        $this->tried = [];

        if ( ! isset( $_GET[ self::PREVIEW ], $_GET['_wpnonce'] )
            || ! is_string( $_GET[ self::PREVIEW ] )
            || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), self::PREVIEW )
            || ! $this->settings->current_user_can_manage()
        ) {
            return $this->tried;
        }

        // Each value is held against the schema of its field in clean().
        $sent = json_decode( wp_unslash( $_GET[ self::PREVIEW ] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        $this->tried = $this->settings->clean( is_array( $sent ) ? $sent : [] );

        return $this->tried;
    }

    /**
     * Templates by ID, without what is none.
     *
     * @since WEDOCS_SINCE
     *
     * @param object $first     The one that is always there.
     * @param array  $templates More of them.
     * @param string $type      Class they must be of.
     *
     * @return array
     */
    private static function by_id( object $first, array $templates, string $type ): array {
        $list = [ $first->id() => $first ];

        foreach ( $templates as $template ) {
            if ( $template instanceof $type ) {
                $list += [ $template->id() => $template ];
            }
        }

        return $list;
    }
}
