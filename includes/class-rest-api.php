<?php
/**
 * Shoppinglist REST API
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SL_REST_API {

    /**
     * Routes registrieren
     */
    public static function register_routes() {
        $namespace = 'shoppinglist/v1';

        // Items
        register_rest_route( $namespace, '/lists/(?P<public_id>[a-zA-Z0-9]+)/items', array(
            array(
                'methods' => 'GET',
                'callback' => array( __CLASS__, 'get_items' ),
                'permission_callback' => '__return_true',
            ),
            array(
                'methods' => 'POST',
                'callback' => array( __CLASS__, 'add_item' ),
                'permission_callback' => '__return_true',
            ),
        ) );

        // Single Item
        register_rest_route( $namespace, '/items/(?P<id>\d+)', array(
            array(
                'methods' => 'PATCH',
                'callback' => array( __CLASS__, 'update_item' ),
                'permission_callback' => '__return_true',
            ),
            array(
                'methods' => 'DELETE',
                'callback' => array( __CLASS__, 'delete_item' ),
                'permission_callback' => '__return_true',
            ),
        ) );

        // Check/Uncheck Item
        register_rest_route( $namespace, '/items/(?P<id>\d+)/check', array(
            'methods' => 'POST',
            'callback' => array( __CLASS__, 'check_item' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $namespace, '/items/(?P<id>\d+)/uncheck', array(
            'methods' => 'POST',
            'callback' => array( __CLASS__, 'uncheck_item' ),
            'permission_callback' => '__return_true',
        ) );

        // Delete all checked items
        register_rest_route( $namespace, '/lists/(?P<public_id>[a-zA-Z0-9]+)/items/checked', array(
            'methods' => 'DELETE',
            'callback' => array( __CLASS__, 'delete_checked_items' ),
            'permission_callback' => '__return_true',
        ) );

        // Activity
        register_rest_route( $namespace, '/lists/(?P<public_id>[a-zA-Z0-9]+)/activity', array(
            'methods' => 'GET',
            'callback' => array( __CLASS__, 'get_activity' ),
            'permission_callback' => '__return_true',
        ) );

        // Daily Recipes
        register_rest_route( $namespace, '/lists/(?P<public_id>[a-zA-Z0-9]+)/recipes', array(
            'methods' => 'GET',
            'callback' => array( __CLASS__, 'get_recipes' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $namespace, '/lists/(?P<public_id>[a-zA-Z0-9]+)/recipes/refresh', array(
            'methods' => 'POST',
            'callback' => array( __CLASS__, 'refresh_recipes' ),
            'permission_callback' => '__return_true',
        ) );

        // Share Text
        register_rest_route( $namespace, '/lists/(?P<public_id>[a-zA-Z0-9]+)/share', array(
            'methods' => 'GET',
            'callback' => array( __CLASS__, 'get_share_text' ),
            'permission_callback' => '__return_true',
        ) );

        // Deals refresh
        register_rest_route( $namespace, '/lists/(?P<public_id>[a-zA-Z0-9]+)/deals/refresh', array(
            'methods' => 'POST',
            'callback' => array( __CLASS__, 'refresh_deals' ),
            'permission_callback' => '__return_true',
        ) );
    }

    /**
     * Liste validieren
     */
    private static function validate_list( $public_id ) {
        $list = SL_List_Service::get_by_public_id( $public_id );

        if ( ! $list ) {
            return new WP_Error( 'not_found', 'Liste nicht gefunden', array( 'status' => 404 ) );
        }

        if ( $list['status'] !== 'active' ) {
            return new WP_Error( 'not_active', 'Liste nicht aktiviert', array( 'status' => 403 ) );
        }

        return $list;
    }

    /**
     * Items laden
     */
    public static function get_items( $request ) {
        $list = self::validate_list( $request['public_id'] );

        if ( is_wp_error( $list ) ) {
            return $list;
        }

        $items = SL_Item_Service::get_by_list( $list['id'] );
        $categories = SL_Database::get_categories();

        return rest_ensure_response( array(
            'items' => $items,
            'categories' => $categories,
            'count_open' => SL_Item_Service::count_open( $list['id'] ),
        ) );
    }

    /**
     * Item hinzufügen
     */
    public static function add_item( $request ) {
        $list = self::validate_list( $request['public_id'] );

        if ( is_wp_error( $list ) ) {
            return $list;
        }

        $params = $request->get_json_params();

        if ( empty( $params['name'] ) ) {
            return new WP_Error( 'missing_name', 'Produktname erforderlich', array( 'status' => 400 ) );
        }

        $item_id = SL_Item_Service::add( $list['id'], array(
            'name' => $params['name'],
            'category' => $params['category'] ?? 'sonstiges',
            'quantity' => $params['quantity'] ?? '',
            'note' => $params['note'] ?? '',
            'added_by' => $params['added_by'] ?? '',
        ) );

        if ( ! $item_id ) {
            return new WP_Error( 'insert_failed', 'Fehler beim Hinzufügen', array( 'status' => 500 ) );
        }

        $item = SL_Item_Service::get_by_id( $item_id );

        return rest_ensure_response( array(
            'success' => true,
            'item' => $item,
        ) );
    }

    /**
     * Item aktualisieren
     */
    public static function update_item( $request ) {
        $item = SL_Item_Service::get_by_id( $request['id'] );

        if ( ! $item ) {
            return new WP_Error( 'not_found', 'Item nicht gefunden', array( 'status' => 404 ) );
        }

        $params = $request->get_json_params();

        SL_Item_Service::update( $item['id'], $params );

        $updated_item = SL_Item_Service::get_by_id( $item['id'] );

        return rest_ensure_response( array(
            'success' => true,
            'item' => $updated_item,
        ) );
    }

    /**
     * Item löschen
     */
    public static function delete_item( $request ) {
        $item = SL_Item_Service::get_by_id( $request['id'] );

        if ( ! $item ) {
            return new WP_Error( 'not_found', 'Item nicht gefunden', array( 'status' => 404 ) );
        }

        $params = $request->get_json_params();
        $person = $params['person'] ?? '';

        SL_Item_Service::delete( $item['id'], $person );

        return rest_ensure_response( array(
            'success' => true,
        ) );
    }

    /**
     * Item abhaken
     */
    public static function check_item( $request ) {
        $item = SL_Item_Service::get_by_id( $request['id'] );

        if ( ! $item ) {
            return new WP_Error( 'not_found', 'Item nicht gefunden', array( 'status' => 404 ) );
        }

        $params = $request->get_json_params();
        $person = $params['person'] ?? '';

        SL_Item_Service::check( $item['id'], $person );

        $updated_item = SL_Item_Service::get_by_id( $item['id'] );

        return rest_ensure_response( array(
            'success' => true,
            'item' => $updated_item,
        ) );
    }

    /**
     * Item Abhaken rückgängig
     */
    public static function uncheck_item( $request ) {
        $item = SL_Item_Service::get_by_id( $request['id'] );

        if ( ! $item ) {
            return new WP_Error( 'not_found', 'Item nicht gefunden', array( 'status' => 404 ) );
        }

        $params = $request->get_json_params();
        $person = $params['person'] ?? '';

        SL_Item_Service::uncheck( $item['id'], $person );

        $updated_item = SL_Item_Service::get_by_id( $item['id'] );

        return rest_ensure_response( array(
            'success' => true,
            'item' => $updated_item,
        ) );
    }

    /**
     * Alle abgehakten Items löschen
     */
    public static function delete_checked_items( $request ) {
        $list = self::validate_list( $request['public_id'] );

        if ( is_wp_error( $list ) ) {
            return $list;
        }

        $deleted = SL_Item_Service::delete_checked( $list['id'] );

        return rest_ensure_response( array(
            'success' => true,
            'deleted_count' => $deleted,
        ) );
    }

    /**
     * Aktivitäten laden
     */
    public static function get_activity( $request ) {
        $list = self::validate_list( $request['public_id'] );

        if ( is_wp_error( $list ) ) {
            return $list;
        }

        $activity = SL_Item_Service::get_activity( $list['id'], 20 );

        return rest_ensure_response( array(
            'activity' => $activity,
        ) );
    }

    /**
     * Tagesrezepte laden
     */
    public static function get_recipes( $request ) {
        $list = self::validate_list( $request['public_id'] );

        if ( is_wp_error( $list ) ) {
            return $list;
        }

        $recipes = SL_Recipe_Service::get_daily_recipes( $list['id'], $list['diet_type'] );

        return rest_ensure_response( array(
            'recipes' => $recipes,
            'date' => current_time( 'Y-m-d' ),
        ) );
    }

    /**
     * Neue Tagesrezepte generieren
     */
    public static function refresh_recipes( $request ) {
        $list = self::validate_list( $request['public_id'] );

        if ( is_wp_error( $list ) ) {
            return $list;
        }

        $recipes = SL_Recipe_Service::refresh_daily_recipes( $list['id'], $list['diet_type'] );

        return rest_ensure_response( array(
            'recipes' => $recipes,
            'date' => current_time( 'Y-m-d' ),
        ) );
    }

    /**
     * Share Text generieren
     */
    public static function get_share_text( $request ) {
        $list = self::validate_list( $request['public_id'] );

        if ( is_wp_error( $list ) ) {
            return $list;
        }

        $text = SL_Item_Service::get_as_text( $list['id'] );
        $url = home_url( '/' . SL_SLUG . '/' . $list['public_id'] );

        return rest_ensure_response( array(
            'text' => $text,
            'url' => $url,
            'whatsapp_url' => 'https://wa.me/?text=' . rawurlencode( $text . "\n" . $url ),
        ) );
    }

    /**
     * Angebote aktualisieren (Cache leeren)
     */
    public static function refresh_deals( $request ) {
        $list = self::validate_list( $request['public_id'] );

        if ( is_wp_error( $list ) ) {
            return $list;
        }

        if ( empty( $list['plz'] ) ) {
            return new WP_Error( 'no_plz', 'Keine PLZ hinterlegt', array( 'status' => 400 ) );
        }

        // Cache leeren und neue Deals laden
        $deals = SL_Deals_Service::get_deals( $list['plz'], true );

        return rest_ensure_response( array(
            'success' => true,
            'deals' => $deals,
        ) );
    }
}
