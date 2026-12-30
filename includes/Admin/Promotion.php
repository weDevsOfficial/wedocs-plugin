<?php

namespace WeDevs\WeDocs\Admin;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\Promotion as Promotions;

/**
 * Promotional offer class
 */
class Promotion implements Hookable {

	/**
	 * Promotions.
	 *
	 * @var Promotions
	 */
	private $promotions;

	/**
	 * Constructor.
	 *
	 * @since WEDOCS_SINCE Takes the service.
	 *
	 * @param Promotions $promotions Promotions.
	 */
	public function __construct( Promotions $promotions ) {
		$this->promotions = $promotions;
	}

	/**
	 * Add the service's actions and filters.
	 *
	 * @since WEDOCS_SINCE
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'wp_ajax_wedocs_dismiss_promotional_offer_notice', array( $this, 'dismiss_promotional_offer' ) );
		add_action( 'admin_notices', array( $this, 'promotional_offer' ) );
	}

	/**
	 * Promotional offer notice
	 *
	 * @since 2.1.11
	 *
	 * @return void
	 */
	public function promotional_offer() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$promos = $this->promotions->current();

		if ( ! $promos ) {
			return;
		}

		// Only on the dashboard and the doc tags page. The screens of weDocs show it themselves.
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->id, array( 'dashboard', 'edit-doc_tag' ), true ) ) {
			$this->generate_notice( $promos );
		}
	}

	/**
	 * Show admin notice
	 *
	 * @param array $args arguments for notice template.
	 *
	 * @return void
	 */
	public function generate_notice( $args ) {
		$option_name  = ! empty( $args['key'] ) ? $args['key'] : '';
		$content      = ! empty( $args['content'] ) ? $args['content'] : '';
		$title        = ! empty( $args['title'] ) ? $args['title'] : '';
		$action_url   = ! empty( $args['action_url'] ) ? $args['action_url'] : '';
		$action_title = ! empty( $args['action_title'] ) ? $args['action_title'] : '';
		?>
		<div class="notice notice-success wedocs-notice" id="wedocs-promotion-notice">
			<div class="wedocs-logo-wrapper">
				<img src="<?php echo esc_url( WEDOCS_LOGO_URL ); ?>" alt="weDocs Icon">
			</div>
			<div class="wedocs-notice-content-wrapper">
				<h3><?php echo esc_html( $title ); ?></h3>
				<p><b><?php echo esc_html( $content ); ?></b></p>
				<a href="<?php echo esc_url( $action_url ); ?>" class="button button-primary"><?php echo esc_html( $action_title ); ?></a>
			</div>
			<button type="button" class="notice-dismiss"><span class="screen-reader-text"><?php esc_attr_e( 'Dismiss this notice.', 'wedocs' ); ?></span></button>
		</div>
		<style>
			.wedocs-notice {
				position: relative;
				display: flex;
				padding: 0;
			}

			.wedocs-logo-wrapper {
				display: flex;
				margin-right: 20px;
			}
			.wedocs-notice-content-wrapper h3 {
				font-size: 1.3em;
				font-weight: 600;
				margin-top: 1em;
				margin-bottom: 0.5em;
			}

			@media screen and (max-width: 768px) {
				.wedocs-notice-content-wrapper {
					margin-top: 30px;
					padding-right: 5px;
				}

				.wedocs-logo-wrapper {
					height: auto !important;
				}

				.wedocs-notice-content-wrapper {
					margin: 0px !important;
				}
			}
		</style>

		<script type='text/javascript'>
			jQuery(function($) {
				$('body').on('click', '#wedocs-promotion-notice .notice-dismiss', function (e) {
					e.preventDefault();
					$('#wedocs-promotion-notice').remove();
					
					const data = {
						action   : 'wedocs_dismiss_promotional_offer_notice',
						_wpnonce : weDocsAdminScriptVars.nonce,
						dismissed: true,
						option_name: '<?php echo esc_html( $option_name ); ?>',
					};

					$.ajax({
						data,
						url      : weDocsAdminScriptVars.ajaxurl,
						type     : 'POST',
					});
				});
			});
		</script>
		<?php
	}

	/**
	 * Dismiss promotion notice
	 *
	 * @since 2.1.11
	 *
	 * @return void
	 */
	public function dismiss_promotional_offer() {
		if ( empty( $_POST['_wpnonce'] ) ) {
			wp_send_json_error( __( 'Unauthorized operation', 'wedocs' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized operation', 'wedocs' ) );
		}

		if ( isset( $_POST['_wpnonce'] ) && ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'wedocs-ajax' ) ) {
			wp_send_json_error( __( 'Unauthorized operation', 'wedocs' ) );
		}

		if ( ! empty( $_POST['dismissed'] ) ) {
			$offer_key = ! empty( $_POST['option_name'] ) ? sanitize_text_field( wp_unslash( $_POST['option_name'] ) ) : '';

			// Only the key of a promotion, never any other option.
			$this->promotions->hide( $offer_key );
		}
	}
}