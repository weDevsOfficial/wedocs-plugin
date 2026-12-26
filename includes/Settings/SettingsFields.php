<?php

namespace WeDevs\WeDocs\Settings;

use WeDevs\WeDocs\Core\Plugin;
use WeDevs\WeDocs\Services\Ai\Client;

/**
 * The one description of the weDocs settings.
 *
 * What a request may hold, how a value is cleaned, what is shown for a value
 * that was never saved and what the admin app draws all come from here.
 *
 * A group is a panel of the settings screen: `label`, `description` and
 * `fields`. The key of a field is its place in the `wedocs_settings` option,
 * with dots (`general.print`). It need not start with the ID of the group. A
 * field has:
 *
 * - `type`: what the app draws, and the value it works with:
 *   - `switch`: `on` and `off`, or true and false.
 *   - `select`, `text`, `number`, and `page` for the ID of a page.
 *   - `providers`: a `select` with a card for each AI provider, which says whether
 *     it has a key.
 *   - `secret`: a value that never leaves the server.
 *   - `color`: `#rrggbb`, or `#rrggbbaa` for one that is see-through.
 *   - `colors`: colours by name.
 *   - `image`: the URL of an image.
 *   - `choices`: a list with some of the `choices`.
 *   - `order`: a list with all of the `choices`, in the order picked.
 *   - `posts`: a list of posts, each `id` and `title`.
 *   - `template`: a `select` with a picture of each choice, and a live one beside
 *     the options that belong to it.
 * - `label` and `description`.
 * - `schema`: the JSON schema a value must fit.
 * - `default`: the value while none is stored.
 * - `choices`: labels by value, for a `select`. The schema decides whether
 *   another value is accepted.
 * - `sanitize`: optional callback that gives the value to store, or a WP_Error.
 *   Left out, every text in the value goes through sanitize_text_field().
 * - `read`: optional callback for a value that is stored in another shape: gives
 *   the value of the type for what is stored, null included, or null when it
 *   makes no sense. `sanitize` then goes the other way.
 * - `section`: optional title of the part of the panel the field is in.
 * - `placeholder`: optional, for a `text`: what is used while it is empty.
 * - `fixed`: optional, for `choices`: the values that cannot be taken out.
 * - `source`: for `posts`: `pages` or `docs`, the REST base they come from. For
 *   a `select`, optional: the ID of the AI provider whose own list of models
 *   takes the place of the choices. For a `secret`, optional: the ID of the AI
 *   provider it can be tested with.
 * - `link`: optional, for a `secret`: where to get one.
 * - `show_if`: optional, lists of values by key: the app shows the field only
 *   while each of those fields has one of its values.
 * - `choices_if`: optional, for an `order`: by choice, the same for the choice.
 *   One that does not show keeps its place.
 * - `light_only`: optional, for a `template`: the choices without a dark look.
 * - `locked`: for a `template`: labels by value of those only weDocs Pro has.
 * - `preview`: for a `template`: callback that gives the `url` of a page to show it
 *   on, or '' and a `note` that says why there is none.
 * - `needs`: optional, for a `switch`: callback that gives what is missing before
 *   it can be on: a `text`, and optional the `label` and the `to` of the panel to
 *   go to. Null when nothing is. Until then it has its default, and `on` is refused.
 * - `sets`: optional, for a `select`: by choice, the values of other fields that
 *   the app fills in when the choice is made.
 *
 * @since WEDOCS_SINCE
 */
class SettingsFields {

    /**
     * Where each AI provider hands out keys.
     *
     * @var string[]
     */
    const KEY_LINKS = [
        'openai'    => 'https://platform.openai.com/api-keys',
        'anthropic' => 'https://console.anthropic.com/settings/keys',
        'google'    => 'https://aistudio.google.com/app/apikey',
    ];

    /**
     * Get every group, with the ones other plugins add.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[] Groups by ID.
     */
    public function groups(): array {
        $groups = [
            'general' => [
                'label'       => __( 'General', 'wedocs' ),
                'description' => __( 'The docs home page and what readers can do on an article.', 'wedocs' ),
                'fields'      => $this->general_fields(),
            ],
            'templates' => [
                'label'       => __( 'Templates', 'wedocs' ),
                'description' => __( 'How the docs home and the single doc page look. Pages built with blocks or Elementor keep their own look.', 'wedocs' ),
                'fields'      => TemplateFields::all(),
            ],
            'ai'      => [
                'label'       => __( 'AI Control', 'wedocs' ),
                'description' => __( 'The AI provider, its model and its API key.', 'wedocs' ),
                'fields'      => $this->ai_fields(),
            ],
        ];

        /**
         * Filters the groups and fields of the weDocs settings.
         *
         * Only a described field can be read or saved through `wedocs/v1/settings`.
         *
         * @since WEDOCS_SINCE
         *
         * @param array[] $groups Groups by ID. See the class SettingsFields for the keys of a group and a field.
         */
        $groups = (array) apply_filters( 'wedocs_settings_groups', $groups );

        foreach ( $groups as $id => $group ) {
            $groups[ $id ] = $group + [
                'label'       => $id,
                'description' => '',
                'fields'      => [],
            ];

            foreach ( $groups[ $id ]['fields'] as $path => $field ) {
                $groups[ $id ]['fields'][ $path ] = $field + [
                    'type'        => 'text',
                    'label'       => $path,
                    'description' => '',
                    'schema'      => [ 'type' => 'string' ],
                    'default'     => '',
                ];
            }
        }

        return $groups;
    }

    /**
     * Get the fields of every group.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[] Fields by their place in the option.
     */
    public function all(): array {
        return array_merge( ...array_column( $this->groups(), 'fields' ) );
    }

    /**
     * Fields of the General panel.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[]
     */
    private function general_fields(): array {
        return [
            'general.docs_home'           => [
                'type'        => 'page',
                'label'       => __( 'weDocs Home', 'wedocs' ),
                'description' => __( 'The page that holds the [wedocs] shortcode.', 'wedocs' ),
                'schema'      => [
                    'type'    => 'integer',
                    'minimum' => 0,
                ],
                'default'     => 0,
                // The screen says so when the chosen page does not show it.
                'shortcode'   => 'wedocs',
                'sanitize'    => [ $this, 'sanitize_page' ],
            ],
            'general.email'               => $this->on_off( __( 'Email Feedback on Article', 'wedocs' ), __( 'Invite readers to share their thoughts through an email feedback form', 'wedocs' ), 'on' ),
            'general.email_to'            => [
                'type'        => 'text',
                'label'       => __( 'Email Address', 'wedocs' ),
                'description' => __( 'Where feedback is sent. Separate several addresses with a comma. Left empty, it goes to the administrator of the site.', 'wedocs' ),
                'schema'      => [
                    'type'      => 'string',
                    'maxLength' => 500,
                ],
                'default'     => '',
                'sanitize'    => [ $this, 'sanitize_emails' ],
            ],
            'general.enable_search'       => $this->on_off( __( 'Enable searchbar on docs home', 'wedocs' ), __( 'Enable searchbar on docs homepage, applicable only for those using the [weDocs] shortcode', 'wedocs' ), 'on' ),
            'general.helpful'             => $this->on_off( __( 'Helpful Feedback on Article', 'wedocs' ), __( 'Enabling helpful feedback on your article allows readers to provide opinions on your content', 'wedocs' ), 'on' ),
            'general.comments'            => $this->on_off( __( 'Allow Comments on Article', 'wedocs' ), __( 'Increase reader engagement by turning on comments', 'wedocs' ), 'off' ),
            'general.print'               => $this->on_off( __( 'Allow Article Printing', 'wedocs' ), __( 'Allow users to print articles directly from the website', 'wedocs' ), 'on' ),
            'general.markdown'            => $this->on_off( __( 'Markdown for AI tools', 'wedocs' ), __( 'Each doc also answers as plain Markdown, at its address with .md at the end, and /llms.txt lists your docs. Nobody gets more than they can read on the site.', 'wedocs' ), 'on' ),
            'general.show_faq'            => $this->on_off( __( 'Show FAQ on Docs Home', 'wedocs' ), __( 'Display the FAQ section on the documentation home page where the [wedocs] shortcode is used', 'wedocs' ), 'off' ),
            'general.single_doc_template' => [
                'type'        => 'select',
                'label'       => __( 'Single Doc Template', 'wedocs' ),
                'description' => __( 'Which template renders a single doc page. Automatic detects the active theme; the others force Classic, Block or Elementor.', 'wedocs' )
                    . ( wedocs_elementor_can_render_single_doc() ? '' : ' ' . __( 'The Theme Builder of Elementor Pro is not active: with Elementor chosen, doc pages use the template of weDocs.', 'wedocs' ) ),
                'schema'      => [
                    'type' => 'string',
                    'enum' => [ '', 'legacy', 'block', 'elementor' ],
                ],
                'default'     => '',
                'choices'     => [
                    ''          => __( 'Automatic (Detect)', 'wedocs' ),
                    'legacy'    => __( 'Classic (PHP Template)', 'wedocs' ),
                    'block'     => __( 'Block (Block Theme Template)', 'wedocs' ),
                    'elementor' => __( 'Elementor (requires Elementor Pro)', 'wedocs' ),
                ],
                'advice'      => [ $this, 'template_advice' ],
            ],
        ];
    }

    /**
     * What to suggest for a choice of the single doc template: another one that
     * suits the theme, or the place where its look is changed.
     *
     * @since WEDOCS_SINCE
     *
     * @return object Properties by choice, each with `title`, `text` and `label`, and the choice to `set` or the address to `open`.
     */
    public function template_advice(): object {
        if ( 'block' !== wedocs_usable_single_doc_renderer( 'block' ) ) {
            return (object) [
                'block' => [
                    'title' => __( 'Your theme does not use block templates', 'wedocs' ),
                    'text'  => __( 'Your docs show the classic template instead. With Classic chosen, the look you pick under Templates applies.', 'wedocs' ),
                    'label' => __( 'Use Classic', 'wedocs' ),
                    'set'   => 'legacy',
                ],
            ];
        }

        if ( ! wp_is_block_theme() ) {
            return (object) [];
        }

        return (object) [
            'legacy' => [
                'title' => __( 'Your theme is a block theme', 'wedocs' ),
                'text'  => __( 'With Block chosen you edit the doc page in the Site Editor, where each weDocs template is ready to use.', 'wedocs' ),
                'label' => __( 'Use Block', 'wedocs' ),
                'set'   => 'block',
            ],
            'block'  => [
                'label' => __( 'Open the doc templates', 'wedocs' ),
                'open'  => admin_url( 'site-editor.php?p=' . rawurlencode( '/template' ) . '&activeView=' . rawurlencode( __( 'weDocs: Doc page', 'wedocs' ) ) ),
            ],
        ];
    }

    /**
     * Fields of the AI Control panel: the provider, and a model and a key for each.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[]
     */
    private function ai_fields(): array {
        $providers = wedocs_get_ai_provider_configs();
        $stored    = wedocs_get_option( 'ai', 'wedocs_settings', [] );
        $names     = array_map(
            static function ( $provider ) {
                return $provider['name'];
            },
            $providers
        );

        $fields = [
            'ai.default_provider' => [
                'type'        => 'providers',
                'label'       => __( 'Default AI Provider', 'wedocs' ),
                'description' => __( 'Writes and answers in all AI features unless another one is chosen there. Each keeps its own key and model.', 'wedocs' ),
                'schema'      => [
                    'type' => 'string',
                    'enum' => array_keys( $names ),
                ],
                'default'     => 'openai',
                'choices'     => $names,
            ],
        ];

        foreach ( $providers as $id => $provider ) {
            $models = array_map(
                static function ( $model ) {
                    return is_array( $model ) ? $model['name'] : $model;
                },
                $provider['models']
            );

            // Only what belongs to the chosen one shows.
            $chosen = [ 'show_if' => [ 'ai.default_provider' => [ $id ] ] ];
            // Only with a key does the provider answer.
            $source = empty( $stored['providers'][ $id ]['api_key'] ) ? [] : [ 'source' => $id ];
            $link   = self::KEY_LINKS[ $id ] ?? '';

            $fields[ "ai.providers.$id.api_key" ] = [
                'type'        => 'secret',
                /* translators: %s: name of an AI provider. */
                'label'       => sprintf( __( '%s API Key', 'wedocs' ), $provider['name'] ),
                'description' => __( 'The key is kept on your site and is never shown again.', 'wedocs' ),
                'schema'      => [
                    'type'      => [ 'string', 'null' ],
                    'maxLength' => 500,
                ],
            ] + $chosen + $source + ( $link ? [ 'link' => $link ] : [] );

            // No enum: the provider's own list has models this one does not know.
            $fields[ "ai.providers.$id.selected_model" ] = [
                'type'        => 'select',
                /* translators: %s: name of an AI provider. */
                'label'       => sprintf( __( '%s Model', 'wedocs' ), $provider['name'] ),
                'description' => __( 'Select the model for this provider', 'wedocs' ),
                'schema'      => [
                    'type'      => 'string',
                    'minLength' => 1,
                    'maxLength' => 200,
                ],
                'default'     => (string) array_key_first( $models ),
                'choices'     => $models,
            ] + $chosen + $source;
        }

        // weDocs reads and limits these two, for a feature that needs Pro.
        if ( Plugin::instance()->is_pro_exists() ) {
            $fields['ai.image_analysis.enabled'] = [
                'type'        => 'switch',
                'label'       => __( 'Image Analysis', 'wedocs' ),
                'description' => __( 'Let the AI read images you add to a prompt. It needs a model that can read images, and each image uses many more tokens.', 'wedocs' ),
                'schema'      => [ 'type' => 'boolean' ],
                'default'     => false,
                'needs'       => [ $this, 'needs_vision' ],
            ];

            $fields['ai.image_analysis.max_size'] = [
                'type'        => 'number',
                'label'       => __( 'Maximum Image Size', 'wedocs' ),
                'description' => __( 'Set the maximum file size for image uploads. Minimum: 100KB, Maximum: 5MB (5120KB). Default: 1MB (1024KB).', 'wedocs' ),
                'schema'      => [
                    'type'    => 'integer',
                    'minimum' => 100,
                    'maximum' => 5120,
                ],
                'default'     => 1024,
                'show_if'     => [ 'ai.image_analysis.enabled' => [ 'true' ] ],
            ];
        }

        return $fields;
    }

    /**
     * Say what is missing before the AI can read images.
     *
     * @since WEDOCS_SINCE
     *
     * @return array{text: string}|null
     */
    public function needs_vision(): ?array {
        if ( ! wedocs_get_container()->get( Client::class )->is_ready() ) {
            return [ 'text' => __( 'First save a provider with its key.', 'wedocs' ) ];
        }

        $ai       = wedocs_get_option( 'ai', 'wedocs_settings', [] );
        $provider = (string) ( $ai['default_provider'] ?? 'openai' );
        $model    = (string) ( $ai['providers'][ $provider ]['selected_model'] ?? '' );

        return wedocs_model_supports_vision( $provider, $model ) ? null : [ 'text' => __( 'The model you saved cannot read images. First save one that can.', 'wedocs' ) ];
    }

    /**
     * A field that is stored as `on` or `off`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $label       Label.
     * @param string $description Description.
     * @param string $fallback    Value while none is stored.
     *
     * @return array
     */
    private function on_off( string $label, string $description, string $fallback ): array {
        return [
            'type'        => 'switch',
            'label'       => $label,
            'description' => $description,
            'schema'      => [
                'type' => 'string',
                'enum' => [ 'on', 'off' ],
            ],
            'default'     => $fallback,
        ];
    }

    /**
     * Accept the ID of a page, or 0 for none.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return int|\WP_Error
     */
    public function sanitize_page( int $id ) {
        // get_post_type( 0 ) answers for the global post.
        if ( 0 === $id || 'page' === get_post_type( $id ) ) {
            return $id;
        }

        return new \WP_Error( 'wedocs_invalid_page', __( 'Choose a page of this site.', 'wedocs' ) );
    }

    /**
     * Accept e-mail addresses with a comma between them, or nothing.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $emails E-mail addresses.
     *
     * @return string|\WP_Error
     */
    public function sanitize_emails( string $emails ) {
        $emails = array_filter( array_map( 'trim', explode( ',', $emails ) ) );

        foreach ( $emails as $email ) {
            if ( ! is_email( $email ) ) {
                return new \WP_Error( 'wedocs_invalid_email', __( 'Enter a valid email address.', 'wedocs' ) );
            }
        }

        return implode( ', ', $emails );
    }
}
