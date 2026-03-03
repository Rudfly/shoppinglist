<?php
/**
 * Shoppinglist - Angebote-Seite
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$store_icons = array(
    'rewe' => '🔴',
    'edeka' => '🟡',
    'aldi' => '🔵',
    'lidl' => '🟠',
    'kaufland' => '🟥',
    'penny' => '🟧',
    'netto' => '🟨',
    'dm' => '🟪',
    'rossmann' => '🟩',
    'globus' => '🟦',
    'default' => '🏪',
);
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Angebote | <?php echo $list['name'] ? esc_html( $list['name'] ) : 'Shoppinglist'; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo esc_url( SL_PLUGIN_URL . 'public/css/style.css?v=' . SL_VERSION ); ?>">
</head>
<body class="sl-body" data-public-id="<?php echo esc_attr( $list['public_id'] ); ?>">
    <div class="sl-app">
        <!-- Header -->
        <header class="sl-header sl-header-simple">
            <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] ); ?>" class="sl-back-link">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </a>
            <h1 class="sl-title">Aktuelle Angebote</h1>
            <div class="sl-header-right">
                <?php if ( ! empty( $list['plz'] ) ) : ?>
                    <span class="sl-plz-badge">📍 <?php echo esc_html( $list['plz'] ); ?></span>
                <?php endif; ?>
            </div>
        </header>

        <!-- Deals Content -->
        <main class="sl-main sl-deals-main">
            <?php if ( empty( $list['plz'] ) ) : ?>
                <div class="sl-deals-setup">
                    <div class="sl-setup-icon">📍</div>
                    <h2>PLZ für regionale Angebote</h2>
                    <p>Gib deine Postleitzahl in den Einstellungen ein, um Angebote aus deiner Region zu sehen.</p>
                    <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] . '/settings' ); ?>" class="sl-btn-primary">
                        Zu den Einstellungen
                    </a>
                </div>
            <?php elseif ( empty( $deals ) ) : ?>
                <div class="sl-deals-empty">
                    <div class="sl-empty-icon">📭</div>
                    <h2>Keine Angebote gefunden</h2>
                    <p>Aktuell sind keine Angebote für deine Region verfügbar. Versuche es später noch einmal.</p>
                    <button id="sl-refresh-deals" class="sl-refresh-btn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="23 4 23 10 17 10"></polyline>
                            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                        </svg>
                        Angebote aktualisieren
                    </button>
                </div>
            <?php else : ?>
                <p class="sl-deals-date">
                    Gültig ab <?php echo date_i18n( 'j. F Y' ); ?>
                </p>

                <?php
                // Angebote nach Store gruppieren
                $deals_by_store = array();
                foreach ( $deals as $deal ) {
                    $store = $deal['store'] ?? 'Sonstige';
                    if ( ! isset( $deals_by_store[ $store ] ) ) {
                        $deals_by_store[ $store ] = array();
                    }
                    $deals_by_store[ $store ][] = $deal;
                }
                ?>

                <?php foreach ( $deals_by_store as $store => $store_deals ) : ?>
                    <?php
                    $store_key = strtolower( $store );
                    $icon = $store_icons[ $store_key ] ?? $store_icons['default'];
                    ?>
                    <div class="sl-deal-store-section">
                        <div class="sl-deal-store-header">
                            <span class="sl-store-icon"><?php echo $icon; ?></span>
                            <span class="sl-store-name"><?php echo esc_html( $store ); ?></span>
                        </div>

                        <div class="sl-deals-grid">
                            <?php foreach ( $store_deals as $deal ) : ?>
                                <div class="sl-deal-card">
                                    <?php if ( ! empty( $deal['image'] ) ) : ?>
                                        <div class="sl-deal-image">
                                            <img src="<?php echo esc_url( $deal['image'] ); ?>" alt="<?php echo esc_attr( $deal['title'] ); ?>">
                                        </div>
                                    <?php endif; ?>

                                    <div class="sl-deal-content">
                                        <h3 class="sl-deal-title"><?php echo esc_html( $deal['title'] ); ?></h3>

                                        <?php if ( ! empty( $deal['description'] ) ) : ?>
                                            <p class="sl-deal-description"><?php echo esc_html( $deal['description'] ); ?></p>
                                        <?php endif; ?>

                                        <div class="sl-deal-price-row">
                                            <?php if ( ! empty( $deal['price'] ) ) : ?>
                                                <span class="sl-deal-price"><?php echo esc_html( $deal['price'] ); ?></span>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $deal['old_price'] ) ) : ?>
                                                <span class="sl-deal-old-price"><?php echo esc_html( $deal['old_price'] ); ?></span>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $deal['discount'] ) ) : ?>
                                                <span class="sl-deal-discount">-<?php echo esc_html( $deal['discount'] ); ?>%</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="sl-deal-actions">
                                            <button class="sl-add-deal-item" data-item="<?php echo esc_attr( $deal['title'] ); ?>">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                                </svg>
                                                Zur Liste
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <button id="sl-refresh-deals" class="sl-refresh-btn">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                    Angebote aktualisieren
                </button>
            <?php endif; ?>
        </main>

        <!-- Bottom Nav -->
        <nav class="sl-bottom-nav">
            <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] ); ?>" class="sl-nav-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    <path d="M9 14l2 2 4-4"></path>
                </svg>
                <span>Liste</span>
            </a>
            <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] . '/recipes' ); ?>" class="sl-nav-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                    <path d="M2 17l10 5 10-5"></path>
                    <path d="M2 12l10 5 10-5"></path>
                </svg>
                <span>Rezepte</span>
            </a>
            <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] . '/deals' ); ?>" class="sl-nav-item active">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                    <line x1="7" y1="7" x2="7.01" y2="7"></line>
                </svg>
                <span>Angebote</span>
            </a>
        </nav>
    </div>

    <!-- Toast -->
    <div id="sl-toast" class="sl-toast"></div>

    <script>
        var SL_Config = {
            restUrl: '<?php echo esc_js( rest_url( 'shoppinglist/v1/' ) ); ?>',
            nonce: '<?php echo esc_js( wp_create_nonce( 'wp_rest' ) ); ?>'
        };
    </script>
    <script src="<?php echo esc_url( SL_PLUGIN_URL . 'public/js/app.js?v=' . SL_VERSION ); ?>"></script>
</body>
</html>
