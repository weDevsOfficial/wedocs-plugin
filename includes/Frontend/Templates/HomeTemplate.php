<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\DocsHomePart;
use WeDevs\WeDocs\Frontend\Html;
use WeDevs\WeDocs\Frontend\Icons;
use WeDevs\WeDocs\Services\DocsHome;

/**
 * A look of the docs home, `[wedocs]`.
 *
 * It gets what DocsHomePart::data() knows about the docs, adds what it shows
 * besides, and draws it. React draws the same from the same data, see Renderer.
 *
 * @since WEDOCS_SINCE
 */
abstract class HomeTemplate {

    /**
     * Get the name it is stored under, and that `[wedocs template="…"]` takes.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    abstract public function id(): string;

    /**
     * Get the name in the settings.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    abstract public function label(): string;

    /**
     * Get the options of the settings this template follows, see DocTemplates::OPTIONS.
     *
     * @since WEDOCS_SINCE
     *
     * @return string[]
     */
    abstract public function options(): array;

    /**
     * Draw the first screen.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data See data().
     *
     * @return Html[]
     */
    abstract public function html( array $data ): array;

    /**
     * Get the name of the part, under which React has its drawing.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function part(): string {
        return 'docs-home-' . $this->id();
    }

    /**
     * Get the handle of its own stylesheet, registered and enqueued.
     *
     * It depends on Renderer::HANDLE, which has the kit and the colours.
     *
     * @since WEDOCS_SINCE
     *
     * @return string '' for none.
     */
    public function style(): string {
        return '';
    }

    /**
     * Whether it has a dark look too, which weDocs Pro brings.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function has_dark(): bool {
        return true;
    }

    /**
     * Get more classes for the element of the part.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data See data().
     *
     * @return string The theme's own class for wide content, where the column of a post is narrow for a list of docs:
     *                in block themes and the default themes of WordPress. Other themes give a page its full
     *                width, and "wide" there goes over its edge, on a phone out of the screen.
     */
    public function css_class( array $data ): string {
        return wp_is_block_theme() || str_starts_with( get_template(), 'twenty' ) ? 'alignwide' : '';
    }

    /**
     * Get the heading while the settings have none.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function heading(): string {
        return '';
    }

    /**
     * Get the shapes of the icon for a doc that has none.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[]
     */
    protected function fallback_icon(): array {
        return Icons::shapes( 'file-text' );
    }

    /**
     * Get what the part shows. The reader can see all of it in the source of the page.
     *
     * @since WEDOCS_SINCE
     *
     * @param array    $data    See DocsHomePart::data().
     * @param array[]  $docs    See DocsHome::page().
     * @param array    $options Values of its options, see DocTemplates::options(), and the `include` and `exclude` of the list.
     * @param DocsHome $home    Docs home.
     *
     * @return array
     */
    public function data( array $data, array $docs, array $options, DocsHome $home ): array {
        $uses = array_flip( $this->options() );

        foreach ( array_values( $docs ) as $index => $entry ) {
            $doc = $data['docs'][ $index ];

            if ( isset( $uses['icons'] ) ) {
                $icon = $home->icon( $entry['doc'] );
                // A doc without one gets a page, so the list stays even.
                $doc['icon'] = 'on' === $options['icons'] ? ( $icon ? $icon : $this->fallback_icon() ) : [];
            }

            if ( isset( $uses['text'] ) ) {
                $doc['text'] = 'on' === $options['text'] ? Html::plain( $home->summary( $entry['doc'] ) ) : '';
            }

            if ( isset( $uses['count'] ) ) {
                $articles = DocsHomePart::count( $doc['children'] );
                /* translators: %s: number of articles. */
                $doc['count'] = 'on' === $options['count'] ? Html::plain( sprintf( _n( '%s article', '%s articles', $articles, 'wedocs' ), number_format_i18n( $articles ) ) ) : '';
            }

            $data['docs'][ $index ] = $doc;
        }

        if ( isset( $uses['heading'] ) ) {
            $heading         = '' === $options['heading'] ? $this->heading() : $options['heading'];
            $data['heading'] = 'off' === $options['show_heading'] ? '' : Html::plain( $heading );
        }

        if ( isset( $uses['popular'] ) ) {
            $data['popular'] = [
                'label' => Html::plain( __( 'Most read', 'wedocs' ) ),
                'docs'  => 'on' === $options['popular'] ? array_map( [ self::class, 'article' ], $home->popular( 4, $options ) ) : [],
            ];
        }

        return $data;
    }

    /**
     * Get what a link to an article needs.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post $doc Article the reader may read.
     *
     * @return array{id: int, title: string, url: string}
     */
    protected static function article( \WP_Post $doc ): array {
        return [
            'id'    => $doc->ID,
            'title' => Html::plain( $doc->post_title, 60 ),
            'url'   => esc_url_raw( (string) get_permalink( $doc ) ),
        ];
    }
}
