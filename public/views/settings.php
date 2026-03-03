<?php
/**
 * Shoppinglist - Einstellungen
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
    <title>Einstellungen | <?php echo $list['name'] ? esc_html( $list['name'] ) : 'Shoppinglist'; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f5f5f7;
            min-height: 100vh;
            color: #1a1a2e;
        }

        .settings-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .settings-header a {
            color: white;
            text-decoration: none;
        }

        .settings-header h1 {
            color: white;
            font-size: 20px;
            font-weight: 600;
        }

        .settings-container {
            padding: 20px;
            max-width: 500px;
            margin: 0 auto;
        }

        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }

        .settings-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .settings-card h2 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 16px;
            color: #374151;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group:last-child {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            font-family: inherit;
            transition: all 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .diet-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .diet-option {
            position: relative;
        }

        .diet-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .diet-option label {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 14px 10px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }

        .diet-option input:checked + label {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }

        .diet-option label span.icon {
            font-size: 24px;
            margin-bottom: 4px;
        }

        .diet-option label span.text {
            font-size: 12px;
            font-weight: 500;
            color: #374151;
        }

        .save-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .save-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-item span:first-child {
            color: #6b7280;
        }

        .info-item span:last-child {
            font-weight: 500;
        }

        .info-item code {
            background: #f3f4f6;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 13px;
        }

        .footer-links {
            text-align: center;
            padding: 20px;
        }

        .footer-links a {
            color: #6b7280;
            text-decoration: none;
            font-size: 13px;
            margin: 0 10px;
        }
    </style>
</head>
<body>
    <header class="settings-header">
        <a href="<?php echo home_url( '/' . SL_SLUG . '/' . $list['public_id'] ); ?>">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
        </a>
        <h1>Einstellungen</h1>
    </header>

    <div class="settings-container">
        <?php if ( ! empty( $saved ) ) : ?>
            <div class="success-message">Einstellungen wurden gespeichert!</div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="save_settings" value="1">

            <div class="settings-card">
                <h2>Allgemein</h2>

                <div class="form-group">
                    <label for="list_name">Name der Liste</label>
                    <input type="text" id="list_name" name="list_name" value="<?php echo esc_attr( $list['name'] ); ?>" placeholder="z.B. Familie Müller" maxlength="100">
                </div>

                <div class="form-group">
                    <label for="plz">Postleitzahl</label>
                    <input type="text" id="plz" name="plz" value="<?php echo esc_attr( $list['plz'] ?? '' ); ?>" placeholder="z.B. 10115" maxlength="10" pattern="[0-9]{5}" inputmode="numeric">
                    <p style="font-size: 12px; color: #6b7280; margin-top: 6px;">Für regionale Angebote in deiner Nähe</p>
                </div>
            </div>

            <div class="settings-card">
                <h2>Ernährungspräferenz</h2>
                <p style="font-size: 13px; color: #6b7280; margin-bottom: 16px;">
                    Für passende Rezeptvorschläge
                </p>

                <div class="diet-grid">
                    <?php foreach ( $diet_types as $key => $diet ) : ?>
                        <div class="diet-option">
                            <input type="radio" name="diet_type" value="<?php echo esc_attr( $key ); ?>" id="diet_<?php echo esc_attr( $key ); ?>" <?php checked( $key, $list['diet_type'] ); ?>>
                            <label for="diet_<?php echo esc_attr( $key ); ?>">
                                <span class="icon"><?php echo $diet['icon']; ?></span>
                                <span class="text"><?php echo esc_html( $diet['label'] ); ?></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="save-btn">Speichern</button>
        </form>

        <div class="settings-card" style="margin-top: 20px;">
            <h2>Informationen</h2>

            <div class="info-item">
                <span>Listen-ID</span>
                <span><code><?php echo esc_html( $list['public_id'] ); ?></code></span>
            </div>
            <div class="info-item">
                <span>Aktiviert am</span>
                <span><?php echo $list['activated_at'] ? date_i18n( 'd.m.Y H:i', strtotime( $list['activated_at'] ) ) : '–'; ?></span>
            </div>
            <div class="info-item">
                <span>Letzte Aktivität</span>
                <span><?php echo $list['last_activity'] ? date_i18n( 'd.m.Y H:i', strtotime( $list['last_activity'] ) ) : '–'; ?></span>
            </div>
        </div>
    </div>

    <div class="footer-links">
        <a href="<?php echo esc_url( home_url( '/datenschutz' ) ); ?>">Datenschutz</a>
        <a href="<?php echo esc_url( home_url( '/impressum' ) ); ?>">Impressum</a>
    </div>
</body>
</html>
