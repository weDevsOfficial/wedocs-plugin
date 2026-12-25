<?php

namespace WeDevs\WeDocs\Services\Ai;

/**
 * Writes the text of a doc from a prompt.
 *
 * @since WEDOCS_SINCE
 */
class DocWriter {

    /**
     * HTML a generated text may hold: what a doc is written with.
     *
     * @var array<string, array<string, bool>>
     */
    const ALLOWED_HTML = [
        'p'          => [],
        'h1'         => [],
        'h2'         => [],
        'h3'         => [],
        'h4'         => [],
        'h5'         => [],
        'h6'         => [],
        'span'       => [ 'class' => true ],
        'strong'     => [],
        'em'         => [],
        'b'          => [],
        'i'          => [],
        'u'          => [],
        'ul'         => [],
        'ol'         => [],
        'li'         => [],
        'br'         => [],
        'code'       => [],
        'pre'        => [],
        'a'          => [
            'href'   => true,
            'title'  => true,
            'target' => true,
            'rel'    => true,
        ],
        'img'        => [
            'src'    => true,
            'alt'    => true,
            'title'  => true,
            'width'  => true,
            'height' => true,
        ],
        'table'      => [],
        'thead'      => [],
        'tbody'      => [],
        'tr'         => [],
        'th'         => [],
        'td'         => [],
        'blockquote' => [],
    ];

    /**
     * Client of the AI providers.
     *
     * @var Client
     */
    private $client;

    /**
     * Images for a prompt.
     *
     * @var Images
     */
    private $images;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Client $client Client of the AI providers.
     * @param Images $images Images for a prompt.
     */
    public function __construct( Client $client, Images $images ) {
        $this->client = $client;
        $this->images = $images;
    }

    /**
     * Write a text.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args {
     *     What to write.
     *
     *     @type string $prompt        Prompt.
     *     @type string $system_prompt Instructions for the model, empty for ours.
     *     @type int    $max_tokens    Length of the text.
     *     @type float  $temperature   Temperature.
     *     @type int[]  $images        Attachment IDs of images to look at.
     *     @type string $provider      Provider ID, empty for the default of the settings.
     *     @type string $model         Model, empty for the one of the settings.
     * }
     *
     * @return array{content: string, usage: array|null, truncated: bool}|\WP_Error
     */
    public function write( array $args ) {
        // Cleaned as the wp/v2/docs/ai/generate route does.
        $text   = sanitize_textarea_field( $args['prompt'] );
        $system = sanitize_textarea_field( $args['system_prompt'] );

        if ( '' === $text ) {
            return new \WP_Error( 'wedocs_ai_empty_prompt', __( 'Write what the AI should do.', 'wedocs' ), [ 'status' => 400 ] );
        }

        $images = $this->images->load( $args['images'] );

        if ( is_wp_error( $images ) ) {
            return $images;
        }

        $answer = $this->client->generate(
            [
                'text'        => $text,
                'system'      => '' !== $system ? $system : __( 'You are an expert documentation assistant. Generate detailed, comprehensive, and well-structured documentation using HTML tags (h2, h3, h4, p, ul, ol, strong, code, span class=\'highlight\'). Adapt your tone and style to match the content type — technical, informational, policy, or general. Write thorough content with multiple paragraphs per section, aiming for depth and completeness. If screenshots are provided, use them to understand the context and write accurately — but never include image tags in your output. Only return the inner HTML content body, no document structure tags. Follow the user\'s instructions as the primary directive for what to generate.', 'wedocs' ),
                'max_tokens'  => $args['max_tokens'],
                'temperature' => $args['temperature'],
                'images'      => $images,
            ],
            $args['provider'],
            $args['model']
        );

        if ( ! is_wp_error( $answer ) ) {
            $answer['content'] = wp_kses( $answer['content'], self::ALLOWED_HTML );
        }

        return $answer;
    }
}
