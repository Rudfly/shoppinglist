<?php
/**
 * Shoppinglist Database Handler
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SL_Database {

    /**
     * Tabellennamen
     */
    public static function get_lists_table() {
        global $wpdb;
        return $wpdb->prefix . 'sl_lists';
    }

    public static function get_items_table() {
        global $wpdb;
        return $wpdb->prefix . 'sl_items';
    }

    public static function get_activity_table() {
        global $wpdb;
        return $wpdb->prefix . 'sl_activity';
    }

    public static function get_recipes_table() {
        global $wpdb;
        return $wpdb->prefix . 'sl_recipes';
    }

    public static function get_daily_recipes_table() {
        global $wpdb;
        return $wpdb->prefix . 'sl_daily_recipes';
    }

    /**
     * Plugin aktivieren - Tabellen erstellen
     */
    public static function activate() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Listen-Tabelle (Magnete)
        $lists_table = self::get_lists_table();
        $lists_sql = "CREATE TABLE $lists_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            public_id VARCHAR(12) NOT NULL,
            pin_hash VARCHAR(255) DEFAULT '',
            status ENUM('not_activated', 'active') DEFAULT 'not_activated',
            name VARCHAR(100) DEFAULT '',
            diet_type VARCHAR(20) DEFAULT 'all',
            plz VARCHAR(10) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            activated_at DATETIME DEFAULT NULL,
            last_activity DATETIME DEFAULT NULL,

            PRIMARY KEY (id),
            UNIQUE KEY public_id (public_id),
            KEY status (status)
        ) $charset_collate;";

        // Items-Tabelle (Einträge)
        $items_table = self::get_items_table();
        $items_sql = "CREATE TABLE $items_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            list_id BIGINT(20) UNSIGNED NOT NULL,
            name VARCHAR(200) NOT NULL,
            category VARCHAR(50) DEFAULT 'sonstiges',
            quantity VARCHAR(50) DEFAULT '',
            note VARCHAR(255) DEFAULT '',
            added_by VARCHAR(50) DEFAULT '',
            checked TINYINT(1) DEFAULT 0,
            checked_by VARCHAR(50) DEFAULT '',
            checked_at DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            sort_order INT(11) DEFAULT 0,

            PRIMARY KEY (id),
            KEY list_id (list_id),
            KEY checked (checked),
            KEY category (category)
        ) $charset_collate;";

        // Activity-Tabelle (Änderungsverlauf)
        $activity_table = self::get_activity_table();
        $activity_sql = "CREATE TABLE $activity_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            list_id BIGINT(20) UNSIGNED NOT NULL,
            item_id BIGINT(20) UNSIGNED DEFAULT NULL,
            action VARCHAR(20) NOT NULL,
            item_name VARCHAR(200) DEFAULT '',
            person VARCHAR(50) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

            PRIMARY KEY (id),
            KEY list_id (list_id),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Rezepte-Tabelle
        $recipes_table = self::get_recipes_table();
        $recipes_sql = "CREATE TABLE $recipes_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(200) NOT NULL,
            meal_type ENUM('breakfast', 'lunch', 'dinner') NOT NULL,
            diet_types VARCHAR(100) DEFAULT '[\"all\"]',
            ingredients TEXT,
            description TEXT,
            external_url VARCHAR(500) DEFAULT '',
            image_url VARCHAR(500) DEFAULT '',
            prep_time INT(11) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

            PRIMARY KEY (id),
            KEY meal_type (meal_type)
        ) $charset_collate;";

        // Tägliche Rezepte pro Liste
        $daily_recipes_table = self::get_daily_recipes_table();
        $daily_recipes_sql = "CREATE TABLE $daily_recipes_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            list_id BIGINT(20) UNSIGNED NOT NULL,
            recipe_id BIGINT(20) UNSIGNED NOT NULL,
            meal_type ENUM('breakfast', 'lunch', 'dinner') NOT NULL,
            date DATE NOT NULL,

            PRIMARY KEY (id),
            UNIQUE KEY list_date_meal (list_id, date, meal_type),
            KEY date (date)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $lists_sql );
        dbDelta( $items_sql );
        dbDelta( $activity_sql );
        dbDelta( $recipes_sql );
        dbDelta( $daily_recipes_sql );

        // Standard-Rezepte einfügen falls leer
        self::insert_default_recipes();

        // Version speichern
        update_option( 'sl_db_version', SL_VERSION );
    }

    /**
     * Standard-Rezepte einfügen
     */
    private static function insert_default_recipes() {
        global $wpdb;
        $table = self::get_recipes_table();

        // Prüfen ob bereits Rezepte existieren
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM $table" );
        if ( $count > 0 ) {
            return;
        }

        $recipes = array(
            // Frühstück
            array(
                'title' => 'Avocado-Toast mit Ei',
                'meal_type' => 'breakfast',
                'diet_types' => '["all","vegetarian"]',
                'ingredients' => '["Brot","Avocado","Eier","Salz","Pfeffer"]',
                'description' => 'Knuspriger Toast mit cremiger Avocado und pochiertem Ei.',
                'prep_time' => 15,
            ),
            array(
                'title' => 'Overnight Oats mit Beeren',
                'meal_type' => 'breakfast',
                'diet_types' => '["all","vegetarian","vegan"]',
                'ingredients' => '["Haferflocken","Milch","Beeren","Honig","Chiasamen"]',
                'description' => 'Cremige Haferflocken über Nacht eingeweicht mit frischen Beeren.',
                'prep_time' => 5,
            ),
            array(
                'title' => 'Rührei mit Schnittlauch',
                'meal_type' => 'breakfast',
                'diet_types' => '["all","vegetarian","lowcarb"]',
                'ingredients' => '["Eier","Butter","Schnittlauch","Salz","Pfeffer"]',
                'description' => 'Fluffiges Rührei mit frischem Schnittlauch.',
                'prep_time' => 10,
            ),
            array(
                'title' => 'Müsli mit Joghurt',
                'meal_type' => 'breakfast',
                'diet_types' => '["all","vegetarian"]',
                'ingredients' => '["Müsli","Joghurt","Banane","Honig"]',
                'description' => 'Knuspriges Müsli mit cremigem Joghurt und frischer Banane.',
                'prep_time' => 5,
            ),
            array(
                'title' => 'Vegane Smoothie Bowl',
                'meal_type' => 'breakfast',
                'diet_types' => '["all","vegetarian","vegan"]',
                'ingredients' => '["Banane","Beeren","Hafermilch","Granola","Chiasamen"]',
                'description' => 'Cremige Smoothie Bowl mit knusprigem Topping.',
                'prep_time' => 10,
            ),

            // Mittagessen
            array(
                'title' => 'Pasta Primavera',
                'meal_type' => 'lunch',
                'diet_types' => '["all","vegetarian"]',
                'ingredients' => '["Pasta","Zucchini","Paprika","Tomaten","Parmesan","Knoblauch"]',
                'description' => 'Bunte Gemüsepasta mit frischem Parmesan.',
                'prep_time' => 25,
            ),
            array(
                'title' => 'Caesar Salad mit Hähnchen',
                'meal_type' => 'lunch',
                'diet_types' => '["all","lowcarb"]',
                'ingredients' => '["Römersalat","Hähnchenbrust","Parmesan","Croutons","Caesar-Dressing"]',
                'description' => 'Klassischer Caesar Salad mit gegrilltem Hähnchen.',
                'prep_time' => 20,
            ),
            array(
                'title' => 'Gemüse-Curry mit Reis',
                'meal_type' => 'lunch',
                'diet_types' => '["all","vegetarian","vegan"]',
                'ingredients' => '["Reis","Kokosmilch","Gemüse","Currypaste","Koriander"]',
                'description' => 'Cremiges Curry mit buntem Gemüse und Basmatireis.',
                'prep_time' => 30,
            ),
            array(
                'title' => 'Lachs mit Kartoffeln',
                'meal_type' => 'lunch',
                'diet_types' => '["all","pescetarian"]',
                'ingredients' => '["Lachs","Kartoffeln","Dill","Zitrone","Butter"]',
                'description' => 'Gebratener Lachs mit Dill-Kartoffeln.',
                'prep_time' => 35,
            ),
            array(
                'title' => 'Buddha Bowl',
                'meal_type' => 'lunch',
                'diet_types' => '["all","vegetarian","vegan"]',
                'ingredients' => '["Quinoa","Kichererbsen","Avocado","Rotkohl","Hummus"]',
                'description' => 'Bunte Bowl mit Quinoa, Gemüse und Hummus.',
                'prep_time' => 25,
            ),

            // Abendessen
            array(
                'title' => 'Spaghetti Bolognese',
                'meal_type' => 'dinner',
                'diet_types' => '["all"]',
                'ingredients' => '["Spaghetti","Hackfleisch","Tomaten","Zwiebeln","Karotten","Parmesan"]',
                'description' => 'Klassische Bolognese mit frischen Zutaten.',
                'prep_time' => 45,
            ),
            array(
                'title' => 'Gemüsepfanne mit Tofu',
                'meal_type' => 'dinner',
                'diet_types' => '["all","vegetarian","vegan"]',
                'ingredients' => '["Tofu","Paprika","Brokkoli","Sojasauce","Ingwer"]',
                'description' => 'Knackige Gemüsepfanne mit mariniertem Tofu.',
                'prep_time' => 25,
            ),
            array(
                'title' => 'Hähnchen-Geschnetzeltes',
                'meal_type' => 'dinner',
                'diet_types' => '["all","lowcarb"]',
                'ingredients' => '["Hähnchenbrust","Champignons","Sahne","Zwiebeln","Reis"]',
                'description' => 'Cremiges Geschnetzeltes mit Pilzen.',
                'prep_time' => 30,
            ),
            array(
                'title' => 'Ofengemüse mit Feta',
                'meal_type' => 'dinner',
                'diet_types' => '["all","vegetarian","lowcarb"]',
                'ingredients' => '["Zucchini","Paprika","Aubergine","Feta","Olivenöl","Kräuter"]',
                'description' => 'Mediterranes Ofengemüse mit cremigem Feta.',
                'prep_time' => 40,
            ),
            array(
                'title' => 'Fischstäbchen mit Kartoffelpüree',
                'meal_type' => 'dinner',
                'diet_types' => '["all","pescetarian"]',
                'ingredients' => '["Fischstäbchen","Kartoffeln","Butter","Milch","Erbsen"]',
                'description' => 'Knusprige Fischstäbchen mit cremigem Püree.',
                'prep_time' => 30,
            ),
        );

        foreach ( $recipes as $recipe ) {
            $wpdb->insert( $table, $recipe );
        }
    }

    /**
     * Datenbank-Update prüfen und ausführen
     */
    public static function check_update() {
        $current_version = get_option( 'sl_db_version', '0' );

        if ( version_compare( $current_version, SL_VERSION, '<' ) ) {
            self::activate();
        }
    }

    /**
     * Standard-Kategorien
     */
    public static function get_categories() {
        return array(
            'gemuese' => array(
                'label' => __( 'Gemüse', 'shoppinglist' ),
                'icon' => '🥬',
            ),
            'obst' => array(
                'label' => __( 'Obst', 'shoppinglist' ),
                'icon' => '🍎',
            ),
            'milchprodukte' => array(
                'label' => __( 'Milchprodukte', 'shoppinglist' ),
                'icon' => '🥛',
            ),
            'fleisch' => array(
                'label' => __( 'Fleisch & Fisch', 'shoppinglist' ),
                'icon' => '🥩',
            ),
            'backwaren' => array(
                'label' => __( 'Backwaren', 'shoppinglist' ),
                'icon' => '🍞',
            ),
            'vorraete' => array(
                'label' => __( 'Vorräte', 'shoppinglist' ),
                'icon' => '🥫',
            ),
            'tiefkuehl' => array(
                'label' => __( 'Tiefkühl', 'shoppinglist' ),
                'icon' => '🧊',
            ),
            'haushalt' => array(
                'label' => __( 'Haushalt', 'shoppinglist' ),
                'icon' => '🧴',
            ),
            'sonstiges' => array(
                'label' => __( 'Sonstiges', 'shoppinglist' ),
                'icon' => '📦',
            ),
        );
    }

    /**
     * Ernährungstypen
     */
    public static function get_diet_types() {
        return array(
            'all' => array(
                'label' => __( 'Alles', 'shoppinglist' ),
                'icon' => '🍖',
            ),
            'vegetarian' => array(
                'label' => __( 'Vegetarisch', 'shoppinglist' ),
                'icon' => '🥬',
            ),
            'vegan' => array(
                'label' => __( 'Vegan', 'shoppinglist' ),
                'icon' => '🌱',
            ),
            'pescetarian' => array(
                'label' => __( 'Pescetarisch', 'shoppinglist' ),
                'icon' => '🐟',
            ),
            'lowcarb' => array(
                'label' => __( 'Low-Carb', 'shoppinglist' ),
                'icon' => '🥩',
            ),
        );
    }
}
