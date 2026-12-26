<?php
/**
 * Security regression tests: every address of one doc that is closed to the
 * reader, with the addresses that have names.
 *
 * @package WeDocs
 */

/**
 * A closed doc is published, but the one above it is not, or it is for Dokan vendors.
 */
class WeDocs_Security_Hidden_Doc_Addresses_Test extends WeDocs_Security_TestCase {

	/**
	 * A doc of each kind, and an open one.
	 */
	public function set_up() {
		parent::set_up();

		$this->set_permalink_structure( '/%postname%/' );
		// The change drops the addresses of post types.
		( new WeDevs\WeDocs\Post_Types() )->register_post_type();
		flush_rewrite_rules();

		$this->make_doc( 'PRIVATE', 'private', 0, [ 'post_name' => 'secret-parent' ] );
		$this->make_doc( 'BELOW', 'publish', $this->docs['PRIVATE'], [ 'post_name' => 'secret-child' ] );
		$this->make_vendor_doc( 'VENDOR', [ 'post_title' => 'VENDOR title' ] );
		$this->make_doc( 'VENDOR_ARTICLE', 'publish', $this->docs['VENDOR'] );
		$this->make_doc( 'OPEN' );

		// A doc made by another way than weDocs has no flag of its own.
		delete_post_meta( $this->docs['VENDOR_ARTICLE'], '_is_vendor_doc' );

		foreach ( $this->docs as $name => $id ) {
			self::factory()->comment->create( [ 'comment_post_ID' => $id, 'comment_content' => $name . '_COMMENT' ] );
		}
	}

	/**
	 * The addresses WordPress and weDocs have for one doc.
	 *
	 * @return array[]
	 */
	public function data_addresses() {
		return [
			'page'                 => [ '%s/' ],
			'feed of the comments' => [ '%s/?feed=rss2' ],
			'feed of the doc'      => [ '%s/?feed=rss2&withoutcomments=1' ],
			'atom feed'            => [ '%s/?feed=atom&withoutcomments=1' ],
			'feed with a name'     => [ '%s/feed/' ],
			'atom with a name'     => [ '%s/feed/atom/?withoutcomments=1' ],
			'embed'                => [ '%s/embed/' ],
			'embed by parameter'   => [ '%s/?embed=true' ],
			'markdown'             => [ '%s.md' ],
			'markdown and a feed'  => [ '%s.md?feed=rss2' ],
			'markdown, doc feed'   => [ '%s.md?feed=rss2&withoutcomments=1' ],
			'markdown and embed'   => [ '%s.md?embed=true' ],
			'by number'            => [ '/?post_type=docs&p=%d' ],
			'by number, feed'      => [ '/?post_type=docs&p=%d&feed=rss2' ],
		];
	}

	/**
	 * @dataProvider data_addresses
	 *
	 * @param string $address Address with a place for the permalink or the ID.
	 */
	public function test_no_address_of_a_closed_doc_shows_anything_of_it( $address ) {
		$feeds = 0;
		$count = static function () use ( &$feeds ) {
			++$feeds;
		};

		// WordPress loads the template of a feed once per process: a second one would seem empty.
		add_action( 'do_feed_rss2', $count );
		add_action( 'do_feed_atom', $count );

		foreach ( [ 'BELOW', 'VENDOR', 'VENDOR_ARTICLE' ] as $name ) {
			foreach ( [ 'guest', 'subscriber' ] as $role ) {
				$this->act_as( $role );

				$id     = $this->docs[ $name ];
				$url    = strpos( $address, '%d' ) ? home_url( sprintf( $address, $id ) ) : sprintf( $address, untrailingslashit( get_permalink( $id ) ) );
				$page   = $this->visit( $url );
				$target = redirect_canonical( $url, false );

				$this->assertSame( 404, $page['status'], "$role $name" );
				$this->assertSame( 0, $feeds, "$role $name: no feed is printed" );
				$this->assertSame( [ [], false, 0 ], [ $GLOBALS['wp_query']->posts, is_feed() || is_embed(), get_queried_object_id() ], "$role $name" );
				$this->assertStringNotContainsString( $name . '_BODY', $page['html'], "$role $name" );
				$this->assertStringNotContainsString( $name . '_COMMENT', $page['html'], "$role $name" );
				$this->assertStringNotContainsString( $name . ' title', $page['html'], "$role $name" );
				$this->assertStringNotContainsString( 'secret-parent', (string) $target, "$role $name" );
			}
		}
	}

	/**
	 * Another site asks for the title of a doc to embed. Nobody gets that of a
	 * closed one, as WordPress refuses a private post to everybody.
	 */
	public function test_the_title_of_a_closed_doc_is_not_given_to_other_sites() {
		foreach ( [ 'guest', 'administrator' ] as $role ) {
			$this->act_as( $role );

			foreach ( [ 'BELOW', 'VENDOR', 'VENDOR_ARTICLE' ] as $name ) {
				$response = $this->rest( 'GET', '/oembed/1.0/embed', [ 'url' => get_permalink( $this->docs[ $name ] ) ] );

				$this->assertSame( 404, $response->get_status(), "$role $name" );
				$this->assertStringNotContainsString( $name, $this->rest_result( $response )['text'], "$role $name" );
			}

			$open = $this->rest_result( $this->rest( 'GET', '/oembed/1.0/embed', [ 'url' => get_permalink( $this->docs['OPEN'] ) ] ) );

			$this->assertSame( [ 200, 'OPEN title' ], [ $open['status'], $open['data']['title'] ], $role );
		}
	}

	/**
	 * A doc names the ones next to it; one that is closed is passed over.
	 */
	public function test_a_doc_over_rest_does_not_name_a_closed_one_next_to_it() {
		$first = $this->make_doc( 'FIRST', 'publish', 0, [ 'menu_order' => 10 ] );
		$this->make_vendor_doc( 'BETWEEN', [ 'menu_order' => 11 ] );
		$last = $this->make_doc( 'LAST', 'publish', 0, [ 'menu_order' => 12 ] );

		foreach ( [
			'guest'  => [ $last, $first ],
			'editor' => [ $this->docs['BETWEEN'], $this->docs['BETWEEN'] ],
		] as $role => [ $next, $previous ] ) {
			$this->act_as( $role );

			$after  = $this->rest( 'GET', "/wp/v2/docs/$first" )->get_links()['next'][0];
			$before = $this->rest( 'GET', "/wp/v2/docs/$last" )->get_links()['prev'][0];

			$this->assertSame(
				[ rest_url( "/wp/v2/docs/$next" ), get_post( $next )->post_title, get_permalink( $next ) ],
				[ $after['href'], $after['attributes']['title'], $after['attributes']['link'] ],
				$role
			);
			$this->assertSame( rest_url( "/wp/v2/docs/$previous" ), $before['href'], $role );
			$this->assertArrayNotHasKey( 'next', $this->rest( 'GET', "/wp/v2/docs/$last" )->get_links(), $role );
		}
	}

	/**
	 * HEAD is GET without the body, and its status says whether there is such a doc.
	 */
	public function test_head_is_refused_like_get() {
		foreach ( [ 'BELOW', 'VENDOR', 'VENDOR_ARTICLE' ] as $name ) {
			$this->assertSame( 401, $this->rest( 'HEAD', '/wp/v2/docs/' . $this->docs[ $name ] )->get_status(), $name );
		}

		$this->assertSame( 200, $this->rest( 'HEAD', '/wp/v2/docs/' . $this->docs['OPEN'] )->get_status() );
	}

	/**
	 * A vendor reads a vendor doc on its own page, and finds it in no public list.
	 */
	public function test_a_vendor_opens_a_vendor_doc_and_finds_it_in_no_list() {
		get_userdata( $this->user_id( 'subscriber' ) )->add_cap( 'dokandar' );

		foreach ( [ 'subscriber', 'editor' ] as $role ) {
			$this->act_as( $role );

			foreach ( [ 'VENDOR', 'VENDOR_ARTICLE' ] as $name ) {
				$page = $this->visit( get_permalink( $this->docs[ $name ] ) );

				$this->assertSame( 200, $page['status'], "$role $name" );
				$this->assertStringContainsString( $name . '_BODY', $page['html'], "$role $name" );

				$this->go_to( untrailingslashit( get_permalink( $this->docs[ $name ] ) ) . '.md' );
				do_action( 'template_redirect' );
				$this->assertTrue( wedocs_get_container()->get( WeDevs\WeDocs\Frontend\MarkdownPages::class )->is_asked(), "$role $name as Markdown" );
			}
		}

		$this->act_as( 'subscriber' );

		$this->assertSame( 404, $this->visit( get_permalink( $this->docs['BELOW'] ) )['status'] );
		$this->assertNotContains( $this->docs['VENDOR'], $this->main_query_ids( home_url( '/?s=title' ) ) );
		$this->assertNotContains( $this->docs['VENDOR'], $this->main_query_ids( home_url( '/?post_type=docs' ) ) );
	}

	/**
	 * weDocs Pro answers `edit_docs` for the doc the page is about, and an editor
	 * may be one that only views it. They work on the docs all the same.
	 */
	public function test_who_reads_a_vendor_doc_does_not_hang_on_the_doc_of_the_page() {
		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) {
				$about = $args ? ( in_array( $cap, [ 'edit_post', 'edit_doc' ], true ) ? $args[0] : 0 ) : ( $GLOBALS['post']->ID ?? 0 );

				return in_array( $cap, [ 'edit_docs', 'edit_post', 'edit_doc' ], true ) && 'docs' === get_post_type( $about ? $about : -1 ) ? [ 'do_not_allow' ] : $caps;
			},
			10,
			4
		);

		$editor = $this->act_as( 'editor' );
		$access = wedocs_get_container()->get( WeDevs\WeDocs\Services\DocAccess::class );

		foreach ( [ null, $this->docs['VENDOR'], $this->docs['OPEN'] ] as $page ) {
			$GLOBALS['post'] = $page ? get_post( $page ) : null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

			$this->assertTrue( $access->can_read_vendor_doc( $this->docs['VENDOR'] ) );
			$this->assertTrue( $access->can_read_vendor_doc( $this->docs['VENDOR'], $editor ) );
			$this->assertFalse( $access->can_read_vendor_doc( $this->docs['VENDOR'], $this->user_id( 'author' ) ) );
		}

		$this->assertSame( 200, $this->visit( get_permalink( $this->docs['VENDOR'] ) )['status'] );
	}
}
