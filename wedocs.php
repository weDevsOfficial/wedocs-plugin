<?php
/*
Plugin Name: weDocs
Plugin URI: https://wedocs.co/
Description: A documentation plugin for WordPress
Version: 3.0.0
Author: weDevs
Author URI: https://wedocs.co/?utm_source=wporg&utm_medium=banner&utm_campaign=author-uri
License: GPL2
Text Domain: wedocs
Domain Path: /languages
Requires at least: 6.6
Requires PHP: 8.0
*/

/*
 * Copyright (c) 2021 Tareq Hasan (email: tareq@wedevs.com). All rights reserved.
 *
 * Released under the GPL license
 * http://www.opensource.org/licenses/gpl-license.php
 *
 * This is an add-on for WordPress
 * http://wordpress.org/
 *
 * **********************************************************************
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
 * **********************************************************************
 */

// don't call the file directly
use Appsero\Client;
use WeDevs\WeDocs\Core\LegacyServices;
use WeDevs\WeDocs\Core\Plugin;
use WeDevs\WeDocs\Core\ProGuard;
use WeDevs\WeDocs\DependencyManagement\Providers\AdminServiceProvider;
use WeDevs\WeDocs\DependencyManagement\Providers\CoreServiceProvider;
use WeDevs\WeDocs\DependencyManagement\Providers\FrontendServiceProvider;
use WeDevs\WeDocs\DependencyManagement\Providers\LegacyServiceProvider;
use WeDevs\WeDocs\DependencyManagement\Providers\RestServiceProvider;
use WeDevs\WeDocs\DependencyManagement\Providers\StoreServiceProvider;
use WeDevs\WeDocs\ThirdParty\Packages\League\Container\Container;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * WordPress runs this file on whatever PHP the site has, so it must parse on
 * PHP older than WEDOCS_MIN_PHP. Keep newer syntax (typed properties, union
 * types, match, enums) out of this file; every other file loads after the
 * checks below.
 */
define( 'WEDOCS_MIN_PHP', '8.0' );
define( 'WEDOCS_MIN_WP', '6.6' );

// What weDocs Pro is built against. weDocs and Pro run only as a matching pair.
define( 'WEDOCS_PLATFORM_VERSION', '1.0' );

// The last release that changed a table of weDocs. Raise it with every such
// change: a site with an older one gets its tables updated in the admin.
define( 'WEDOCS_DB_VERSION', '3.0.0' );

/**
 * Check that the site runs the PHP and WordPress versions weDocs needs.
 *
 * Fails closed: below either version it queues an admin notice, switches the
 * plugin off on the next admin request and returns false, so that nothing
 * else of weDocs loads and the site keeps working.
 *
 * @since WEDOCS_SINCE
 *
 * @return bool
 */
function wedocs_check_environment() {
    global $wp_version;

    $php_ok = version_compare( PHP_VERSION, WEDOCS_MIN_PHP, '>=' );
    $wp_ok  = version_compare( $wp_version, WEDOCS_MIN_WP, '>=' );

    if ( $php_ok && $wp_ok ) {
        return true;
    }

    // The text is built inside the callback: translating at file load is too early.
    add_action(
        'admin_notices',
        function () use ( $php_ok ) {
            global $wp_version;

            if ( ! current_user_can( 'activate_plugins' ) ) {
                return;
            }

            $message = $php_ok
                ? sprintf(
                    /* translators: 1: required WordPress version, 2: current WordPress version. */
                    __( 'weDocs needs WordPress %1$s or newer, and this site runs WordPress %2$s. weDocs has been switched off so the rest of your site keeps working. Update WordPress, then activate weDocs again.', 'wedocs' ),
                    WEDOCS_MIN_WP,
                    $wp_version
                )
                : sprintf(
                    /* translators: 1: required PHP version, 2: current PHP version. */
                    __( 'weDocs needs PHP %1$s or newer, and this site runs PHP %2$s. weDocs has been switched off so the rest of your site keeps working. Ask your host to update PHP, then activate weDocs again.', 'wedocs' ),
                    WEDOCS_MIN_PHP,
                    PHP_VERSION
                );

            printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message ) );
        }
    );

    add_action(
        'admin_init',
        function () {
            // Left on until somebody who gets the notice is here: admin-ajax runs
            // this for visitors too, and a plugin that is off shows no notice.
            if ( wp_doing_ajax() || ! current_user_can( 'activate_plugins' ) ) {
                return;
            }

            deactivate_plugins( plugin_basename( __FILE__ ) );
        }
    );

    return false;
}

if ( ! wedocs_check_environment() ) {
    return;
}

// Checked before the require: a missing file would be a fatal error on every page.
if ( ! is_readable( __DIR__ . '/vendor/autoload.php' ) || ! is_readable( __DIR__ . '/lib/packages/league/container/src/Container.php' ) ) {
    add_action(
        'admin_notices',
        function () {
            if ( ! current_user_can( 'activate_plugins' ) ) {
                return;
            }

            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html__( 'weDocs could not start because some of its files are missing. Install weDocs again from the Plugins screen. If you installed it from the source code, run "composer install" in the plugin folder.', 'wedocs' )
            );
        }
    );

    return;
}

require_once __DIR__ . '/vendor/autoload.php';
// Loaded here, not through Composer's autoload.files: a tool that requires
// vendor/autoload.php before WordPress (vendor/bin/phpunit) would run the file
// too early, and Composer never includes it a second time.
require_once __DIR__ . '/includes/functions.php';
require_once plugin_dir_path(__FILE__) . 'assets/dist/blocks/helpers/block-styles.php';
// require_once __DIR__ . '/includes/captcha-config.php'; // todo add later

/*
 * WeDocs and wedocs() are declared inside a condition on purpose. PHP declares
 * the top-level classes and functions of a file when it compiles the file, even
 * if the file returns early, and weDocs Pro and themes read class_exists( 'WeDocs' )
 * or function_exists( 'wedocs' ) as "weDocs is running". Neither may exist when
 * a check above stopped the load.
 */
if ( ! class_exists( 'WeDocs', false ) ) :
/**
 * WeDocs class.
 *
 * @class WeDocs The class that holds the entire WeDocs plugin
 */
final class WeDocs {
    /**
     * Plugin version.
     *
     * @var string
     */
    const VERSION = '3.0.0';

    /**
     * The plugin url.
     *
     * @var string
     */
    public $plugin_url;

    /**
     * The plugin path.
     *
     * @var string
     */
    public $plugin_path;

    /**
     * The theme directory path.
     *
     * @var string
     */
    public $theme_dir_path;

    /**
     * The post type name.
     *
     * @var string
     */
    private $post_type = 'docs';

    /**
     * Class constructor.
     */
    private function __construct() {
        $this->define_constants();
        $this->init_actions();

        register_activation_hook( __FILE__, [ $this, 'activate' ] );

        $this->init_action_scheduler();
    }

    /**
     * Initializes the WeDocs() class.
     *
     * Checks for an existing WeDocs() instance
     * and if it doesn't find one, creates it.
     */
    public static function init() {
        static $instance = false;

        if ( ! $instance ) {
            $instance = new WeDocs();
        }

        return $instance;
    }

    /**
     * Define the required plugin constants
     *
     * @return void
     */
    public function define_constants() {
        define( 'WEDOCS_VERSION', self::VERSION );
        define( 'WEDOCS_FILE', __FILE__ );
        define( 'WEDOCS_PATH', __DIR__ );
        define( 'WEDOCS_URL', plugins_url( '', WEDOCS_FILE ) );
        define( 'WEDOCS_ASSETS', WEDOCS_URL . '/assets' );
        define( 'WEDOCS_PROMO_KEY', 'wedocs_promo_notices' );
        define( 'WEDOCS_PROMO_URL', 'https://raw.githubusercontent.com/weDevsOfficial/wedocs-util/refs/heads/master/promotion.json' );
        define( 'WEDOCS_LOGO_URL', WEDOCS_URL . '/assets/img/wedocs-icon-128x128.png' );
    }

    /**
     * Magic getter to bypass referencing plugin.
     *
     * @param $prop
     *
     * @return mixed
     */
    public function __get( $prop ) {
        $legacy = wedocs_get_container()->get( LegacyServices::class );

        if ( $legacy->has( $prop ) ) {
            return $legacy->get( $prop );
        }

        return $this->{$prop};
    }

    /**
     * Initialize the plugin.
     *
     * @return void
     */
    public function init_actions() {
        // Read at file load, as before. The hooks that were added here are now
        // added by the services of CoreServiceProvider, on the same hooks.
        $this->theme_dir_path = apply_filters( 'wedocs_theme_dir_path', 'wedocs/' );
    }

    /**
     * The plugin activation function.
     *
     * @since 1.3
     *
     * @return void
     */
    public function activate() {
        $installer = new WeDevs\WeDocs\Installer();
        $installer->run();

        // Set the redirect option to true when the plugin is activated.
        update_option( 'wedocs_activation_redirect', true );
    }

    /**
     * Initialize the classes.
     *
     * Kept for code that calls it directly. The classes are created by
     * LegacyServices, which also runs this on after_setup_theme.
     *
     * @since 1.4
     *
     * @return void
     */
    public function init_classes() {
        wedocs_get_container()->get( LegacyServices::class )->init_classes();
    }

    /**
     * Get the plugin url.
     *
     * @return string
     */
    public function plugin_url() {
        if ( $this->plugin_url ) {
            return $this->plugin_url;
        }

        return $this->plugin_url = untrailingslashit( plugins_url( '/', __FILE__ ) );
    }

    /**
     * Get the plugin path.
     *
     * @return string
     */
    public function plugin_path() {
        if ( $this->plugin_path ) {
            return $this->plugin_path;
        }

        return $this->plugin_path = untrailingslashit( plugin_dir_path( __FILE__ ) );
    }

    /**
     * Initialize action scheduler.
     *
     * @since 2.0.0
     *
     * @return void
     */
    public function init_action_scheduler() {
        require_once( __DIR__ . '/vendor/woocommerce/action-scheduler/action-scheduler.php' );
    }

    /**
     * Get the template path.
     *
     * @return string
     */
    public function template_path() {
        return $this->plugin_path() . '/templates/';
    }

    /**
     * Get the theme directory path.
     *
     * @return string
     */
    public function theme_dir_path() {
        return $this->theme_dir_path;
    }
} // WeDocs
endif;

/**
 * Get the weDocs dependency container.
 *
 * @since WEDOCS_SINCE
 *
 * @return Container
 */
function wedocs_get_container() {
    static $container = null;

    if ( null === $container ) {
        // Providers only declare what they can build; nothing is created here.
        $container = new Container();
        // register() binds everything now. Left to the container, a provider binds
        // on the first request for one of its own names, and the services of a
        // later provider would be missing from the list Plugin::boot() asks for.
        foreach ( [ new CoreServiceProvider(), new LegacyServiceProvider(), new StoreServiceProvider(), new RestServiceProvider(), new FrontendServiceProvider(), new AdminServiceProvider() ] as $provider ) {
            $container->addServiceProvider( $provider );
            $provider->register();
        }
    }

    return $container;
}

if ( ! function_exists( 'wedocs' ) ) :
/**
 * Initialize the plugin.
 *
 * @return \WeDocs
 */
function wedocs() {
    return WeDocs::init();
}
endif;

// kick it off
wedocs();

add_action( 'plugins_loaded', [ Plugin::instance(), 'boot' ] );

// Before any weDocs Pro boots, which every release does on plugins_loaded
// priority 10. A provider cannot add this hook: the services get their hooks
// in boot(), and WordPress loads Pro's file before this one.
add_action( 'plugins_loaded', [ ProGuard::class, 'stop_outdated_pro' ], 1 );


/**
 * Dequeue wedocs-pro-frontend-css on non-docs post types
 */
function dequeue_wedocs_pro_frontend_css() {
    // Check if we're not on a docs post type
    if ( ! is_singular( 'docs' ) && ! is_post_type_archive( 'docs' ) && ! is_tax( array( 'doc_category', 'doc_tag' ) ) ) {
        wp_dequeue_style( 'wedocs-pro-frontend-css' );
        wp_deregister_style( 'wedocs-pro-frontend-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'dequeue_wedocs_pro_frontend_css', 20 );


