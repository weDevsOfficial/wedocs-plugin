<?php

namespace WeDevs\WeDocs\Services\Ai;

use WeDevs\WeDocs\Services\RateLimiter;
use WeDevs\WeDocs\Stores\AiModelStore;

/**
 * The models a site can choose from, per AI provider.
 *
 * @since WEDOCS_SINCE
 */
class Models {

    /**
     * Times one user may ask the providers in an hour.
     *
     * @var int
     */
    const REQUESTS_PER_HOUR = 60;

    /**
     * Client of the AI providers.
     *
     * @var Client
     */
    private $client;

    /**
     * Model store.
     *
     * @var AiModelStore
     */
    private $store;

    /**
     * Rate limiter.
     *
     * @var RateLimiter
     */
    private $limiter;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Client       $client  Client of the AI providers.
     * @param AiModelStore $store   Model store.
     * @param RateLimiter  $limiter Rate limiter.
     */
    public function __construct( Client $client, AiModelStore $store, RateLimiter $limiter ) {
        $this->client  = $client;
        $this->store   = $store;
        $this->limiter = $limiter;
    }

    /**
     * Get the models of a provider.
     *
     * The provider's own list, kept for an hour, or the one that comes with
     * weDocs while there is no API key or the provider does not answer.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $provider Provider ID.
     * @param bool   $refresh  Whether to ask the provider although its list is kept.
     *
     * @return array{models: array[], dynamic: bool, source: string}|\WP_Error
     */
    public function get( string $provider, bool $refresh ) {
        $configs = wedocs_get_ai_provider_configs();

        if ( ! isset( $configs[ $provider ] ) ) {
            return new \WP_Error( 'wedocs_ai_invalid_provider', __( 'Invalid AI provider.', 'wedocs' ), [ 'status' => 404 ] );
        }

        $key = $this->client->key( $provider );

        if ( '' === $key ) {
            return $this->result( $this->included( $configs[ $provider ] ), 'static' );
        }

        $kept = $refresh ? null : $this->store->find( $provider, $key );

        if ( null !== $kept ) {
            return $this->result( $kept, 'cache' );
        }

        $refused = $this->limiter->hit( 'ai_models', self::REQUESTS_PER_HOUR, HOUR_IN_SECONDS, get_current_user_id() );

        if ( $refused ) {
            return $refused;
        }

        $models = $this->client->models( $provider );

        if ( ! $models ) {
            return $this->result( $this->included( $configs[ $provider ] ), 'static_fallback' );
        }

        $this->store->save( $provider, $key, $models );

        return $this->result( $models, 'live' );
    }

    /**
     * Whether a model can look at pictures.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $provider Provider ID.
     * @param string $model    Model ID.
     *
     * @return bool
     */
    public function supports_vision( string $provider, string $model ): bool {
        $included = wedocs_get_ai_provider_configs()[ $provider ]['models'][ $model ] ?? null;

        if ( null !== $included ) {
            return is_array( $included ) && ! empty( $included['vision'] );
        }

        $key = $this->client->key( $provider );

        foreach ( '' === $key ? [] : (array) $this->store->find( $provider, $key ) as $kept ) {
            if ( ( $kept['id'] ?? '' ) === $model ) {
                return ! empty( $kept['vision'] );
            }
        }

        // Newer than both lists.
        return wedocs_model_has_vision_by_pattern( $provider, $model );
    }

    /**
     * A list and where it comes from.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[] $models Models.
     * @param string  $source `live`, `cache`, `static` or `static_fallback`.
     *
     * @return array
     */
    private function result( array $models, string $source ): array {
        return [
            'models'  => $models,
            'dynamic' => in_array( $source, [ 'live', 'cache' ], true ),
            'source'  => $source,
        ];
    }

    /**
     * The models that come with weDocs, as a list.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $config Provider from wedocs_get_ai_provider_configs(). A model
     *                      added with its filter can be a name only.
     *
     * @return array[]
     */
    private function included( array $config ): array {
        $models = [];

        foreach ( $config['models'] ?? [] as $id => $model ) {
            $model    = is_array( $model ) ? $model : [ 'name' => $model ];
            $models[] = [
                'id'     => $id,
                'name'   => $model['name'] ?? $id,
                'vision' => ! empty( $model['vision'] ),
            ];
        }

        return $models;
    }
}
