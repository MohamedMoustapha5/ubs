<?php
require_once 'config.php';
require_once 'init_lang.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['user_role'] ?? 'client') === 'admin') {
    header("Location: admin-dashboard.php");
    exit;
}

$prenom = trim((string) ($_SESSION['user_prenom'] ?? ''));
if ($prenom === '') {
    $prenom = 'Client';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5e1e2">
    <title>Espace client - UBS</title>
    <link rel="stylesheet" href="css/client-dashboard.css">
</head>
<body>
    <main class="client-page">
        <header class="client-header">
            <a class="client-brand" href="dashboard.php" aria-label="Espace client">
                Espace client
            </a>
            <a class="logout-link" href="logout.php">
                Déconnexion
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M10 17l5-5-5-5M15 12H3"></path>
                    <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"></path>
                </svg>
            </a>
        </header>

        <section class="welcome-card" aria-labelledby="welcome-title">
            <div class="welcome-copy">
                <p class="eyebrow">Votre espace bancaire privé</p>
                <h1 id="welcome-title">Bonjour <?= htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="welcome-description">
                    Retrouvez vos services bancaires et accédez rapidement à vos informations.
                </p>
            </div>
            <div class="security-mark" aria-hidden="true">
                <svg viewBox="0 0 32 32">
                    <path d="M16 3 26 7v7c0 7-4.2 12.2-10 15-5.8-2.8-10-8-10-15V7l10-4Z"></path>
                    <path d="m11.5 16 3 3 6-7"></path>
                </svg>
            </div>
        </section>

        <section class="services-panel" aria-labelledby="services-title">
            <p class="eyebrow panel-eyebrow">Accès rapide</p>
            <h2 id="services-title">Que souhaitez-vous faire&nbsp;?</h2>
            <p class="panel-description">Choisissez un service pour accéder à vos informations.</p>

            <nav class="service-list" aria-label="Services de l’espace client">
                <a class="service-link" href="verification.php">
                    <span class="service-icon" aria-hidden="true">
                        <svg viewBox="0 0 32 32">
                            <path d="M5 10h19l-4-4M27 22H8l4 4"></path>
                            <path d="M24 10v5M8 22v-5"></path>
                        </svg>
                    </span>
                    <span class="service-copy">
                        <span class="service-title">Suivi de virement</span>
                        <span class="service-description">Consultez le suivi de votre virement avec votre référence.</span>
                    </span>
                    <span class="service-arrow" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 17 17 7M8 7h9v9"></path>
                        </svg>
                    </span>
                </a>

                <a class="service-link" href="client-cartes.php">
                    <span class="service-icon" aria-hidden="true">
                        <svg viewBox="0 0 32 32">
                            <rect x="4" y="7" width="24" height="18" rx="3"></rect>
                            <path d="M4 13h24M9 20h6"></path>
                        </svg>
                    </span>
                    <span class="service-copy">
                        <span class="service-title">Mes cartes</span>
                        <span class="service-description">Consultez les cartes associées à votre espace client.</span>
                    </span>
                    <span class="service-arrow" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 17 17 7M8 7h9v9"></path>
                        </svg>
                    </span>
                </a>

                <a class="service-link" href="client-rib.php">
                    <span class="service-icon" aria-hidden="true">
                        <svg viewBox="0 0 32 32">
                            <path d="m4 12 12-7 12 7H4ZM6 25h20M8 13v10M13 13v10M19 13v10M24 13v10M4 28h24"></path>
                        </svg>
                    </span>
                    <span class="service-copy">
                        <span class="service-title">Mon RIB</span>
                        <span class="service-description">Retrouvez les coordonnées bancaires disponibles.</span>
                    </span>
                    <span class="service-arrow" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 17 17 7M8 7h9v9"></path>
                        </svg>
                    </span>
                </a>
            </nav>
        </section>

        <footer class="client-footer">
            <span class="footer-lock" aria-hidden="true">
                <svg viewBox="0 0 20 20">
                    <rect x="4" y="8" width="12" height="9" rx="2"></rect>
                    <path d="M7 8V6a3 3 0 0 1 6 0v2M10 12v2"></path>
                </svg>
            </span>
            Votre espace client, simple et sécurisé.
        </footer>
    </main>
</body>
</html>
