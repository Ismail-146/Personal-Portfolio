<?php
// INDEX.PHP: put this block at the very top, before <!DOCTYPE html>.
declare(strict_types=1);
require_once __DIR__ . '/admin/config.php';

// Use the existing MySQLi connection from config.php. No extra DB file.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function phEsc($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function phQuery(mysqli $conn, string $sql, array $params = []): mysqli_result|bool {
    $stmt = $conn->prepare($sql);
    try {
        if ($params) {
            $values = array_values($params);
            $types = '';
            foreach ($values as $v) $types .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
            $stmt->bind_param($types, ...$values);
        }
        $stmt->execute();
        if ($stmt->field_count > 0) {
            $result = $stmt->get_result();
            return $result;
        }
        return true;
    } finally { $stmt->close(); }
}
function phSetting(mysqli $conn): array {
    return phQuery($conn, 'SELECT * FROM portfolio_home_settings WHERE id=1')->fetch_assoc() ?: [];
}

$db = $conn;
$home = phSetting($db);
$nav = [];
foreach (phQuery($db, 'SELECT * FROM portfolio_home_nav WHERE is_active=1 ORDER BY id') as $item) $nav[$item['nav_key']] = $item;
$social = phQuery($db, 'SELECT * FROM portfolio_home_social WHERE is_active=1 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$contactResult = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['contact_action'] ?? '') === 'send_message') {
    if (!empty($_POST['bot_trap'])) {
        http_response_code(400);
        $contactResult = 'Request rejected.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $mail = trim((string)($_POST['email'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || !filter_var($mail, FILTER_VALIDATE_EMAIL) || mb_strlen($mail) > 190 || mb_strlen($message) < 5 || mb_strlen($message) > 5000) {
            http_response_code(422);
            $contactResult = 'Please enter a valid name, email and message (5–5000 characters).';
        } else {
            // Basic per-session CSRF protection below; a public form should also have rate limiting in production.
            if (session_status() !== PHP_SESSION_ACTIVE) session_start();
            if (empty($_SESSION['public_csrf']) || !hash_equals($_SESSION['public_csrf'],(string)($_POST['public_csrf'] ?? ''))) {
                http_response_code(403); $contactResult='Form expired. Refresh and try again.';
            } else {
                phQuery($db, 'INSERT INTO portfolio_home_messages (name,email,message) VALUES (?,?,?)', [$name,$mail,$message]);
                $_SESSION['public_contact_sent'] = true;
                header('Location: index.php?contact=sent#contact_modal'); exit;
            }
        }
    }
}
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['public_csrf'])) $_SESSION['public_csrf'] = bin2hex(random_bytes(32));
if (!empty($_SESSION['public_contact_sent']) && ($_GET['contact'] ?? '') === 'sent') { $contactResult='Your message has been sent successfully.'; unset($_SESSION['public_contact_sent']); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tag -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Seo Meta -->
    <meta name="description" content="<?= phEsc($home['meta_description']) ?>">
    <meta name="keywords" content="<?= phEsc($home['meta_keywords']) ?>">

    <title><?= phEsc($home['page_title']) ?></title>

    <!-- Favicon -->
    <link href="assets/images/logos/favicon.png" rel="icon">

    <!-- IOS Touch Icons -->
    <link rel="apple-touch-icon" href="assets/images/logos/touch-icon-iphone.png">
    <link rel="apple-touch-icon" sizes="152x152" href="assets/images/logos/touch-icon-ipad.png">
    <link rel="apple-touch-icon" sizes="167x167" href="assets/images/logos/touch-icon-ipad-retina.png">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/images/logos/touch-icon-iphone-retina.png">

    <!-- Google fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Red+Rose:wght@300..700&display=swap" rel="stylesheet">

    <!-- Styles -->
    <link href="assets/css/plugins.css" rel="stylesheet" type="text/css">
    <link href="assets/css/styles.css" rel="stylesheet" type="text/css">
</head>
<body data-barba="wrapper" data-magic-cursor="true">
    
    <!-- Page loader [[ Find at scss/components/loader.scss ]] -->
    <div id="loader">
        <span id="loader_text" data-splitting>loading</span>
        <svg id="loader_shape" width="100%" height="100vh" preserveAspectRatio="none" viewBox="0 0 1440 800">
			<path d="M -44,-50 C -52.71,28.52 15.86,8.186 184,14.69 383.3,22.39 462.5,12.58 638,14 835.5,15.6 987,6.4 1194,13.86 1661,30.68 1652,-36.74 1582,-140.1 1512,-243.5 15.88,-589.5 -44,-50 Z" 
            data-path="M -44,-50 C -137.1,117.4 67.86,445.5 236,452 435.3,459.7 500.5,242.6 676,244 873.5,245.6 957,522.4 1154,594 1593,753.7 1793,226.3 1582,-126 1371,-478.3 219.8,-524.2 -44,-50 Z" />
		</svg>
    </div>

    <div data-barba="container" data-barba-namespace="home">
    
        <!-- Start:: Header [[ Find at scss/components/header.scss ]] -->
        <header id="header">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Header left -->
                <div class="header-link">
                    <?php if ($home['show_logo']): ?><a href="index.php" class="brand">
                        <img src="<?= phEsc($home['logo_path']) ?>" alt="Portfolio logo">
                        <div class="hidden">Logo</div>
                    </a><?php endif; ?>
                </div>

                <!-- Header right -->
                <div class="header-link">
                    <?php if ($home['show_contact']): ?><a role="button" class="button button--primary" data-modal="#contact_modal">
                        <img src="assets/images/icons/email.svg" class="svg" alt="">
                        <div class="hidden">Contact</div>
                        <div class="button__inner">
                            <span data-text="<?= phEsc($home['contact_button']) ?>"><?= phEsc($home['contact_button']) ?></span>
                        </div>
                    </a><?php endif; ?>
                </div>
            </div>
            <!-- End:: Container -->
        </header>
        <!-- End:: Header -->

        <!-- Start:: Main [[ Find at scss/framework/core.scss ]] -->
        <main id="main">

            <!-- Hero image [[ Find at scss/components/intro.scss ]] -->
            <?php if ($home['show_hero']): ?><div class="hero hero--1"><img src="<?= phEsc($home['hero_path']) ?>" alt="<?= phEsc($home['hero_alt']) ?>"></div><?php endif; ?>

            <!-- Start:: Intro section [[ Find at scss/components/intro.scss ]] -->
            <section id="intro">
                <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
                <div class="container">
                    <!-- Start:: Intro container [[ Find at scss/components/intro.scss ]] -->
                    <div class="intro-container">
                        <!-- Start:: Intro head [[ Find at scss/components/intro.scss ]] -->
                        <div class="intro-head">
                            <h1 class="intro-title" data-splitting="words"><?= phEsc($home['intro_name']) ?></h1>
                        </div>
                        <!-- End:: Intro head -->

                        <!-- Start:: navigation [[ Find at scss/components/navigation.scss ]] -->
                        <?php if ($home['show_navigation']): ?>
<nav class="navigation"><div class="navigation__container">
<?php if (isset($nav['about'])): ?><div class="navigation__item"><a href="<?= phEsc($nav['about']['url']) ?>" class="navigation__card navigation__card--1 text-center"><div><img src="assets/images/icons/user.svg" alt=""><div class="h5"><?= phEsc($nav['about']['label']) ?></div></div></a></div><?php endif; ?>
<?php if (isset($nav['portfolio'])): ?><div class="navigation__item"><div class="navigation__link text-left"><a href="<?= phEsc($nav['portfolio']['url']) ?>"><div class="h5"><?= phEsc($nav['portfolio']['label']) ?></div><div class="navigation__text"><?= phEsc($nav['portfolio']['description']) ?></div><img src="assets/images/icons/arrow-right.svg" alt=""></a></div></div><?php endif; ?>
<?php if (isset($nav['blog'])): ?><div class="navigation__item"><div class="navigation__link text-right"><a href="<?= phEsc($nav['blog']['url']) ?>"><div class="h5"><?= phEsc($nav['blog']['label']) ?></div><div class="navigation__text"><?= phEsc($nav['blog']['description']) ?></div><img src="assets/images/icons/arrow-left.svg" alt=""></a></div></div><?php endif; ?>
<?php if (isset($nav['resume'])): ?><div class="navigation__item"><a href="<?= phEsc($nav['resume']['url']) ?>" class="navigation__card navigation__card--2 text-center"><div><img src="assets/images/icons/notepad.svg" alt=""><div class="h5" data-text="<?= phEsc($nav['resume']['label']) ?>"><?= phEsc($nav['resume']['label']) ?></div></div></a></div><?php endif; ?>
<?php if (isset($nav['services'])): ?><div class="navigation__item"><a href="<?= phEsc($nav['services']['url']) ?>" class="navigation__card navigation__card--3 text-center"><div><img src="assets/images/icons/gear.svg" alt=""><div class="h5" data-text="<?= phEsc($nav['services']['label']) ?>"><?= phEsc($nav['services']['label']) ?></div></div></a></div><?php endif; ?>
</div></nav><?php endif; ?>
                        <!-- End:: navigation -->

                        <!-- Start:: Social [[ Find at scss/components/social.scss ]] -->
                        <?php if ($home['show_social'] && $social): ?><ul class="social"><?php foreach($social as $item): ?><li><a href="<?= phEsc($item['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= phEsc($item['label']) ?>"><img src="<?= phEsc($item['icon_path']) ?>" alt=""><div class="hidden"><?= phEsc($item['label']) ?></div></a></li><?php endforeach; ?></ul><?php endif; ?>
                        <!-- End:: Social -->
                    </div>
                    <!-- End:: Intro container -->
                </div>
                <!-- End:: Container -->
            </section>
            <!-- End:: Intro section -->

            <!-- Email marquee slider  [[ Find at scss/framework/core.scss ]] -->
            <?php if ($home['show_marquee']): ?><div id="email" class="swiper" data-marquee="true" data-space="100">
                <div class="swiper-wrapper">
                    <div class="swiper-slide fw-medium"><?= phEsc($home['marquee_email']) ?></div>
                </div>
            </div>

<?php endif; ?>
        </main>
        <!-- End:: Main -->


        <!-- Start:: Contact modal [[ Find at scss/components/modal.scss ]] -->
        <?php if ($home['show_contact']): ?><div class="modal" id="contact_modal" tabindex="-1" aria-labelledby="contact_modal_label" aria-hidden="true">
            <div class="modal__container">
                <div class="modal__dialog">
                    <a role="button" class="modal__close" data-close="modal">
                        <img src="assets/images/icons/close.svg" alt="">
                        <div class="hidden">Close</div>
                    </a>
                    <div class="text-center modal__dialog__head">
                        <h2 class="fw-normal" id="contact_modal_label"><?= phEsc($home['contact_title']) ?></h2>
                        <p><?= phEsc($home['contact_description']) ?></p>
                    </div>
                    <form action="index.php#contact_modal" method="post"><input type="hidden" name="contact_action" value="send_message"><input type="hidden" name="public_csrf" value="<?= phEsc($_SESSION['public_csrf']) ?>"><input type="text" name="bot_trap" autocomplete="off" tabindex="-1" style="position:absolute;left:-9999px" aria-hidden="true">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" required maxlength="120">
                        </div>
                        <div class="form-group">
                            <label for="mail" class="form-label">Email ID</label>
                            <input type="email" id="mail" name="email" class="form-control" required maxlength="190">
                        </div>
                        <div class="form-group">
                            <label for="message" class="form-label">Message</label>
                            <textarea name="message" id="message" rows="4" class="form-control" required minlength="5" maxlength="5000"></textarea>
                        </div>
                        <div class="text-center">
                            <button type="submit" id="contact_btn" class="button button--white">
                                <span class="button__inner">
                                    <span data-text="Send Now">Send Now</span>
                                </span>
                            </button>
                        </div>
                    </form><?php if ($contactResult): ?><p role="status" style="margin:15px 0;color:<?= str_contains($contactResult,'successfully')?'#198754':'#b42318' ?>"><?= phEsc($contactResult) ?></p><?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <!-- End:: Contact modal -->

        <!-- Form message [[ Find at scss/components/forms.scss ]] -->
        <div id="form_message"></div>

    </div>


    <!-- Scripts -->
    <script src="assets/js/plugins.js"></script>
    <script src="assets/js/scripts.js"></script>
    
</body>
</html>