# Configuration SMS - Twilio

## Vue d'ensemble
Cette application a une nouvelle fonctionnalité permettant aux administrateurs d'envoyer des SMS directement à partir du panel admin.

## Étapes d'installation

### 1. Installer le SDK Twilio
```bash
composer install
```
ou si vous avez déjà les dépendances:
```bash
composer require twilio/sdk
```

### 2. Créer un compte Twilio
1. Allez sur [https://www.twilio.com](https://www.twilio.com)
2. Créez un compte gratuit ou connectez-vous
3. Obtenez votre:
   - **Account SID** (depuis le Dashboard)
   - **Auth Token** (depuis le Dashboard)
   - **Numéro de téléphone Twilio** (depuis Phone Numbers > Manage Numbers)

### 3. Configurer les paramètres
Définir ces variables dans l'environnement du serveur web. Ne stockez pas les identifiants dans `config.php` ni dans le dépôt:

```text
TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=your_auth_token_here
TWILIO_PHONE_NUMBER=+14155552671
```

La clé API Brevo et le mot de passe SMTP sont également lus depuis `BREVO_API_KEY` et `UBS_MAIL_PASSWORD`.

### 4. Utiliser la fonctionnalité
1. Allez à **Admin > Messages SMS**
2. Remplissez le formulaire:
   - Numéro de téléphone (avec code pays, ex: +33612345678)
   - Nom de la banque (optionnel)
   - Message
3. Cliquez sur "Envoyer le SMS"

## Structure de la base de données
Une table `sms_messages` est créée automatiquement avec:
- `id` - ID unique
- `numero_telephone` - Numéro destinataire
- `nom_banque` - Nom de la banque
- `message` - Contenu du SMS
- `statut` - Statut (Envoyé, Erreur, etc.)
- `date_envoi` - Date d'envoi
- `admin_id` - ID admin qui a envoyé
- `reponse_sms` - SID du message Twilio
- `error_message` - Message d'erreur si applicable

## Fonctions disponibles

### sendSmsViaTwilio($numero, $message, $nom_banque = '')
Envoie un SMS via Twilio
```php
$result = sendSmsViaTwilio('+33612345678', 'Bonjour!', 'Bank of America');
if ($result['success']) {
    echo "SMS envoyé!";
} else {
    echo "Erreur: " . $result['error'];
}
```

### saveSmsMessage($numero, $nom_banque, $message, $statut, $admin_id, $sid, $error)
Sauvegarde un message en base de données
```php
saveSmsMessage('+33612345678', 'BOA', 'Bonjour', 'Envoyé', 1, 'SM123...', null);
```

### getSmsHistory($limit = 50, $offset = 0)
Récupère l'historique des SMS
```php
$messages = getSmsHistory(20, 0);
```

### getSmsCount()
Compte le nombre total de SMS
```php
$total = getSmsCount();
```

## Formats supportés des numéros
- International: +33612345678
- Avec tirets: +33 6 12 34 56 78
- Sans symboles: 33612345678
- Tous les formats sont normalisés automatiquement

## Limites et coûts
- **Coût**: Chaque SMS envoyé avec Twilio a un coût
- **Limite SMS**: Généralement 160 caractères (les messages plus longs sont comptés comme plusieurs SMS)
- **Validation**: Tous les numéros sont validés avant envoi

## Troubleshooting

### Erreur: "Configuration Twilio incomplète"
→ Vérifiez que `config.php` contient les trois paramètres Twilio

### Erreur: "Numéro invalide"
→ Vérifiez le format du numéro (doit inclure le code pays)

### Les SMS ne s'envoient pas
→ Vérifiez:
  1. Compte Twilio actif et avec crédit
  2. Numéro Twilio correct
  3. Numéro destinataire valide
  4. Vérifier les logs du serveur

## Fichiers modifiés
- `config.php` - Ajout des paramètres Twilio
- `fonctions.php` - Nouvelles fonctions SMS
- `composer.json` - Ajout de twilio/sdk
- **Nouveau:** `admin-messages.php` - Page admin pour envoyer les SMS
- **Nouveau:** `SMS_CONFIGURATION.md` - Ce fichier

## Support
Pour plus d'informations sur Twilio, consultez:
- Documentation: https://www.twilio.com/docs
- Python SMS: https://github.com/twilio/twilio-php
