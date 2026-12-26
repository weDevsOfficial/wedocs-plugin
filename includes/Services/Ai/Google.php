<?php

namespace WeDevs\WeDocs\Services\Ai;

use WeDevs\WeDocs\Contracts\AiProviderInterface;

/**
 * The Google Gemini API. It takes the key in the address.
 *
 * @since WEDOCS_SINCE
 */
class Google implements AiProviderInterface {

    /**
     * Get the key of the provider in the settings.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function id(): string {
        return 'google';
    }

    /**
     * Get the name for messages.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function name(): string {
        return 'Google';
    }

    /**
     * Describe the request that generates a text. The images come before the text.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $endpoint Address, with {model} in it.
     * @param string $key      API key.
     * @param string $model    Model.
     * @param array  $prompt   See Client::generate().
     *
     * @return array
     */
    public function request( string $endpoint, string $key, string $model, array $prompt ): array {
        // Google retired the Gemini 2.0 models that older versions offered and
        // preselected. Use the current default instead of failing every request.
        if ( str_starts_with( $model, 'gemini-2.0-' ) ) {
            $model = 'gemini-2.5-flash';
        }

        $parts = [];

        foreach ( $prompt['images'] as $image ) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $image['type'],
                    'data'      => $image['data'],
                ],
            ];
        }

        $parts[] = [ 'text' => $prompt['system'] . "\n\n" . $prompt['text'] ];

        return [
            // Encoded, so that a model cannot lead to another path of the API.
            'url'     => add_query_arg( 'key', rawurlencode( $key ), str_replace( '{model}', rawurlencode( $model ), $endpoint ) ),
            'headers' => [ 'Content-Type' => 'application/json' ],
            'body'    => [
                'contents'         => [ [ 'parts' => $parts ] ],
                'generationConfig' => $this->generation_config( $model, $prompt ),
            ],
        ];
    }

    /**
     * Read the generated text from an answer, without the model's thoughts.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data Decoded answer.
     *
     * @return array|null
     */
    public function read( array $data ): ?array {
        $text = '';

        foreach ( (array) ( $data['candidates'][0]['content']['parts'] ?? [] ) as $part ) {
            if ( is_string( $part['text'] ?? null ) && empty( $part['thought'] ) ) {
                $text .= $part['text'];
            }
        }

        return '' === $text ? null : [
            'content'   => $text,
            'usage'     => $data['usageMetadata'] ?? null,
            'truncated' => 'MAX_TOKENS' === ( $data['candidates'][0]['finishReason'] ?? '' ),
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
            'url'     => add_query_arg( 'key', rawurlencode( $key ), 'https://generativelanguage.googleapis.com/v1beta/models' ),
            'headers' => [],
        ];
    }

    /**
     * Read the Gemini models that generate content from an answer.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data Decoded answer.
     *
     * @return array[]
     */
    public function read_models( array $data ): array {
        $models = [];

        foreach ( (array) ( $data['models'] ?? [] ) as $item ) {
            $id   = is_string( $item['name'] ?? null ) ? str_replace( 'models/', '', $item['name'] ) : '';
            $name = $item['displayName'] ?? $id;

            if (
                ! is_string( $name )
                || ! str_contains( $id, 'gemini' )
                || ! in_array( 'generateContent', (array) ( $item['supportedGenerationMethods'] ?? [] ), true )
            ) {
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
     * Length and temperature, with room for the model to think.
     *
     * Gemini 2.5 and later "think" before answering, and those thinking tokens
     * count against maxOutputTokens. With the plain cap most of the budget went
     * on thinking and the article stopped mid-sentence, so thinking gets its own
     * allowance on top of the requested length.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $model  Model.
     * @param array  $prompt See Client::generate().
     *
     * @return array
     */
    private function generation_config( string $model, array $prompt ): array {
        $config = [
            'maxOutputTokens' => $prompt['max_tokens'],
            'temperature'     => $prompt['temperature'],
        ];

        if ( preg_match( '/^gemini-(1\.|2\.0)/', $model ) ) {
            return $config;
        }

        $is_gemini_25 = str_starts_with( $model, 'gemini-2.5' );

        // 2.5 models take an explicit thinking budget. Newer models and the
        // "-latest" aliases pick their own, so they get more headroom.
        /**
         * Filters the thinking budget of a request to Google.
         *
         * @param int    $budget Tokens.
         * @param string $model  Model.
         */
        $budget = max( 0, (int) apply_filters( 'wedocs_ai_google_thinking_budget', $is_gemini_25 ? 1024 : 4096, $model ) );

        $config['maxOutputTokens'] += $budget;

        if ( $is_gemini_25 ) {
            // 2.5 Pro cannot turn thinking off; keep at least its minimum.
            $config['thinkingConfig'] = [
                'thinkingBudget' => max( str_contains( $model, 'pro' ) ? 128 : 0, $budget ),
            ];
        }

        return $config;
    }
}
