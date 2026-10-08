<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$sender_bank_address = getConfig('adresse_banque_expediteur', '');
$assistance_phone = getConfig('telephone_assistance', '');
$form_message = '';
$form_message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_contacts'])) {
    $sender_bank_address = trim($_POST['adresse_banque_expediteur'] ?? '');
    $assistance_phone = trim($_POST['telephone_assistance'] ?? '');

    $phone_digits = preg_replace('/\D/', '', $assistance_phone);
    $invalid_phone = $assistance_phone !== '' && (
        !preg_match('/^(?:\+|00)[0-9\s().-]{8,20}$/', $assistance_phone)
        || strlen($phone_digits) < 8
        || strlen($phone_digits) > 15
    );

    if (strlen($sender_bank_address) > 255 || $invalid_phone) {
        $form_message = 'Veuillez vérifier l’adresse de la banque et saisir le numéro au format international, par exemple +33612345678.';
        $form_message_type = 'danger';
    } elseif (setConfig('adresse_banque_expediteur', $sender_bank_address) && setConfig('telephone_assistance', $assistance_phone)) {
        $form_message = 'Les paramètres ont été enregistrés.';
        $form_message_type = 'success';
    } else {
        $form_message = 'Impossible d’enregistrer les adresses.';
        $form_message_type = 'danger';
    }
}

$smtp_enabled = getConfig('use_smtp', $use_smtp ? '1' : '0');
$active_logo = function_exists('getActiveLogo') ? getActiveLogo() : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f4f6f9; color: #333; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { position: fixed; inset: 0 auto 0 0; z-index: 1000; width: 250px; min-height: 100vh; overflow-y: auto; color: #fff; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,.15); font-size: 23px; font-weight: 700; }
        .sidebar a { display: block; padding: 14px 20px; border-left: 3px solid transparent; color: rgba(255,255,255,.85); text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { border-left-color: #fff; background: rgba(255,255,255,.16); color: #fff; }
        .sidebar a i { width: 25px; margin-right: 10px; }
        .main-content { margin-left: 250px; padding: 24px; }
        .admin-header, .setting-item { border-radius: 8px; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.07); }
        .admin-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 24px; padding: 18px 22px; }
        .admin-header h1 { margin: 0; font-size: 1.45rem; }
        .setting-list { display: grid; gap: 14px; }
        .setting-item { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 22px; }
        .setting-item h2 { margin: 0 0 6px; font-size: 1.1rem; }
        .setting-item p { margin: 0; color: #68717d; }
        .setting-icon { display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; margin-right: 14px; border-radius: 8px; background: #edf0ff; color: #596bd8; flex: 0 0 auto; }
        .setting-title { display: flex; align-items: center; }
        .contact-settings { display: block; }
        .contact-settings form { margin-top: 18px; }
        @media (max-width: 767px) {
            .sidebar { position: static; width: 100%; min-height: 0; }
            .main-content { margin-left: 0; padding: 16px; }
            .admin-header, .setting-item { align-items: flex-start; flex-direction: column; }
            .setting-item .btn { width: 100%; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header"><i class="fas fa-crown"></i> Admin</div>
        <nav>
            <a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a>
            <a href="admin-virements.php"><i class="fas fa-exchange-alt"></i> Virements</a>
            <a href="admin-cartes.php"><i class="fas fa-credit-card"></i> Cartes virtuelles</a>
            <a href="admin-nouveau-virement.php"><i class="fas fa-plus-circle"></i> Nouveau virement</a>
            <a href="admin-clients.php"><i class="fas fa-users"></i> Clients</a>
            <a href="admin-logos.php"><i class="fas fa-image"></i> Logos</a>
            <a href="admin-parametres.php" class="active"><i class="fas fa-cog"></i> Paramètres</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="admin-header">
            <h1><i class="fas fa-cog"></i> Paramètres</h1>
            <span><i class="fas fa-user"></i> <?= htmlspecialchars(trim(($_SESSION['user_prenom'] ?? '') . ' ' . ($_SESSION['user_nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <?php if ($form_message): ?>
            <div class="alert alert-<?= htmlspecialchars($form_message_type, ENT_QUOTES, 'UTF-8') ?>" role="status">
                <?= htmlspecialchars($form_message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="setting-list">
            <section class="setting-item contact-settings">
                <div class="setting-title">
                    <span class="setting-icon"><i class="fas fa-address-book"></i></span>
                    <div>
                        <h2>Coordonnées</h2>
                        <p>Adresse de la banque affichée sur les ordres de virement et numéro de l’assistance.</p>
                    </div>
                </div>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="adresse_banque_expediteur">Adresse de la banque émettrice</label>
                            <input type="text" id="adresse_banque_expediteur" name="adresse_banque_expediteur" class="form-control" maxlength="255" value="<?= htmlspecialchars($sender_bank_address, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="telephone_assistance">Numéro de téléphone de l’assistance</label>
                            <input type="tel" id="telephone_assistance" name="telephone_assistance" class="form-control" placeholder="+33612345678" value="<?= htmlspecialchars($assistance_phone, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <button type="submit" name="save_contacts" value="1" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                </form>
            </section>

            <section class="setting-item">
                <div class="setting-title">
                    <span class="setting-icon"><i class="fas fa-envelope"></i></span>
                    <div>
                        <h2>Configuration des emails</h2>
                        <p>Serveur SMTP, expéditeur et envoi d'un email de test.</p>
                        <small class="text-muted">État : <?= ($smtp_enabled === '1' || $smtp_enabled === 1 || strtolower((string) $smtp_enabled) === 'true') ? 'SMTP activé' : 'SMTP désactivé' ?></small>
                    </div>
                </div>
                <a class="btn btn-primary" href="admin-mail-settings.php">Gérer les emails</a>
            </section>

            <section class="setting-item">
                <div class="setting-title">
                    <span class="setting-icon"><i class="fas fa-image"></i></span>
                    <div>
                        <h2>Identité visuelle</h2>
                        <p>Choisir, ajouter ou supprimer le logo utilisé sur le site.</p>
                        <?php if ($active_logo): ?>
                            <small class="text-muted">Logo actif : <?= htmlspecialchars(basename($active_logo), ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                </div>
                <a class="btn btn-primary" href="admin-logos.php">Gérer les logos</a>
            </section>
        </div>
    </main>
</body>
</html>