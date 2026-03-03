<?php
/**
 * Shoppinglist Admin - Listen-Übersicht
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap sl-admin">
    <h1>Shoppinglist - Listen</h1>

    <?php if ( isset( $_GET['created'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo absint( $_GET['created'] ); ?> Listen wurden erstellt.</p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p>Liste wurde gelöscht.</p>
        </div>
    <?php endif; ?>

    <div class="sl-stats-grid">
        <div class="sl-stat-card">
            <span class="sl-stat-icon">📋</span>
            <div class="sl-stat-content">
                <span class="sl-stat-number"><?php echo $stats['total']; ?></span>
                <span class="sl-stat-label">Gesamt Listen</span>
            </div>
        </div>
        <div class="sl-stat-card">
            <span class="sl-stat-icon">✅</span>
            <div class="sl-stat-content">
                <span class="sl-stat-number"><?php echo $stats['active']; ?></span>
                <span class="sl-stat-label">Aktiv</span>
            </div>
        </div>
        <div class="sl-stat-card">
            <span class="sl-stat-icon">⏳</span>
            <div class="sl-stat-content">
                <span class="sl-stat-number"><?php echo $stats['not_activated']; ?></span>
                <span class="sl-stat-label">Nicht aktiviert</span>
            </div>
        </div>
    </div>

    <div class="sl-table-actions">
        <a href="<?php echo admin_url( 'admin.php?page=shoppinglist-create' ); ?>" class="button button-primary">
            + Neue Listen erstellen
        </a>
    </div>

    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th style="width: 60px;">ID</th>
                <th>Public ID</th>
                <th>Name</th>
                <th>Status</th>
                <th>Ernährung</th>
                <th>Artikel</th>
                <th>Erstellt</th>
                <th>Letzte Aktivität</th>
                <th style="width: 150px;">Aktionen</th>
            </tr>
        </thead>
        <tbody>
            <?php if ( empty( $lists ) ) : ?>
                <tr>
                    <td colspan="9">Keine Listen vorhanden. <a href="<?php echo admin_url( 'admin.php?page=shoppinglist-create' ); ?>">Jetzt erstellen</a></td>
                </tr>
            <?php else : ?>
                <?php foreach ( $lists as $list ) : ?>
                    <?php
                    $item_count = SL_Item_Service::count_open( $list['id'] );
                    $diet_types = SL_Database::get_diet_types();
                    $diet_label = $diet_types[ $list['diet_type'] ]['label'] ?? 'Alles';
                    $diet_icon = $diet_types[ $list['diet_type'] ]['icon'] ?? '🍖';
                    ?>
                    <tr>
                        <td><?php echo $list['id']; ?></td>
                        <td>
                            <code><?php echo esc_html( $list['public_id'] ); ?></code>
                            <br>
                            <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] ); ?>" target="_blank" class="sl-link-small">
                                Öffnen →
                            </a>
                        </td>
                        <td>
                            <?php if ( $list['name'] ) : ?>
                                <?php echo esc_html( $list['name'] ); ?>
                            <?php else : ?>
                                <span class="sl-empty">–</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ( $list['status'] === 'active' ) : ?>
                                <span class="sl-badge sl-badge-success">Aktiv</span>
                            <?php else : ?>
                                <span class="sl-badge sl-badge-warning">Nicht aktiviert</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span title="<?php echo esc_attr( $diet_label ); ?>">
                                <?php echo $diet_icon; ?> <?php echo esc_html( $diet_label ); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo $item_count; ?> offen
                        </td>
                        <td>
                            <?php echo date_i18n( 'd.m.Y H:i', strtotime( $list['created_at'] ) ); ?>
                        </td>
                        <td>
                            <?php if ( $list['last_activity'] ) : ?>
                                <?php echo date_i18n( 'd.m.Y H:i', strtotime( $list['last_activity'] ) ); ?>
                            <?php else : ?>
                                <span class="sl-empty">–</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?php echo admin_url( 'admin-post.php' ); ?>" style="display: inline;" onsubmit="return confirm('Liste wirklich löschen? Alle Einträge werden gelöscht!');">
                                <?php wp_nonce_field( 'sl_delete_list' ); ?>
                                <input type="hidden" name="action" value="sl_delete_list">
                                <input type="hidden" name="list_id" value="<?php echo $list['id']; ?>">
                                <button type="submit" class="button button-small button-link-delete">Löschen</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
