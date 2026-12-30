<?php

namespace WeDevs\WeDocs\Frontend;

use WeDevs\WeDocs\Services\Faqs;

/**
 * The FAQs, `[wedocs_faq]`. React's drawing is src/frontend/parts/faq.
 *
 * @since WEDOCS_SINCE
 */
final class FaqPart {

    /**
     * What the part shows, for this drawing and for React.
     *
     * React gets no answers: it reads them from the page, where the_content()
     * has already made them, instead of loading each of them twice.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $faq_data Groups with their FAQs, the arguments of templates/shortcode-faq.php.
     *
     * @return array
     */
    public static function data( array $faq_data ): array {
        $faqs   = wedocs_get_container()->get( Faqs::class );
        $groups = [];

        foreach ( $faq_data as $entry ) {
            $group    = $faqs->get_group( $entry['group']->term_id );
            $groups[] = [
                'id'    => $entry['group']->term_id,
                'name'  => Html::plain( $entry['group']->name ),
                'icon'  => $group ? esc_url_raw( $group->get_icon_url() ) : '',
                'items' => array_map(
                    static fn( $faq ) => [
                        'id'       => $faq->ID,
                        'question' => Html::plain( $faq->post_title ),
                        'open'     => (bool) $faqs->get( $faq->ID )?->is_open(),
                    ],
                    array_values( $entry['faqs'] )
                ),
            ];
        }

        return [
            'groups' => $groups,
            'text'   => [ 'title' => Html::plain( __( 'Frequently Asked Questions', 'wedocs' ) ) ],
        ];
    }

    /**
     * Draw the part.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data     See data().
     * @param array $faq_data Groups with their FAQs.
     *
     * @return Html[]
     */
    public static function html( array $data, array $faq_data ): array {
        $html = [ Html::el( 'h2', [ 'class' => 'wedocs-fe-title wedocs-faq-section__title' ], $data['text']['title'] ) ];

        foreach ( array_values( $faq_data ) as $index => $entry ) {
            $group = $data['groups'][ $index ];
            $items = [];

            foreach ( array_values( $entry['faqs'] ) as $position => $faq ) {
                /*
                 * Through the_content like the doc templates do, so embeds and
                 * shortcodes survive. wp_kses_post() over the result would strip
                 * the iframes those filters just made. Only holders of edit_docs
                 * write FAQs.
                 */
                $answer  = Html::raw( apply_filters( 'the_content', $faq->post_content ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a hook of WordPress.
                $items[] = self::item( $group['items'][ $position ], $group['id'], $answer );
            }

            $html[] = Html::el(
                'section',
                [
                    'class'       => 'wedocs-fe-faqs wedocs-faq-group',
                    'data-testid' => "wedocs-faq-group-{$group['id']}",
                ],
                Html::el(
                    'h3',
                    [ 'class' => 'wedocs-fe-subtitle wedocs-faq-group__title' ],
                    $group['icon'] ? Html::el(
                        'img',
                        [
                            'class' => 'wedocs-fe-faqs__icon wedocs-faq-group__icon',
                            'src'   => $group['icon'],
                            'alt'   => '',
                        ]
                    ) : null,
                    $group['name']
                ),
                Html::el( 'div', [ 'class' => 'wedocs-fe-accordion wedocs-faq-group__items' ], $items )
            );
        }

        return $html;
    }

    /**
     * One question. It opens in the browser, with or without a script.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $item   Question and whether it is open.
     * @param int   $group  ID of its group.
     * @param Html  $answer Answer.
     *
     * @return Html
     */
    private static function item( array $item, int $group, Html $answer ): Html {
        // A question can be in several groups.
        $key = "$group-{$item['id']}";

        return Html::el(
            'details',
            [
                'class'       => 'wedocs-fe-accordion__item wedocs-faq-item',
                'open'        => $item['open'],
                'data-testid' => "wedocs-faq-item-$key",
            ],
            Html::el(
                'summary',
                [
                    'class'       => 'wedocs-fe-accordion__head wedocs-faq-item__question',
                    'data-testid' => "wedocs-faq-question-$key",
                ],
                Html::el( 'span', [ 'class' => 'wedocs-fe-accordion__label' ], $item['question'] ),
                Kit::icon( 'chevron' )
            ),
            Html::el(
                'div',
                [ 'class' => 'wedocs-fe-accordion__panel wedocs-faq-item__answer' ],
                Html::el(
                    'div',
                    [
                        'class'       => 'wedocs-fe-accordion__body wedocs-faq-item__answer-inner',
                        'data-testid' => "wedocs-faq-answer-$key",
                    ],
                    $answer
                )
            )
        );
    }
}
