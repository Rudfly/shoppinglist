<?php
/**
 * Shoppinglist - Rezepte-Seite
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$meal_labels = array(
    'breakfast' => array( 'label' => 'Frühstück', 'icon' => '🌅' ),
    'lunch' => array( 'label' => 'Mittagessen', 'icon' => '☀️' ),
    'dinner' => array( 'label' => 'Abendessen', 'icon' => '🌙' ),
);
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rezepte des Tages | <?php echo $list['name'] ? esc_html( $list['name'] ) : 'Shoppinglist'; ?></title>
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
            <h1 class="sl-title">Rezepte des Tages</h1>
            <div class="sl-header-right">
                <?php
                $current_diet = $diet_types[ $list['diet_type'] ] ?? $diet_types['all'];
                ?>
                <span class="sl-diet-badge"><?php echo $current_diet['icon']; ?> <?php echo esc_html( $current_diet['label'] ); ?></span>
            </div>
        </header>

        <!-- Recipes Content -->
        <main class="sl-main sl-recipes-main">
            <p class="sl-recipes-date">
                Heute, <?php echo date_i18n( 'j. F Y' ); ?>
            </p>

            <?php foreach ( $meal_labels as $meal_type => $meal ) : ?>
                <?php
                $recipe = null;
                foreach ( $recipes as $r ) {
                    // Prüfe sowohl meal_type als auch daily_meal_type (falls aus JOIN)
                    $r_meal = $r['daily_meal_type'] ?? $r['meal_type'];
                    if ( $r_meal === $meal_type ) {
                        $recipe = $r;
                        break;
                    }
                }
                ?>
                <div class="sl-recipe-card" data-meal="<?php echo esc_attr( $meal_type ); ?>">
                    <div class="sl-recipe-header">
                        <span class="sl-recipe-meal-icon"><?php echo $meal['icon']; ?></span>
                        <span class="sl-recipe-meal-label"><?php echo esc_html( $meal['label'] ); ?></span>
                    </div>

                    <?php if ( $recipe ) : ?>
                        <h3 class="sl-recipe-title"><?php echo esc_html( $recipe['title'] ); ?></h3>

                        <?php if ( $recipe['description'] ) : ?>
                            <p class="sl-recipe-description"><?php echo esc_html( $recipe['description'] ); ?></p>
                        <?php endif; ?>

                        <div class="sl-recipe-meta">
                            <?php if ( $recipe['prep_time'] ) : ?>
                                <span class="sl-recipe-time">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                    <?php echo $recipe['prep_time']; ?> Min.
                                </span>
                            <?php endif; ?>

                            <?php if ( $recipe['external_url'] ) : ?>
                                <a href="<?php echo esc_url( $recipe['external_url'] ); ?>" class="sl-recipe-link" target="_blank">
                                    Zum Rezept →
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php
                        $ingredients = is_string( $recipe['ingredients'] ) ? json_decode( $recipe['ingredients'], true ) : $recipe['ingredients'];
                        if ( ! empty( $ingredients ) && is_array( $ingredients ) ) :
                        ?>
                            <div class="sl-recipe-ingredients">
                                <h4>Zutaten</h4>
                                <ul>
                                    <?php foreach ( $ingredients as $ingredient ) : ?>
                                        <li>
                                            <button class="sl-add-ingredient" data-ingredient="<?php echo esc_attr( $ingredient ); ?>">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                                </svg>
                                            </button>
                                            <?php echo esc_html( $ingredient ); ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    <?php else : ?>
                        <p class="sl-recipe-empty">Kein Rezept verfügbar</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <button id="sl-refresh-recipes" class="sl-refresh-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                </svg>
                Neue Vorschläge
            </button>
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
            <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] . '/recipes' ); ?>" class="sl-nav-item active">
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
