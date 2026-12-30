<?php

namespace WeDevs\WeDocs\Settings;

use WeDevs\WeDocs\Frontend\Colors;
use WeDevs\WeDocs\Frontend\DocPageBlock;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Stores\DocListStore;

/**
 * Fields of the Templates panel: a template for the docs home with its
 * options, and one for the single doc page.
 *
 * @since WEDOCS_SINCE
 */
class TemplateFields {

    /**
     * Get the fields.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[] Fields by their place in the option.
     */
    public static function all(): array {
        $homes    = DocTemplates::homes();
        $articles = DocTemplates::articles();
        $home     = [ 'section' => __( 'Docs home', 'wedocs' ) ];

        $fields = [
            'templates.home' => self::template(
                __( 'Template of the docs home', 'wedocs' ),
                __( 'The look of the page with the [wedocs] shortcode. A shortcode can name another one: [wedocs template="help-desk"].', 'wedocs' ),
                $homes,
                [
                    'blueprint' => __( 'Blueprint', 'wedocs' ),
                    'panel'     => __( 'Panel', 'wedocs' ),
                    'library'   => __( 'Library', 'wedocs' ),
                    'tabs'      => __( 'Tabs', 'wedocs' ),
                    'gallery'   => __( 'Gallery', 'wedocs' ),
                ],
                [ self::class, 'home_preview' ]
            ) + $home,
        ];

        foreach ( self::options() as $name => $field ) {
            // The heading and the switch for it go together.
            $option = 'show_heading' === $name ? 'heading' : $name;
            $users  = array_keys( array_filter( $homes, static fn( $template ) => in_array( $option, $template->options(), true ) ) );

            if ( $users ) {
                $fields[ "templates.$name" ] = [ 'show_if' => [ 'templates.home' => $users ] + ( $field['show_if'] ?? [] ) ] + $field + $home + [
                    'default' => DocTemplates::OPTIONS[ $name ],
                ];
            }
        }

        $fields['templates.new_tab'] = self::on_off(
            __( 'Open docs in a new tab', 'wedocs' ),
            __( 'For the links on the docs home. In the same tab a doc opens faster. A shortcode can say it for itself: [wedocs new_tab="yes"].', 'wedocs' )
        ) + $home + [ 'default' => 'off' ];

        $fields['templates.article'] = self::template(
            __( 'Template of the single doc page', 'wedocs' ),
            __( 'The look of a doc that weDocs draws itself. With the block template or Elementor under General, that one decides.', 'wedocs' ),
            $articles,
            [
                'blueprint' => __( 'Blueprint', 'wedocs' ),
                'panel'     => __( 'Panel', 'wedocs' ),
                'banner'    => __( 'Banner', 'wedocs' ),
            ],
            [ self::class, 'article_preview' ]
        ) + [ 'section' => __( 'Single doc page', 'wedocs' ) ];

        $fields['templates.resize'] = self::on_off(
            __( 'Readers can resize the list of docs', 'wedocs' ),
            __( 'A handle between the list and the article, also in the block template. The browser of the reader remembers the width, and a double click resets it. Reader has no list beside the article.', 'wedocs' )
        ) + [
            'section' => __( 'Single doc page', 'wedocs' ),
            'default' => 'off',
        ];

        $around = [ 'section' => __( 'Page around the docs', 'wedocs' ) ];

        $fields['templates.width'] = [
            'type'        => 'select',
            'label'       => __( 'Width of the docs', 'wedocs' ),
            'description' => __( 'For the docs home and every doc. The other pages of your site keep the width of your theme. The block template and Elementor have a width of their own.', 'wedocs' ),
            'schema'      => [
                'type' => 'string',
                'enum' => [ 'full', 'custom', 'theme' ],
            ],
            'default'     => 'full',
            'choices'     => [
                'full'   => __( 'Full width', 'wedocs' ),
                'custom' => __( 'A width of your own', 'wedocs' ),
                'theme'  => __( 'As your theme has it', 'wedocs' ),
            ],
        ] + $around;

        $fields['templates.max_width'] = self::number( __( 'Widest, in pixels', 'wedocs' ), __( 'On a narrower screen the docs take all of it.', 'wedocs' ), DocTemplates::MIN_WIDTH, DocTemplates::MAX_WIDTH ) + $around + [
            'default' => DocTemplates::WIDTH,
            'show_if' => [ 'templates.width' => [ 'custom' ] ],
        ];

        foreach ( self::parts() as $name => $field ) {
            $fields[ "templates.$name" ] = $field + $around + [ 'default' => 'on' ];
        }

        $fields['templates.theme_color'] = self::on_off(
            __( 'Use the colour of your theme', 'wedocs' ),
            __( 'Buttons and links of your docs take the colour of the buttons of your theme, instead of one that is picked for the docs. It gets darker where it would be hard to read.', 'wedocs' )
        ) + [
            'section' => __( 'Colours', 'wedocs' ),
            'default' => 'off',
            'needs'   => static fn() => '' === Colors::of_theme() ? [ 'text' => __( 'weDocs cannot read a colour from your theme.', 'wedocs' ) ] : null,
        ];

        return $fields;
    }

    /**
     * A choice between templates.
     *
     * @since WEDOCS_SINCE
     *
     * @param string                $label       Label.
     * @param string                $description Description.
     * @param array                 $templates   Templates by ID, the default first.
     * @param array<string, string> $pro         Labels by ID of those weDocs Pro brings.
     * @param callable              $preview     See SettingsFields.
     *
     * @return array
     */
    private static function template( string $label, string $description, array $templates, array $pro, callable $preview ): array {
        return [
            'type'        => 'template',
            'label'       => $label,
            'description' => $description,
            'schema'      => [
                'type' => 'string',
                'enum' => array_keys( $templates ),
            ],
            'default'     => (string) array_key_first( $templates ),
            'choices'     => array_map( static fn( $template ) => $template->label(), $templates ),
            // The app shows them with a badge, and nobody can choose one.
            'locked'      => (object) array_diff_key( $pro, $templates ),
            // These stay light when the docs are dark.
            'light_only'  => array_keys( array_filter( $templates, static fn( $template ) => ! $template->has_dark() ) ),
            'preview'     => $preview,
        ];
    }

    /**
     * Get the page that shows the docs home.
     *
     * @since WEDOCS_SINCE
     *
     * @return array{url: string, note: string}
     */
    public static function home_preview(): array {
        $page = (int) wedocs_get_general_settings( 'docs_home', 0 );

        return self::preview(
            $page && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '',
            __( 'Choose your docs home page under General to see the template here.', 'wedocs' )
        );
    }

    /**
     * Get an article to show the single doc page with.
     *
     * @since WEDOCS_SINCE
     *
     * @return array{url: string, note: string}
     */
    public static function article_preview(): array {
        if ( ! use_wedocs_legacy_template() ) {
            return self::preview( '', __( 'Your docs are drawn by the block template or by Elementor now, so this choice does not show. In a block theme you find these templates under Appearance, Editor, Templates. Or change what draws your docs under General, Single Doc Template.', 'wedocs' ) );
        }

        return self::preview( self::sample_article(), __( 'Publish an article to see the template here.', 'wedocs' ) );
    }

    /**
     * Get the address that shows an article without the header and footer of the theme.
     *
     * @since WEDOCS_SINCE
     *
     * @return string '' without an article.
     */
    public static function article_canvas(): string {
        $url = self::preview( self::sample_article(), '' )['url'];

        return $url ? add_query_arg( DocPageBlock::CANVAS, 1, $url ) : '';
    }

    /**
     * Get the address of an article.
     *
     * @since WEDOCS_SINCE
     *
     * @return string '' without one.
     */
    private static function sample_article(): string {
        $article = wedocs_get_container()->get( DocListStore::class )->sample_article();

        return $article ? (string) get_permalink( $article ) : '';
    }

    /**
     * A page for a preview, with what DocTemplates::preview() asks for.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $url  Address, '' for none.
     * @param string $note What to say without one.
     *
     * @return array{url: string, note: string}
     */
    private static function preview( string $url, string $note ): array {
        return [
            'url'  => $url ? add_query_arg( '_wpnonce', wp_create_nonce( DocTemplates::PREVIEW ), $url ) : '',
            'note' => $url ? '' : $note,
        ];
    }

    /**
     * The parts of the page around the docs, see PageFrame.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[] Fields by name.
     */
    private static function parts(): array {
        return [
            'page_title'  => self::on_off( __( 'Page title on the docs home', 'wedocs' ), __( 'The title your theme shows above the list of docs. Most templates have a heading of their own.', 'wedocs' ) ),
            'site_header' => self::on_off( __( 'Site header', 'wedocs' ), __( 'The header of your theme on the docs home and on every doc.', 'wedocs' ) ),
            'site_footer' => self::on_off( __( 'Site footer', 'wedocs' ), __( 'The footer of your theme on the docs home and on every doc.', 'wedocs' ) ),
        ];
    }

    /**
     * The options, without what they have in common.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[] Fields by name in DocTemplates::OPTIONS.
     */
    private static function options(): array {
        return [
            'show_heading' => self::on_off( __( 'Show the heading', 'wedocs' ), __( 'The line of the template above your docs.', 'wedocs' ) ),
            'heading'   => [
                'type'        => 'text',
                'label'       => __( 'Heading', 'wedocs' ),
                'description' => __( 'Left empty, the template has its own.', 'wedocs' ),
                'schema'      => [
                    'type'      => 'string',
                    'maxLength' => 120,
                ],
            ],
            'popular'   => self::on_off( __( 'Most-read articles', 'wedocs' ), __( 'Links to the four articles with the most views.', 'wedocs' ) ),
            'pattern'   => self::on_off( __( 'Icon pattern', 'wedocs' ), __( 'The icons of your docs in the background of the band.', 'wedocs' ) ),
            'trending'  => self::on_off( __( 'Trending articles', 'wedocs' ), __( 'The ten articles with the most views as cards below the band, in place of the links in it.', 'wedocs' ) ),
            'recent'    => self::on_off( __( 'Recently updated', 'wedocs' ), __( 'The ten articles that were changed last, as cards.', 'wedocs' ) ),
            'products'  => self::on_off( __( 'Browse by product', 'wedocs' ), __( 'The list of your docs.', 'wedocs' ) ),
            'dark_topics' => self::on_off( __( 'Dark background for the docs', 'wedocs' ), __( 'The list of your docs stands as cards on a dark band.', 'wedocs' ) ) + [ 'show_if' => [ 'templates.products' => [ 'on' ] ] ],
            'categories' => self::on_off( __( 'Browse by category', 'wedocs' ), __( 'The sections of all your docs as cards.', 'wedocs' ) ),
            'columns'   => self::number( __( 'Columns', 'wedocs' ), __( 'On a wide screen. A narrow one has fewer.', 'wedocs' ), 2, 4 ),
            'articles'  => self::number( __( 'Articles per section', 'wedocs' ), __( 'The rest is one click away.', 'wedocs' ), 1, 8 ),
            'icons'     => self::on_off( __( 'Icons', 'wedocs' ), __( 'The icon you pick for a doc in the Docs screen. Gallery shows it only where a doc has no featured image.', 'wedocs' ) ),
            'text'      => self::on_off( __( 'Short text of each doc', 'wedocs' ), __( 'Its excerpt, or the start of its text.', 'wedocs' ) ),
            'count'     => self::on_off( __( 'Number of articles', 'wedocs' ), __( 'How many articles are in it.', 'wedocs' ) ),
            'one_color' => self::on_off( __( 'One colour for all covers', 'wedocs' ), __( 'The colour of your docs instead of one for each cover.', 'wedocs' ) ),
        ];
    }

    /**
     * An option that is on or off.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $label       Label.
     * @param string $description Description.
     *
     * @return array
     */
    private static function on_off( string $label, string $description ): array {
        return [
            'type'        => 'switch',
            'label'       => $label,
            'description' => $description,
            'schema'      => [
                'type' => 'string',
                'enum' => [ 'on', 'off' ],
            ],
        ];
    }

    /**
     * An option that is a number.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $label       Label.
     * @param string $description Description.
     * @param int    $min         Smallest.
     * @param int    $max         Largest.
     *
     * @return array
     */
    private static function number( string $label, string $description, int $min, int $max ): array {
        return [
            'type'        => 'number',
            'label'       => $label,
            'description' => $description,
            'schema'      => [
                'type'    => 'integer',
                'minimum' => $min,
                'maximum' => $max,
            ],
        ];
    }
}
