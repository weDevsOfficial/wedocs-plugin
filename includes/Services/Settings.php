<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Settings\SettingsFields;
use WeDevs\WeDocs\Stores\SettingsStore;

/**
 * Reads and saves the weDocs settings, and says who may.
 *
 * Only fields that SettingsFields describes come in or go out. A value of the
 * type `secret` never goes out.
 *
 * @since WEDOCS_SINCE
 */
class Settings {

    /**
     * Groups only an administrator may change: they decide who gets access.
     *
     * `permission` holds the roles, and `mcp` switches on a connection that acts
     * as the user who set it up, usually an administrator.
     *
     * Judged by the place in the option, so a field cannot leave the rule by
     * being shown on another panel.
     *
     * @var string[]
     */
    const ADMIN_GROUPS = [ 'permission', 'mcp' ];

    /**
     * Keys of a field that the app gets only when the field has them.
     *
     * @var string[]
     */
    const OPTIONAL_KEYS = [ 'section', 'placeholder', 'fixed', 'source', 'link', 'show_if', 'choices_if', 'sets', 'locked', 'light_only', 'shortcode' ];

    /**
     * Settings store.
     *
     * @var SettingsStore
     */
    private $store;

    /**
     * Description of the settings.
     *
     * @var SettingsFields
     */
    private $fields;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param SettingsStore  $store  Settings store.
     * @param SettingsFields $fields Description of the settings.
     */
    public function __construct( SettingsStore $store, SettingsFields $fields ) {
        $this->store  = $store;
        $this->fields = $fields;
    }

    /**
     * Whether the current user may read and save the settings.
     *
     * Administrators can. weDocs Pro lets the roles picked there in with the filter.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function current_user_can_manage(): bool {
        /**
         * Filters who may read and save the weDocs settings.
         *
         * @since 2.6.2
         *
         * @param bool $can_manage Whether the current user may.
         */
        return (bool) apply_filters( 'wedocs_current_user_can_manage_settings', current_user_can( 'manage_options' ) );
    }

    /**
     * Whether a user who may save settings may change this one.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $path Place in the option, with dots.
     *
     * @return bool
     */
    public function current_user_can_change( string $path ): bool {
        return ! in_array( explode( '.', $path )[0], self::ADMIN_GROUPS, true ) || current_user_can( 'manage_options' );
    }

    /**
     * Get the JSON schema of every setting.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[] Schemas by place in the option.
     */
    public function schemas(): array {
        return array_map(
            static function ( $field ) {
                return $field['schema'];
            },
            $this->fields->all()
        );
    }

    /**
     * Get the panels, the values, and which secrets are set.
     *
     * @since WEDOCS_SINCE
     *
     * @return array{groups: array[], values: array<string, mixed>, secrets: array<string, bool>}
     */
    public function get(): array {
        return $this->present( $this->store->all() );
    }

    /**
     * Save some settings; the others stay as they are.
     *
     * A secret that is sent empty stays as it is too, so that a form which
     * shows an empty key field cannot wipe the key. Null removes it.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $values Values by place in the option, valid against schemas().
     *
     * @return array|\WP_Error What get() gives, after the save.
     */
    public function save( array $values ) {
        $changes = $this->sanitize( $values );

        if ( is_wp_error( $changes ) || ! $changes ) {
            return $changes ? $changes : $this->get();
        }

        // The option is one value, so two saves at once must not both start from the same one.
        $sent  = [];
        $saved = $this->store->one_at_a_time(
            function () use ( $changes, &$sent ) {
                $sent = $this->store->changed_groups( $this->with_model_of_new_key( $changes ) );

                // The three hooks of this method are from weDocs 2: other plugins listen to them.
                $groups = apply_filters( 'wedocs_settings_data', $sent );
                $groups = is_array( $groups ) ? $groups : $sent;

                if ( ! current_user_can( 'manage_options' ) ) {
                    $groups = array_diff_key( $groups, array_flip( self::ADMIN_GROUPS ) );
                }

                return $this->store->save( $groups );
            }
        );

        if ( is_wp_error( $saved ) ) {
            return $saved;
        }

        $response = apply_filters( 'wedocs_settings_data_rest_response', $saved, $sent );
        do_action( 'wedocs_settings_data_updated', $saved );

        return $this->present( is_array( $response ) ? $response : $saved );
    }

    /**
     * Clean values that are only tried out, and leave out what does not fit.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $values Values by place in the option.
     *
     * @return array
     */
    public function clean( array $values ): array {
        $clean = [];

        foreach ( array_intersect_key( $values, $this->schemas() ) as $path => $value ) {
            if ( true === rest_validate_value_from_schema( $value, $this->schemas()[ $path ] ) ) {
                $result = $this->sanitize( [ $path => $value ] );
                $clean += is_wp_error( $result ) ? [] : $result;
            }
        }

        return $clean;
    }

    /**
     * Clean the values of a request, and leave out the secrets that are empty.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $values Values by place in the option.
     *
     * @return array|\WP_Error
     */
    private function sanitize( array $values ) {
        $fields = $this->fields->all();
        $clean  = [];

        foreach ( array_intersect_key( $values, $fields ) as $path => $value ) {
            $sanitize = $fields[ $path ]['sanitize'] ?? [ $this, 'sanitize_texts' ];
            $result   = null === $value ? '' : call_user_func( $sanitize, $value );
            $needs    = isset( $fields[ $path ]['needs'] ) && in_array( $result, [ 'on', true ], true ) ? call_user_func( $fields[ $path ]['needs'] ) : null;

            if ( $needs ) {
                $result = new \WP_Error( 'wedocs_setting_needs_more', $needs['text'] );
            }

            if ( is_wp_error( $result ) ) {
                return new \WP_Error(
                    $result->get_error_code(),
                    $result->get_error_message(),
                    [
                        'status' => 400,
                        'params' => [ $path => $result->get_error_message() ],
                    ]
                );
            }

            if ( 'secret' === $fields[ $path ]['type'] && '' === $result && null !== $value ) {
                continue;
            }

            $clean[ $path ] = $result;
        }

        return $clean;
    }

    /**
     * Clean every text in a value, however deep, and leave numbers and booleans.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $value Value.
     *
     * @return mixed
     */
    private function sanitize_texts( $value ) {
        return map_deep(
            $value,
            static function ( $item ) {
                return is_string( $item ) ? sanitize_text_field( $item ) : $item;
            }
        );
    }

    /**
     * Store a model together with the first key of an AI provider.
     *
     * The panel shows the default model, so nobody would send it, and the AI
     * features refuse to work while none is stored.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $changes Values by place in the option.
     *
     * @return array
     */
    private function with_model_of_new_key( array $changes ): array {
        foreach ( $changes as $path => $value ) {
            if ( '' !== $value && preg_match( '/^(ai\.providers\..+\.)api_key$/', $path, $provider ) ) {
                $changes += array_intersect_key( $this->get()['values'], [ $provider[1] . 'selected_model' => true ] );
            }
        }

        return $changes;
    }

    /**
     * Settings as they leave the server.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $settings Settings as they are stored.
     *
     * @return array{groups: array[], values: array<string, mixed>, secrets: array<string, bool>}
     */
    private function present( array $settings ): array {
        $settings = $this->store->effective( $settings );
        $groups   = [];
        $values   = [];
        $secrets  = [];

        foreach ( $this->fields->groups() as $id => $group ) {
            $fields = [];

            foreach ( $group['fields'] as $path => $field ) {
                $readonly = ! $this->current_user_can_change( $path );
                $needs    = isset( $field['needs'] ) ? call_user_func( $field['needs'] ) : null;

                // Who gets access is not for a user who may not change it, not even to read.
                if ( ! $readonly && 'secret' === $field['type'] ) {
                    $secrets[ $path ] = ! empty( _wp_array_get( $settings, explode( '.', $path ) ) );
                } elseif ( ! $readonly ) {
                    // What is stored comes back once nothing is missing.
                    $values[ $path ] = $needs ? $field['default'] : self::shown_value( $field, _wp_array_get( $settings, explode( '.', $path ) ) );
                }

                $fields[] = [
                    'key'         => $path,
                    'type'        => $field['type'],
                    'label'       => $field['label'],
                    'description' => $field['description'],
                    'schema'      => $field['schema'],
                    'default'     => $field['default'],
                    'choices'     => $this->choices( $field['choices'] ?? [] ),
                    'readonly'    => $readonly,
                ] + ( $needs ? [ 'needs' => $needs ] : [] ) + array_intersect_key( $field, array_flip( self::OPTIONAL_KEYS ) )
                    // Worked out here: the fields are read on every REST request.
                    + array_map( 'call_user_func', array_intersect_key( $field, array_flip( [ 'preview', 'advice' ] ) ) );
            }

            $groups[] = [
                'id'          => $id,
                'label'       => $group['label'],
                'description' => $group['description'],
                'fields'      => $fields,
            ];
        }

        return [
            'groups'  => $groups,
            'values'  => $values,
            'secrets' => $secrets,
        ];
    }

    /**
     * The value of a field as the app gets it, or an add-on that has described it.
     *
     * A value that does not fit counts as not saved, as it does for the templates.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $field Field.
     * @param mixed $value Value as it is stored, null for none.
     *
     * @return mixed
     */
    public static function shown_value( array $field, $value ) {
        if ( isset( $field['read'] ) ) {
            $value = call_user_func( $field['read'], $value );
        }

        return null !== $value && true === rest_validate_value_from_schema( $value, $field['schema'] )
            ? rest_sanitize_value_from_schema( $value, $field['schema'] )
            : $field['default'];
    }

    /**
     * Choices as a list: the order of an object's keys is not kept everywhere.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $choices Labels by value.
     *
     * @return array[]
     */
    private function choices( array $choices ): array {
        $list = [];

        foreach ( $choices as $value => $label ) {
            $list[] = [
                'value' => (string) $value,
                'label' => $label,
            ];
        }

        return $list;
    }
}
