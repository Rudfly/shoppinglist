<?php
/**
 * Plugin Name: Shoppinglist
 * Description: NFC-Kühlschrankmagnet mit gemeinsamer Einkaufsliste und Rezept-Inspiration
 * Version: 1.0.0
 * Author: Bizzeee
 * Text Domain: shoppinglist
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Konstanten
define( 'SL_VERSION', '1.0.8' );
define( 'SL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SL_SLUG', 'shoppinglist' );

// Klassen laden
require_once SL_PLUGIN_DIR . 'includes/class-database.php';
require_once SL_PLUGIN_DIR . 'includes/class-list-service.php';
require_once SL_PLUGIN_DIR . 'includes/class-item-service.php';
require_once SL_PLUGIN_DIR . 'includes/class-recipe-service.php';
require_once SL_PLUGIN_DIR . 'includes/class-deals-service.php';

// Admin
if ( is_admin() ) {
    require_once SL_PLUGIN_DIR . 'admin/class-admin-controller.php';
    new SL_Admin_Controller();
}

// Public Controller
require_once SL_PLUGIN_DIR . 'public/class-public-controller.php';

// REST API
require_once SL_PLUGIN_DIR . 'includes/class-rest-api.php';

class Shoppinglist {

    public function __construct() {
        add_action( 'init', array( $this, 'add_rewrite_rules' ) );
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'handle_routes' ) );
        add_action( 'rest_api_init', array( 'SL_REST_API', 'register_routes' ) );

        // Datenbank-Update prüfen
        add_action( 'plugins_loaded', array( 'SL_Database', 'check_update' ) );
    }

    /**
     * Rewrite Rules hinzufügen
     */
    public function add_rewrite_rules() {
        // /shoppinglist/demo
        add_rewrite_rule(
            '^' . SL_SLUG . '/demo/?$',
            'index.php?sl_page=demo',
            'top'
        );

        // /shoppinglist/{public_id}
        add_rewrite_rule(
            '^' . SL_SLUG . '/([a-zA-Z0-9]+)/?$',
            'index.php?sl_page=list&sl_public_id=$matches[1]',
            'top'
        );

        // /shoppinglist/{public_id}/settings
        add_rewrite_rule(
            '^' . SL_SLUG . '/([a-zA-Z0-9]+)/settings/?$',
            'index.php?sl_page=settings&sl_public_id=$matches[1]',
            'top'
        );

        // /shoppinglist/{public_id}/recipes
        add_rewrite_rule(
            '^' . SL_SLUG . '/([a-zA-Z0-9]+)/recipes/?$',
            'index.php?sl_page=recipes&sl_public_id=$matches[1]',
            'top'
        );

        // /shoppinglist/{public_id}/deals
        add_rewrite_rule(
            '^' . SL_SLUG . '/([a-zA-Z0-9]+)/deals/?$',
            'index.php?sl_page=deals&sl_public_id=$matches[1]',
            'top'
        );

        // /shoppinglist (Info-Seite)
        add_rewrite_rule(
            '^' . SL_SLUG . '/?$',
            'index.php?sl_page=info',
            'top'
        );
    }

    /**
     * Query Vars registrieren
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'sl_page';
        $vars[] = 'sl_public_id';
        return $vars;
    }

    /**
     * Routes verarbeiten
     */
    public function handle_routes() {
        $page = get_query_var( 'sl_page' );

        if ( empty( $page ) ) {
            return;
        }

        $public_id = get_query_var( 'sl_public_id' );

        switch ( $page ) {
            case 'list':
                SL_Public_Controller::render_list( $public_id );
                exit;

            case 'settings':
                SL_Public_Controller::render_settings( $public_id );
                exit;

            case 'recipes':
                SL_Public_Controller::render_recipes( $public_id );
                exit;

            case 'deals':
                SL_Public_Controller::render_deals( $public_id );
                exit;

            case 'demo':
                SL_Public_Controller::render_demo();
                exit;

            case 'info':
                SL_Public_Controller::render_info();
                exit;
        }
    }
}

// Plugin initialisieren
new Shoppinglist();

// Aktivierung
register_activation_hook( __FILE__, function() {
    SL_Database::activate();

    $plugin = new Shoppinglist();
    $plugin->add_rewrite_rules();
    flush_rewrite_rules();
} );

// Deaktivierung
register_deactivation_hook( __FILE__, function() {
    flush_rewrite_rules();
} );
