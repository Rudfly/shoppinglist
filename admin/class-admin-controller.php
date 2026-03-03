<?php
/**
 * Shoppinglist Admin Controller
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SL_Admin_Controller {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_post_sl_bulk_create', array( $this, 'handle_bulk_create' ) );
        add_action( 'admin_post_sl_delete_list', array( $this, 'handle_delete_list' ) );
        add_action( 'admin_post_sl_add_recipe', array( $this, 'handle_add_recipe' ) );
        add_action( 'admin_post_sl_delete_recipe', array( $this, 'handle_delete_recipe' ) );
    }

    /**
     * Admin-Menü hinzufügen
     */
    public function add_menu() {
        add_menu_page(
            'Shoppinglist',
            'Shoppinglist',
            'manage_options',
            'shoppinglist',
            array( $this, 'render_lists_page' ),
            'dashicons-cart',
            30
        );

        add_submenu_page(
            'shoppinglist',
            'Listen',
            'Listen',
            'manage_options',
            'shoppinglist',
            array( $this, 'render_lists_page' )
        );

        add_submenu_page(
            'shoppinglist',
            'Neue Listen erstellen',
            'Neue Listen',
            'manage_options',
            'shoppinglist-create',
            array( $this, 'render_create_page' )
        );

        add_submenu_page(
            'shoppinglist',
            'Rezepte verwalten',
            'Rezepte',
            'manage_options',
            'shoppinglist-recipes',
            array( $this, 'render_recipes_page' )
        );
    }

    /**
     * Assets laden
     */
    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'shoppinglist' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'sl-admin',
            SL_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            SL_VERSION
        );
    }

    /**
     * Listen-Übersicht
     */
    public function render_lists_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Keine Berechtigung' );
        }

        $lists = SL_List_Service::get_all();
        $stats = SL_List_Service::get_stats();

        include SL_PLUGIN_DIR . 'admin/views/lists-overview.php';
    }

    /**
     * Neue Listen erstellen
     */
    public function render_create_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Keine Berechtigung' );
        }

        include SL_PLUGIN_DIR . 'admin/views/bulk-create.php';
    }

    /**
     * Rezepte verwalten
     */
    public function render_recipes_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Keine Berechtigung' );
        }

        global $wpdb;
        $table = SL_Database::get_recipes_table();
        $recipes = $wpdb->get_results( "SELECT * FROM $table ORDER BY meal_type, title", ARRAY_A );
        $diet_types = SL_Database::get_diet_types();

        include SL_PLUGIN_DIR . 'admin/views/recipes-manage.php';
    }

    /**
     * Bulk-Erstellung verarbeiten
     */
    public function handle_bulk_create() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Keine Berechtigung' );
        }

        check_admin_referer( 'sl_bulk_create' );

        $count = isset( $_POST['count'] ) ? absint( $_POST['count'] ) : 0;

        if ( $count < 1 || $count > 100 ) {
            wp_redirect( admin_url( 'admin.php?page=shoppinglist-create&error=invalid_count' ) );
            exit;
        }

        $created = count( SL_List_Service::create_bulk( $count ) );

        wp_redirect( admin_url( 'admin.php?page=shoppinglist&created=' . $created ) );
        exit;
    }

    /**
     * Liste löschen
     */
    public function handle_delete_list() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Keine Berechtigung' );
        }

        check_admin_referer( 'sl_delete_list' );

        $id = isset( $_POST['list_id'] ) ? absint( $_POST['list_id'] ) : 0;

        if ( $id ) {
            SL_List_Service::delete( $id );
        }

        wp_redirect( admin_url( 'admin.php?page=shoppinglist&deleted=1' ) );
        exit;
    }

    /**
     * Rezept hinzufügen
     */
    public function handle_add_recipe() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Keine Berechtigung' );
        }

        check_admin_referer( 'sl_add_recipe' );

        global $wpdb;
        $table = SL_Database::get_recipes_table();

        $title = sanitize_text_field( $_POST['title'] ?? '' );
        $meal_type = sanitize_text_field( $_POST['meal_type'] ?? 'lunch' );
        $diet_types = isset( $_POST['diet_types'] ) ? array_map( 'sanitize_text_field', $_POST['diet_types'] ) : array( 'all' );
        $ingredients = sanitize_textarea_field( $_POST['ingredients'] ?? '' );
        $description = sanitize_textarea_field( $_POST['description'] ?? '' );
        $prep_time = absint( $_POST['prep_time'] ?? 0 );
        $external_url = esc_url_raw( $_POST['external_url'] ?? '' );

        if ( empty( $title ) ) {
            wp_redirect( admin_url( 'admin.php?page=shoppinglist-recipes&error=missing_title' ) );
            exit;
        }

        // Zutaten in Array konvertieren
        $ingredients_array = array_filter( array_map( 'trim', explode( "\n", $ingredients ) ) );

        $wpdb->insert( $table, array(
            'title' => $title,
            'meal_type' => $meal_type,
            'diet_types' => wp_json_encode( $diet_types ),
            'ingredients' => wp_json_encode( $ingredients_array ),
            'description' => $description,
            'prep_time' => $prep_time,
            'external_url' => $external_url,
        ) );

        wp_redirect( admin_url( 'admin.php?page=shoppinglist-recipes&added=1' ) );
        exit;
    }

    /**
     * Rezept löschen
     */
    public function handle_delete_recipe() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Keine Berechtigung' );
        }

        check_admin_referer( 'sl_delete_recipe' );

        $id = isset( $_POST['recipe_id'] ) ? absint( $_POST['recipe_id'] ) : 0;

        if ( $id ) {
            global $wpdb;
            $table = SL_Database::get_recipes_table();
            $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
        }

        wp_redirect( admin_url( 'admin.php?page=shoppinglist-recipes&deleted=1' ) );
        exit;
    }
}
