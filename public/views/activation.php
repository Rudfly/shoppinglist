<?php
/**
 * Shoppinglist - Aktivierungsseite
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
    <title>Shoppinglist aktivieren | Bizzeee</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .activation-card {
            background: white;
            border-radius: 24px;
            padding: 40px 30px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .activation-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .activation-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 40px;
        }

        .activation-header h1 {
            font-size: 24px;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 8px;
        }

        .activation-header p {
            color: #6b7280;
            font-size: 14px;
        }

        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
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
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-hint {
            font-size: 12px;
            color: #9ca3af;
            margin-top: 6px;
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
            padding: 16px 12px;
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
            font-size: 28px;
            margin-bottom: 6px;
        }

        .diet-option label span.text {
            font-size: 12px;
            font-weight: 500;
            color: #374151;
        }

        .submit-btn {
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

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .footer-links {
            text-align: center;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }

        .footer-links a {
            color: #6b7280;
            text-decoration: none;
            font-size: 13px;
        }

        .footer-links a:hover {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="activation-card">
        <div class="activation-header">
            <div class="activation-icon">🛒</div>
            <h1>Shoppinglist aktivieren</h1>
            <p>Richte deinen Einkaufslisten-Magneten ein</p>
        </div>

        <?php if ( ! empty( $error ) ) : ?>
            <div class="error-message"><?php echo esc_html( $error ); ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="sl_activate" value="1">

            <div class="form-group">
                <label for="list_name">Name der Liste (optional)</label>
                <input type="text" id="list_name" name="list_name" placeholder="z.B. Familie Müller" maxlength="100">
                <p class="form-hint">Wird oben in der Liste angezeigt</p>
            </div>

            <div class="form-group">
                <label>Ernährungspräferenz</label>
                <div class="diet-grid">
                    <?php foreach ( $diet_types as $key => $diet ) : ?>
                        <div class="diet-option">
                            <input type="radio" name="diet_type" value="<?php echo esc_attr( $key ); ?>" id="diet_<?php echo esc_attr( $key ); ?>" <?php checked( $key, 'all' ); ?>>
                            <label for="diet_<?php echo esc_attr( $key ); ?>">
                                <span class="icon"><?php echo $diet['icon']; ?></span>
                                <span class="text"><?php echo esc_html( $diet['label'] ); ?></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="form-hint">Für passende Rezeptvorschläge</p>
            </div>

            <div class="form-group">
                <label for="pin">Sicherheits-PIN</label>
                <input type="password" id="pin" name="pin" placeholder="Mindestens 4 Zeichen" minlength="4" required inputmode="numeric">
                <p class="form-hint">Für die Einstellungen benötigt</p>
            </div>

            <div class="form-group">
                <label for="pin_confirm">PIN wiederholen</label>
                <input type="password" id="pin_confirm" name="pin_confirm" placeholder="PIN bestätigen" minlength="4" required inputmode="numeric">
            </div>

            <button type="submit" class="submit-btn">Shoppinglist aktivieren</button>
        </form>

        <div class="footer-links">
            <a href="<?php echo esc_url( home_url( '/datenschutz' ) ); ?>">Datenschutz</a> &middot;
            <a href="<?php echo esc_url( home_url( '/impressum' ) ); ?>">Impressum</a>
        </div>
    </div>
</body>
</html>
