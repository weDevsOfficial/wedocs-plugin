<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\MigrationStore;

/**
 * Brings the docs of BetterDocs over: one doc, a section for each category and
 * the articles under them.
 *
 * It works in steps. What is left is read from the database at each of them, so
 * a run goes on where it stopped, whoever asks for the next step.
 *
 * @since WEDOCS_SINCE
 */
class Migration {

    /**
     * Sections and articles in one step: a request has to end in time on a slow server.
     *
     * @var int
     */
    const BATCH = 20;

    /**
     * Migration store.
     *
     * @var MigrationStore
     */
    private $store;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param MigrationStore $store Migration store.
     */
    public function __construct( MigrationStore $store ) {
        $this->store = $store;
    }

    /**
     * What there is to migrate, and how far it is.
     *
     * @since WEDOCS_SINCE
     *
     * @return array {
     *     @type string  $status     `unavailable` without BetterDocs, `empty` when it has nothing to bring
     *                               over, `ready`, `running` or `done`.
     *     @type string  $source     Name of the plugin the docs come from.
     *     @type array[] $categories What is left: `title` and number of `articles` of each category.
     *     @type int     $done       Sections and articles that are over.
     *     @type int     $total      Sections and articles in all.
     *     @type string  $parent     Title of the doc they go to, empty while there is none.
     * }
     */
    public function state(): array {
        $parent = $this->store->parent_id();
        $state  = [
            'status'     => $this->store->is_done() ? 'done' : 'unavailable',
            'source'     => 'BetterDocs',
            'categories' => [],
            'done'       => 0,
            'total'      => 0,
            'parent'     => $parent ? $this->plain( get_post_field( 'post_title', $parent, 'raw' ) ) : '',
        ];

        if ( ! $this->is_source_active() ) {
            return $state;
        }

        $without_section = false;

        foreach ( $this->store->categories() as $category ) {
            $pending = count( $category['pending'] ) + ( $category['section'] ? 0 : 1 );
            $all     = count( $category['articles'] ) + 1;

            $state['done']  += $all - $pending;
            $state['total'] += $all;

            if ( $pending ) {
                $without_section       = $without_section || ! $category['section'];
                $state['categories'][] = [
                    'title'    => $category['title'],
                    'articles' => count( $category['pending'] ),
                ];
            }
        }

        if ( $this->store->is_running() ) {
            $state['status'] = 'running';
        } elseif ( $without_section || ( $state['categories'] && ! $this->store->is_done() ) ) {
            $state['status'] = 'ready';
        } elseif ( ! $this->store->is_done() ) {
            $state['status'] = 'empty';
        }

        return $state;
    }

    /**
     * Start a migration.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $title Title of the doc that takes everything. Not used when an earlier run made it.
     *
     * @return array|\WP_Error See state(). A 409 when one runs, or there is nothing to migrate.
     */
    public function start( string $title ) {
        return $this->store->one_at_a_time(
            function () use ( $title ) {
                $status = $this->state()['status'];

                if ( 'running' === $status ) {
                    return new \WP_Error( 'wedocs_migration_running', __( 'A migration is running already.', 'wedocs' ), [ 'status' => 409 ] );
                }

                if ( 'ready' !== $status ) {
                    return new \WP_Error( 'wedocs_migration_not_ready', __( 'There is nothing to migrate.', 'wedocs' ), [ 'status' => 409 ] );
                }

                if ( ! $this->store->parent_id() ) {
                    $this->store->mute_source();

                    $title  = sanitize_text_field( $title );
                    $parent = $this->store->create_parent( '' === $title ? __( 'Untitled Docs', 'wedocs' ) : $title );

                    if ( is_wp_error( $parent ) ) {
                        return $this->failed( $title );
                    }
                }

                $this->store->start();

                return $this->state();
            }
        );
    }

    /**
     * Bring the next sections and articles over.
     *
     * @since WEDOCS_SINCE
     *
     * @return array|\WP_Error See state(). A 409 when no migration runs.
     */
    public function step() {
        return $this->store->one_at_a_time(
            function () {
                if ( ! $this->store->is_running() || ! $this->is_source_active() ) {
                    return new \WP_Error( 'wedocs_migration_not_running', __( 'No migration is running.', 'wedocs' ), [ 'status' => 409 ] );
                }

                $this->store->mute_source();

                $error = $this->move_batch();

                if ( $error ) {
                    return $error;
                }

                $state = $this->state();

                if ( $state['categories'] ) {
                    return $state;
                }

                $this->store->finish();
                $this->complete();
                wedocs_user_documentation_handling_capabilities();

                $state['status'] = 'done';

                return $state;
            }
        );
    }

    /**
     * Remember that everything is over, and turn BetterDocs off.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function complete(): void {
        if ( $this->is_source_on() ) {
            deactivate_plugins( [ 'betterdocs/betterdocs.php', 'betterdocs-pro/betterdocs-pro.php' ] );
        }

        $this->store->set_done();
    }

    /**
     * Whether the addresses of the docs are other ones since a migration. Says so once.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function has_new_addresses(): bool {
        return $this->store->take_new_addresses();
    }

    /**
     * Take the migration back when the doc that took everything is deleted: BetterDocs is asked again.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID of the deleted doc.
     *
     * @return void
     */
    public function forget( int $doc_id ): void {
        if ( $this->store->parent_id() === $doc_id ) {
            $this->store->forget();
        }
    }

    /**
     * There is a new category of BetterDocs: what was done is not done any more.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function reopen(): void {
        $this->store->set_needed();
    }

    /**
     * Whether BetterDocs runs on this site.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_source_active(): bool {
        return class_exists( '\WPDeveloper\BetterDocs\Plugin' ) && $this->is_source_on();
    }

    /**
     * Whether BetterDocs is among the active plugins, by its text domain: the free and the Pro one share it.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_source_on(): bool {
        // For the headers of the plugins, which a REST request does not load the code for.
        require_once ABSPATH . 'wp-admin/includes/plugin.php';

        foreach ( wedocs_active_plugins() as $plugin ) {
            if ( 'betterdocs' === sanitize_key( get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin )['TextDomain'] ?? '' ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Move as much as one step takes.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error|null What stopped it, null when nothing did.
     */
    private function move_batch(): ?\WP_Error {
        $left     = self::BATCH;
        $position = 0;

        foreach ( $this->store->categories() as $id => $category ) {
            $section = $category['section'];

            if ( ! $section ) {
                if ( --$left < 0 ) {
                    return null;
                }

                $section = $this->store->add_section( $id, sanitize_text_field( $category['title'] ), $position );

                if ( is_wp_error( $section ) ) {
                    return $this->failed( $category['title'] );
                }
            }

            foreach ( $category['pending'] as $index => $article ) {
                if ( --$left < 0 ) {
                    return null;
                }

                if ( is_wp_error( $this->store->move_article( $article, $section, $index ) ) ) {
                    return $this->failed( get_post_field( 'post_title', $article, 'raw' ) );
                }
            }

            ++$position;
        }

        return null;
    }

    /**
     * The error for a doc WordPress could not save. The migration can go on from there.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $title Its title.
     *
     * @return \WP_Error
     */
    private function failed( string $title ): \WP_Error {
        return new \WP_Error(
            'wedocs_migration_failed',
            /* translators: %s: title of a doc, a section or an article. */
            sprintf( __( '"%s" could not be saved. Please try again.', 'wedocs' ), $this->plain( $title ) ),
            [ 'status' => 500 ]
        );
    }

    /**
     * A title as text, for a client that escapes it itself.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $title Title.
     *
     * @return string
     */
    private function plain( string $title ): string {
        return html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' );
    }
}
