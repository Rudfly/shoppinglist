<?php
/**
 * Shoppinglist Recipe Service
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SL_Recipe_Service {

    /**
     * Tagesrezepte für eine Liste laden
     */
    public static function get_daily_recipes( $list_id, $diet_type = 'all' ) {
        global $wpdb;

        $today = current_time( 'Y-m-d' );

        // Prüfen ob für heute schon Rezepte existieren
        $daily_table = SL_Database::get_daily_recipes_table();
        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM $daily_table WHERE list_id = %d AND date = %s",
            $list_id,
            $today
        ) );

        // Falls keine Rezepte für heute, neue generieren
        if ( ! $existing ) {
            self::generate_daily_recipes( $list_id, $diet_type );
        }

        // Rezepte laden
        $recipes_table = SL_Database::get_recipes_table();
        $sql = $wpdb->prepare(
            "SELECT r.*, dr.meal_type as daily_meal_type
             FROM $daily_table dr
             JOIN $recipes_table r ON dr.recipe_id = r.id
             WHERE dr.list_id = %d AND dr.date = %s
             ORDER BY FIELD(dr.meal_type, 'breakfast', 'lunch', 'dinner')",
            $list_id,
            $today
        );

        $recipes = $wpdb->get_results( $sql, ARRAY_A );

        // JSON-Felder dekodieren
        foreach ( $recipes as &$recipe ) {
            $recipe['diet_types'] = json_decode( $recipe['diet_types'], true ) ?: array();
            $recipe['ingredients'] = json_decode( $recipe['ingredients'], true ) ?: array();
        }

        return $recipes;
    }

    /**
     * Tagesrezepte generieren
     */
    private static function generate_daily_recipes( $list_id, $diet_type = 'all' ) {
        global $wpdb;

        $today = current_time( 'Y-m-d' );
        $recipes_table = SL_Database::get_recipes_table();
        $daily_table = SL_Database::get_daily_recipes_table();

        $meal_types = array( 'breakfast', 'lunch', 'dinner' );

        foreach ( $meal_types as $meal_type ) {
            // Zufälliges passendes Rezept finden
            $where_diet = "1=1";
            if ( $diet_type !== 'all' ) {
                $where_diet = "diet_types LIKE %s";
            }

            $sql = "SELECT id FROM $recipes_table WHERE meal_type = %s AND $where_diet ORDER BY RAND() LIMIT 1";

            if ( $diet_type !== 'all' ) {
                $recipe_id = $wpdb->get_var( $wpdb->prepare(
                    $sql,
                    $meal_type,
                    '%"' . $diet_type . '"%'
                ) );
            } else {
                $recipe_id = $wpdb->get_var( $wpdb->prepare(
                    $sql,
                    $meal_type
                ) );
            }

            if ( $recipe_id ) {
                $wpdb->replace( $daily_table, array(
                    'list_id' => $list_id,
                    'recipe_id' => $recipe_id,
                    'meal_type' => $meal_type,
                    'date' => $today,
                ) );
            }
        }
    }

    /**
     * Neue Tagesrezepte erzwingen
     */
    public static function refresh_daily_recipes( $list_id, $diet_type = 'all' ) {
        global $wpdb;

        $today = current_time( 'Y-m-d' );
        $daily_table = SL_Database::get_daily_recipes_table();

        // Alte Rezepte für heute löschen
        $wpdb->delete( $daily_table, array(
            'list_id' => $list_id,
            'date' => $today,
        ) );

        // Neue generieren
        self::generate_daily_recipes( $list_id, $diet_type );

        return self::get_daily_recipes( $list_id, $diet_type );
    }

    /**
     * Alle Rezepte laden
     */
    public static function get_all() {
        global $wpdb;
        $table = SL_Database::get_recipes_table();

        $recipes = $wpdb->get_results(
            "SELECT * FROM $table ORDER BY meal_type, title",
            ARRAY_A
        );

        foreach ( $recipes as &$recipe ) {
            $recipe['diet_types'] = json_decode( $recipe['diet_types'], true ) ?: array();
            $recipe['ingredients'] = json_decode( $recipe['ingredients'], true ) ?: array();
        }

        return $recipes;
    }

    /**
     * Rezept per ID laden
     */
    public static function get_by_id( $id ) {
        global $wpdb;
        $table = SL_Database::get_recipes_table();

        $recipe = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $id
        ), ARRAY_A );

        if ( $recipe ) {
            $recipe['diet_types'] = json_decode( $recipe['diet_types'], true ) ?: array();
            $recipe['ingredients'] = json_decode( $recipe['ingredients'], true ) ?: array();
        }

        return $recipe;
    }

    /**
     * Rezept erstellen
     */
    public static function create( $data ) {
        global $wpdb;
        $table = SL_Database::get_recipes_table();

        $wpdb->insert( $table, array(
            'title' => sanitize_text_field( $data['title'] ),
            'meal_type' => sanitize_text_field( $data['meal_type'] ),
            'diet_types' => wp_json_encode( $data['diet_types'] ?? array( 'all' ) ),
            'ingredients' => wp_json_encode( $data['ingredients'] ?? array() ),
            'description' => sanitize_textarea_field( $data['description'] ?? '' ),
            'external_url' => esc_url_raw( $data['external_url'] ?? '' ),
            'image_url' => esc_url_raw( $data['image_url'] ?? '' ),
            'prep_time' => (int) ( $data['prep_time'] ?? 0 ),
            'created_at' => current_time( 'mysql' ),
        ) );

        return $wpdb->insert_id;
    }

    /**
     * Rezept aktualisieren
     */
    public static function update( $id, $data ) {
        global $wpdb;
        $table = SL_Database::get_recipes_table();

        $update_data = array();

        if ( isset( $data['title'] ) ) {
            $update_data['title'] = sanitize_text_field( $data['title'] );
        }

        if ( isset( $data['meal_type'] ) ) {
            $update_data['meal_type'] = sanitize_text_field( $data['meal_type'] );
        }

        if ( isset( $data['diet_types'] ) ) {
            $update_data['diet_types'] = wp_json_encode( $data['diet_types'] );
        }

        if ( isset( $data['ingredients'] ) ) {
            $update_data['ingredients'] = wp_json_encode( $data['ingredients'] );
        }

        if ( isset( $data['description'] ) ) {
            $update_data['description'] = sanitize_textarea_field( $data['description'] );
        }

        if ( isset( $data['external_url'] ) ) {
            $update_data['external_url'] = esc_url_raw( $data['external_url'] );
        }

        if ( isset( $data['image_url'] ) ) {
            $update_data['image_url'] = esc_url_raw( $data['image_url'] );
        }

        if ( isset( $data['prep_time'] ) ) {
            $update_data['prep_time'] = (int) $data['prep_time'];
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        return $wpdb->update( $table, $update_data, array( 'id' => $id ) );
    }

    /**
     * Rezept löschen
     */
    public static function delete( $id ) {
        global $wpdb;

        // Aus daily_recipes entfernen
        $daily_table = SL_Database::get_daily_recipes_table();
        $wpdb->delete( $daily_table, array( 'recipe_id' => $id ) );

        // Rezept löschen
        $table = SL_Database::get_recipes_table();
        return $wpdb->delete( $table, array( 'id' => $id ) );
    }

    /**
     * Meal Type Label
     */
    public static function get_meal_type_label( $meal_type ) {
        $labels = array(
            'breakfast' => __( 'Frühstück', 'shoppinglist' ),
            'lunch' => __( 'Mittagessen', 'shoppinglist' ),
            'dinner' => __( 'Abendessen', 'shoppinglist' ),
        );

        return $labels[ $meal_type ] ?? $meal_type;
    }

    /**
     * Meal Type Icon
     */
    public static function get_meal_type_icon( $meal_type ) {
        $icons = array(
            'breakfast' => '🍳',
            'lunch' => '🍝',
            'dinner' => '🥗',
        );

        return $icons[ $meal_type ] ?? '🍽️';
    }

    /**
     * Demo-Rezepte
     */
    public static function get_demo_recipes() {
        return array(
            array(
                'id' => 1,
                'title' => 'Avocado-Toast mit Ei',
                'meal_type' => 'breakfast',
                'description' => 'Knuspriger Toast mit cremiger Avocado und pochiertem Ei.',
                'prep_time' => 15,
                'ingredients' => array( 'Brot', 'Avocado', 'Eier' ),
            ),
            array(
                'id' => 2,
                'title' => 'Pasta Primavera',
                'meal_type' => 'lunch',
                'description' => 'Bunte Gemüsepasta mit frischem Parmesan.',
                'prep_time' => 25,
                'ingredients' => array( 'Pasta', 'Gemüse', 'Parmesan' ),
            ),
            array(
                'id' => 3,
                'title' => 'Buddha Bowl',
                'meal_type' => 'dinner',
                'description' => 'Bunte Bowl mit Quinoa, Gemüse und Hummus.',
                'prep_time' => 20,
                'ingredients' => array( 'Quinoa', 'Gemüse', 'Hummus' ),
            ),
        );
    }

    /**
     * Alte tägliche Rezepte aufräumen (älter als 7 Tage)
     */
    public static function cleanup_old_daily_recipes() {
        global $wpdb;
        $table = SL_Database::get_daily_recipes_table();

        $wpdb->query(
            "DELETE FROM $table WHERE date < DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
        );
    }
}
