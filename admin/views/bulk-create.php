<?php
/**
 * Shoppinglist Admin - Bulk Create
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap sl-admin">
    <h1>Neue Listen erstellen</h1>

    <?php if ( isset( $_GET['error'] ) && $_GET['error'] === 'invalid_count' ) : ?>
        <div class="notice notice-error is-dismissible">
            <p>Ungültige Anzahl. Bitte wähle zwischen 1 und 100.</p>
        </div>
    <?php endif; ?>

    <div class="sl-create-card">
        <h2>Bulk-Erstellung</h2>
        <p>Erstelle mehrere neue Shoppinglist-Magnete auf einmal. Jede Liste erhält eine eindeutige Public ID.</p>

        <form method="post" action="<?php echo admin_url( 'admin-post.php' ); ?>">
            <?php wp_nonce_field( 'sl_bulk_create' ); ?>
            <input type="hidden" name="action" value="sl_bulk_create">

            <table class="form-table">
                <tr>
                    <th><label for="count">Anzahl Listen</label></th>
                    <td>
                        <input type="number" name="count" id="count" value="10" min="1" max="100" class="small-text" required>
                        <p class="description">Maximal 100 Listen pro Vorgang</p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" class="button button-primary button-large">Listen erstellen</button>
            </p>
        </form>
    </div>

    <div class="sl-info-card">
        <h3>So funktioniert's</h3>
        <ol>
            <li>Listen werden mit eindeutiger 8-stelliger Public ID erstellt</li>
            <li>Status ist zunächst "Nicht aktiviert"</li>
            <li>Kunde scannt NFC-Tag und gelangt zur Aktivierungsseite</li>
            <li>Nach PIN-Eingabe ist die Liste aktiv und einsatzbereit</li>
        </ol>

        <h3>URL-Struktur</h3>
        <p>Jede Liste ist unter folgender URL erreichbar:</p>
        <code><?php echo home_url( '/' . SL_SLUG . '/{public_id}' ); ?></code>
    </div>
</div>
