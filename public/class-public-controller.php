<?php
/**
 * Shoppinglist Public Controller
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SL_Public_Controller {

    /**
     * Assets laden
     */
    private static function enqueue_assets() {
        wp_enqueue_style(
            'sl-public',
            SL_PLUGIN_URL . 'public/css/style.css',
            array(),
            SL_VERSION
        );

        wp_enqueue_script(
            'sl-app',
            SL_PLUGIN_URL . 'public/js/app.js',
            array(),
            SL_VERSION,
            array( 'in_footer' => true )
        );

        wp_localize_script( 'sl-app', 'SL_Config', array(
            'restUrl' => rest_url( 'shoppinglist/v1/' ),
            'nonce' => wp_create_nonce( 'wp_rest' ),
        ) );
    }

    /**
     * Einkaufsliste rendern
     */
    public static function render_list( $public_id ) {
        $list = SL_List_Service::get_by_public_id( $public_id );

        if ( ! $list ) {
            self::render_not_found();
            return;
        }

        // Nicht aktiviert -> Aktivierungsseite
        if ( $list['status'] !== 'active' ) {
            self::render_activation( $list );
            return;
        }

        $categories = SL_Database::get_categories();

        include SL_PLUGIN_DIR . 'public/views/list.php';
    }

    /**
     * Aktivierungsseite rendern
     */
    private static function render_activation( $list ) {
        // PIN-Verarbeitung
        if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['sl_activate'] ) ) {
            self::handle_activation( $list );
            return;
        }

        $diet_types = SL_Database::get_diet_types();
        include SL_PLUGIN_DIR . 'public/views/activation.php';
    }

    /**
     * Aktivierung verarbeiten
     */
    private static function handle_activation( $list ) {
        $pin = $_POST['pin'] ?? '';
        $pin_confirm = $_POST['pin_confirm'] ?? '';
        $name = sanitize_text_field( $_POST['list_name'] ?? '' );
        $diet_type = sanitize_text_field( $_POST['diet_type'] ?? 'all' );

        $error = null;

        // Validierung
        if ( strlen( $pin ) < 4 ) {
            $error = 'PIN muss mindestens 4 Zeichen haben.';
        } elseif ( $pin !== $pin_confirm ) {
            $error = 'PINs stimmen nicht überein.';
        }

        if ( $error ) {
            $diet_types = SL_Database::get_diet_types();
            include SL_PLUGIN_DIR . 'public/views/activation.php';
            return;
        }

        // Liste aktivieren
        SL_List_Service::activate( $list['id'], $pin, array(
            'name' => $name,
            'diet_type' => $diet_type,
        ) );

        // Zur Liste weiterleiten
        wp_redirect( home_url( '/' . SL_SLUG . '/' . $list['public_id'] ) );
        exit;
    }

    /**
     * Einstellungen rendern
     */
    public static function render_settings( $public_id ) {
        $list = SL_List_Service::get_by_public_id( $public_id );

        if ( ! $list || $list['status'] !== 'active' ) {
            self::render_not_found();
            return;
        }

        // PIN-Prüfung
        $pin_verified = self::check_pin_session( $list['id'] );

        if ( ! $pin_verified ) {
            if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['verify_pin'] ) ) {
                $entered_pin = $_POST['pin'] ?? '';

                if ( SL_List_Service::verify_pin( $list, $entered_pin ) ) {
                    $_SESSION['sl_pin_verified_' . $list['id']] = true;
                    $pin_verified = true;
                } else {
                    $pin_error = 'Falscher PIN';
                }
            }

            if ( ! $pin_verified ) {
                include SL_PLUGIN_DIR . 'public/views/pin-check.php';
                return;
            }
        }

        // Einstellungen speichern
        if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['save_settings'] ) ) {
            $name = sanitize_text_field( $_POST['list_name'] ?? '' );
            $diet_type = sanitize_text_field( $_POST['diet_type'] ?? 'all' );
            $plz = preg_replace( '/[^0-9]/', '', $_POST['plz'] ?? '' );

            SL_List_Service::update( $list['id'], array(
                'name' => $name,
                'diet_type' => $diet_type,
                'plz' => $plz,
            ) );

            // Rezepte neu generieren bei Änderung der Ernährungsart
            if ( $diet_type !== $list['diet_type'] ) {
                SL_Recipe_Service::refresh_daily_recipes( $list['id'], $diet_type );
            }

            $list = SL_List_Service::get_by_public_id( $public_id );
            $saved = true;
        }

        $diet_types = SL_Database::get_diet_types();
        include SL_PLUGIN_DIR . 'public/views/settings.php';
    }

    /**
     * Rezepte-Seite rendern
     */
    public static function render_recipes( $public_id ) {
        $list = SL_List_Service::get_by_public_id( $public_id );

        if ( ! $list || $list['status'] !== 'active' ) {
            self::render_not_found();
            return;
        }

        $recipes = SL_Recipe_Service::get_daily_recipes( $list['id'], $list['diet_type'] );
        $diet_types = SL_Database::get_diet_types();

        include SL_PLUGIN_DIR . 'public/views/recipes.php';
    }

    /**
     * Angebote-Seite rendern
     */
    public static function render_deals( $public_id ) {
        $list = SL_List_Service::get_by_public_id( $public_id );

        if ( ! $list || $list['status'] !== 'active' ) {
            self::render_not_found();
            return;
        }

        $deals = array();
        if ( ! empty( $list['plz'] ) ) {
            $deals = SL_Deals_Service::get_deals( $list['plz'] );
        }

        include SL_PLUGIN_DIR . 'public/views/deals.php';
    }

    /**
     * Demo-Seite
     */
    public static function render_demo() {
        $categories = SL_Database::get_categories();
        $is_demo = true;

        include SL_PLUGIN_DIR . 'public/views/demo.php';
    }

    /**
     * Info-Seite
     */
    public static function render_info() {
        include SL_PLUGIN_DIR . 'public/views/info.php';
    }

    /**
     * 404-Seite
     */
    private static function render_not_found() {
        status_header( 404 );
        include SL_PLUGIN_DIR . 'public/views/not-found.php';
    }

    /**
     * PIN-Session prüfen
     */
    private static function check_pin_session( $list_id ) {
        if ( ! session_id() ) {
            session_start();
        }

        return ! empty( $_SESSION['sl_pin_verified_' . $list_id] );
    }
}
