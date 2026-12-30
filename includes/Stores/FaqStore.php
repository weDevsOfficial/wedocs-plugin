<?php

namespace WeDevs\WeDocs\Stores;

use WeDevs\WeDocs\Abstracts\BaseModel;
use WeDevs\WeDocs\Contracts\DataStoreInterface;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Models\Faq;
use WeDevs\WeDocs\Models\FaqGroup;

/**
 * Reads and writes the FAQ: its questions and the groups they are in.
 *
 * @since WEDOCS_SINCE
 */
class FaqStore implements DataStoreInterface {

    /**
     * Meta key saying that an answer shows without a click.
     *
     * @var string
     */
    const OPEN_META = '_faq_open_by_default';

    /**
     * Post fields by the name a question carries them under.
     *
     * @var array<string, string>
     */
    const POST_FIELDS = [
        'question'   => 'post_title',
        'answer'     => 'post_content',
        'status'     => 'post_status',
        'menu_order' => 'menu_order',
    ];

    /**
     * Term meta keys by the name a group carries them under.
     *
     * @var array<string, string>
     */
    const GROUP_META = [
        'order'  => 'order',
        'active' => 'status',
        'icon'   => 'icon',
    ];

    /**
     * Get one question, in any status.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Faq|null Null when there is no such post or it is not a question.
     */
    public function find( int $id ): ?Faq {
        // get_post( 0 ) answers with the global post.
        $post = $id > 0 ? get_post( $id ) : null;

        if ( ! $post || Faq::POST_TYPE !== $post->post_type ) {
            return null;
        }

        $groups = get_the_terms( $post, FaqGroup::TAXONOMY );

        return new Faq(
            $post->ID,
            [
                'question'     => $post->post_title,
                'answer'       => $post->post_content,
                'status'       => $post->post_status,
                'menu_order'   => $post->menu_order,
                'modified_gmt' => $post->post_modified_gmt,
                'open'         => (bool) get_post_meta( $post->ID, self::OPEN_META, true ),
                'groups'       => is_array( $groups ) ? wp_list_pluck( $groups, 'term_id' ) : [],
            ]
        );
    }

    /**
     * Get several questions with a few queries, whatever their number.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs. One that is not a question is left out.
     *
     * @return Faq[] In the order of the IDs, keyed by the keys of $ids.
     */
    public function find_many( array $ids ): array {
        _prime_post_caches( $ids );

        return array_filter( array_map( [ $this, 'find' ], $ids ) );
    }

    /**
     * Get the questions of some groups in their order.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args {
     *     Filters.
     *
     *     @type int[] $groups   Term IDs. A question of a group below one of them is not in it.
     *     @type int   $page     Page, from 1.
     *     @type int   $per_page Questions on a page, -1 for all.
     * }
     *
     * @return array{items: Faq[], total: int} Nothing from Trash.
     */
    public function query( array $args ): array {
        $query = new \WP_Query(
            [
                'post_type'      => Faq::POST_TYPE,
                'post_status'    => Doc::LISTED_STATUSES,
                'posts_per_page' => $args['per_page'],
                'paged'          => $args['page'],
                'orderby'        => [
                    'menu_order' => 'ASC',
                    'ID'         => 'ASC',
                ],
                'tax_query'      => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                    [
                        'taxonomy'         => FaqGroup::TAXONOMY,
                        'terms'            => $args['groups'],
                        'include_children' => false,
                    ],
                ],
            ]
        );

        return [
            'items' => array_map( [ $this, 'find' ], wp_list_pluck( $query->posts, 'ID' ) ),
            'total' => (int) $query->found_posts,
        ];
    }

    /**
     * Store a new question.
     *
     * @since WEDOCS_SINCE
     *
     * @param BaseModel $model Question.
     *
     * @return int|\WP_Error Its ID.
     */
    public function create( BaseModel $model ): int|\WP_Error {
        $id = wp_insert_post( wp_slash( [ 'post_type' => Faq::POST_TYPE ] + $this->post_fields( $model ) ), true );

        return $this->save_rest( $id, $model );
    }

    /**
     * Write the values a question carries; the others stay as they are.
     *
     * @since WEDOCS_SINCE
     *
     * @param BaseModel $model Question with an ID.
     *
     * @return int|\WP_Error Its ID.
     */
    public function update( BaseModel $model ): int|\WP_Error {
        $id = wp_update_post( wp_slash( [ 'ID' => $model->get_id() ] + $this->post_fields( $model ) ), true );

        return $this->save_rest( $id, $model );
    }

    /**
     * Delete a question for good.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return bool
     */
    public function delete( int $id ): bool {
        return (bool) wp_delete_post( $id, true );
    }

    /**
     * Get the questions of several groups with one query.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $group_ids Term IDs.
     * @param array $args      Arguments of WP_Query: their order.
     * @param int   $limit     Most questions of a group, -1 for all.
     *
     * @return array<int, \WP_Post[]> By term ID. A question in two groups is in both.
     */
    public function by_group( array $group_ids, array $args, int $limit ): array {
        $groups = [];

        $faqs = get_posts(
            [
                'post_type'      => Faq::POST_TYPE,
                'posts_per_page' => -1,
                'tax_query'      => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                    [
                        'taxonomy' => FaqGroup::TAXONOMY,
                        'field'    => 'term_id',
                        'terms'    => $group_ids,
                    ],
                ],
            ] + $args
        );

        foreach ( $faqs as $faq ) {
            // Found in memory: the query has read them.
            foreach ( array_intersect( wp_list_pluck( (array) get_the_terms( $faq, FaqGroup::TAXONOMY ), 'term_id' ), $group_ids ) as $group_id ) {
                $groups[ $group_id ][] = $faq;
            }
        }

        return $limit > 0 ? array_map( static fn( $posts ) => array_slice( $posts, 0, $limit ), $groups ) : $groups;
    }

    /**
     * Get the questions that a query of the site finds.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of WP_Query.
     *
     * @return \WP_Post[]
     */
    public function matches( array $args ): array {
        return get_posts( $args );
    }

    /**
     * Get the groups with questions that readers see, in the order of the site.
     *
     * @since WEDOCS_SINCE
     *
     * @param string[] $slugs Slugs, none for every group.
     *
     * @return \WP_Term[]
     */
    public function open_groups( array $slugs ): array {
        $terms = get_terms(
            [
                'taxonomy'   => FaqGroup::TAXONOMY,
                'hide_empty' => true,
            ] + ( $slugs ? [ 'slug' => $slugs ] : [] )
        );

        // WordPress deletes the row when it stores false, so an empty value can mean
        // "never set", which is open. A row that is there and empty closes the group.
        return array_filter(
            is_array( $terms ) ? $terms : [],
            static fn( $term ) => ! metadata_exists( 'term', $term->term_id, self::GROUP_META['active'] ) || get_term_meta( $term->term_id, self::GROUP_META['active'], true )
        );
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
    public function find_group( int $id ): ?FaqGroup {
        $term = get_term( $id, FaqGroup::TAXONOMY );

        return $term instanceof \WP_Term ? $this->to_group( $term ) : null;
    }

    /**
     * Get every group, empty ones too.
     *
     * @since WEDOCS_SINCE
     *
     * @return FaqGroup[] In the order of the site: Post_Types::sort_faq_groups_by_order() sorts them.
     */
    public function groups(): array {
        $terms = get_terms(
            [
                'taxonomy'   => FaqGroup::TAXONOMY,
                'hide_empty' => false,
            ]
        );

        if ( ! is_array( $terms ) ) {
            return [];
        }

        $icons = [];

        foreach ( $terms as $term ) {
            $icons[] = (int) get_term_meta( $term->term_id, self::GROUP_META['icon'], true );
        }

        _prime_post_caches( array_filter( $icons ), false, true );

        return array_map( [ $this, 'to_group' ], $terms );
    }

    /**
     * Put groups in the order of the site; those with the same position by their ID.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Term[] $terms Groups.
     *
     * @return \WP_Term[]
     */
    public function sort_groups( array $terms ): array {
        $place = static fn( $term ) => [ (int) get_term_meta( $term->term_id, self::GROUP_META['order'], true ), $term->term_id ];

        usort( $terms, static fn( $a, $b ) => $place( $a ) <=> $place( $b ) );

        return $terms;
    }

    /**
     * Store a new group.
     *
     * @since WEDOCS_SINCE
     *
     * @param FaqGroup $group Group.
     *
     * @return int|\WP_Error Its ID, or the error of WordPress: `term_exists` when the name is taken.
     */
    public function create_group( FaqGroup $group ) {
        $term = wp_insert_term( wp_slash( $group->get_name() ), FaqGroup::TAXONOMY );

        if ( is_wp_error( $term ) ) {
            return $term;
        }

        $this->save_group_meta( $term['term_id'], $group );

        return $term['term_id'];
    }

    /**
     * Write the values a group carries; the others stay as they are.
     *
     * @since WEDOCS_SINCE
     *
     * @param FaqGroup $group Group with an ID.
     *
     * @return int|\WP_Error Its ID.
     */
    public function update_group( FaqGroup $group ) {
        if ( null !== $group->get_prop( 'name' ) ) {
            $term = wp_update_term( $group->get_id(), FaqGroup::TAXONOMY, [ 'name' => wp_slash( $group->get_name() ) ] );

            if ( is_wp_error( $term ) ) {
                return $term;
            }
        }

        $this->save_group_meta( $group->get_id(), $group );

        return $group->get_id();
    }

    /**
     * Delete a group. Its questions stay.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Term ID.
     *
     * @return bool
     */
    public function delete_group( int $id ): bool {
        return true === wp_delete_term( $id, FaqGroup::TAXONOMY );
    }

    /**
     * Whether an attachment is a picture.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return bool
     */
    public function is_image( int $id ): bool {
        return wp_attachment_is_image( $id );
    }

    /**
     * A term as a group.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Term $term Term.
     *
     * @return FaqGroup
     */
    private function to_group( \WP_Term $term ): FaqGroup {
        $data = [];

        foreach ( self::GROUP_META as $name => $key ) {
            $data[ $name ] = get_term_meta( $term->term_id, $key, true );
        }

        return new FaqGroup(
            $term->term_id,
            $data + [
                // WordPress stores the name of a term escaped.
                'name'     => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
                'icon_url' => $data['icon'] ? (string) wp_get_attachment_image_url( (int) $data['icon'], 'thumbnail' ) : '',
            ]
        );
    }

    /**
     * Write the term meta a group carries.
     *
     * @since WEDOCS_SINCE
     *
     * @param int      $id    Term ID.
     * @param FaqGroup $group Group.
     *
     * @return void
     */
    private function save_group_meta( int $id, FaqGroup $group ): void {
        foreach ( array_intersect_key( $group->get_data(), self::GROUP_META ) as $name => $value ) {
            update_term_meta( $id, self::GROUP_META[ $name ], $value );
        }
    }

    /**
     * Get the post fields a question carries.
     *
     * @since WEDOCS_SINCE
     *
     * @param BaseModel $model Question.
     *
     * @return array<string, mixed>
     */
    private function post_fields( BaseModel $model ): array {
        $fields = [];

        foreach ( array_intersect_key( $model->get_data(), self::POST_FIELDS ) as $name => $value ) {
            $fields[ self::POST_FIELDS[ $name ] ] = $value;
        }

        return $fields;
    }

    /**
     * Write the groups and the meta a saved question carries.
     *
     * @since WEDOCS_SINCE
     *
     * @param int|\WP_Error $id    What saving the post answered.
     * @param BaseModel     $model Question.
     *
     * @return int|\WP_Error The same answer, or why the groups could not be saved.
     */
    private function save_rest( $id, BaseModel $model ) {
        if ( is_wp_error( $id ) ) {
            return $id;
        }

        if ( null !== $model->get_prop( 'open' ) ) {
            update_post_meta( $id, self::OPEN_META, $model->is_open() );
        }

        $groups = $model->get_prop( 'groups' );
        $saved  = null === $groups ? [] : wp_set_object_terms( $id, $groups, FaqGroup::TAXONOMY );

        return is_wp_error( $saved ) ? $saved : $id;
    }
}
