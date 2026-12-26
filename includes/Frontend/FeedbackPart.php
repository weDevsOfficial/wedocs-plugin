<?php

namespace WeDevs\WeDocs\Frontend;

/**
 * "Was this article helpful to you?" with the way to the help form. React's
 * drawing is src/frontend/parts/feedback.
 *
 * @since WEDOCS_SINCE
 */
final class FeedbackPart {

    /**
     * What the part shows, for this drawing and for React.
     *
     * @since WEDOCS_SINCE
     *
     * @param int   $doc_id Post ID.
     * @param array $votes  Votes, `yes` and `no`.
     *
     * @return array
     */
    public static function data( int $doc_id, array $votes ): array {
        $none = __( 'No votes yet', 'wedocs' );

        return [
            'doc'   => $doc_id,
            'help'  => 'on' === wedocs_get_general_settings( 'email', 'on' ),
            'votes' => 'on' === wedocs_get_general_settings( 'helpful', 'on' ) ? [
                [
                    'vote'  => 'yes',
                    'label' => Html::plain( __( 'Yes', 'wedocs' ) ),
                    'count' => $votes['yes'] ? number_format_i18n( $votes['yes'] ) : '',
                    /* translators: %d: number of persons. */
                    'title' => Html::plain( $votes['yes'] ? sprintf( _n( '%d person found this useful', '%d persons found this useful', $votes['yes'], 'wedocs' ), $votes['yes'] ) : $none ),
                ],
                [
                    'vote'  => 'no',
                    'label' => Html::plain( __( 'No', 'wedocs' ) ),
                    'count' => $votes['no'] ? number_format_i18n( $votes['no'] ) : '',
                    /* translators: %d: number of persons. */
                    'title' => Html::plain( $votes['no'] ? sprintf( _n( '%d person found this not useful', '%d persons found this not useful', $votes['no'], 'wedocs' ), $votes['no'] ) : $none ),
                ],
            ] : [],
            'text'  => [
                'question' => Html::plain( __( 'Was this article helpful to you?', 'wedocs' ) ),
                'stuck'    => Html::plain( __( 'Still stuck?', 'wedocs' ) ),
                'help'     => Html::plain( __( 'How can we help?', 'wedocs' ) ),
            ],
        ];
    }

    /**
     * Draw the part.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data See data().
     *
     * @return Html[]
     */
    public static function html( array $data ): array {
        $votes = array_map(
            static fn( $vote ) => Html::el(
                'button',
                [
                    'class'       => Kit::button_class( 'secondary' ),
                    'type'        => 'button',
                    'title'       => $vote['title'],
                    'data-testid' => "wedocs-feedback-vote-{$vote['vote']}",
                ],
                Html::el( 'span', [ 'class' => 'wedocs-fe-btn__label' ], $vote['label'] ),
                $vote['count'] ? Html::el( 'span', [ 'class' => 'wedocs-fe-badge' ], $vote['count'] ) : null
            ),
            $data['votes']
        );

        return [
            Html::el(
                'div',
                [
                    'class'       => 'wedocs-fe-card wedocs-fe-feedback',
                    'data-testid' => 'wedocs-feedback',
                ],
                $votes ? Html::el(
                    'div',
                    [ 'class' => 'wedocs-fe-feedback__row' ],
                    Html::el(
                        'p',
                        [
                            'class'       => 'wedocs-fe-feedback__text',
                            'data-testid' => 'wedocs-feedback-message',
                        ],
                        $data['text']['question']
                    ),
                    Html::el( 'div', [ 'class' => 'wedocs-fe-feedback__votes' ], $votes )
                ) : null,
                $data['help'] ? Html::el(
                    'div',
                    [ 'class' => 'wedocs-fe-feedback__row' ],
                    Html::el( 'p', [ 'class' => 'wedocs-fe-feedback__text' ], $data['text']['stuck'] ),
                    Html::el(
                        'button',
                        [
                            'class'       => Kit::button_class( 'ghost' ),
                            'type'        => 'button',
                            'data-testid' => 'wedocs-feedback-help',
                        ],
                        $data['text']['help']
                    )
                ) : null
            ),
        ];
    }
}
