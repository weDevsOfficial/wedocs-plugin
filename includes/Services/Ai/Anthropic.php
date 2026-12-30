<?php

namespace WeDevs\WeDocs\Services\Ai;

use WeDevs\WeDocs\Contracts\AiProviderInterface;

/**
 * The Anthropic API.
 *
 * @since WEDOCS_SINCE
 */
class Anthropic implements AiProviderInterface {

    /**
     * Get the key of the provider in the settings.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function id(): string {
        return 'anthropic';
    }

    /**
     * Get the name for messages.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function name(): string {
        return 'Anthropic';
    }

    /**
     * Describe the request that generates a text. The images come before the text.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $endpoint Address.
     * @param string $key      API key.
     * @param string $model    Model.
     * @param array  $prompt   See Client::generate().
     *
     * @return array
     */
    public function request( string $endpoint, string $key, string $model, array $prompt ): array {
        $text    = $prompt['system'] . "\n\n" . $prompt['text'];
        $content = $text;

        if ( $prompt['images'] ) {
            $content = [];

            foreach ( $prompt['images'] as $image ) {
                $content[] = [
                    'type'   => 'image',
                    'source' => [
                        'type'       => 'base64',
                        'media_type' => $image['type'],
                        'data'       => $image['data'],
                    ],
                ];
            }

            $content[] = [
                'type' => 'text',
                'text' => $text,
            ];
        }

        return [
            'url'     => $endpoint,
            'headers' => $this->headers( $key ),
            'body'    => [
                'model'       => $model,
                'max_tokens'  => $prompt['max_tokens'],
                'temperature' => $prompt['temperature'],
                'messages'    => [
                    [
                        'role'    => 'user',
                        'content' => $content,
                    ],
                ],
            ],
        ];
    }

    /**
     * Read the generated text from an answer.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data Decoded answer.
     *
     * @return array|null
     */
    public function read( array $data ): ?array {
        $content = $data['content'][0]['text'] ?? null;

        return ! is_string( $content ) ? null : [
            'content'   => $content,
            'usage'     => $data['usage'] ?? null,
            'truncated' => 'max_tokens' === ( $data['stop_reason'] ?? '' ),
        ];
    }

    /**
     * Describe the request that lists the models.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key API key.
     *
     * @return array
     */
    public function models_request( string $key ): array {
        return [
            'url'     => 'https://api.anthropic.com/v1/models',
            'headers' => $this->headers( $key ),
        ];
    }

    /**
     * Read the Claude models from an answer.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data Decoded answer.
     *
     * @return array[]
     */
    public function read_models( array $data ): array {
        $models = [];

        foreach ( (array) ( $data['data'] ?? [] ) as $item ) {
            $id   = $item['id'] ?? null;
            $name = $item['display_name'] ?? $id;

            if ( ! is_string( $id ) || ! is_string( $name ) || ! str_starts_with( $id, 'claude' ) ) {
                continue;
            }

            $models[] = [
                'id'     => $id,
                'name'   => $name,
                'vision' => wedocs_model_has_vision_by_pattern( $this->id(), $id ),
            ];
        }

        return $models;
    }

    /**
     * Headers of every request.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key API key.
     *
     * @return array<string, string>
     */
    private function headers( string $key ): array {
        return [
            'x-api-key'         => $key,
            'Content-Type'      => 'application/json',
            'anthropic-version' => '2023-06-01',
        ];
    }
}
