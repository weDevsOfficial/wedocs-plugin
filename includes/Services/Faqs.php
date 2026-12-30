<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Models\Faq;
use WeDevs\WeDocs\Models\FaqGroup;
use WeDevs\WeDocs\Stores\FaqStore;

/**
 * The FAQ: groups, the questions in them and their order.
 *
 * A question in Trash is not part of it.
 *
 * @since WEDOCS_SINCE
 */
class Faqs {

    /**
     * Characters the name of a term holds.
     *
     * @var int
     */
    const NAME_LENGTH = 200;

    /**
     * Names tried for a copy of a group before giving up.
     *
     * @var int
     */
    const COPY_NAMES = 10;

    /**
     * FAQ store.
     *
     * @var FaqStore
     */
    private $store;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param FaqStore $store FAQ store.
     */
    public function __construct( FaqStore $store ) {
        $this->store = $store;
    }

    /**
     * Get one question.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Faq|null
     */
    public function get( int $id ): ?Faq {
        $faq = $this->store->find( $id );

        return $faq && 'trash' !== $faq->get_status() ? $faq : null;
    }

    /**
     * Get one group.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Term ID.
     *
     * @return FaqGroup|null
     */
    public function get_group( int $id ): ?FaqGroup {
        return $this->store->find_group( $id );
    }

    /**
     * Get the questions of a group in their order.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Term ID.
     *
     * @return Faq[]
     */
    public function questions( int $id ): array {
        return $this->questions_of( [ $id ] );
    }

    /**
     * Get the questions of a group the current user may see, in their order.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Term ID.
     *
     * @return Faq[] One that is not published is there for who may edit it.
     */
    public function shown_questions( int $id ): array {
        return array_values( array_filter( $this->questions( $id ), [ $this, 'is_shown' ] ) );
    }

    /**
     * Get the groups that `[wedocs_faq]` shows, with their questions. One without a question is left out.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args {
     *     Attributes of the shortcode.
     *
     *     @type string     $group   Slugs of the groups, '' for all.
     *     @type int|string $limit   Most questions of a group, -1 for all.
     *     @type string     $orderby Order of the questions.
     *     @type string     $order   `ASC` or `DESC`.
     * }
     *
     * @return array[] Each is `[ 'group' => WP_Term, 'faqs' => WP_Post[] ]`.
     */
    public function for_page( array $args ): array {
        $limit    = (int) $args['limit'];
        $shown    = $this->store->open_groups( empty( $args['group'] ) ? [] : array_map( 'trim', explode( ',', $args['group'] ) ) );
        $found    = [];
        $together = [];

        foreach ( $shown as $group ) {
            $faq_query_args = [
                'post_type'      => Faq::POST_TYPE,
                'posts_per_page' => $limit,
                'orderby'        => $args['orderby'],
                'order'          => $args['order'],
                'tax_query'      => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                    [
                        'taxonomy' => FaqGroup::TAXONOMY,
                        'field'    => 'term_id',
                        'terms'    => $group->term_id,
                    ],
                ],
            ];

            /**
             * Filter the FAQ query arguments for a specific group.
             *
             * @since 2.5.0
             *
             * @param array    $faq_query_args WP_Query arguments.
             * @param \WP_Term $group          The FAQ group term.
             * @param array    $args           Shortcode attributes.
             */
            $filtered = apply_filters( 'wedocs_faq_shortcode_query_args', $faq_query_args, $group, $args );

            // One query for all groups. Only a group whose arguments a filter has changed
            // gets its own. WordPress reads 0 and numbers below -1 in its own way.
            if ( $filtered === $faq_query_args && ( $limit > 0 || -1 === $limit ) ) {
                $together[] = $group->term_id;
            } else {
                $found[ $group->term_id ] = $this->store->matches( $filtered );
            }
        }

        if ( $together ) {
            $order  = [
                'orderby' => $args['orderby'],
                'order'   => $args['order'],
            ];
            $found += $this->store->by_group( $together, $order, $limit );
        }

        $list = [];

        foreach ( $shown as $group ) {
            if ( ! empty( $found[ $group->term_id ] ) ) {
                $list[] = [
                    'group' => $group,
                    'faqs'  => $found[ $group->term_id ],
                ];
            }
        }

        return $list;
    }

    /**
     * Get one page of the groups with every question in them.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $page     Page, from 1.
     * @param int $per_page Groups on a page.
     *
     * @return array {
     *     @type FaqGroup[] $items     The groups.
     *     @type int        $total     Groups on all pages.
     *     @type array[]    $questions Term ID => its questions in order. One that is not
     *                                 published is there for who may edit it.
     * }
     */
    public function board( int $page, int $per_page ): array {
        // All of them: their order is not something the database can sort by.
        $groups = $this->store->groups();
        $shown  = array_slice( $groups, ( $page - 1 ) * $per_page, $per_page );
        $ids    = [];

        foreach ( $shown as $group ) {
            $ids[] = $group->get_id();
        }

        $questions = array_fill_keys( $ids, [] );

        foreach ( $ids ? array_filter( $this->questions_of( $ids ), [ $this, 'is_shown' ] ) : [] as $faq ) {
            foreach ( array_intersect( $faq->get_groups(), $ids ) as $id ) {
                $questions[ $id ][] = $faq;
            }
        }

        return [
            'items'     => $shown,
            'total'     => count( $groups ),
            'questions' => $questions,
        ];
    }

    /**
     * Publish a new question at the end of its group.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $fields Values by the names a Faq carries them under.
     *
     * @return Faq|\WP_Error
     */
    public function create( array $fields ) {
        $fields  = $this->clean( $fields );
        $invalid = $this->invalid( $fields );

        if ( $invalid ) {
            return $invalid;
        }

        $last   = $this->questions( $fields['groups'][0] );
        $last   = end( $last );
        $fields = [
            'status'     => 'publish',
            'menu_order' => $last ? $last->get_menu_order() + 1 : 0,
        ] + $fields;

        return $this->saved( $this->store->create( new Faq( 0, $fields ) ) );
    }

    /**
     * Change some values of a question.
     *
     * @since WEDOCS_SINCE
     *
     * @param int   $id     Post ID.
     * @param array $fields Values by the names a Faq carries them under. The others stay.
     *
     * @return Faq|\WP_Error
     */
    public function update( int $id, array $fields ) {
        $fields  = $this->clean( $fields );
        $invalid = $this->invalid( $fields );

        return $invalid ? $invalid : $this->saved( $this->store->update( new Faq( $id, $fields ) ) );
    }

    /**
     * Delete a question for good.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return true|\WP_Error
     */
    public function delete( int $id ) {
        return $this->store->delete( $id ) ? true : $this->not_saved();
    }

    /**
     * Put questions in the order given.
     *
     * One the current user may not edit is skipped and keeps its place in the
     * count, so the others still land where the user dropped them.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs, first to last.
     *
     * @return int[]|\WP_Error IDs of the questions that have their place now.
     */
    public function reorder( array $ids ) {
        $placed = [];

        foreach ( $this->store->find_many( $ids ) as $position => $faq ) {
            if ( 'trash' === $faq->get_status() || ! current_user_can( 'edit_post', $faq->get_id() ) ) {
                continue;
            }

            $saved = $position === $faq->get_menu_order()
                ? $faq->get_id()
                : $this->store->update( new Faq( $faq->get_id(), [ 'menu_order' => $position ] ) );

            if ( ! is_wp_error( $saved ) ) {
                $placed[] = $saved;
            }
        }

        return $placed ? $placed : new \WP_Error( 'wedocs_permission_failure', __( 'You are not allowed to change these questions.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
    }

    /**
     * Add a group after the others.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $fields Values by the names a FaqGroup carries them under.
     *
     * @return FaqGroup|\WP_Error
     */
    public function create_group( array $fields ) {
        $invalid = $this->invalid_group( $fields );

        return $invalid ? $invalid : $this->saved_group( $this->store->create_group( new FaqGroup( 0, [ 'order' => $this->next_group_order() ] + $fields ) ) );
    }

    /**
     * Change some values of a group.
     *
     * @since WEDOCS_SINCE
     *
     * @param int   $id     Term ID.
     * @param array $fields Values by the names a FaqGroup carries them under. The others stay.
     *
     * @return FaqGroup|\WP_Error
     */
    public function update_group( int $id, array $fields ) {
        // The stored picture may have been deleted since; that must not block a new name.
        $icon    = $this->store->find_group( $id )->get_icon();
        $invalid = $this->invalid_group( $fields, $icon );

        return $invalid ? $invalid : $this->saved_group( $this->store->update_group( new FaqGroup( $id, $fields ) ) );
    }

    /**
     * Delete a group for good, with every question that is in no other group.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Term ID.
     *
     * @return true|\WP_Error On an error the group is still there with what is left in it.
     */
    public function delete_group( int $id ) {
        foreach ( $this->questions( $id ) as $faq ) {
            if ( [ $id ] === $faq->get_groups() && ! $this->store->delete( $faq->get_id() ) ) {
                return $this->not_saved();
            }
        }

        return $this->store->delete_group( $id ) ? true : $this->not_saved();
    }

    /**
     * Copy a group with every question in it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Term ID.
     *
     * @return FaqGroup|\WP_Error The copy. On an error nothing of it is left.
     */
    public function duplicate_group( int $id ) {
        $group = $this->store->find_group( $id );
        /* translators: %s: name of a FAQ group. */
        $name = sprintf( __( '%s (Copy)', 'wedocs' ), mb_substr( $group->get_name(), 0, 100 ) );

        for ( $try = 1; $try <= self::COPY_NAMES; $try++ ) {
            $copy = $this->store->create_group(
                new FaqGroup(
                    0,
                    [
                        'name'   => 1 === $try ? $name : "$name $try",
                        'order'  => $this->next_group_order(),
                        'active' => $group->is_active(),
                        'icon'   => $group->get_icon(),
                    ]
                )
            );

            if ( ! is_wp_error( $copy ) || 'term_exists' !== $copy->get_error_code() ) {
                break;
            }
        }

        if ( is_wp_error( $copy ) ) {
            return $this->saved_group( $copy );
        }

        foreach ( $this->questions( $id ) as $faq ) {
            $data           = array_diff_key( $faq->get_data(), [ 'modified_gmt' => '' ] );
            $data['groups'] = [ $copy ];

            // Without its date WordPress would publish a scheduled one at once.
            if ( 'future' === $data['status'] ) {
                $data['status'] = 'draft';
            }

            $saved = $this->store->create( new Faq( 0, $data ) );

            if ( is_wp_error( $saved ) ) {
                $this->delete_group( $copy );

                return $this->not_saved();
            }
        }

        return $this->store->find_group( $copy );
    }

    /**
     * Put groups in the order given.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Term IDs, first to last. One that is no group is skipped.
     *
     * @return int[]|\WP_Error IDs of the groups that have their place now.
     */
    public function reorder_groups( array $ids ) {
        $placed = [];

        foreach ( $ids as $position => $id ) {
            if ( $this->store->find_group( $id ) ) {
                $placed[] = $this->store->update_group( new FaqGroup( $id, [ 'order' => $position ] ) );
            }
        }

        return $placed ? $placed : new \WP_Error( 'wedocs_faq_group_invalid_id', __( 'Invalid FAQ group ID.', 'wedocs' ), [ 'status' => 404 ] );
    }

    /**
     * Get every question of some groups.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Term IDs.
     *
     * @return Faq[]
     */
    private function questions_of( array $ids ): array {
        return $this->store->query(
            [
                'groups'   => $ids,
                'page'     => 1,
                'per_page' => -1,
            ]
        )['items'];
    }

    /**
     * Whether the current user may see a question on the board.
     *
     * @since WEDOCS_SINCE
     *
     * @param Faq $faq Question.
     *
     * @return bool
     */
    private function is_shown( Faq $faq ): bool {
        return 'publish' === $faq->get_status() || current_user_can( 'edit_post', $faq->get_id() );
    }

    /**
     * Get the position after the last group.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    private function next_group_order(): int {
        $groups = $this->store->groups();
        $last   = end( $groups );

        return $last ? $last->get_order() + 1 : 0;
    }

    /**
     * Take out of an answer what an article may not hold: scripts, forms, frames.
     *
     * For everybody. Readers get the answer unescaped, and the editor makes nothing else.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $fields Values about to be saved.
     *
     * @return array
     */
    private function clean( array $fields ): array {
        if ( isset( $fields['answer'] ) ) {
            $fields['answer'] = wp_kses_post( $fields['answer'] );
        }

        return $fields;
    }

    /**
     * What is wrong with the values of a question, null when they are fine.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $fields Values about to be saved.
     *
     * @return \WP_Error|null
     */
    private function invalid( array $fields ): ?\WP_Error {
        if ( isset( $fields['question'] ) && '' === trim( $fields['question'] ) ) {
            return $this->invalid_field( 'question', __( 'A question is required.', 'wedocs' ) );
        }

        if ( isset( $fields['answer'] ) && '' === trim( $fields['answer'] ) ) {
            return $this->invalid_field( 'answer', __( 'An answer is required.', 'wedocs' ) );
        }

        foreach ( $fields['groups'] ?? [] as $id ) {
            if ( ! $this->store->find_group( $id ) ) {
                return $this->invalid_field( 'groups', __( 'This FAQ group does not exist any more.', 'wedocs' ) );
            }
        }

        return null;
    }

    /**
     * What is wrong with the values of a group, null when they are fine.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $fields      Values about to be saved.
     * @param int   $stored_icon The picture it has now.
     *
     * @return \WP_Error|null
     */
    private function invalid_group( array $fields, int $stored_icon = 0 ): ?\WP_Error {
        if ( isset( $fields['name'] ) ) {
            // As it is stored: without tags, and longer where a character is escaped.
            $name = sanitize_term_field( 'name', $fields['name'], 0, FaqGroup::TAXONOMY, 'db' );

            if ( '' === trim( $name ) ) {
                return $this->invalid_field( 'name', __( 'A name is required.', 'wedocs' ) );
            }

            if ( mb_strlen( $name ) > self::NAME_LENGTH ) {
                return $this->invalid_field( 'name', __( 'That name is too long.', 'wedocs' ) );
            }
        }

        $icon = $fields['icon'] ?? 0;

        return $icon && $icon !== $stored_icon && ! $this->store->is_image( $icon )
            ? $this->invalid_field( 'icon', __( 'Choose a picture from the media library.', 'wedocs' ) )
            : null;
    }

    /**
     * The error for one value, which the client shows beside its field.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $field   Name of the field.
     * @param string $message Message.
     *
     * @return \WP_Error
     */
    private function invalid_field( string $field, string $message ): \WP_Error {
        return new \WP_Error(
            "wedocs_faq_invalid_$field",
            $message,
            [
                'status' => 400,
                'params' => [ $field => $message ],
            ]
        );
    }

    /**
     * Get the question that was saved, or an error a client can show.
     *
     * @since WEDOCS_SINCE
     *
     * @param int|\WP_Error $id What the store answered.
     *
     * @return Faq|\WP_Error
     */
    private function saved( $id ) {
        return is_wp_error( $id ) ? $this->not_saved() : $this->store->find( $id );
    }

    /**
     * Get the group that was saved, or an error a client can show.
     *
     * @since WEDOCS_SINCE
     *
     * @param int|\WP_Error $id What the store answered.
     *
     * @return FaqGroup|\WP_Error
     */
    private function saved_group( $id ) {
        if ( ! is_wp_error( $id ) ) {
            return $this->store->find_group( $id );
        }

        if ( 'term_exists' !== $id->get_error_code() ) {
            return $this->not_saved();
        }

        $message = __( 'There is a group with this name already.', 'wedocs' );

        return new \WP_Error(
            'term_exists',
            $message,
            [
                'status' => 400,
                'params' => [ 'name' => $message ],
            ]
        );
    }

    /**
     * The error when WordPress could not save. Its own holds the database message, which is not for the client.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    private function not_saved(): \WP_Error {
        return new \WP_Error( 'wedocs_faq_not_saved', __( 'The FAQ could not be saved. Please try again.', 'wedocs' ), [ 'status' => 500 ] );
    }
}
