<?php
/**
 * Plugin Name: weDocs E2E Mail
 * Description: Keeps every mail in an option, where a spec reads it. None leaves the site.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'pre_wp_mail', function ( $sent, $mail ) {
    $mails   = get_option( 'wedocs_e2e_mails', array() );
    $mails[] = array_intersect_key( $mail, array_flip( array( 'to', 'subject', 'message', 'headers' ) ) );
    update_option( 'wedocs_e2e_mails', $mails, false );

    return true;
}, 10, 2 );
