<?php
/**
 * Shoppinglist Item Service
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SL_Item_Service {

    /**
     * Item hinzufügen
     */
    public static function add( $list_id, $data ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        $name = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';

        if ( empty( $name ) ) {
            return false;
        }

        $wpdb->insert( $table, array(
            'list_id' => (int) $list_id,
            'name' => $name,
            'category' => isset( $data['category'] ) ? sanitize_text_field( $data['category'] ) : 'sonstiges',
            'quantity' => isset( $data['quantity'] ) ? sanitize_text_field( $data['quantity'] ) : '',
            'note' => isset( $data['note'] ) ? sanitize_text_field( $data['note'] ) : '',
            'added_by' => isset( $data['added_by'] ) ? sanitize_text_field( $data['added_by'] ) : '',
            'created_at' => current_time( 'mysql' ),
        ) );

        $item_id = $wpdb->insert_id;

        if ( $item_id ) {
            // Activity loggen
            self::log_activity( $list_id, $item_id, 'add', $name, $data['added_by'] ?? '' );

            // Letzte Aktivität aktualisieren
            SL_List_Service::update_activity( $list_id );
        }

        return $item_id;
    }

    /**
     * Item aktualisieren
     */
    public static function update( $item_id, $data ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        $update_data = array();

        if ( isset( $data['name'] ) ) {
            $update_data['name'] = sanitize_text_field( $data['name'] );
        }

        if ( isset( $data['category'] ) ) {
            $update_data['category'] = sanitize_text_field( $data['category'] );
        }

        if ( isset( $data['quantity'] ) ) {
            $update_data['quantity'] = sanitize_text_field( $data['quantity'] );
        }

        if ( isset( $data['note'] ) ) {
            $update_data['note'] = sanitize_text_field( $data['note'] );
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        return $wpdb->update( $table, $update_data, array( 'id' => $item_id ) );
    }

    /**
     * Item abhaken
     */
    public static function check( $item_id, $checked_by = '' ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        $item = self::get_by_id( $item_id );
        if ( ! $item ) {
            return false;
        }

        $result = $wpdb->update(
            $table,
            array(
                'checked' => 1,
                'checked_by' => sanitize_text_field( $checked_by ),
                'checked_at' => current_time( 'mysql' ),
            ),
            array( 'id' => $item_id )
        );

        if ( $result !== false ) {
            self::log_activity( $item['list_id'], $item_id, 'check', $item['name'], $checked_by );
            SL_List_Service::update_activity( $item['list_id'] );
        }

        return $result;
    }

    /**
     * Item Abhaken rückgängig
     */
    public static function uncheck( $item_id, $person = '' ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        $item = self::get_by_id( $item_id );
        if ( ! $item ) {
            return false;
        }

        $result = $wpdb->update(
            $table,
            array(
                'checked' => 0,
                'checked_by' => '',
                'checked_at' => null,
            ),
            array( 'id' => $item_id )
        );

        if ( $result !== false ) {
            self::log_activity( $item['list_id'], $item_id, 'uncheck', $item['name'], $person );
            SL_List_Service::update_activity( $item['list_id'] );
        }

        return $result;
    }

    /**
     * Item löschen
     */
    public static function delete( $item_id, $person = '' ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        $item = self::get_by_id( $item_id );
        if ( ! $item ) {
            return false;
        }

        $result = $wpdb->delete( $table, array( 'id' => $item_id ) );

        if ( $result ) {
            self::log_activity( $item['list_id'], null, 'delete', $item['name'], $person );
            SL_List_Service::update_activity( $item['list_id'] );
        }

        return $result;
    }

    /**
     * Item per ID laden
     */
    public static function get_by_id( $item_id ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        $item = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $item_id
        ), ARRAY_A );

        if ( $item ) {
            $item['checked'] = (int) $item['checked'];
        }

        return $item;
    }

    /**
     * Alle Items einer Liste laden
     */
    public static function get_by_list( $list_id, $include_checked = true ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        $where = 'list_id = %d';
        if ( ! $include_checked ) {
            $where .= ' AND checked = 0';
        }

        $items = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table WHERE $where ORDER BY checked ASC, category ASC, created_at DESC",
            $list_id
        ), ARRAY_A );

        // checked zu Integer konvertieren für konsistentes Verhalten
        foreach ( $items as &$item ) {
            $item['checked'] = (int) $item['checked'];
        }

        return $items;
    }

    /**
     * Items nach Kategorie gruppiert
     */
    public static function get_grouped_by_category( $list_id, $include_checked = true ) {
        $items = self::get_by_list( $list_id, $include_checked );
        $categories = SL_Database::get_categories();

        $grouped = array();

        foreach ( $categories as $key => $cat ) {
            $grouped[ $key ] = array(
                'label' => $cat['label'],
                'icon' => $cat['icon'],
                'items' => array(),
            );
        }

        foreach ( $items as $item ) {
            $cat = $item['category'];
            if ( ! isset( $grouped[ $cat ] ) ) {
                $cat = 'sonstiges';
            }
            $grouped[ $cat ]['items'][] = $item;
        }

        // Leere Kategorien entfernen
        foreach ( $grouped as $key => $cat ) {
            if ( empty( $cat['items'] ) ) {
                unset( $grouped[ $key ] );
            }
        }

        return $grouped;
    }

    /**
     * Anzahl offener Items
     */
    public static function count_open( $list_id ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE list_id = %d AND checked = 0",
            $list_id
        ) );
    }

    /**
     * Alle erledigten Items löschen
     */
    public static function delete_checked( $list_id ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        return $wpdb->query( $wpdb->prepare(
            "DELETE FROM $table WHERE list_id = %d AND checked = 1",
            $list_id
        ) );
    }

    /**
     * Alle Items einer Liste löschen
     */
    public static function delete_all( $list_id ) {
        global $wpdb;
        $table = SL_Database::get_items_table();

        return $wpdb->delete( $table, array( 'list_id' => $list_id ) );
    }

    /**
     * Activity loggen
     */
    private static function log_activity( $list_id, $item_id, $action, $item_name, $person ) {
        global $wpdb;
        $table = SL_Database::get_activity_table();

        $wpdb->insert( $table, array(
            'list_id' => (int) $list_id,
            'item_id' => $item_id,
            'action' => sanitize_text_field( $action ),
            'item_name' => sanitize_text_field( $item_name ),
            'person' => sanitize_text_field( $person ),
            'created_at' => current_time( 'mysql' ),
        ) );

        // Alte Activities löschen (nur letzte 50 behalten)
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM $table WHERE list_id = %d AND id NOT IN (
                SELECT id FROM (
                    SELECT id FROM $table WHERE list_id = %d ORDER BY created_at DESC LIMIT 50
                ) AS t
            )",
            $list_id,
            $list_id
        ) );
    }

    /**
     * Letzte Aktivitäten laden
     */
    public static function get_activity( $list_id, $limit = 10 ) {
        global $wpdb;
        $table = SL_Database::get_activity_table();

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table WHERE list_id = %d ORDER BY created_at DESC LIMIT %d",
            $list_id,
            $limit
        ), ARRAY_A );
    }

    /**
     * Items als Text für WhatsApp
     */
    public static function get_as_text( $list_id ) {
        $grouped = self::get_grouped_by_category( $list_id, false );
        $text = "🛒 Einkaufsliste\n\n";

        foreach ( $grouped as $cat ) {
            $text .= $cat['icon'] . ' ' . $cat['label'] . ":\n";

            foreach ( $cat['items'] as $item ) {
                $text .= '  • ' . $item['name'];
                if ( ! empty( $item['quantity'] ) ) {
                    $text .= ' (' . $item['quantity'] . ')';
                }
                $text .= "\n";
            }

            $text .= "\n";
        }

        return $text;
    }

    /**
     * Demo-Items
     */
    public static function get_demo_items() {
        return array(
            array(
                'id' => 1,
                'name' => 'Tomaten',
                'category' => 'gemuese',
                'quantity' => '500g',
                'added_by' => 'Max',
                'checked' => 0,
            ),
            array(
                'id' => 2,
                'name' => 'Gurken',
                'category' => 'gemuese',
                'quantity' => '2 Stück',
                'added_by' => 'Lisa',
                'checked' => 0,
            ),
            array(
                'id' => 3,
                'name' => 'Milch',
                'category' => 'milchprodukte',
                'quantity' => '1L',
                'added_by' => 'Max',
                'checked' => 0,
            ),
            array(
                'id' => 4,
                'name' => 'Käse',
                'category' => 'milchprodukte',
                'quantity' => '',
                'added_by' => 'Papa',
                'checked' => 1,
                'checked_by' => 'Lisa',
            ),
            array(
                'id' => 5,
                'name' => 'Brot',
                'category' => 'backwaren',
                'quantity' => '1 Laib',
                'added_by' => 'Mama',
                'checked' => 0,
            ),
        );
    }
}
