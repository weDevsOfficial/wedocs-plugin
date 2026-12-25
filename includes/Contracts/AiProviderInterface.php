<?php

namespace WeDevs\WeDocs\Contracts;

/**
 * Contract for an AI provider: what its API wants and what it answers.
 *
 * A provider only describes requests and reads answers. Services\Ai\Client
 * sends them, so timeouts, errors and the API key are handled in one place.
 *
 * @since WEDOCS_SINCE
 */
interface AiProviderInterface {

    /**
     * Get the key of the provider in the settings.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function id(): string;

    /**
     * Get the name for messages.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function name(): string;

    /**
     * Describe the request that generates a text.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $endpoint Address from wedocs_get_ai_provider_configs().
     * @param string $key      API key.
     * @param string $model    Model.
     * @param array  $prompt   See Client::generate().
     *
     * @return array{url: string, headers: array<string, string>, body: array}
     */
    public function request( string $endpoint, string $key, string $model, array $prompt ): array;

    /**
     * Read the generated text from an answer.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data Decoded answer, of any shape.
     *
     * @return array{content: string, usage: array|null, truncated: bool}|null Null when it holds no text.
     */
    public function read( array $data ): ?array;

    /**
     * Describe the request that lists the models.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key API key.
     *
     * @return array{url: string, headers: array<string, string>}
     */
    public function models_request( string $key ): array;

    /**
     * Read the models that can generate a text from an answer.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data Decoded answer, of any shape.
     *
     * @return array<int, array{id: string, name: string, vision: bool}>
     */
    public function read_models( array $data ): array;
}
