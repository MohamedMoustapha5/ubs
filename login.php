<?php
require_once 'config.php';
require_once 'init_lang.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $mot_de_passe = $_POST['mot_de_passe'];

    if (empty($email) || empty($mot_de_passe)) {
        $message = trans('login_fill_fields');
    } else {
        // Chercher l'utilisateur
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($mot_de_passe, $user['mot_de_passe'])) {
            // Connexion réussie
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['user_prenom'] = $user['prenom'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'] ?? 'client'; // Ajout du rôle
            
            // ✅ REDIRECTION SELON LE RÔLE
            if (isset($user['role']) && $user['role'] === 'admin') {
                header("Location: admin-dashboard.php"); // Admin va vers son dashboard
            } else {
                header("Location: dashboard.php"); // Client va vers son espace client
            }
            exit;
        } else {
            $message = trans('login_invalid_credentials');
        }
    }
}
?>

<!-- Le reste de votre HTML reste IDENTIQUE -->
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['lang'] ?? 'fr', ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(trans('connexion'), ENT_QUOTES, 'UTF-8') ?> - UBS</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">
                    &larr; <?= htmlspecialchars(trans('retour_accueil'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h4 class="mb-0"><?= htmlspecialchars(trans('connexion'), ENT_QUOTES, 'UTF-8') ?></h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="form-group">
                                <label><?= htmlspecialchars(trans('email'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label><?= htmlspecialchars(trans('mot_de_passe'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input type="password" name="mot_de_passe" class="form-control" required>
                            </div>
                            
                            <button type="submit" class="btn btn-danger btn-block"><?= htmlspecialchars(trans('login_submit'), ENT_QUOTES, 'UTF-8') ?></button>
                        </form>
                        
                        <p class="text-center mt-3">
                            <?= htmlspecialchars(trans('login_no_account'), ENT_QUOTES, 'UTF-8') ?> <a href="register.php"><?= htmlspecialchars(trans('login_register_link'), ENT_QUOTES, 'UTF-8') ?></a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>