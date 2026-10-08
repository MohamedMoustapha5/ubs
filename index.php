<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Initialisation - NE PAS inclure config.php si init_lang.php le fait déjà
// Mais init_lang.php n'inclut PAS config.php, donc on inclut les deux
require_once 'config.php';
require_once 'init_lang.php';

// Vérifier si l'utilisateur est connecté
$est_connecte = isset($_SESSION['user_id']);
$user_prenom = $_SESSION['user_prenom'] ?? '';
$assistance_phone = getConfig('telephone_assistance', '');
$help_notice = '';
$help_notice_type = '';
$help_modal_open = false;
$help_values = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];

if (empty($_SESSION['help_csrf_token'])) {
  $_SESSION['help_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_help_request') {
  $help_modal_open = true;
  $help_values = [
    'name' => is_string($_POST['help_name'] ?? null) ? trim($_POST['help_name']) : '',
    'email' => is_string($_POST['help_email'] ?? null) ? trim($_POST['help_email']) : '',
    'phone' => is_string($_POST['help_phone'] ?? null) ? trim($_POST['help_phone']) : '',
    'message' => is_string($_POST['help_message'] ?? null) ? trim($_POST['help_message']) : '',
  ];
  $csrf_token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
  $client_phone_digits = preg_replace('/\D/', '', $help_values['phone']);

  if (!hash_equals($_SESSION['help_csrf_token'], $csrf_token)) {
    $help_notice = trans('home_help_expired');
    $help_notice_type = 'danger';
  } elseif (!empty($_POST['website'])) {
    $help_notice = trans('home_help_spam');
    $help_notice_type = 'success';
  } elseif (time() - (int) ($_SESSION['help_last_attempt'] ?? 0) < 60) {
    $help_notice = trans('home_help_wait');
    $help_notice_type = 'warning';
  } elseif ($assistance_phone === '') {
    $help_notice = trans('home_help_not_configured');
    $help_notice_type = 'danger';
  } elseif (
    $help_values['name'] === ''
    || strlen($help_values['name']) > 100
    || !filter_var($help_values['email'], FILTER_VALIDATE_EMAIL)
    || strlen($help_values['email']) > 254
    || !preg_match('/^\+?[0-9\s().-]{8,20}$/', $help_values['phone'])
    || strlen($client_phone_digits) < 8
    || strlen($client_phone_digits) > 15
    || $help_values['message'] === ''
    || strlen($help_values['message']) > 500
  ) {
    $help_notice = trans('home_help_invalid');
    $help_notice_type = 'danger';
  } else {
    $_SESSION['help_last_attempt'] = time();
    $sms_message = "Demande d’aide\nNom : {$help_values['name']}\nEmail : {$help_values['email']}\nTéléphone : {$help_values['phone']}\nMessage : {$help_values['message']}";
    $sms_result = sendSmsViaBrevo($assistance_phone, $sms_message, 'UBSb');

    if (!empty($sms_result['success'])) {
      if (function_exists('createSmsTable')) {
        createSmsTable();
      }
      if (function_exists('saveSmsMessage')) {
        saveSmsMessage($assistance_phone, 'Assistance client', $sms_message, 'Envoyé', null, $sms_result['message_sid'] ?? null);
      }
            $help_notice = trans('home_help_success');
      $help_notice_type = 'success';
      $help_values = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];
    } else {
      if (function_exists('createSmsTable')) {
        createSmsTable();
      }
      if (function_exists('saveSmsMessage')) {
        saveSmsMessage($assistance_phone, 'Assistance client', $sms_message, 'Erreur', null, null, $sms_result['error'] ?? 'Échec de l’envoi');
      }
            $help_notice = trans('home_help_error');
      $help_notice_type = 'danger';
    }
  }
}

// Le reste de votre code...
?>

<!doctype html>
<html lang="<?= htmlspecialchars($_SESSION['lang'] ?? 'fr', ENT_QUOTES, 'UTF-8') ?>">
  <head>
    <title>Home-page</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <!-- Assurez-vous d'inclure Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">        
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,700" rel="stylesheet">
    <link rel="shortcut icon" href="../images/favicon.png">
    <link rel="stylesheet" href="fonts/icomoon/style.css">

    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/jquery-ui.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/owl.theme.default.min.css">
    <link rel="stylesheet" href="css/owl.theme.default.min.css">
     <link rel="shortcut icon" href="../images/favicon.png">

    <link rel="stylesheet" href="css/jquery.fancybox.min.css">
    <link rel="stylesheet" href="css/lang-switcher.css">

    <link rel="stylesheet" href="css/bootstrap-datepicker.css">

    <link rel="stylesheet" href="fonts/flaticon/font/flaticon.css">

    <link rel="stylesheet" href="css/aos.css">
    <link rel="stylesheet" href="css/index.css">

    <link rel="stylesheet" href="css/style.css">

    <style>
/* Style pour les dropdowns au survol */
.has-children:hover .dropdown {
    display: block !important;
}

.dropdown li a:hover {
    background-color: #f8f8f8;
    padding-left: 25px !important;
    transition: all 0.3s;
}

.site-menu > li > a:hover {
    color: #FF3131 !important;
}

/* Menu mobile actif */
.site-mobile-menu.active {
    right: 0 !important;
}

.site-mobile-menu-overlay.active {
    display: block !important;
}

/* Responsive */
@media (max-width: 1199px) {
    .d-none.d-xl-block {
        display: none !important;
    }
    
    .d-inline-block.d-xl-none {
        display: inline-block !important;
    }
}

@media (min-width: 1200px) {
    .site-mobile-menu,
    .site-mobile-menu-overlay {
        display: none !important;
    }
}
</style>
 
  </head>
  <body data-spy="scroll" data-target=".site-navbar-target" data-offset="300">
  

  <div id="overlayer"></div>
  <div class="loader">
    <div class="spinner-border text-primary" role="status">
      <span class="sr-only">Loading...</span>
    </div>
  </div>


  <div class="site-wrap">

    <div class="site-mobile-menu site-navbar-target">
      <div class="site-mobile-menu-header">
        <div class="site-mobile-menu-close mt-3">
          <span class="icon-close2 js-menu-toggle"></span>
        </div>
      </div>
      <div class="site-mobile-menu-body"></div>
    </div>
   
    
<div class="mobile-nav-overlay"></div>
<aside class="mobile-nav-panel" aria-label="Menu mobile">
    <div class="mobile-nav-panel__header">
        <div class="mobile-nav-panel__brand">
            <img src="<?php echo getActiveLogo(); ?>" alt="logo UBS" class="mobile-nav-panel__logo">
        </div>
        <button type="button" class="mobile-nav-panel__close" aria-label="Fermer le menu">×</button>
    </div>

    <nav class="mobile-nav-panel__nav">
        <a href="#home-section">Accueil</a>

        <div class="mobile-nav-panel__group">
            <button type="button" class="mobile-nav-panel__toggle" aria-expanded="false">
                <?= $est_connecte ? htmlspecialchars($user_prenom) : trans('espace_client') ?>
            </button>
            <div class="mobile-nav-panel__submenu">
                <?php if ($est_connecte): ?>
                    <a href="dashboard.php"><?= trans('mon_compte') ?></a>
                    <a href="client-cartes.php">Mes cartes</a>
                    <a href="verification.php"><?= trans('verifier_statut') ?></a>
                    <a href="client-rib.php">Mon RIB</a>
                    <a href="logout.php" class="mobile-nav-panel__logout"><?= trans('deconnexion') ?></a>
                <?php else: ?>
                    <a href="login.php"><?= trans('connexion') ?></a>
                    <a href="register.php"><?= trans('inscription') ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="mobile-nav-panel__group">
            <button type="button" class="mobile-nav-panel__toggle" aria-expanded="false">
                <?= trans('a_propos') ?>
            </button>
            <div class="mobile-nav-panel__submenu">
                <a href="#faq-section"><?= trans('faq') ?></a>
                <a href="#services-section"><?= trans('services') ?></a>
                <a href="#testimonials-section"><?= trans('temoignages') ?></a>
            </div>
        </div>

        <a href="#contact-section">Contact</a>
        <a href="verification.php"><?= trans('statut') ?></a>

        <div class="mobile-nav-panel__langs">
            <a href="?lang=fr" class="<?= ($_SESSION['lang'] ?? 'fr') === 'fr' ? 'active' : '' ?>">🇫🇷 FR</a>
            <a href="?lang=en" class="<?= ($_SESSION['lang'] ?? 'fr') === 'en' ? 'active' : '' ?>">🇬🇧 EN</a>
        </div>
    </nav>
</aside>

<div class="home-hero" id="home-section">
    <div class="home-hero__topbar">
        <div class="home-hero__brand">
            <img src="<?php echo getActiveLogo(); ?>" alt="logo UBS" class="home-hero__logo">
        </div>

        <nav class="home-hero__desktop-nav" aria-label="Navigation principale">
          <a href="#home-section"><?= trans('accueil') ?></a>
          <a href="<?= $est_connecte ? 'dashboard.php' : 'login.php' ?>"><?= trans('espace_client') ?></a>
          <a href="#about-section"><?= trans('a_propos') ?></a>
          <a href="#contact-section"><?= trans('contact') ?></a>
          <a href="verification.php"><?= trans('statut') ?></a>
        </nav>

        <div class="home-hero__actions-bar">
            <div class="home-hero__lang" aria-label="Choix de langue">
                <button type="button" class="home-hero__lang-toggle" aria-expanded="false" aria-label="Choisir la langue">
                  <?php if (($_SESSION['lang'] ?? 'fr') === 'en'): ?>
                  <svg class="home-hero__flag-svg" viewBox="0 0 60 40" aria-hidden="true">
                    <rect width="60" height="40" fill="#012169"/>
                    <path d="M0 0 L60 40 M60 0 L0 40" stroke="#FFFFFF" stroke-width="8"/>
                    <path d="M0 0 L60 40 M60 0 L0 40" stroke="#C8102E" stroke-width="3"/>
                    <path d="M30 0 L30 40 M0 20 L60 20" stroke="#FFFFFF" stroke-width="12"/>
                    <path d="M30 0 L30 40 M0 20 L60 20" stroke="#C8102E" stroke-width="6"/>
                  </svg>
                  <?php else: ?>
                    <svg class="home-hero__flag-svg" viewBox="0 0 60 40" aria-hidden="true">
                        <rect width="60" height="40" fill="#0055A4"/>
                        <rect x="20" width="20" height="40" fill="#FFFFFF"/>
                        <rect x="40" width="20" height="40" fill="#EF4135"/>
                    </svg>
                  <?php endif; ?>
                </button>

                <div class="home-hero__lang-menu">
                    <a href="?lang=fr" class="home-hero__flag-link <?= ($_SESSION['lang'] ?? 'fr') === 'fr' ? 'active' : '' ?>" title="Français" aria-label="Français">
                        <svg class="home-hero__flag-svg" viewBox="0 0 60 40" aria-hidden="true">
                            <rect width="60" height="40" fill="#0055A4"/>
                            <rect x="20" width="20" height="40" fill="#FFFFFF"/>
                            <rect x="40" width="20" height="40" fill="#EF4135"/>
                        </svg>
                    </a>
                    <a href="?lang=en" class="home-hero__flag-link <?= ($_SESSION['lang'] ?? 'fr') === 'en' ? 'active' : '' ?>" title="English" aria-label="English">
                        <svg class="home-hero__flag-svg" viewBox="0 0 60 40" aria-hidden="true">
                            <rect width="60" height="40" fill="#012169"/>
                            <path d="M0 0 L60 40 M60 0 L0 40" stroke="#FFFFFF" stroke-width="8"/>
                            <path d="M0 0 L60 40 M60 0 L0 40" stroke="#C8102E" stroke-width="3"/>
                            <path d="M30 0 L30 40 M0 20 L60 20" stroke="#FFFFFF" stroke-width="12"/>
                            <path d="M30 0 L30 40 M0 20 L60 20" stroke="#C8102E" stroke-width="6"/>
                        </svg>
                    </a>
                </div>
            </div>
            <a href="login.php" class="home-hero__login"><?= trans('connexion') ?></a>
            <button type="button" class="home-hero__menu" aria-label="Menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>

    <div class="home-hero__content">
        <h1><?= trans('home_hero_line_1') ?><br><span><?= trans('home_hero_line_2') ?></span><br><?= trans('home_hero_line_3') ?><br><?= trans('home_hero_line_4') ?></h1>

        <div class="home-hero__features">
            <span class="home-hero__dot"></span>
            <span><?= trans('home_security') ?></span>
            <span class="home-hero__dot"></span>
            <span><?= trans('home_simplicity') ?></span>
        </div>

        <div class="home-hero__buttons">
            <a href="register.php" class="home-hero__button home-hero__button--primary"><?= trans('home_open_account') ?> <span>→</span></a>
            <a href="login.php" class="home-hero__button home-hero__button--secondary"><?= trans('connexion') ?> <span>→</span></a>
        </div>
    </div>

    <a href="#helpModal" class="home-hero__help" data-toggle="modal" data-target="#helpModal" aria-controls="helpModal">
        <span><?= trans('home_help') ?></span>
        <i class="fa fa-headset"></i>
    </a>
</div>

  <div class="modal fade" id="helpModal" tabindex="-1" role="dialog" aria-labelledby="helpModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title h5" id="helpModalTitle"><?= trans('home_help') ?></h2>
          <button type="button" class="close" data-dismiss="modal" aria-label="<?= trans('fermer') ?>"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <?php if ($help_notice): ?>
            <div class="alert alert-<?= htmlspecialchars($help_notice_type, ENT_QUOTES, 'UTF-8') ?>" role="status">
              <?= htmlspecialchars($help_notice, ENT_QUOTES, 'UTF-8') ?>
            </div>
          <?php endif; ?>
          <?php if ($assistance_phone !== ''): ?>
            <p><?= trans('home_help_sent_to') ?> <strong><?= htmlspecialchars($assistance_phone, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
            <form method="POST" action="index.php">
              <input type="hidden" name="action" value="send_help_request">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['help_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
              <div class="form-group">
                <label for="helpName"><?= trans('home_your_name') ?></label>
                <input type="text" class="form-control" id="helpName" name="help_name" maxlength="100" autocomplete="name" value="<?= htmlspecialchars($help_values['name'], ENT_QUOTES, 'UTF-8') ?>" required>
              </div>
              <div class="form-group">
                <label for="helpPhone"><?= trans('home_your_phone') ?></label>
                <input type="tel" class="form-control" id="helpPhone" name="help_phone" maxlength="20" autocomplete="tel" placeholder="+33612345678" value="<?= htmlspecialchars($help_values['phone'], ENT_QUOTES, 'UTF-8') ?>" required>
              </div>
              <div class="form-group">
                <label for="helpEmail"><?= trans('home_your_email') ?></label>
                <input type="email" class="form-control" id="helpEmail" name="help_email" maxlength="254" autocomplete="email" value="<?= htmlspecialchars($help_values['email'], ENT_QUOTES, 'UTF-8') ?>" required>
              </div>
              <div class="form-group">
                <label for="helpMessage"><?= trans('home_your_message') ?></label>
                <textarea class="form-control" id="helpMessage" name="help_message" rows="4" maxlength="500" required><?= htmlspecialchars($help_values['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <div class="form-group" style="position:absolute;left:-10000px" aria-hidden="true">
                <label for="helpWebsite"><?= trans('home_do_not_fill') ?></label>
                <input type="text" id="helpWebsite" name="website" tabindex="-1" autocomplete="off">
              </div>
              <button type="submit" class="btn btn-primary"><?= trans('home_send_message') ?></button>
            </form>
          <?php else: ?>
            <p><?= trans('home_help_not_configured') ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

<script>  
    function statut(){
       window.location.href ="html/verification.html";
    }

</script>

<div class="site-section cta-big-image" id="about-section">
  <div class="container">
    <div class="row mb-5 justify-content-center">
      <div class="col-md-8 text-center">
        <h2 class="section-title mb-3" data-aos="fade-up"><?= trans('home_about_title') ?></h2>
        <p class="lead" data-aos="fade-up" data-aos-delay="100">
          <?= trans('home_about_lead') ?>
        </p>
      </div>
    </div>
    <div class="row">
      <div class="col-lg-6 mb-5" data-aos="fade-up">
        <figure class="circle-bg">
          <img src="images/assistant.png" alt="UBSb" class="img-fluid">
        </figure>
      </div>
      <div class="col-lg-5 ml-auto" data-aos="fade-up" data-aos-delay="100">
        <h3 class="text-black mb-4" style="color: #FF3131;"><?= trans('home_solutions_title') ?></h3>
        <p>
          <?= trans('home_solutions_text_1') ?>
        </p>
        <p>
          <?= trans('home_solutions_text_2') ?>
        </p>
      </div>
    </div>
  </div>
</div>

<div class="site-section" id="next">
  <div class="row mb-5 justify-content-center">
    <div class="col-md-8 text-center">
      <h2 class="section-title mb-3" data-aos="fade-up" style="color: #FF3131;"><?= trans('home_commitment_title') ?></h2>
      <p class="lead" data-aos="fade-up" data-aos-delay="100">
        <?= trans('home_commitment_lead') ?>
      </p>
    </div>
  </div>
  <div class="container">
    <div class="row">
      <div class="col-lg-6 mb-5" data-aos="fade-up">
        <figure class="circle-bg">
          <img src="images/imageb5.jpg" alt="UBSb Community Engagement" class="img-fluid">
        </figure>
      </div>
      <div class="col-lg-5 ml-auto" data-aos="fade-up" data-aos-delay="100">
        <div class="mb-4">
          <h3 class="h3 mb-4 text-black"><?= trans('home_values_title') ?></h3>
          <p>
            <?= trans('home_values_text') ?>
          </p>
        </div>
        <div class="mb-4">
          <ul class="list-unstyled ul-check success">
            <li><?= trans('home_value_1') ?></li>
            <li><?= trans('home_value_2') ?></li>
            <li><?= trans('home_value_3') ?></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

  <!-- Section d'inscription avec image de fond -->
  <section class="signup-section" style="background-image: url(images/imagebank3.jpg); background-repeat: no-repeat; background-size: cover;">
    <div class="container">
      <div class="row align-items-center justify-content-center" style="height: 60vh;"> <!-- Ajustement de la hauteur -->
        <div class="col-md-8 text-center">
          <h1 class="text-uppercase text-white" data-aos="fade-up"><?= trans('home_swift_question') ?></h1>
          <p class="mb-4 desc text-white" data-aos="fade-up" data-aos-delay="100" style="color:#000;"><?= trans('home_swift_description') ?></p>
          
          <!-- Formulaire d'inscription avec champ email et bouton -->
          <div class="d-flex justify-content-center" data-aos="fade-up" data-aos-delay="100">
            <form action="verification.php" class="sign-up-form d-flex align-items-center" data-aos="fade-up" data-aos-delay="200" style="background-color: rgb(255, 255, 255,0.6); padding: 10px; border-radius: 10px;">
              <input type="submit" value="<?= htmlspecialchars(trans('home_check_status'), ENT_QUOTES, 'UTF-8') ?>" style="background-color: #FF3131; color: white; padding: 10px 20px; border-radius: 5px; border: none;">
            </form>                
          </div>
        </div>
      </div>
    </div>
  </section>


    
    <section class="site-section border-bottom bg-light" id="services-section">
      <div class="container">
        <div class="row mb-5 justify-content-center">
          <div class="col-md-7 text-center">
            <h2 class="section-title mb-3"><?= trans('home_services_title') ?></h2>
            <p class="lead"><?= trans('home_services_lead') ?></p>
          </div>
        </div>
        <div class="row align-items-stretch">
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up">
            <div class="unit-4">
              <div class="unit-4-icon">
                <img src="images/flaticon-svg/svg/001-wallet.svg" alt="<?= htmlspecialchars(trans('home_service_account'), ENT_QUOTES, 'UTF-8') ?>" class="img-fluid w-25 mb-4">
              </div>
              <div>
                <h3><?= trans('home_service_account') ?></h3>
                <p><?= trans('home_service_account_text') ?></p>
                <p><a href="#" style="color: #FF3131;"><?= trans('home_learn_more') ?></a></p>
              </div>
            </div>
          </div>
          
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up" data-aos-delay="100">
            <div class="unit-4">
              <div class="unit-4-icon">
                <img src="images/flaticon-svg/svg/003-notes.svg" alt="<?= htmlspecialchars(trans('home_service_savings'), ENT_QUOTES, 'UTF-8') ?>" class="img-fluid w-25 mb-4">
              </div>
              <div>
                <h3><?= trans('home_service_savings') ?></h3>
                <p><?= trans('home_service_savings_text') ?></p>
                <p><a href="#" style="color: #FF3131;"><?= trans('home_learn_more') ?></a></p>
              </div>
            </div>
          </div>
          
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up" data-aos-delay="200">
            <div class="unit-4">
              <div class="unit-4-icon">
                <img src="images/flaticon-svg/svg/002-rich.svg" alt="<?= htmlspecialchars(trans('home_service_loans'), ENT_QUOTES, 'UTF-8') ?>" class="img-fluid w-25 mb-4">
              </div>
              <div>
                <h3><?= trans('home_service_loans') ?></h3>
                <p><?= trans('home_service_loans_text') ?></p>
                <p><a href="#" style="color: #FF3131;"><?= trans('home_learn_more') ?></a></p>
              </div>
            </div>
          </div>
    
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up">
            <div class="unit-4">
              <div class="unit-4-icon">
                <img src="images/flaticon-svg/svg/003-notes.svg" alt="<?= htmlspecialchars(trans('home_service_cards'), ENT_QUOTES, 'UTF-8') ?>" class="img-fluid w-25 mb-4">
              </div>
              <div>
                <h3><?= trans('home_service_cards') ?></h3>
                <p><?= trans('home_service_cards_text') ?></p>
                <p><a href="#" style="color: #FF3131;"><?= trans('home_learn_more') ?></a></p>
              </div>
            </div>
          </div>
          
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up" data-aos-delay="100">
            <div class="unit-4">
              <div class="unit-4-icon">
                <img src="images/flaticon-svg/svg/004-cart.svg" alt="<?= htmlspecialchars(trans('home_service_bills'), ENT_QUOTES, 'UTF-8') ?>" class="img-fluid w-25 mb-4">
              </div>
              <div>
                <h3><?= trans('home_service_bills') ?></h3>
                <p><?= trans('home_service_bills_text') ?></p>
                <p><a href="#" style="color: #FF3131;"><?= trans('home_learn_more') ?></a></p>
              </div>
            </div>
          </div>
          
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up" data-aos-delay="200">
            <div class="unit-4">
              <div class="unit-4-icon">
                <img src="images/flaticon-svg/svg/005-megaphone.svg" alt="<?= htmlspecialchars(trans('home_service_planning'), ENT_QUOTES, 'UTF-8') ?>" class="img-fluid w-25 mb-4">
              </div>
              <div>
                <h3><?= trans('home_service_planning') ?></h3>
                <p><?= trans('home_service_planning_text') ?></p>
                <p><a href="#" style="color: #FF3131;"><?= trans('home_learn_more') ?></a></p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
            
  


    <section class="site-section">
      <div class="container">
    
        <div class="row mb-5 justify-content-center">
          <div class="col-md-7 text-center">
            <h2 class="section-title mb-3" data-aos="fade-up" data-aos-delay=""><?= trans('home_how_title') ?></h2>
            <p class="lead" data-aos="fade-up" data-aos-delay="100"><?= trans('home_how_lead') ?></p>
          </div>
        </div>
        
        <div class="row align-items-lg-center">
          <div class="col-lg-6 mb-5" data-aos="fade-up" data-aos-delay="">
            <div class="owl-carousel slide-one-item-alt">
              <img src="images/fille2.jpg" alt="Image" class="img-fluid">
              <img src="images/imagesecu.jpg" alt="Image" class="img-fluid">
              <img src="images/assistant.png" alt="Image" class="img-fluid">
            </div>
            <div class="custom-direction">
              <a href="#" class="custom-prev" ><span><span class="icon-keyboard_backspace"></span></span></a><a href="#" class="custom-next"><span><span class="icon-keyboard_backspace"></span></span></a>
            </div>
          </div>
    
          <div class="col-lg-5 ml-auto" data-aos="fade-up" data-aos-delay="100">
            <div class="owl-carousel slide-one-item-alt-text">
              <div>
                <h2 class="section-title mb-3" style="color: #000;"><?= trans('home_step_1_title') ?></h2>
                <p><?= trans('home_step_1_text') ?></p>
                <p><a href="#" class="btn btn-primary mr-2 mb-2" style="color: #fff;"><?= trans('home_learn_more') ?></a></p>
              </div>
              
              <div>
                <h2 class="section-title mb-3" style="color: #000;"><?= trans('home_step_2_title') ?></h2>
                <p><?= trans('home_step_2_text') ?></p>
                <p><a href="#" class="btn btn-primary mr-2 mb-2" style="color: #fff;"><?= trans('home_learn_more') ?></a></p>
              </div>
              
              <div>
                <h2 class="section-title mb-3" style="color: #000;"><?= trans('home_step_3_title') ?></h2>
                <p><?= trans('home_step_3_text') ?></p>
                <p><a href="#" class="btn btn-primary mr-2 mb-2" style="color: #fff;"><?= trans('home_learn_more') ?></a></p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
        

    <section class="site-section testimonial-wrap" id="testimonials-section" data-aos="fade">
      <div class="container">
        <div class="row mb-5">
          <div class="col-12 text-center">
            <h2 class="section-title mb-3" style="color: #000;"><?= trans('home_testimonials_title') ?></h2>
          </div>
        </div>
      </div>
      <div class="slide-one-item home-slider owl-carousel">
        
        <div>
          <div class="testimonial">
            <blockquote class="mb-5">
              <p>&ldquo;<?= trans('home_testimonial_1') ?>&rdquo;</p>
            </blockquote>
            <figure class="mb-4 d-flex align-items-center justify-content-center">
              <div><img src="images/fille1.jpg" alt="Image" class="w-50 img-fluid mb-3"></div>
              <div>
                <h3>Caroline Dupuis</h3>
                <p><?= trans('home_role_1') ?></p>
              </div>
            </figure>
          </div>
        </div>
    
        <div>
          <div class="testimonial">
            <blockquote class="mb-5">
              <p>&ldquo;<?= trans('home_testimonial_2') ?>&rdquo;</p>
            </blockquote>
            <figure class="mb-4 d-flex align-items-center justify-content-center">
              <div><img src="images/person_1.jpg" alt="Image" class="w-50 img-fluid mb-3"></div>
              <div>
                <h3>Thomas Bernard</h3>
                <p><?= trans('home_role_2') ?></p>
              </div>
            </figure>
          </div>
        </div>
    
        <div>
          <div class="testimonial">
            <blockquote class="mb-5">
              <p>&ldquo;<?= trans('home_testimonial_3') ?>&rdquo;</p>
            </blockquote>
            <figure class="mb-4 d-flex align-items-center justify-content-center">
              <div><img src="images/person_2.jpg" alt="Image" class="w-50 img-fluid mb-3"></div>
              <div>
                <h3>Anne Dubois</h3>
                <p><?= trans('home_role_3') ?></p>
              </div>
            </figure>
          </div>
        </div>
    
        <div>
          <div class="testimonial">
            <blockquote class="mb-5">
              <p>&ldquo;<?= trans('home_testimonial_4') ?>&rdquo;</p>
            </blockquote>
            <figure class="mb-4 d-flex align-items-center justify-content-center">
              <div><img src="images/home1.jpg" alt="Image" class="w-50 img-fluid mb-3"></div>
              <div>
                <h3>Paul Martin</h3>
                <p><?= trans('home_role_4') ?></p>
              </div>
            </figure>
          </div>
        </div>
    
      </div>
    </section>
       
    <section class="site-section" id="about-section">
      <div class="container">
        <div class="row">
          <div class="col-lg-6 mb-5" data-aos="fade-up" data-aos-delay="">
            <figure class="circle-bg">
              <img src="images/imagesecu.jpg" alt="UBSb" class="img-fluid">
            </figure>
          </div>
          <div class="col-lg-5 ml-auto" data-aos="fade-up" data-aos-delay="100">
            <div class="row">
              <div class="col-12 mb-4" data-aos="fade-up" data-aos-delay="">
                <div class="unit-4 d-flex">
                  <div class="unit-4-icon mr-4 mb-3"><span class="text-primary flaticon-head"></span></div>
                  <div>
                    <h3><?= trans('home_service_loans') ?></h3>
                    <p><?= trans('home_service_loans_text') ?></p>
                    <p class="mb-0"><a href="#" style="color: #FF3131;"><?= trans('home_learn_more') ?></a></p>
                  </div>
                </div>
              </div>
              <div class="col-12 mb-4" data-aos="fade-up" data-aos-delay="100">
                <div class="unit-4 d-flex">
                  <div class="unit-4-icon mr-4 mb-3"><span class="text-primary flaticon-smartphone"></span></div>
                  <div>
                    <h3><?= trans('home_solutions_title') ?></h3>
                    <p><?= trans('home_solutions_text_2') ?></p>
                    <p class="mb-0"><a href="#" style="color: #FF3131;"><?= trans('home_learn_more') ?></a></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
      

    <section class="site-section" id="faq-section">
      <div class="container">
        <div class="row mb-5">
          <div class="col-12 text-center" data-aos="fade">
            <h2 class="section-title mb-3" style="color: #000;"><?= trans('home_faq_title') ?></h2>
          </div>
        </div>
    
        <div class="row">
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up" data-aos-delay="">
            <div class="h-entry">
              <h2 class="font-size-regular"><a href="#" style="color: #FF3131;"><?= trans('home_faq_q1') ?></a></h2>
              <p><?= trans('home_faq_a1') ?></p>
            </div>
          </div>
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up" data-aos-delay="100">
            <div class="h-entry">
              <h2 class="font-size-regular"><a href="#" style="color: #FF3131;"><?= trans('home_faq_q2') ?></a></h2>
              <p><?= trans('home_faq_a2') ?></p>
            </div>
          </div>
          <div class="col-md-6 col-lg-4 mb-4 mb-lg-4" data-aos="fade-up" data-aos-delay="200">
            <div class="h-entry">
              <h2 class="font-size-regular"><a href="#" style="color: #FF3131;"><?= trans('home_faq_q3') ?></a></h2>
              <p><?= trans('home_faq_a3') ?></p>
            </div>
          </div>
        </div>
      </div>
    </section>
    <section class="signup-section" style="background-image: url(images/imagebank3.jpg); background-repeat: no-repeat; background-size: cover;">
      <div class="container">
        <div class="row align-items-center justify-content-center" style="height: 60vh;"> <!-- Ajustement de la hauteur -->
          <div class="col-md-8 text-center">
            <h1 class="text-uppercase text-white" data-aos="fade-up"><?= trans('home_swift_question') ?></h1>
            <p class="mb-4 desc text-white" data-aos="fade-up" data-aos-delay="100" style="color:#000;"><?= trans('home_swift_description') ?></p>
            
            <!-- Formulaire d'inscription avec champ email et bouton -->
            <div class="d-flex justify-content-center" data-aos="fade-up" data-aos-delay="100">
              <form action="verification.php" class="sign-up-form d-flex align-items-center" data-aos="fade-up" data-aos-delay="200" style="background-color: rgb(255, 255, 255,0.6); padding: 10px; border-radius: 10px;">
                <input type="submit" class="btn" value="<?= htmlspecialchars(trans('home_check_status'), ENT_QUOTES, 'UTF-8') ?>" style="background-color: #FF3131; color: white; padding: 10px 20px; border-radius: 5px; border: none;">
              </form>                
            </div>
          </div>
        </div>
      </div>
    </section>
  
  
      <footer class="site-footer" id="contact-section">
      <div class="container">
        <div class="row">
    
          <!-- À Propos Section -->
          <div class="col-md-5 mb-4">
            <h2 class="footer-heading"><?= trans('a_propos') ?></h2>
            <p><?= trans('home_footer_about') ?></p>
          </div>
    
          <!-- Navigation Section -->
          <div class="col-md-3 ml-auto mb-4">
            <h2 class="footer-heading"><?= trans('home_footer_navigation') ?></h2>
            <ul class="list-unstyled">
              <li><a href="#about-section" class="smoothscroll"><?= trans('a_propos') ?></a></li>
              <li><a href="#services-section" class="smoothscroll"><?= trans('home_services_title') ?></a></li>
              <li><a href="#testimonials-section" class="smoothscroll"><?= trans('temoignages') ?></a></li>
              <li><a href="#contact-section" class="smoothscroll"><?= trans('home_footer_contact_link') ?></a></li>
            </ul>
          </div>
    
          <!-- Contact Section -->
          <div class="col-md-4 mb-4">
            <h2 class="footer-heading"><?= trans('home_footer_contact') ?></h2>
            <div class="social-icons">
              <h3><?= trans('home_footer_follow') ?></h3>
              <a href="#home-section" class="social-icon"><i class="fab fa-facebook-f"></i></a>
              <a href="#home-section" class="social-icon"><i class="fab fa-twitter"></i></a>
              <a href="#home-section" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
              <a href="#home-section" class="social-icon"><i class="fab fa-instagram"></i></a>
            </div>
          </div>    
        </div>
    
        <!-- Footer Bottom Section -->
        <div class="row pt-5 mt-5 text-center">
          <div class="col-md-12">
            <div class="border-top pt-4">
              <p>&copy; 2019 UBSb. Tous droits réservés.</p>
            </div>
          </div>
        </div>
      </div>
    </footer>
    
  </div> <!-- .site-wrap -->
  <script>
    // JavaScript pour gérer le défilement
    const forms = document.querySelectorAll('.sign-up-form input[type="text"]');
    forms.forEach(form => {
      form.addEventListener('focus', () => {
        document.querySelector('.single-text').classList.add('no-scroll');
      });
      form.addEventListener('blur', () => {
        document.querySelector('.single-text').classList.remove('no-scroll');
      });
    });
  
  </script>

  <script src="js/jquery-3.3.1.min.js"></script>
  <script src="js/jquery-ui.js"></script>
  <script src="js/popper.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/owl.carousel.min.js"></script>
  <script src="js/jquery.countdown.min.js"></script>
  <script src="js/jquery.easing.1.3.js"></script>
  <script src="js/aos.js"></script>
  <script src="js/jquery.fancybox.min.js"></script>
  <script src="js/jquery.sticky.js"></script>
  <script src="js/isotope.pkgd.min.js"></script>  
  <script src="js/main.js"></script>

  
  <script>
document.addEventListener('DOMContentLoaded', function() {
  <?php if ($help_modal_open): ?>
  $('#helpModal').modal('show');
  <?php endif; ?>

    const menuToggle = document.querySelector('.home-hero__menu');
    const mobilePanel = document.querySelector('.mobile-nav-panel');
    const overlay = document.querySelector('.mobile-nav-overlay');
    const closeBtn = document.querySelector('.mobile-nav-panel__close');
    const groupToggles = document.querySelectorAll('.mobile-nav-panel__toggle');
    const langToggle = document.querySelector('.home-hero__lang-toggle');
    const langBox = document.querySelector('.home-hero__lang');

    function openMenu() {
        if (mobilePanel) mobilePanel.classList.add('is-open');
        if (overlay) overlay.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        if (menuToggle) menuToggle.setAttribute('aria-expanded', 'true');
    }

    function closeMenu() {
        if (mobilePanel) mobilePanel.classList.remove('is-open');
        if (overlay) overlay.classList.remove('is-open');
        document.body.style.overflow = '';
        if (menuToggle) menuToggle.setAttribute('aria-expanded', 'false');
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.preventDefault();
            const isOpen = mobilePanel && mobilePanel.classList.contains('is-open');
            if (isOpen) {
                closeMenu();
            } else {
                openMenu();
            }
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeMenu);
    }

    if (overlay) {
        overlay.addEventListener('click', closeMenu);
    }

    groupToggles.forEach(function(button) {
        button.addEventListener('click', function() {
            const group = button.parentElement;
            const isOpen = group.classList.contains('is-open');

            groupToggles.forEach(function(item) {
                const parent = item.parentElement;
                parent.classList.remove('is-open');
                item.setAttribute('aria-expanded', 'false');
            });

            if (!isOpen) {
                group.classList.add('is-open');
                button.setAttribute('aria-expanded', 'true');
            }
        });
    });

    if (langToggle && langBox) {
        langToggle.addEventListener('click', function() {
            langBox.classList.toggle('is-open');
            const isOpen = langBox.classList.contains('is-open');
            langToggle.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('click', function(event) {
            if (!langBox.contains(event.target)) {
                langBox.classList.remove('is-open');
                langToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMenu();
            if (langBox) {
                langBox.classList.remove('is-open');
                if (langToggle) langToggle.setAttribute('aria-expanded', 'false');
            }
        }
    });

    window.addEventListener('resize', function() {
        if (window.innerWidth > 991) {
            closeMenu();
        }
    });
});
</script>
  
  </body>
</html>