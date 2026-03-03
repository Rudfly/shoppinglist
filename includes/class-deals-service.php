<?php
/**
 * Shoppinglist Deals Service
 *
 * Lädt Supermarkt-Angebote von marktguru.de API
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SL_Deals_Service {

    /**
     * Cache-Dauer in Sekunden (6 Stunden)
     */
    const CACHE_DURATION = 21600;

    /**
     * Marktguru API Base URL
     */
    const MARKTGURU_API = 'https://api.marktguru.de/api/v1/offers';

    /**
     * Supermärkte die wir abfragen
     */
    private static function get_stores() {
        return array(
            'rewe'     => 'REWE',
            'edeka'    => 'EDEKA',
            'aldi'     => 'ALDI',
            'lidl'     => 'Lidl',
            'kaufland' => 'Kaufland',
            'penny'    => 'Penny',
            'netto'    => 'Netto',
            'dm'       => 'dm',
            'rossmann' => 'Rossmann',
            'globus'   => 'Globus',
        );
    }

    /**
     * Angebote für eine PLZ abrufen
     */
    public static function get_deals( $plz, $force_refresh = false ) {
        if ( empty( $plz ) ) {
            return array();
        }

        $cache_key = 'sl_deals_' . sanitize_key( $plz );

        // Cache leeren wenn force_refresh
        if ( $force_refresh ) {
            delete_transient( $cache_key );
        }

        // Cache prüfen
        $cached = get_transient( $cache_key );

        if ( $cached !== false ) {
            return $cached;
        }

        // Deals von marktguru API abrufen
        $deals = self::fetch_deals_from_marktguru( $plz );

        // Fallback zu Demo-Daten wenn API fehlschlägt
        if ( empty( $deals ) ) {
            $deals = self::get_demo_deals();
        }

        // Cache setzen
        set_transient( $cache_key, $deals, self::CACHE_DURATION );

        return $deals;
    }

    /**
     * Angebote von marktguru.de API abrufen
     */
    private static function fetch_deals_from_marktguru( $plz ) {
        $all_deals = array();
        $stores = self::get_stores();

        // Allgemeine Angebote für die PLZ abrufen (ohne Suchbegriff)
        $url = 'https://api.marktguru.de/api/v1/offers?as=web&limit=100&offset=0&zipCode=' . urlencode( $plz );

        $response = wp_remote_get( $url, array(
            'timeout' => 15,
            'headers' => array(
                'Accept'          => 'application/json',
                'Accept-Language' => 'de-DE,de;q=0.9',
                'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            error_log( 'Marktguru API Error: ' . $response->get_error_message() );
            return array();
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( $status_code !== 200 ) {
            error_log( 'Marktguru API Status: ' . $status_code );
            return array();
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( empty( $data['results'] ) && empty( $data ) ) {
            error_log( 'Marktguru API: Keine Ergebnisse' );
            return array();
        }

        // Manchmal ist data direkt ein Array von Angeboten
        $offers = isset( $data['results'] ) ? $data['results'] : ( is_array( $data ) ? $data : array() );

        foreach ( $offers as $offer ) {
            if ( ! is_array( $offer ) ) {
                continue;
            }

            // Store-Name aus der API
            $advertiser_name = '';
            if ( isset( $offer['advertiser']['name'] ) ) {
                $advertiser_name = $offer['advertiser']['name'];
            } elseif ( isset( $offer['advertisers'] ) && is_array( $offer['advertisers'] ) ) {
                $advertiser_name = $offer['advertisers'][0]['name'] ?? '';
            }

            if ( empty( $advertiser_name ) ) {
                continue;
            }

            // Store-Name normalisieren
            $advertiser_lower = strtolower( $advertiser_name );
            $normalized_store = $advertiser_name;

            foreach ( $stores as $key => $name ) {
                if ( stripos( $advertiser_lower, $key ) !== false ) {
                    $normalized_store = $name;
                    break;
                }
            }

            // Titel extrahieren
            $title = '';
            if ( isset( $offer['product']['name'] ) ) {
                $title = $offer['product']['name'];
            } elseif ( isset( $offer['title'] ) ) {
                $title = $offer['title'];
            } elseif ( isset( $offer['name'] ) ) {
                $title = $offer['name'];
            }

            if ( empty( $title ) ) {
                continue;
            }

            $deal = array(
                'store'       => $normalized_store,
                'title'       => $title,
                'description' => $offer['description'] ?? '',
                'price'       => self::format_price( $offer['price'] ?? $offer['offerPrice'] ?? 0 ),
                'old_price'   => self::format_price( $offer['oldPrice'] ?? $offer['regularPrice'] ?? 0 ),
                'discount'    => $offer['discount'] ?? $offer['savingsPercentage'] ?? '',
                'image'       => $offer['imageUrl'] ?? $offer['image'] ?? '',
                'valid_from'  => $offer['validFrom'] ?? '',
                'valid_until' => $offer['validUntil'] ?? '',
            );

            $all_deals[] = $deal;
        }

        // Nach Store gruppieren und begrenzen (max 5 pro Store)
        $deals_by_store = array();
        foreach ( $all_deals as $deal ) {
            $store = $deal['store'];
            if ( ! isset( $deals_by_store[ $store ] ) ) {
                $deals_by_store[ $store ] = array();
            }
            if ( count( $deals_by_store[ $store ] ) < 5 ) {
                $deals_by_store[ $store ][] = $deal;
            }
        }

        // Flach machen
        $result = array();
        foreach ( $deals_by_store as $store_deals ) {
            $result = array_merge( $result, $store_deals );
        }

        return $result;
    }

    /**
     * Preis formatieren
     */
    private static function format_price( $price ) {
        if ( empty( $price ) || $price <= 0 ) {
            return '';
        }
        return number_format( (float) $price, 2, ',', '' ) . ' €';
    }

    /**
     * Cache für eine PLZ leeren
     */
    public static function clear_cache( $plz ) {
        $cache_key = 'sl_deals_' . sanitize_key( $plz );
        delete_transient( $cache_key );
    }

    /**
     * Demo-Angebote für Testzwecke
     */
    private static function get_demo_deals() {
        return array(
            // REWE
            array(
                'store' => 'REWE',
                'title' => 'Bio-Bananen',
                'description' => 'Aus fairem Handel, Klasse I',
                'price' => '1,49 €',
                'old_price' => '1,99 €',
                'discount' => '25',
                'image' => '',
            ),
            array(
                'store' => 'REWE',
                'title' => 'Ja! Vollmilch 3,5%',
                'description' => '1 Liter Packung',
                'price' => '0,99 €',
                'old_price' => '1,19 €',
                'discount' => '17',
                'image' => '',
            ),
            array(
                'store' => 'REWE',
                'title' => 'Hähnchenbrust',
                'description' => 'Frisch, 500g Packung',
                'price' => '4,99 €',
                'old_price' => '6,99 €',
                'discount' => '29',
                'image' => '',
            ),

            // EDEKA
            array(
                'store' => 'EDEKA',
                'title' => 'Nutella',
                'description' => '450g Glas',
                'price' => '2,99 €',
                'old_price' => '3,79 €',
                'discount' => '21',
                'image' => '',
            ),
            array(
                'store' => 'EDEKA',
                'title' => 'Italienischer Mozzarella',
                'description' => '125g, aus Kuhmilch',
                'price' => '0,89 €',
                'old_price' => '1,29 €',
                'discount' => '31',
                'image' => '',
            ),

            // ALDI
            array(
                'store' => 'ALDI',
                'title' => 'Lachs Filet',
                'description' => 'ASC-zertifiziert, 200g',
                'price' => '3,49 €',
                'old_price' => '4,49 €',
                'discount' => '22',
                'image' => '',
            ),
            array(
                'store' => 'ALDI',
                'title' => 'Toilettenpapier 10er Pack',
                'description' => '3-lagig, extra soft',
                'price' => '2,99 €',
                'old_price' => '3,99 €',
                'discount' => '25',
                'image' => '',
            ),

            // Lidl
            array(
                'store' => 'Lidl',
                'title' => 'Milbona Butter',
                'description' => 'Deutsche Markenbutter, 250g',
                'price' => '1,69 €',
                'old_price' => '2,19 €',
                'discount' => '23',
                'image' => '',
            ),
            array(
                'store' => 'Lidl',
                'title' => 'Coca-Cola 1,5L',
                'description' => 'Verschiedene Sorten',
                'price' => '0,99 €',
                'old_price' => '1,49 €',
                'discount' => '34',
                'image' => '',
            ),
            array(
                'store' => 'Lidl',
                'title' => 'Champignons',
                'description' => 'Weiß, 400g Schale',
                'price' => '1,29 €',
                'old_price' => '1,79 €',
                'discount' => '28',
                'image' => '',
            ),

            // Kaufland
            array(
                'store' => 'Kaufland',
                'title' => 'Schweineschnitzel',
                'description' => 'Aus der Oberschale, 1kg',
                'price' => '5,99 €',
                'old_price' => '7,99 €',
                'discount' => '25',
                'image' => '',
            ),
            array(
                'store' => 'Kaufland',
                'title' => 'Äpfel Elstar',
                'description' => 'Deutsche Ernte, 2kg Beutel',
                'price' => '2,49 €',
                'old_price' => '3,49 €',
                'discount' => '29',
                'image' => '',
            ),

            // Penny
            array(
                'store' => 'Penny',
                'title' => 'Rinderhackfleisch',
                'description' => 'Frisch, 500g',
                'price' => '3,49 €',
                'old_price' => '4,99 €',
                'discount' => '30',
                'image' => '',
            ),
            array(
                'store' => 'Penny',
                'title' => 'Gouda jung',
                'description' => 'Am Stück, 400g',
                'price' => '2,29 €',
                'old_price' => '2,99 €',
                'discount' => '23',
                'image' => '',
            ),

            // Netto
            array(
                'store' => 'Netto',
                'title' => 'Mineralwasser 6x1,5L',
                'description' => 'Medium oder Classic',
                'price' => '1,99 €',
                'old_price' => '2,99 €',
                'discount' => '33',
                'image' => '',
            ),
            array(
                'store' => 'Netto',
                'title' => 'Eier 10er Pack',
                'description' => 'Bodenhaltung, Größe M',
                'price' => '1,79 €',
                'old_price' => '2,29 €',
                'discount' => '22',
                'image' => '',
            ),

            // dm
            array(
                'store' => 'dm',
                'title' => 'Pampers Baby-Dry',
                'description' => 'Größe 4, 58 Stück',
                'price' => '12,95 €',
                'old_price' => '16,95 €',
                'discount' => '24',
                'image' => '',
            ),
            array(
                'store' => 'dm',
                'title' => 'Nivea Creme',
                'description' => '150ml Dose',
                'price' => '2,45 €',
                'old_price' => '3,25 €',
                'discount' => '25',
                'image' => '',
            ),

            // Rossmann
            array(
                'store' => 'Rossmann',
                'title' => 'Persil Waschmittel',
                'description' => 'Universal, 20 Waschladungen',
                'price' => '4,99 €',
                'old_price' => '6,99 €',
                'discount' => '29',
                'image' => '',
            ),
            array(
                'store' => 'Rossmann',
                'title' => 'Tempo Taschentücher',
                'description' => '30x10 Stück',
                'price' => '3,99 €',
                'old_price' => '5,49 €',
                'discount' => '27',
                'image' => '',
            ),

            // Real (jetzt Kaufland/Globus)
            array(
                'store' => 'Globus',
                'title' => 'Barilla Spaghetti',
                'description' => 'No. 5, 1kg',
                'price' => '1,29 €',
                'old_price' => '1,79 €',
                'discount' => '28',
                'image' => '',
            ),
            array(
                'store' => 'Globus',
                'title' => 'Philadelphia',
                'description' => 'Original, 175g',
                'price' => '1,49 €',
                'old_price' => '1,99 €',
                'discount' => '25',
                'image' => '',
            ),
        );
    }
}
