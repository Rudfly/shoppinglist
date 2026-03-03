<?php
/**
 * Shoppinglist - Info-Seite
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shoppinglist | Bizzeee</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f5f5f7;
            min-height: 100vh;
            color: #1a1a2e;
        }

        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 60px 20px;
            text-align: center;
            color: white;
        }

        .hero-icon {
            font-size: 72px;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .hero p {
            font-size: 18px;
            opacity: 0.9;
            max-width: 500px;
            margin: 0 auto;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .feature {
            background: white;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .feature-icon {
            font-size: 40px;
            margin-bottom: 16px;
        }

        .feature h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .feature p {
            color: #6b7280;
            font-size: 14px;
            line-height: 1.6;
        }

        .cta-section {
            background: white;
            border-radius: 16px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .cta-section h2 {
            font-size: 24px;
            margin-bottom: 12px;
        }

        .cta-section p {
            color: #6b7280;
            margin-bottom: 24px;
        }

        .cta-btn {
            display: inline-block;
            padding: 16px 32px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
        }

        .footer {
            text-align: center;
            padding: 30px 20px;
            color: #6b7280;
            font-size: 14px;
        }

        .footer a {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="hero">
        <div class="hero-icon">🛒</div>
        <h1>Shoppinglist</h1>
        <p>Der smarte NFC-Kühlschrankmagnet für eure gemeinsame Einkaufsliste</p>
    </div>

    <div class="container">
        <div class="features">
            <div class="feature">
                <div class="feature-icon">📱</div>
                <h3>NFC-Scan</h3>
                <p>Einfach Smartphone an den Magneten halten und direkt die Liste öffnen – ohne App-Download.</p>
            </div>

            <div class="feature">
                <div class="feature-icon">👨‍👩‍👧‍👦</div>
                <h3>Gemeinsam nutzen</h3>
                <p>Die ganze Familie kann Artikel hinzufügen und abhaken. Jeder sieht, wer was eingetragen hat.</p>
            </div>

            <div class="feature">
                <div class="feature-icon">🥗</div>
                <h3>Rezeptideen</h3>
                <p>Täglich neue Rezeptvorschläge passend zu eurer Ernährungsweise – von vegetarisch bis Low-Carb.</p>
            </div>

            <div class="feature">
                <div class="feature-icon">📲</div>
                <h3>WhatsApp-Teilen</h3>
                <p>Liste per WhatsApp teilen, um beim Einkaufen immer alles dabei zu haben.</p>
            </div>

            <div class="feature">
                <div class="feature-icon">📊</div>
                <h3>Kategorien</h3>
                <p>Artikel werden automatisch in Kategorien sortiert – für schnelleres Einkaufen im Supermarkt.</p>
            </div>

            <div class="feature">
                <div class="feature-icon">🔒</div>
                <h3>Deine Daten</h3>
                <p>Einstellungen sind PIN-geschützt. Deine Daten bleiben privat und sicher.</p>
            </div>
        </div>

        <div class="cta-section">
            <h2>Bereit für smartes Einkaufen?</h2>
            <p>Hol dir deinen Shoppinglist-Magneten und vereinfache euren Familienalltag.</p>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="cta-btn">Jetzt entdecken</a>
        </div>
    </div>

    <div class="footer">
        <p>&copy; <?php echo date('Y'); ?> Bizzeee | <a href="<?php echo esc_url( home_url( '/datenschutz' ) ); ?>">Datenschutz</a> · <a href="<?php echo esc_url( home_url( '/impressum' ) ); ?>">Impressum</a></p>
    </div>
</body>
</html>
