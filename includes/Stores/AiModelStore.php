<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Keeps the model lists of the AI providers for an hour.
 *
 * In the transients wedocs_model_supports_vision() and the old models route
 * read, so the name must stay. A part of the key's hash is in it: a new API key
 * starts with an empty list.
 *
 * @since WEDOCS_SINCE
 */
class AiModelStore {

    /**
     * Get the models of a provider.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $provider Provider ID.
     * @param string $key      API key.
     *
     * @return array[]|null Null when none are kept.
     */
    public function find( string $provider, string $key ): ?array {
        $models = get_transient( $this->name( $provider, $key ) );

        return is_array( $models ) ? $models : null;
    }

    /**
     * Keep the models of a provider.
     *
     * @since WEDOCS_SINCE
     *
     * @param string  $provider Provider ID.
     * @param string  $key      API key.
     * @param array[] $models   Models.
     *
     * @return void
     */
    public function save( string $provider, string $key, array $models ): void {
        set_transient( $this->name( $provider, $key ), $models, HOUR_IN_SECONDS );
    }

    /**
     * Name of the transient.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $provider Provider ID.
     * @param string $key      API key.
     *
     * @return string
     */
    private function name( string $provider, string $key ): string {
        return 'wedocs_ai_models_' . $provider . '_' . substr( md5( $key ), 0, 8 );
    }
}
