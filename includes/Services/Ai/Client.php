<?php

namespace WeDevs\WeDocs\Services\Ai;

use WeDevs\WeDocs\Contracts\AiProviderInterface;
use WeDevs\WeDocs\Services\RateLimiter;
use WeDevs\WeDocs\Stores\SettingsStore;

/**
 * Sends requests to the AI provider a site has set up.
 *
 * The only code that holds an API key. What a provider or the network says when
 * a request fails stays here too: it can name the key, the account or the
 * server, so the caller gets a message of weDocs instead.
 *
 * @since WEDOCS_SINCE
 */
class Client {

    /**
     * Texts one user may have generated in an hour.
     *
     * @var int
     */
    const TEXTS_PER_HOUR = 60;

    /**
     * Settings store.
     *
     * @var SettingsStore
     */
    private $settings;

    /**
     * Rate limiter.
     *
     * @var RateLimiter
     */
    private $limiter;

    /**
     * Providers by ID.
     *
     * @var array<string, AiProviderInterface>
     */
    private $providers = [];

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param SettingsStore       $settings     Settings store.
     * @param RateLimiter         $limiter      Rate limiter.
     * @param AiProviderInterface ...$providers Providers.
     */
    public function __construct( SettingsStore $settings, RateLimiter $limiter, AiProviderInterface ...$providers ) {
        $this->settings = $settings;
        $this->limiter  = $limiter;

        foreach ( $providers as $provider ) {
            $this->providers[ $provider->id() ] = $provider;
        }
    }

    /**
     * Get the stored API key of a provider.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $id Provider ID.
     *
     * @return string Empty when there is none.
     */
    public function key( string $id ): string {
        $key = $this->settings->all()['ai']['providers'][ $id ]['api_key'] ?? '';

        return is_string( $key ) ? $key : '';
    }

    /**
     * Whether the default provider has a key, so that the AI can be asked at all.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_ready(): bool {
        return '' !== $this->key( (string) ( $this->settings->all()['ai']['default_provider'] ?? 'openai' ) );
    }

    /**
     * Let a provider generate a text.
     *
     * This costs the site money, so it is limited here, for whoever calls it.
     *
     * @since WEDOCS_SINCE
     *
     * @param array  $prompt {
     *     What to ask.
     *
     *     @type string  $text        Prompt.
     *     @type string  $system      Instructions for the model.
     *     @type int     $max_tokens  Length of the answer.
     *     @type float   $temperature Temperature.
     *     @type array[] $images      Images, each with its `type` and base64 `data`.
     * }
     * @param string $id     Provider ID, empty for the default of the settings.
     * @param string $model  Model, empty for the one of the settings.
     *
     * @return array|\WP_Error See AiProviderInterface::read(). The content is not safe HTML.
     */
    public function generate( array $prompt, string $id = '', string $model = '' ) {
        $settings = $this->settings->all()['ai'] ?? [];

        if ( empty( $settings['providers'] ) ) {
            return new \WP_Error( 'wedocs_ai_not_configured', __( 'AI settings are not configured.', 'wedocs' ), [ 'status' => 400 ] );
        }

        $id  = '' !== $id ? $id : (string) ( $settings['default_provider'] ?? 'openai' );
        $key = $this->key( $id );

        if ( '' === $key ) {
            return new \WP_Error( 'wedocs_ai_provider_not_configured', __( 'AI provider is not configured or API key is missing.', 'wedocs' ), [ 'status' => 400 ] );
        }

        // The host comes from here and never from a request or a setting.
        $endpoint = wedocs_get_ai_provider_configs()[ $id ]['endpoint'] ?? '';
        $provider = $this->providers[ $id ] ?? null;

        if ( ! $provider || '' === $endpoint ) {
            return new \WP_Error( 'wedocs_ai_invalid_provider', __( 'Invalid AI provider specified.', 'wedocs' ), [ 'status' => 400 ] );
        }

        $model = '' !== $model ? $model : (string) ( $settings['providers'][ $id ]['selected_model'] ?? '' );

        if ( '' === $model ) {
            return new \WP_Error( 'wedocs_ai_model_not_specified', __( 'AI model is not specified.', 'wedocs' ), [ 'status' => 400 ] );
        }

        if ( $prompt['images'] && ! wedocs_model_supports_vision( $id, $model ) ) {
            return new \WP_Error( 'wedocs_ai_vision_not_supported', __( 'Selected model does not support image analysis. Please select a vision-capable model.', 'wedocs' ), [ 'status' => 400 ] );
        }

        $refused = $this->limiter->hit( 'ai_text', self::TEXTS_PER_HOUR, HOUR_IN_SECONDS, get_current_user_id() );

        if ( $refused ) {
            return $refused;
        }

        $request  = $provider->request( $endpoint, $key, $model, $prompt );
        $response = wp_remote_post(
            $request['url'],
            [
                'headers' => $request['headers'],
                'body'    => wp_json_encode( $request['body'] ),
                'timeout' => $prompt['images'] ? 120 : 60,
            ]
        );

        $failure = $this->failure( $response, $provider->name() );

        if ( '' === $failure ) {
            $answer = $provider->read( $this->decode( $response ) );

            if ( $answer && '' !== trim( $answer['content'] ) ) {
                return $answer;
            }

            /* translators: %s: name of an AI provider. */
            $failure = sprintf( __( 'Invalid %s API response', 'wedocs' ), $provider->name() );
        }

        // Not 502 or 504: proxies in front of a site replace the body of those.
        return new \WP_Error( 'wedocs_ai_generation_failed', $failure, [ 'status' => 500 ] );
    }

    /**
     * Ask a provider for its models.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $id Provider ID.
     *
     * @return array[] See AiProviderInterface::read_models(). Empty when the provider did not answer.
     */
    public function models( string $id ): array {
        $provider = $this->providers[ $id ] ?? null;
        $key      = $this->key( $id );

        if ( ! $provider || '' === $key ) {
            return [];
        }

        $request  = $provider->models_request( $key );
        $response = wp_remote_get(
            $request['url'],
            [
                'headers' => $request['headers'],
                'timeout' => 15,
            ]
        );

        return 200 === wp_remote_retrieve_response_code( $response ) ? $provider->read_models( $this->decode( $response ) ) : [];
    }

    /**
     * Say in our words why a request failed.
     *
     * @since WEDOCS_SINCE
     *
     * @param array|\WP_Error $response Answer of the HTTP API.
     * @param string          $name     Name of the provider.
     *
     * @return string Empty when it did not fail.
     */
    private function failure( $response, string $name ): string {
        if ( is_wp_error( $response ) ) {
            if ( preg_match( '/timeout|timed out/', $response->get_error_message() ) ) {
                return __( 'The request took too long. Please try again with a shorter prompt or check your connection.', 'wedocs' );
            }

            /* translators: %s: name of an AI provider. */
            return sprintf( __( 'Your site could not connect to %s. Please try again later.', 'wedocs' ), $name );
        }

        $code = (int) wp_remote_retrieve_response_code( $response );

        if ( $code < 400 ) {
            return '';
        }

        switch ( $code ) {
            case 401:
            case 403:
                /* translators: %s: name of an AI provider. */
                return sprintf( __( 'Invalid %s API key. Please check your API key in the AI settings.', 'wedocs' ), $name );

            case 404:
                /* translators: %s: name of an AI provider. */
                return sprintf( __( '%s does not offer the selected model. Please choose another model in the AI settings.', 'wedocs' ), $name );

            case 429:
                return __( 'Rate limit exceeded. Please wait a moment and try again.', 'wedocs' );
        }

        if ( $code >= 500 ) {
            /* translators: %s: name of an AI provider. */
            return sprintf( __( '%s service is temporarily unavailable. Please try again later.', 'wedocs' ), $name );
        }

        /* translators: %s: name of an AI provider. */
        return sprintf( __( '%s did not accept the request. Please try a shorter prompt or another model.', 'wedocs' ), $name );
    }

    /**
     * Decode an answer.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $response Answer of the HTTP API.
     *
     * @return array Empty when it is not a JSON object or list.
     */
    private function decode( $response ): array {
        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        return is_array( $data ) ? $data : [];
    }
}
