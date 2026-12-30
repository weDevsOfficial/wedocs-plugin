<?php

namespace WeDevs\WeDocs\Services\Ai;

use WeDevs\WeDocs\Contracts\AiProviderInterface;

/**
 * The OpenAI API.
 *
 * @since WEDOCS_SINCE
 */
class OpenAi implements AiProviderInterface {

    /**
     * Starts of the model IDs that can chat.
     *
     * @var string[]
     */
    const CHAT_PREFIXES = [ 'gpt-4', 'gpt-3.5-turbo', 'o1', 'o3', 'o4', 'chatgpt-4o' ];

    /**
     * Get the key of the provider in the settings.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function id(): string {
        return 'openai';
    }

    /**
     * Get the name for messages.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function name(): string {
        return 'OpenAI';
    }

    /**
     * Describe the request that generates a text.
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
        $content = $prompt['text'];

        if ( $prompt['images'] ) {
            $content = [
                [
                    'type' => 'text',
                    'text' => $prompt['text'],
                ],
            ];

            foreach ( $prompt['images'] as $image ) {
                $content[] = [
                    'type'      => 'image_url',
                    'image_url' => [
                        'url'    => 'data:' . $image['type'] . ';base64,' . $image['data'],
                        'detail' => 'high',
                    ],
                ];
            }
        }

        return [
            'url'     => $endpoint,
            'headers' => $this->headers( $key ),
            'body'    => [
                'model'       => $model,
                'messages'    => [
                    [
                        'role'    => 'system',
                        'content' => $prompt['system'],
                    ],
                    [
                        'role'    => 'user',
                        'content' => $content,
                    ],
                ],
                'max_tokens'  => $prompt['max_tokens'],
                'temperature' => $prompt['temperature'],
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
        $content = $data['choices'][0]['message']['content'] ?? null;

        return ! is_string( $content ) ? null : [
            'content'   => $content,
            'usage'     => $data['usage'] ?? null,
            'truncated' => 'length' === ( $data['choices'][0]['finish_reason'] ?? '' ),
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
            'url'     => 'https://api.openai.com/v1/models',
            'headers' => $this->headers( $key ),
        ];
    }

    /**
     * Read the chat models from an answer: those that read images first, then by ID.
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
            $id = $item['id'] ?? null;

            if ( ! is_string( $id ) || ! $this->can_chat( $id ) ) {
                continue;
            }

            $models[] = [
                'id'     => $id,
                'name'   => $id,
                'vision' => wedocs_model_has_vision_by_pattern( $this->id(), $id ),
            ];
        }

        usort(
            $models,
            static function ( $a, $b ) {
                return [ $b['vision'], $a['id'] ] <=> [ $a['vision'], $b['id'] ];
            }
        );

        return $models;
    }

    /**
     * Whether a model can chat, by its ID.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $id Model ID.
     *
     * @return bool
     */
    private function can_chat( string $id ): bool {
        foreach ( self::CHAT_PREFIXES as $prefix ) {
            if ( str_starts_with( $id, $prefix ) ) {
                return true;
            }
        }

        return false;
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
            'Authorization' => 'Bearer ' . $key,
            'Content-Type'  => 'application/json',
        ];
    }
}
