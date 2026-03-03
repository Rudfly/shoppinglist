<?php
/**
 * Shoppinglist List Service
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SL_List_Service {

    /**
     * Eindeutige Public ID generieren
     */
    public static function generate_public_id() {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $id = '';

        for ( $i = 0; $i < 8; $i++ ) {
            $id .= $chars[ random_int( 0, strlen( $chars ) - 1 ) ];
        }

        // Prüfen ob ID bereits existiert
        global $wpdb;
        $table = SL_Database::get_lists_table();
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE public_id = %s",
            $id
        ) );

        if ( $exists ) {
            return self::generate_public_id();
        }

        return $id;
    }

    /**
     * Neue Liste erstellen
     */
    public static function create_list( $data = array() ) {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        $public_id = self::generate_public_id();

        $wpdb->insert( $table, array(
            'public_id' => $public_id,
            'name' => isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '',
            'diet_type' => isset( $data['diet_type'] ) ? sanitize_text_field( $data['diet_type'] ) : 'all',
            'status' => 'not_activated',
            'created_at' => current_time( 'mysql' ),
        ) );

        return $wpdb->insert_id ? $public_id : false;
    }

    /**
     * Bulk-Erstellung von Listen
     */
    public static function create_bulk( $count ) {
        $created = array();

        for ( $i = 0; $i < $count; $i++ ) {
            $public_id = self::create_list();
            if ( $public_id ) {
                $created[] = $public_id;
            }
        }

        return $created;
    }

    /**
     * Liste per Public ID laden
     */
    public static function get_by_public_id( $public_id ) {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM $table WHERE public_id = %s",
            $public_id
        ), ARRAY_A );
    }

    /**
     * Liste per ID laden
     */
    public static function get_by_id( $id ) {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $id
        ), ARRAY_A );
    }

    /**
     * Alle Listen laden
     */
    public static function get_all( $args = array() ) {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where[] = '(public_id LIKE %s OR name LIKE %s)';
            $search = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[] = $search;
            $values[] = $search;
        }

        $where_sql = implode( ' AND ', $where );
        $limit = isset( $args['limit'] ) ? (int) $args['limit'] : 100;

        $sql = "SELECT * FROM $table WHERE $where_sql ORDER BY created_at DESC LIMIT $limit";

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, $values );
        }

        return $wpdb->get_results( $sql, ARRAY_A );
    }

    /**
     * Liste aktivieren
     */
    public static function activate( $list_id, $pin, $name = '', $diet_type = 'all' ) {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        return $wpdb->update(
            $table,
            array(
                'pin_hash' => password_hash( $pin, PASSWORD_DEFAULT ),
                'status' => 'active',
                'name' => sanitize_text_field( $name ),
                'diet_type' => sanitize_text_field( $diet_type ),
                'activated_at' => current_time( 'mysql' ),
            ),
            array( 'id' => $list_id )
        );
    }

    /**
     * PIN verifizieren
     */
    public static function verify_pin( $list, $pin ) {
        if ( empty( $list['pin_hash'] ) ) {
            return false;
        }

        return password_verify( $pin, $list['pin_hash'] );
    }

    /**
     * Liste aktualisieren
     */
    public static function update( $list_id, $data ) {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        $update_data = array();

        if ( isset( $data['name'] ) ) {
            $update_data['name'] = sanitize_text_field( $data['name'] );
        }

        if ( isset( $data['diet_type'] ) ) {
            $update_data['diet_type'] = sanitize_text_field( $data['diet_type'] );
        }

        if ( isset( $data['plz'] ) ) {
            $update_data['plz'] = sanitize_text_field( $data['plz'] );
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        return $wpdb->update( $table, $update_data, array( 'id' => $list_id ) );
    }

    /**
     * Letzte Aktivität aktualisieren
     */
    public static function update_activity( $list_id ) {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        return $wpdb->update(
            $table,
            array( 'last_activity' => current_time( 'mysql' ) ),
            array( 'id' => $list_id )
        );
    }

    /**
     * Liste löschen
     */
    public static function delete( $list_id ) {
        global $wpdb;

        // Items löschen
        $items_table = SL_Database::get_items_table();
        $wpdb->delete( $items_table, array( 'list_id' => $list_id ) );

        // Activity löschen
        $activity_table = SL_Database::get_activity_table();
        $wpdb->delete( $activity_table, array( 'list_id' => $list_id ) );

        // Daily Recipes löschen
        $daily_table = SL_Database::get_daily_recipes_table();
        $wpdb->delete( $daily_table, array( 'list_id' => $list_id ) );

        // Liste löschen
        $table = SL_Database::get_lists_table();
        return $wpdb->delete( $table, array( 'id' => $list_id ) );
    }

    /**
     * Mehrere Listen löschen
     */
    public static function delete_bulk( $ids ) {
        foreach ( $ids as $id ) {
            self::delete( (int) $id );
        }
    }

    /**
     * Statistiken laden
     */
    public static function get_stats() {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        return array(
            'total' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ),
            'active' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'active'" ),
            'not_activated' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'not_activated'" ),
        );
    }

    /**
     * Listen für Export laden
     */
    public static function get_for_export( $ids = null ) {
        global $wpdb;
        $table = SL_Database::get_lists_table();

        if ( $ids && is_array( $ids ) ) {
            $ids = array_map( 'intval', $ids );
            $ids_sql = implode( ',', $ids );
            return $wpdb->get_results( "SELECT * FROM $table WHERE id IN ($ids_sql) ORDER BY created_at DESC", ARRAY_A );
        }

        return $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC", ARRAY_A );
    }

    /**
     * Demo-Liste laden
     */
    public static function get_demo_list() {
        return array(
            'id' => 0,
            'public_id' => 'DEMO',
            'name' => 'Familie Mustermann',
            'status' => 'active',
            'diet_type' => 'all',
        );
    }
}
