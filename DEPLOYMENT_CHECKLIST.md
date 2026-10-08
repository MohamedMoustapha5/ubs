# ✅ Checklist de Déploiement - Vérification Complète

Après hébergement, utilise cette checklist pour vérifier que **tout fonctionne correctement**.

---

## 1️⃣ Installation des dépendances

```bash
cd /path/to/your/app
composer install
```

✅ **Vérification**: Le dossier `vendor/` doit exister avec Twilio SDK
```bash
ls -la vendor/twilio/
```

---

## 2️⃣ Configuration Twilio

Définis ces variables dans l'environnement du serveur web (ne mets pas leurs valeurs dans le dépôt):

```text
TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=your_auth_token_here
TWILIO_PHONE_NUMBER=+1234567890
```

✅ **Vérification**: Teste avec ce script `test_twilio.php`:
```php
<?php
require_once 'config.php';

echo "SID: " . (!empty($twilio_account_sid) ? "✓ OK" : "✗ MANQUANT") . "<br>";
echo "Token: " . (!empty($twilio_auth_token) ? "✓ OK" : "✗ MANQUANT") . "<br>";
echo "Numéro: " . (!empty($twilio_phone_number) ? "✓ OK" : "✗ MANQUANT") . "<br>";
?>
```

---

## 3️⃣ Base de données

Crée les tables SMS et Email:

```bash
# Option A: Via PHP (automatique)
# Juste visite la page: http://tonsite.com/admin-messages.php
# Les tables se créent automatiquement

# Option B: Via MySQL
mysql -u root -p ubs_users < /path/to/create_tables.sql
```

**Script SQL à exécuter** (si besoin manuel):
```sql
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
);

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
);
```

✅ **Vérification**: 
```bash
mysql -u root -p ubs_users -e "SHOW TABLES;" | grep -E "sms_messages|email_messages"
```

---

## 4️⃣ Permissions & Dossiers

Assure-toi que les permissions sont correctes:

```bash
# Dossier logs (si utilisé)
mkdir -p /path/to/logs
chmod 755 /path/to/logs

# Dossier uploads (images)
mkdir -p /path/to/images
chmod 755 /path/to/images

# Fichier config
chmod 644 /path/to/config.php
```

✅ **Vérification**: Les fichiers doivent être lisibles/écribles

---

## 5️⃣ Sessions PHP

Vérifie que les sessions fonctionnent:

✅ **Vérifier** dans `config.php`:
```php
// Ligne 22-24
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
```

Crée un test `test_session.php`:
```php
<?php
session_start();
$_SESSION['test'] = 'ok';
echo $_SESSION['test'] === 'ok' ? "✓ Sessions OK" : "✗ Sessions PROBLEME";
?>
```

---

## 6️⃣ Connexion Email (SMTP)

Configure le mot de passe SMTP dans l'environnement du serveur web sous `UBS_MAIL_PASSWORD`. La clé Brevo doit être définie sous `BREVO_API_KEY`. Ne stocke pas ces secrets dans le dépôt.

✅ **Vérification**: Visite `test_mail.php` (s'il existe)

---

## 7️⃣ Test Admin Messages

### Test SMS uniquement:
1. Va à `http://tonsite.com/admin-messages.php`
2. Connecte-toi (admin)
3. Remplis:
   - Numéro: Ton vrai numéro (ex: +33612345678)
   - Email: Laisse vide
   - Banque: "Test Bank"
   - Message: "Test SMS"
4. Clique "Envoyer le Message"
5. **Attends le SMS** (quelques secondes)

### Test Email uniquement:
1. Remplis:
   - Numéro: Laisse vide
   - Email: Ton adresse (ex: test@gmail.com)
   - Banque: "Test Bank"
   - Message: "Test Email"
2. Clique "Envoyer le Message"
3. **Vérifie l'email** (spam folder?)

### Test SMS + Email:
1. Remplis tous les champs
2. Clique "Envoyer le Message"
3. **Attends SMS + Email**

✅ **Succès**: Si tu reçois SMS ET email

❌ **Erreur SMS**: 
- Vérifie Twilio config dans `config.php`
- Vérifiez numéro Twilio correct
- Vérifie crédit Twilio (min $0.01)
- Regarde logs erreurs en base: `SELECT * FROM sms_messages WHERE statut='Erreur';`

❌ **Erreur Email**: 
- Vérifie SMTP config
- Regarde fichier log: `/path/to/logs/mail_debug.log`
- Teste avec `test_mail.php`

---

## 8️⃣ Vérification Page Verification

1. Va à `http://tonsite.com/verification.php`
2. Teste saisir un code SWIFT invalide
3. Vérifie le message d'erreur

✅ **Succès**: Page affiche bien sans scroll sur mobile

---

## 9️⃣ Test Complet du Formulaire SMS

### Scenario 1: SMS seul
- ✅ Recevoir SMS
- ✅ Historique affiche le message
- ✅ Statut = "Envoyé"

### Scenario 2: Email seul
- ✅ Recevoir email
- ✅ Historique affiche le message
- ✅ Statut = "Envoyé"

### Scenario 3: SMS + Email
- ✅ Recevoir SMS
- ✅ Recevoir email
- ✅ Les deux dans l'historique
- ✅ Les deux avec statut "Envoyé"

### Scenario 4: Erreurs
- ✅ Numéro invalide → Message erreur
- ✅ Email invalide → Message erreur
- ✅ Pas de numéro ET pas d'email → Message erreur
- ✅ Statut message = "Erreur" en base

---

## 🔟 Vérifier Base de Données

```sql
-- Voir tous les SMS
SELECT * FROM sms_messages ORDER BY date_envoi DESC LIMIT 5;

-- Voir tous les emails
SELECT * FROM email_messages ORDER BY date_envoi DESC LIMIT 5;

-- Voir les erreurs
SELECT * FROM sms_messages WHERE statut='Erreur';
SELECT * FROM email_messages WHERE statut='Erreur';

-- Compter les messages
SELECT COUNT(*) as total FROM sms_messages;
SELECT COUNT(*) as total FROM email_messages;
```

---

## 🚨 Troubleshooting Rapide

| Problème | Solution |
|----------|----------|
| "Configuration Twilio incomplète" | Vérifie `config.php` lignes 35-37 |
| "Erreur lors de l'envoi du SMS" | Twilio credentials invalides ou compte sans crédit |
| "Numéro invalide" | Format incorrect (doit avoir +code_pays) |
| Email ne reçu | Vérifier SMTP config, regarde `logs/mail_debug.log` |
| Page SMS ne s'affiche pas | Vérifier `admin-messages.php` existe et est accessible |
| Historique vide | Tables SMS/Email pas créées, lance `composer install` |
| Aucune erreur mais rien reçu | Vérifier logs Twilio dashboard, crédit Twilio |

---

## ✅ Checklist Finale

- [ ] `composer install` exécuté
- [ ] `config.php` modifié avec Twilio credentials
- [ ] `config.php` modifié avec SMTP config
- [ ] Tables `sms_messages` et `email_messages` créées
- [ ] Dossiers `logs/` et `images/` existent
- [ ] Page `admin-messages.php` accessible
- [ ] SMS test reçu ✓
- [ ] Email test reçu ✓
- [ ] Historique affiche les messages
- [ ] Vérification page responsive OK
- [ ] Pas d'erreurs dans logs

---

## 📞 Support

Si un test échoue:
1. **Note l'erreur exacte**
2. **Regarde les logs**: `logs/mail_debug.log` ou dashboard Twilio
3. **Vérifie base données**: Les messages erreur sont sauvegardés
4. **Teste localement d'abord** avant production

**Besoin d'aide?** Crée un issue avec:
- Error message exact
- Ce que tu as testé
- Ton navigateur/appareil

---

Bon déploiement! 🚀
