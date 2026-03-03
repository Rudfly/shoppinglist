<?php
/**
 * Shoppinglist - Hauptansicht
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo $list['name'] ? esc_html( $list['name'] ) . ' | ' : ''; ?>Shoppinglist</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo esc_url( SL_PLUGIN_URL . 'public/css/style.css?v=' . SL_VERSION ); ?>">
</head>
<body class="sl-body" data-public-id="<?php echo esc_attr( $list['public_id'] ); ?>">
    <div class="sl-app">
        <!-- Header -->
        <header class="sl-header">
            <div class="sl-header-top">
                <h1 class="sl-title">
                    <?php if ( $list['name'] ) : ?>
                        <?php echo esc_html( $list['name'] ); ?>
                    <?php else : ?>
                        Einkaufsliste
                    <?php endif; ?>
                </h1>
                <div class="sl-header-actions">
                    <button class="sl-icon-btn" id="sl-share-btn" title="Teilen">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="18" cy="5" r="3"></circle>
                            <circle cx="6" cy="12" r="3"></circle>
                            <circle cx="18" cy="19" r="3"></circle>
                            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                            <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                        </svg>
                    </button>
                    <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] . '/recipes' ); ?>" class="sl-icon-btn" title="Rezepte">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                            <path d="M2 17l10 5 10-5"></path>
                            <path d="M2 12l10 5 10-5"></path>
                        </svg>
                    </a>
                    <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] . '/settings' ); ?>" class="sl-icon-btn" title="Einstellungen">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Quick Add -->
            <div class="sl-quick-add">
                <input type="text" id="sl-add-input" placeholder="Artikel hinzufügen..." autocomplete="off">
                <button id="sl-add-btn" class="sl-add-btn">+</button>
            </div>

            <!-- Person Selection -->
            <div class="sl-person-bar">
                <span class="sl-person-label">Du bist:</span>
                <input type="text" id="sl-person-input" class="sl-person-input" placeholder="Dein Name" maxlength="30">
            </div>
        </header>

        <!-- Items List -->
        <main class="sl-main">
            <div id="sl-items-container" class="sl-items-container">
                <!-- Items werden per JavaScript geladen -->
                <div class="sl-loading">
                    <div class="sl-spinner"></div>
                    <p>Lade Einkaufsliste...</p>
                </div>
            </div>

            <!-- Checked Items -->
            <div id="sl-checked-section" class="sl-checked-section" style="display: none;">
                <button class="sl-checked-toggle" id="sl-checked-toggle">
                    <span class="sl-checked-toggle-text">Abgehakt (<span id="sl-checked-count">0</span>)</span>
                    <svg class="sl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
                <div id="sl-checked-items" class="sl-checked-items" style="display: none;"></div>
                <button id="sl-delete-checked" class="sl-delete-checked-btn" style="display: none;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    Alle abgehakten löschen
                </button>
            </div>
        </main>

        <!-- Activity Drawer -->
        <div id="sl-activity-drawer" class="sl-drawer">
            <div class="sl-drawer-header">
                <h2>Aktivitäten</h2>
                <button class="sl-drawer-close" id="sl-activity-close">&times;</button>
            </div>
            <div id="sl-activity-list" class="sl-activity-list">
                <!-- Aktivitäten werden per JavaScript geladen -->
            </div>
        </div>

        <!-- Share Modal -->
        <div id="sl-share-modal" class="sl-modal">
            <div class="sl-modal-content">
                <h2>Liste teilen</h2>
                <div class="sl-share-options">
                    <a id="sl-share-whatsapp" class="sl-share-btn sl-share-whatsapp" target="_blank">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                        WhatsApp
                    </a>
                    <button id="sl-share-copy" class="sl-share-btn sl-share-copy">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                        Link kopieren
                    </button>
                </div>
                <button class="sl-modal-close" id="sl-share-close">Schließen</button>
            </div>
        </div>

        <!-- Add Item Modal -->
        <div id="sl-add-modal" class="sl-modal">
            <div class="sl-modal-content sl-add-modal-content">
                <h2>Artikel hinzufügen</h2>
                <form id="sl-add-form">
                    <div class="sl-form-group">
                        <label for="sl-item-name">Artikel *</label>
                        <input type="text" id="sl-item-name" required>
                    </div>
                    <div class="sl-form-row">
                        <div class="sl-form-group">
                            <label for="sl-item-quantity">Menge</label>
                            <input type="text" id="sl-item-quantity" placeholder="z.B. 2 kg">
                        </div>
                        <div class="sl-form-group">
                            <label for="sl-item-category">Kategorie</label>
                            <select id="sl-item-category">
                                <?php foreach ( $categories as $key => $cat ) : ?>
                                    <option value="<?php echo esc_attr( $key ); ?>">
                                        <?php echo $cat['icon']; ?> <?php echo esc_html( $cat['label'] ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="sl-form-group">
                        <label for="sl-item-note">Notiz</label>
                        <input type="text" id="sl-item-note" placeholder="z.B. Bio">
                    </div>
                    <div class="sl-form-actions">
                        <button type="button" class="sl-btn-secondary" id="sl-add-cancel">Abbrechen</button>
                        <button type="submit" class="sl-btn-primary">Hinzufügen</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Nav -->
        <nav class="sl-bottom-nav">
            <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] ); ?>" class="sl-nav-item active">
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
            <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] . '/deals' ); ?>" class="sl-nav-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                    <line x1="7" y1="7" x2="7.01" y2="7"></line>
                </svg>
                <span>Angebote</span>
            </a>
            <button class="sl-nav-item" id="sl-activity-btn">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span>Aktivität</span>
            </button>
        </nav>
    </div>

    <script>
        var SL_Config = {
            restUrl: '<?php echo esc_js( rest_url( 'shoppinglist/v1/' ) ); ?>',
            nonce: '<?php echo esc_js( wp_create_nonce( 'wp_rest' ) ); ?>'
        };
    </script>
    <script src="<?php echo esc_url( SL_PLUGIN_URL . 'public/js/app.js?v=' . SL_VERSION ); ?>"></script>
</body>
</html>
