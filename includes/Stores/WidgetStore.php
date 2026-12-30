<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Reads the saved settings of an Elementor widget, and files what its form sends.
 *
 * @since WEDOCS_SINCE
 */
class WidgetStore {

    /**
     * Get the settings of a widget on a page.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $widget_id Elementor element ID.
     * @param int    $post_id   Post the widget is on.
     *
     * @return array Empty when there is no such widget there, for one in a theme builder template too.
     */
    public function settings( string $widget_id, int $post_id ): array {
        if ( ! $post_id || '' === $widget_id || ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
            return [];
        }

        $document = \Elementor\Plugin::$instance->documents->get( $post_id );

        return $document ? (array) $this->find( (array) $document->get_elements_data(), $widget_id ) : [];
    }

    /**
     * File a sent form under the submissions of Elementor Pro, when the site has them.
     *
     * @since WEDOCS_SINCE
     *
     * @param array  $source Where the form is: `widget_id`, `post_id`, `page_url` and `page_title`.
     * @param array  $fields Values by field: `name`, `email`, `subject` and `message`.
     * @param string $ip     Address of the reader.
     *
     * @return void
     */
    public function add_submission( array $source, array $fields, string $ip ): void {
        if ( ! class_exists( '\ElementorPro\Modules\Forms\Submissions\Database\Query' ) ) {
            return;
        }

        $types = [
            'email'   => 'email',
            'message' => 'textarea',
        ];
        $rows  = [];

        foreach ( array_filter( $fields ) as $id => $value ) {
            $rows[] = [
                'id'    => $id,
                'value' => $value,
                'type'  => $types[ $id ] ?? 'text',
            ];
        }

        $user_id = get_current_user_id();

        \ElementorPro\Modules\Forms\Submissions\Database\Query::get_instance()->add_submission(
            [
                'post_id'                 => $source['post_id'],
                'referer'                 => $source['page_url'],
                'referer_title'           => $source['page_title'],
                'element_id'              => $source['widget_id'],
                'form_name'               => __( 'weDocs - Need More Help', 'wedocs' ),
                'campaign_id'             => 0,
                'user_id'                 => $user_id ? $user_id : null,
                'user_ip'                 => $ip,
                'user_agent'              => sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ),
                'actions_count'           => 1,
                'actions_succeeded_count' => 1,
                'meta'                    => wp_json_encode( [ 'edit_post_id' => $source['post_id'] ] ),
            ],
            $rows
        );
    }

    /**
     * Find the settings of an element in a tree of Elementor elements.
     *
     * @since WEDOCS_SINCE
     *
     * @param array  $elements  Elements.
     * @param string $widget_id Elementor element ID.
     *
     * @return array|null Null when it is not in there.
     */
    private function find( array $elements, string $widget_id ): ?array {
        foreach ( $elements as $element ) {
            if ( ( $element['id'] ?? '' ) === $widget_id ) {
                return (array) ( $element['settings'] ?? [] );
            }

            $found = $this->find( (array) ( $element['elements'] ?? [] ), $widget_id );

            if ( null !== $found ) {
                return $found;
            }
        }

        return null;
    }
}
