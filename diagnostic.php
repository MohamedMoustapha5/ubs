<?php
/**
 * Script de diagnostic rapide
 * Visite: http://tonsite.com/diagnostic.php
 */

require_once 'config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Diagnostic App</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; }
        h1 { color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .test { background: white; padding: 15px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #999; }
        .ok { border-left-color: #28a745; background: #f0fdf4; }
        .error { border-left-color: #dc3545; background: #fef2f2; }
        .warning { border-left-color: #ffc107; background: #fffbf0; }
        .status { font-weight: bold; }
        .ok .status { color: #28a745; }
        .error .status { color: #dc3545; }
        .warning .status { color: #ff9800; }
        code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        ul { margin: 10px 0; padding-left: 20px; }
        li { margin: 5px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔍 Diagnostic de l'Application</h1>";

// Test 1: PDO Connection
echo "<div class='test " . (isset($pdo) ? "ok" : "error") . "'>
    <span class='status'>" . (isset($pdo) ? "✓ OK" : "✗ ERREUR") . "</span> Base de données
    " . (isset($pdo) ? "Connectée à <code>$dbname</code>" : "Impossible de se connecter") . "
</div>";

// Test 2: Twilio Config
$twilio_ok = !empty($twilio_account_sid) && !empty($twilio_auth_token) && !empty($twilio_phone_number);
echo "<div class='test " . ($twilio_ok ? "ok" : "error") . "'>
    <span class='status'>" . ($twilio_ok ? "✓ OK" : "✗ MANQUANT") . "</span> Configuration Twilio
    <ul>
        <li>Account SID: " . (empty($twilio_account_sid) ? "❌ Manquant" : "✓ Configuré") . "</li>
        <li>Auth Token: " . (empty($twilio_auth_token) ? "❌ Manquant" : "✓ Configuré") . "</li>
        <li>Numéro: " . (empty($twilio_phone_number) ? "❌ Manquant" : "✓ $twilio_phone_number") . "</li>
    </ul>
</div>";

// Test 3: SMTP Config
$smtp_ok = !empty($mail_host) && !empty($mail_username) && !empty($mail_password);
echo "<div class='test " . ($smtp_ok ? "ok" : "warning") . "'>
    <span class='status'>" . ($smtp_ok ? "✓ OK" : "⚠ Incomplète") . "</span> Configuration Email (SMTP)
    <ul>
        <li>Host: " . (empty($mail_host) ? "❌" : "✓ $mail_host") . "</li>
        <li>Port: " . (empty($mail_port) ? "❌" : "✓ $mail_port") . "</li>
        <li>Username: " . (empty($mail_username) ? "❌" : "✓ Configuré") . "</li>
        <li>Password: " . (empty($mail_password) ? "❌" : "✓ Configuré") . "</li>
    </ul>
</div>";

// Test 4: Composer/Twilio SDK
$twilio_sdk = file_exists(__DIR__ . '/vendor/twilio/sdk/Twilio/Rest/Client.php');
echo "<div class='test " . ($twilio_sdk ? "ok" : "error") . "'>
    <span class='status'>" . ($twilio_sdk ? "✓ OK" : "✗ NON TROUVÉ") . "</span> Twilio SDK
    <code>vendor/twilio/sdk</code> " . ($twilio_sdk ? "✓ Installé" : "❌ À installer: <code>composer install</code>") . "
</div>";

// Test 5: Tables SMS & Email
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'sms_messages'");
        $sms_exists = $stmt->rowCount() > 0;
        
        $stmt = $pdo->query("SHOW TABLES LIKE 'email_messages'");
        $email_exists = $stmt->rowCount() > 0;
        
        echo "<div class='test " . ($sms_exists && $email_exists ? "ok" : "warning") . "'>
            <span class='status'>" . ($sms_exists && $email_exists ? "✓ OK" : "⚠ Manquantes") . "</span> Tables Base de Données
            <ul>
                <li>Table <code>sms_messages</code>: " . ($sms_exists ? "✓ Existe" : "❌ Manquante") . "</li>
                <li>Table <code>email_messages</code>: " . ($email_exists ? "✓ Existe" : "❌ Manquante") . "</li>
            </ul>
        </div>";
    } catch (Exception $e) {
        echo "<div class='test error'>
            <span class='status'>✗ ERREUR</span> Vérification Tables
            " . htmlspecialchars($e->getMessage()) . "
        </div>";
    }
}

// Test 6: Fonctions SMS
$functions_ok = function_exists('sendSmsViaTwilio') && 
                function_exists('sendMailSMTP') && 
                function_exists('saveSmsMessage');
echo "<div class='test " . ($functions_ok ? "ok" : "error") . "'>
    <span class='status'>" . ($functions_ok ? "✓ OK" : "✗ MANQUANTES") . "</span> Fonctions SMS
    <ul>
        <li><code>sendSmsViaTwilio()</code>: " . (function_exists('sendSmsViaTwilio') ? "✓" : "❌") . "</li>
        <li><code>sendMailSMTP()</code>: " . (function_exists('sendMailSMTP') ? "✓" : "❌") . "</li>
        <li><code>saveSmsMessage()</code>: " . (function_exists('saveSmsMessage') ? "✓" : "❌") . "</li>
        <li><code>saveEmailMessage()</code>: " . (function_exists('saveEmailMessage') ? "✓" : "❌") . "</li>
    </ul>
</div>";

// Test 7: Pages Admin
$verification_exists = file_exists(__DIR__ . '/verification.php');
echo "<div class='test " . ($verification_exists ? "ok" : "error") . "'>
    <span class='status'>" . ($verification_exists ? "✓ OK" : "✗ MANQUANTES") . "</span> Fichiers Pages
    <ul>
        <li><code>verification.php</code>: " . ($verification_exists ? "✓ Existe" : "❌ Manquant") . "</li>
    </ul>
</div>";

// Test 8: Logs & Upload Directories
$logs_writable = is_writable(__DIR__ . '/logs') || mkdir(__DIR__ . '/logs', 0755, true);
$images_writable = is_writable(__DIR__ . '/images') || mkdir(__DIR__ . '/images', 0755, true);
echo "<div class='test " . ($logs_writable && $images_writable ? "ok" : "warning") . "'>
    <span class='status'>" . ($logs_writable && $images_writable ? "✓ OK" : "⚠ À vérifier") . "</span> Dossiers & Permissions
    <ul>
        <li><code>/logs</code>: " . ($logs_writable ? "✓ Accessible" : "⚠ Vérifier permissions") . "</li>
        <li><code>/images</code>: " . ($images_writable ? "✓ Accessible" : "⚠ Vérifier permissions") . "</li>
    </ul>
</div>";

// Résumé
$all_ok = isset($pdo) && $twilio_ok && $smtp_ok && $twilio_sdk && $functions_ok && $verification_exists;

echo "<div style='background: white; padding: 20px; margin-top: 20px; border-radius: 5px; border: 2px solid " . ($all_ok ? "#28a745" : "#dc3545") . ";'>
    <h2>" . ($all_ok ? "✓ Tout est OK!" : "✗ Il y a des problèmes") . "</h2>
    " . ($all_ok ? 
        "<p>✅ L'application est prête à fonctionner!</p>
        " 
        : 
        "<p>❌ Veuillez corriger les problèmes signalés ci-dessus.</p>
        <p>Consultez <code>DEPLOYMENT_CHECKLIST.md</code> pour plus d'aide.</p>") . 
    "
</div>";

echo "</div></body></html>";
?>
