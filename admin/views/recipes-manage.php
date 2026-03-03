<?php
/**
 * Shoppinglist Admin - Rezepte verwalten
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$meal_type_labels = array(
    'breakfast' => 'Frühstück',
    'lunch' => 'Mittagessen',
    'dinner' => 'Abendessen',
);
?>
<div class="wrap sl-admin">
    <h1>Rezepte verwalten</h1>

    <?php if ( isset( $_GET['added'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p>Rezept wurde hinzugefügt.</p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p>Rezept wurde gelöscht.</p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['error'] ) && $_GET['error'] === 'missing_title' ) : ?>
        <div class="notice notice-error is-dismissible">
            <p>Bitte gib einen Titel ein.</p>
        </div>
    <?php endif; ?>

    <div class="sl-recipes-grid">
        <div class="sl-recipes-list">
            <h2>Vorhandene Rezepte (<?php echo count( $recipes ); ?>)</h2>

            <?php foreach ( $meal_type_labels as $type => $label ) : ?>
                <h3><?php echo $label; ?></h3>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Titel</th>
                            <th>Ernährungsarten</th>
                            <th>Zubereitungszeit</th>
                            <th style="width: 80px;">Aktion</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $type_recipes = array_filter( $recipes, function( $r ) use ( $type ) {
                            return $r['meal_type'] === $type;
                        });
                        ?>
                        <?php if ( empty( $type_recipes ) ) : ?>
                            <tr>
                                <td colspan="4">Keine Rezepte für <?php echo $label; ?></td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $type_recipes as $recipe ) : ?>
                                <?php
                                $recipe_diets = json_decode( $recipe['diet_types'], true ) ?: array( 'all' );
                                $diet_labels = array_map( function( $d ) use ( $diet_types ) {
                                    return $diet_types[ $d ]['icon'] ?? '';
                                }, $recipe_diets );
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html( $recipe['title'] ); ?></strong>
                                        <?php if ( $recipe['description'] ) : ?>
                                            <br><small><?php echo esc_html( substr( $recipe['description'], 0, 80 ) ); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo implode( ' ', $diet_labels ); ?></td>
                                    <td><?php echo $recipe['prep_time']; ?> Min.</td>
                                    <td>
                                        <form method="post" action="<?php echo admin_url( 'admin-post.php' ); ?>" style="display: inline;" onsubmit="return confirm('Rezept wirklich löschen?');">
                                            <?php wp_nonce_field( 'sl_delete_recipe' ); ?>
                                            <input type="hidden" name="action" value="sl_delete_recipe">
                                            <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                                            <button type="submit" class="button button-small button-link-delete">×</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        </div>

        <div class="sl-recipe-form">
            <h2>Neues Rezept hinzufügen</h2>

            <form method="post" action="<?php echo admin_url( 'admin-post.php' ); ?>">
                <?php wp_nonce_field( 'sl_add_recipe' ); ?>
                <input type="hidden" name="action" value="sl_add_recipe">

                <table class="form-table">
                    <tr>
                        <th><label for="title">Titel *</label></th>
                        <td>
                            <input type="text" name="title" id="title" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="meal_type">Mahlzeit</label></th>
                        <td>
                            <select name="meal_type" id="meal_type">
                                <option value="breakfast">Frühstück</option>
                                <option value="lunch" selected>Mittagessen</option>
                                <option value="dinner">Abendessen</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th>Ernährungsarten</th>
                        <td>
                            <?php foreach ( $diet_types as $key => $diet ) : ?>
                                <label style="display: block; margin-bottom: 5px;">
                                    <input type="checkbox" name="diet_types[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, 'all' ); ?>>
                                    <?php echo $diet['icon']; ?> <?php echo esc_html( $diet['label'] ); ?>
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ingredients">Zutaten</label></th>
                        <td>
                            <textarea name="ingredients" id="ingredients" rows="5" class="large-text" placeholder="Eine Zutat pro Zeile"></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="description">Beschreibung</label></th>
                        <td>
                            <textarea name="description" id="description" rows="3" class="large-text"></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="prep_time">Zubereitungszeit</label></th>
                        <td>
                            <input type="number" name="prep_time" id="prep_time" value="30" min="0" class="small-text"> Minuten
                        </td>
                    </tr>
                    <tr>
                        <th><label for="external_url">Link zum Rezept</label></th>
                        <td>
                            <input type="url" name="external_url" id="external_url" class="regular-text" placeholder="https://">
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="submit" class="button button-primary">Rezept hinzufügen</button>
                </p>
            </form>
        </div>
    </div>
</div>
