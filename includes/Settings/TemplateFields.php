<?php

namespace WeDevs\WeDocs\Settings;

use WeDevs\WeDocs\Services\DocTemplates;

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
                ]
            ) + $home,
        ];

        foreach ( self::options() as $name => $field ) {
            $users = array_keys( array_filter( $homes, static fn( $template ) => in_array( $name, $template->options(), true ) ) );

            if ( $users ) {
                $fields[ "templates.$name" ] = $field + $home + [
                    'default' => DocTemplates::OPTIONS[ $name ],
                    'show_if' => [ 'templates.home' => $users ],
                ];
            }
        }

        $fields['templates.article'] = self::template(
            __( 'Template of the single doc page', 'wedocs' ),
            __( 'The look of a doc that weDocs draws itself. With the block template or Elementor under General, that one decides.', 'wedocs' ),
            $articles,
            [
                'blueprint' => __( 'Blueprint', 'wedocs' ),
                'panel'     => __( 'Panel', 'wedocs' ),
            ]
        ) + [ 'section' => __( 'Single doc page', 'wedocs' ) ];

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
     *
     * @return array
     */
    private static function template( string $label, string $description, array $templates, array $pro ): array {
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
            'columns'   => self::number( __( 'Columns', 'wedocs' ), __( 'On a wide screen. A narrow one has fewer.', 'wedocs' ), 2, 4 ),
            'articles'  => self::number( __( 'Articles per section', 'wedocs' ), __( 'The rest is one click away.', 'wedocs' ), 1, 8 ),
            'icons'     => self::on_off( __( 'Icons', 'wedocs' ), __( 'The icon you pick for a doc in the Docs screen.', 'wedocs' ) ),
            'text'      => self::on_off( __( 'Short text of each doc', 'wedocs' ), __( 'Its excerpt, or the start of its text.', 'wedocs' ) ),
            'count'     => self::on_off( __( 'Number of articles', 'wedocs' ), __( 'How many articles a doc has.', 'wedocs' ) ),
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
