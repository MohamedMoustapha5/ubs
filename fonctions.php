<?php
// Génération des coordonnées RIB utilisées par les comptes clients.
function genererRoutingNumber() {
    return str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
}

function genererAccountNumber() {
    global $pdo;

    do {
        $account_number = str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT id FROM rib_bancaires WHERE account_number = ? LIMIT 1");
        $stmt->execute([$account_number]);
    } while ($stmt->fetch(PDO::FETCH_ASSOC));

    return $account_number;
}

function genererSwiftCode() {
    return 'UBSWUS33XXX';
}

function genererCleRIB($account_number) {
    $digits = preg_replace('/\D/', '', (string) $account_number);
    $remainder = 0;

    for ($i = 0, $length = strlen($digits); $i < $length; $i++) {
        $remainder = ($remainder * 10 + intval($digits[$i])) % 97;
    }

    return str_pad((string) $remainder, 2, '0', STR_PAD_LEFT);
}

function genererIbanFixe() {
    return 'US02 0210 0012 3456 7890 1234';
}

// ========== FONCTIONS DE GESTION DES LOGOS ==========

function createConfigurationTable() {
    global $pdo;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS configuration (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cle VARCHAR(100) NOT NULL UNIQUE,
                valeur TEXT,
                date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
                date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Récupère une valeur de configuration par clé
function getConfig($key, $default = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT valeur FROM configuration WHERE cle = ? LIMIT 1");
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && $row['valeur'] !== null) return $row['valeur'];
    } catch (Exception $e) {
        // ignore
    }
    return $default;
}

function ensureVirementColumns() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM virements LIKE 'date_valeur'");
        $stmt->execute();
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE virements ADD COLUMN date_valeur DATETIME DEFAULT CURRENT_TIMESTAMP AFTER date_creation");
        }
    } catch (Exception $e) {
        // ignore any schema errors
    }

    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM virements LIKE 'motif_virement'");
        $stmt->execute();
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE virements ADD COLUMN motif_virement TEXT DEFAULT NULL AFTER date_valeur");
        }
    } catch (Exception $e) {
        // ignore any schema errors
    }
}

// Enregistre ou met à jour une clé de configuration
function setConfig($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as c FROM configuration WHERE cle = ?");
        $stmt->execute([$key]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r && $r['c'] > 0) {
            $stmt = $pdo->prepare("UPDATE configuration SET valeur = ?, date_modification = NOW() WHERE cle = ?");
            return $stmt->execute([$value, $key]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO configuration (cle, valeur, date_creation) VALUES (?, ?, NOW())");
            return $stmt->execute([$key, $value]);
        }
    } catch (Exception $e) {
        return false;
    }
}

function getActiveLogo() {
    global $pdo;
    
    // Valeur par défaut
    $default_logo = 'images/logo.png';
    
    // Si pas de PDO ou pas de table, retourner défaut
    if (!isset($pdo)) {
        return $default_logo;
    }
    
    try {
        $stmt = $pdo->query("SELECT valeur FROM configuration WHERE cle = 'logo_actif' LIMIT 1");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && !empty($result['valeur']) && file_exists($result['valeur'])) {
            return $result['valeur'];
        }
        return $default_logo;
    } catch (Exception $e) {
        return $default_logo;
    }
}

function setActiveLogo($logo_path) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM configuration WHERE cle = 'logo_actif'");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $stmt = $pdo->prepare("UPDATE configuration SET valeur = ?, date_modification = NOW() WHERE cle = 'logo_actif'");
            return $stmt->execute([$logo_path]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO configuration (cle, valeur, date_creation) VALUES ('logo_actif', ?, NOW())");
            return $stmt->execute([$logo_path]);
        }
    } catch (Exception $e) {
        return false;
    }
}

function getAvailableLogos() {
    $logos = [];
    $directory = __DIR__ . '/images/';
    
    if (!is_dir($directory)) {
        return $logos;
    }
    
    $files = scandir($directory);
    $extensions = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
    
    foreach ($files as $file) {
        if ($file == '.' || $file == '..') continue;
        
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, $extensions)) {
            $logos[] = [
                'name' => $file,
                'path' => 'images/' . $file,
                'display_name' => pathinfo($file, PATHINFO_FILENAME)
            ];
        }
    }
    
    return $logos;
}

function uploadLogoFile($file) {
    $allowed = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
    $directory = __DIR__ . '/images/';

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return false;
    }

    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }

    $baseName = pathinfo($file['name'], PATHINFO_FILENAME);
    $baseName = preg_replace('/[^a-zA-Z0-9-_]/', '_', $baseName);
    $baseName = trim($baseName, '_-');
    if ($baseName === '') {
        $baseName = 'logo';
    }

    $targetFile = $directory . $baseName . '.' . $ext;
    $counter = 1;
    while (file_exists($targetFile)) {
        $targetFile = $directory . $baseName . '_' . $counter . '.' . $ext;
        $counter++;
    }

    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return 'images/' . basename($targetFile);
    }

    return false;
}

function deleteLogoFile($relativePath) {
    $imagesDir = realpath(__DIR__ . '/images/');
    if (!$imagesDir) {
        return false;
    }

    $fullPath = realpath(__DIR__ . '/' . ltrim($relativePath, '/\\'));
    if (!$fullPath || strpos($fullPath, $imagesDir) !== 0) {
        return false;
    }

    $filename = basename($fullPath);
    if ($filename === 'logo.png') {
        return false;
    }

    if (!file_exists($fullPath)) {
        return false;
    }

    return unlink($fullPath);
}

function sendMailSMTP($to, $subject, $htmlBody, $altBody = '', $embeddedImages = []) {
    global $use_smtp, $mail_host, $mail_port, $mail_username, $mail_password, $mail_secure, $mail_from, $mail_from_name, $mail_smtp_debug, $mail_log_file;

    $debug_output = '';
    if ($use_smtp && class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        // Prepare candidate transports to try (first is the configured one)
        $attempts = [];
        $attempts[] = [
            'host' => $mail_host,
            'port' => $mail_port,
            'secure' => $mail_secure
        ];

        // Common alternatives to try if auth fails
        $attempts[] = ['host' => $mail_host, 'port' => 587, 'secure' => 'tls'];
        $attempts[] = ['host' => $mail_host, 'port' => 465, 'secure' => 'ssl'];
        $attempts[] = ['host' => $mail_host, 'port' => 25,  'secure' => ''];

        $lastError = '';

        foreach ($attempts as $idx => $cfg) {
            $debug_output = "";
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = $cfg['host'];
                $mail->SMTPAuth = true;
                $mail->Username = $mail_username;
                $mail->Password = $mail_password;
                $mail->SMTPSecure = $cfg['secure'];
                $mail->Port = $cfg['port'];
                $mail->Timeout = 20;
                $mail->SMTPKeepAlive = false;
                $mail->CharSet = 'UTF-8';
                if ($cfg['secure'] === '') {
                    $mail->SMTPAutoTLS = false;
                }

                // Use authenticated address as From when possible
                $fromAddress = !empty($mail_from) ? $mail_from : $mail_username;
                $mail->setFrom($fromAddress, $mail_from_name);
                $mail->addAddress($to);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $htmlBody;
                $mail->AltBody = $altBody ?: strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));
                if (!empty($embeddedImages) && is_array($embeddedImages)) {
                    foreach ($embeddedImages as $cid => $imagePath) {
                        if (file_exists($imagePath)) {
                            $mail->addEmbeddedImage($imagePath, $cid);
                        }
                    }
                }

                // Capture debug output
                if (!isset($mail_smtp_debug)) $mail_smtp_debug = 0;
                $mail->SMTPDebug = (int)$mail_smtp_debug;
                $mail->Debugoutput = function($str, $level) use (&$debug_output) {
                    $debug_output .= "[$level] $str\n";
                };

                $sent = $mail->send();

                // write debug to log if set
                if (!empty($mail_log_file)) {
                    @mkdir(dirname($mail_log_file), 0755, true);
                    @file_put_contents($mail_log_file, date('Y-m-d H:i:s') . " - SUCCESS (attempt $idx)\nHost: {$cfg['host']}:{$cfg['port']} secure={$cfg['secure']}\n" . $debug_output . "\n", FILE_APPEND);
                }

                if ($sent === true) {
                    return true;
                }

            } catch (Exception $e) {
                $lastError = 'PHPMailer erreur: ' . $e->getMessage() . "\nDebug:\n" . $debug_output;
                if (!empty($mail_log_file)) {
                    @mkdir(dirname($mail_log_file), 0755, true);
                    @file_put_contents($mail_log_file, date('Y-m-d H:i:s') . " - FAILURE (attempt $idx)\nHost: {$cfg['host']}:{$cfg['port']} secure={$cfg['secure']}\n" . $lastError . "\n", FILE_APPEND);
                }
                // If auth failed, try next candidate
            }
        }

        return $lastError ?: 'PHPMailer: envoi impossible (toutes tentatives échouées)';
    }

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= 'From: ' . $mail_from_name . ' <' . $mail_from . '>\r\n';

    return mail($to, $subject, $htmlBody, $headers) ? true : 'Impossible d\'envoyer le mail via mail()';
}

// ========== FONCTIONS DE GESTION DES SMS ==========

function sendSmsViaBrevo($numero_telephone, $message, $nom_banque = '') {
    if (!defined('BREVO_API_KEY') || BREVO_API_KEY === '' || strpos(BREVO_API_KEY, 'REMPLACER') !== false) {
        return ['success' => false, 'message_sid' => null, 'error' => 'Clé API Brevo non configurée.'];
    }

    $recipient = preg_replace('/[^0-9]/', '', $numero_telephone);
    if (strpos($recipient, '00') === 0) {
        $recipient = substr($recipient, 2);
    }
    if (strlen($recipient) < 8 || strlen($recipient) > 15) {
        return ['success' => false, 'message_sid' => null, 'error' => 'Numéro destinataire invalide.'];
    }

    $sender = preg_replace('/[^A-Za-z0-9]/', '', $nom_banque);
    $sender = substr($sender !== '' ? $sender : 'SMS', 0, 11);
    $message_final = $nom_banque !== '' ? "[{$nom_banque}] {$message}" : $message;
    $payload = json_encode([
        'sender' => $sender,
        'recipient' => $recipient,
        'content' => $message_final,
        'type' => 'transactional',
    ], JSON_UNESCAPED_UNICODE);

    $endpoint = 'https://api.brevo.com/v3/transactionalSMS/sms';
    $headers = [
        'accept: application/json',
        'content-type: application/json',
        'api-key: ' . BREVO_API_KEY,
    ];

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $response_body = curl_exec($ch);
        $transport_error = $response_body === false ? curl_error($ch) : null;
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $payload,
            'timeout' => 30,
            'ignore_errors' => true,
        ]]);
        $response_body = @file_get_contents($endpoint, false, $context);
        $transport_error = $response_body === false ? 'Échec de la requête HTTP vers Brevo.' : null;
        $http_code = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
            $http_code = (int) $matches[1];
        }
    }

    if ($transport_error !== null) {
        return ['success' => false, 'message_sid' => null, 'error' => 'Connexion Brevo : ' . $transport_error];
    }

    $data = json_decode($response_body, true);
    if ($http_code >= 200 && $http_code < 300) {
        $sid = is_array($data) ? ($data['reference'] ?? (isset($data['messageId']) ? (string) $data['messageId'] : null)) : null;
        return ['success' => true, 'message_sid' => $sid, 'error' => null];
    }

    $error = 'Erreur Brevo (HTTP ' . $http_code . ')';
    if (is_array($data) && !empty($data['message'])) {
        $error .= ' : ' . $data['message'];
    } elseif (!empty($response_body)) {
        $error .= ' : ' . substr($response_body, 0, 300);
    }
    return ['success' => false, 'message_sid' => null, 'error' => $error];
}

function createSmsTable() {
    global $pdo;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sms_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                numero_telephone VARCHAR(20) NOT NULL,
                nom_banque VARCHAR(100),
                message TEXT NOT NULL,
                statut VARCHAR(50) DEFAULT 'En attente',
                date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
                date_remise DATETIME,
                admin_id INT,
                reponse_sms TEXT,
                error_code VARCHAR(20),
                error_message TEXT,
                FOREIGN KEY (admin_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
            )
        ");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function createEmailTable() {
    global $pdo;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS email_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email_destinataire VARCHAR(255) NOT NULL,
                nom_banque VARCHAR(100),
                message TEXT NOT NULL,
                statut VARCHAR(50) DEFAULT 'En attente',
                date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
                admin_id INT,
                error_message TEXT,
                FOREIGN KEY (admin_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
            )
        ");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function sendSmsViaTwilio($numero_telephone, $message, $nom_banque = '') {
    global $pdo, $twilio_account_sid, $twilio_auth_token, $twilio_phone_number;
    
    // Vérifier que les config Twilio existent
    if (empty($twilio_account_sid) || empty($twilio_auth_token) || empty($twilio_phone_number)) {
        return [
            'success' => false,
            'error' => 'Configuration Twilio incomplète'
        ];
    }
    
    // Nettoyer le numéro
    $numero_telephone = preg_replace('/[^0-9+]/', '', $numero_telephone);
    
    // Formater le message avec le nom de la banque si fourni
    $message_final = $message;
    if (!empty($nom_banque)) {
        $message_final = "[{$nom_banque}] " . $message;
    }
    
    try {
        // Si Twilio SDK est disponible
        if (class_exists('Twilio\\Rest\\Client')) {
            $client = new Twilio\Rest\Client($twilio_account_sid, $twilio_auth_token);
            
            $result = $client->messages->create(
                $numero_telephone,
                [
                    'from' => $twilio_phone_number,
                    'body' => $message_final
                ]
            );
            
            return [
                'success' => true,
                'message_sid' => $result->sid,
                'status' => $result->status,
                'error' => null
            ];
        } else {
            // Fallback: utiliser l'API REST directement via cURL
            return sendSmsTwilioViaCurl($numero_telephone, $message_final);
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

function sendSmsTwilioViaCurl($numero_telephone, $message) {
    global $twilio_account_sid, $twilio_auth_token, $twilio_phone_number;
    
    $url = "https://api.twilio.com/2010-04-01/Accounts/{$twilio_account_sid}/Messages.json";
    
    $data = [
        'From' => $twilio_phone_number,
        'To' => $numero_telephone,
        'Body' => $message
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_USERPWD, "{$twilio_account_sid}:{$twilio_auth_token}");
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code == 201) {
        $data = json_decode($response, true);
        return [
            'success' => true,
            'message_sid' => $data['sid'] ?? null,
            'status' => $data['status'] ?? 'sent',
            'error' => null
        ];
    } else {
        $data = json_decode($response, true);
        return [
            'success' => false,
            'error' => $data['message'] ?? 'Erreur lors de l\'envoi du SMS',
            'code' => $http_code
        ];
    }
}

function saveSmsMessage($numero_telephone, $nom_banque, $message, $statut = 'Envoyé', $admin_id = null, $message_sid = null, $error = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO sms_messages (numero_telephone, nom_banque, message, statut, admin_id, reponse_sms, error_message)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $numero_telephone,
            $nom_banque,
            $message,
            $statut,
            $admin_id,
            $message_sid,
            $error
        ]);
    } catch (Exception $e) {
        return false;
    }
}

function saveEmailMessage($email, $nom_banque, $message, $statut = 'Envoyé', $admin_id = null, $error = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO email_messages (email_destinataire, nom_banque, message, statut, admin_id, error_message)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $email,
            $nom_banque,
            $message,
            $statut,
            $admin_id,
            $error
        ]);
    } catch (Exception $e) {
        return false;
    }
}

function getSmsHistory($limit = 50, $offset = 0) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                sm.id,
                sm.numero_telephone,
                sm.nom_banque,
                sm.message,
                sm.statut,
                sm.date_envoi,
                u.nom,
                u.prenom
            FROM sms_messages sm
            LEFT JOIN utilisateurs u ON sm.admin_id = u.id
            ORDER BY sm.date_envoi DESC
            LIMIT ? OFFSET ?
        ");
        
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getSmsCount() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM sms_messages");
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}
?>