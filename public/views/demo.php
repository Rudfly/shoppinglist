<?php
/**
 * Shoppinglist - Demo-Seite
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
    <title>Demo | Shoppinglist</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo esc_url( SL_PLUGIN_URL . 'public/css/style.css?v=' . SL_VERSION ); ?>">
</head>
<body class="sl-body sl-demo">
    <div class="sl-app">
        <!-- Demo Banner -->
        <div class="sl-demo-banner">
            <span>🎮 Demo-Modus – Daten werden nicht gespeichert</span>
            <a href="<?php echo esc_url( home_url( '/' . SL_SLUG ) ); ?>">Mehr erfahren</a>
        </div>

        <!-- Header -->
        <header class="sl-header">
            <div class="sl-header-top">
                <h1 class="sl-title">Demo-Einkaufsliste</h1>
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
                <input type="text" id="sl-person-input" class="sl-person-input" placeholder="Dein Name" maxlength="30" value="Demo-User">
            </div>
        </header>

        <!-- Items List -->
        <main class="sl-main">
            <div id="sl-items-container" class="sl-items-container">
                <!-- Demo Items -->
                <div class="sl-category-group" data-category="obst">
                    <div class="sl-category-header">
                        <span class="sl-category-icon">🍎</span>
                        <span class="sl-category-name">Obst</span>
                        <span class="sl-category-count">2</span>
                    </div>
                    <div class="sl-category-items">
                        <div class="sl-item" data-id="demo-1">
                            <button class="sl-item-check"></button>
                            <div class="sl-item-content">
                                <span class="sl-item-name">Äpfel</span>
                                <span class="sl-item-meta">1 kg · Mama</span>
                            </div>
                        </div>
                        <div class="sl-item" data-id="demo-2">
                            <button class="sl-item-check"></button>
                            <div class="sl-item-content">
                                <span class="sl-item-name">Bananen</span>
                                <span class="sl-item-meta">Bio · Papa</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sl-category-group" data-category="milchprodukte">
                    <div class="sl-category-header">
                        <span class="sl-category-icon">🥛</span>
                        <span class="sl-category-name">Milchprodukte</span>
                        <span class="sl-category-count">3</span>
                    </div>
                    <div class="sl-category-items">
                        <div class="sl-item" data-id="demo-3">
                            <button class="sl-item-check"></button>
                            <div class="sl-item-content">
                                <span class="sl-item-name">Milch</span>
                                <span class="sl-item-meta">2 Liter · Mama</span>
                            </div>
                        </div>
                        <div class="sl-item" data-id="demo-4">
                            <button class="sl-item-check"></button>
                            <div class="sl-item-content">
                                <span class="sl-item-name">Butter</span>
                            </div>
                        </div>
                        <div class="sl-item" data-id="demo-5">
                            <button class="sl-item-check"></button>
                            <div class="sl-item-content">
                                <span class="sl-item-name">Joghurt</span>
                                <span class="sl-item-meta">Natur · Lisa</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sl-category-group" data-category="backwaren">
                    <div class="sl-category-header">
                        <span class="sl-category-icon">🍞</span>
                        <span class="sl-category-name">Backwaren</span>
                        <span class="sl-category-count">1</span>
                    </div>
                    <div class="sl-category-items">
                        <div class="sl-item" data-id="demo-6">
                            <button class="sl-item-check"></button>
                            <div class="sl-item-content">
                                <span class="sl-item-name">Vollkornbrot</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Checked Items -->
            <div id="sl-checked-section" class="sl-checked-section">
                <button class="sl-checked-toggle" id="sl-checked-toggle">
                    <span class="sl-checked-toggle-text">Abgehakt (<span id="sl-checked-count">2</span>)</span>
                    <svg class="sl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
                <div id="sl-checked-items" class="sl-checked-items" style="display: none;">
                    <div class="sl-item sl-item-checked" data-id="demo-7">
                        <button class="sl-item-check checked"></button>
                        <div class="sl-item-content">
                            <span class="sl-item-name">Eier</span>
                            <span class="sl-item-meta">✓ von Papa</span>
                        </div>
                    </div>
                    <div class="sl-item sl-item-checked" data-id="demo-8">
                        <button class="sl-item-check checked"></button>
                        <div class="sl-item-content">
                            <span class="sl-item-name">Käse</span>
                            <span class="sl-item-meta">✓ von Mama</span>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Bottom Nav -->
        <nav class="sl-bottom-nav">
            <a href="#" class="sl-nav-item active">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    <path d="M9 14l2 2 4-4"></path>
                </svg>
                <span>Liste</span>
            </a>
            <a href="#" class="sl-nav-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                    <path d="M2 17l10 5 10-5"></path>
                    <path d="M2 12l10 5 10-5"></path>
                </svg>
                <span>Rezepte</span>
            </a>
            <a href="#" class="sl-nav-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span>Aktivität</span>
            </a>
        </nav>
    </div>

    <script>
    // Demo-spezifische Interaktionen
    document.addEventListener('DOMContentLoaded', function() {
        // Check-Buttons im Demo-Modus
        document.querySelectorAll('.sl-item-check').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const item = this.closest('.sl-item');
                item.classList.toggle('sl-item-checked');
                this.classList.toggle('checked');
            });
        });

        // Checked Section Toggle
        const checkedToggle = document.getElementById('sl-checked-toggle');
        const checkedItems = document.getElementById('sl-checked-items');

        if (checkedToggle && checkedItems) {
            checkedToggle.addEventListener('click', function() {
                const isVisible = checkedItems.style.display !== 'none';
                checkedItems.style.display = isVisible ? 'none' : 'block';
                checkedToggle.classList.toggle('open', !isVisible);
            });
        }

        // Quick Add Demo
        const addInput = document.getElementById('sl-add-input');
        const addBtn = document.getElementById('sl-add-btn');

        if (addInput && addBtn) {
            addBtn.addEventListener('click', function() {
                if (addInput.value.trim()) {
                    alert('Demo-Modus: "' + addInput.value + '" würde zur Liste hinzugefügt werden.');
                    addInput.value = '';
                }
            });

            addInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && addInput.value.trim()) {
                    alert('Demo-Modus: "' + addInput.value + '" würde zur Liste hinzugefügt werden.');
                    addInput.value = '';
                }
            });
        }
    });
    </script>
</body>
</html>
