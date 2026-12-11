<?php
require_once __DIR__ . '/admin/config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function svc_e($v): string {return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function svc_all(mysqli $conn,string $table,bool $active=true): array {
    $tables=['services','plans','faqs','links','socials']; if(!in_array($table,$tables,true))return [];
    $q=$conn->query('SELECT * FROM svc_'.$table.($active?' WHERE is_active=1':'').' ORDER BY sort_order ASC,id ASC');return $q->fetch_all(MYSQLI_ASSOC);
}
$settings=[];foreach($conn->query('SELECT `key`,`value` FROM svc_settings') as $r)$settings[$r['key']]=$r['value'];
function svc_s($key){global $settings;return svc_e($settings[$key]??'');}
function svc_show($key){global $settings;return !empty($settings['show_'.$key]);}
$services=svc_all($conn,'services');$plans=svc_all($conn,'plans');$faqs=svc_all($conn,'faqs');$links=svc_all($conn,'links');$socials=svc_all($conn,'socials');
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(empty($_SESSION['svc_csrf']))$_SESSION['svc_csrf']=bin2hex(random_bytes(32));
$contact_notice='';
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['svc_action']??'')==='contact'){
 $name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$message=trim((string)($_POST['message']??''));
 if(!empty($_POST['bot_trap'])){$contact_notice='Invalid submission.';}
 elseif(!hash_equals($_SESSION['svc_csrf'],(string)($_POST['csrf']??''))){$contact_notice='Form expired. Please reload the page and try again.';}
 elseif(mb_strlen($name)<2||mb_strlen($name)>120){$contact_notice='Please enter your name (2 to 120 characters).';}
 elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190){$contact_notice='Please enter a valid email address.';}
 elseif(mb_strlen($message)<5||mb_strlen($message)>5000){$contact_notice='Your message must be at least 5 characters.';}
 else{$stmt=$conn->prepare('INSERT INTO svc_messages (name,email,message) VALUES (?,?,?)');$stmt->bind_param('sss',$name,$email,$message);$stmt->execute();$_SESSION['svc_sent']=1;header('Location: services.php?sent=1#contact_modal');exit;}
}
if(!empty($_GET['sent'])&&!empty($_SESSION['svc_sent'])){$contact_notice='Your message was submitted successfully.';unset($_SESSION['svc_sent']);}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tag -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Seo Meta -->
    <meta name="description" content="<?= svc_s('meta_description') ?>">
    <meta name="keywords" content="<?= svc_s('meta_keywords') ?>">

    <title><?= svc_s('page_title') ?></title>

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

    <div data-barba="container" data-barba-namespace="default">
    
        <!-- Start:: Header [[ Find at scss/components/header.scss ]] -->
        <header id="header">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Header left -->
                <div class="header-link">
                    <?php if(svc_show('header')): ?><a href="index.php" class="brand">
                        <img src="<?= svc_s('logo') ?>" alt="Logo">
                        <div class="hidden">Logo</div>
                    </a><?php endif; ?>
                </div>

                <!-- Header right -->
                <div class="header-link">
                    <?php if(svc_show('contact')): ?><a role="button" class="button button--primary" data-modal="#contact_modal">
                        <img src="assets/images/icons/email.svg" class="svg" alt="">
                        <div class="hidden">Contact</div>
                        <div class="button__inner">
                            <span data-text="<?= svc_s('header_button') ?>"><?= svc_s('header_button') ?></span>
                        </div>
                    </a><?php endif; ?>
                </div>
            </div>
            <!-- End:: Container -->
        </header>
        <!-- End:: Header -->

        <!-- Start:: Main [[ Find at scss/framework/core.scss ]] -->
        <main id="main">

            <!-- Start:: Inner intro section [[ Find at scss/components/intro.scss ]] -->
            <section id="inner_intro">
                <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
                <div class="container">
                    <div class="page-head"><div class="page-head__title"><h1 class="fw-normal fs-64"><?= svc_s('heading_first') ?> <span class="fw-light"><?= svc_s('heading_light') ?></span></h1></div><div class="page-head__content"><p><?= nl2br(svc_s('intro_description')) ?></p></div></div>
                    <?php if(svc_show('services') && $services): ?><div class="swiper swiper--visible swiper--slide-stretch" data-marquee="true" data-animate="fade-up"><div class="swiper-wrapper">
                    <?php foreach($services as $item): ?><div class="swiper-slide"><div class="card service-card"><div class="card__body"><div class="service-card__head"><div class="h3 fw-normal"><?= svc_e($item['title']) ?></div><div class="service-card__icon"><img src="<?= svc_e($item['icon_path']) ?>" alt=""></div></div><p><?= nl2br(svc_e($item['description'])) ?></p></div><div class="card__image"><img src="<?= svc_e($item['image_path']) ?>" alt="<?= svc_e($item['title']) ?>"></div></div></div><?php endforeach; ?>
                    </div></div><?php endif; ?>
                </div>
                <!-- End:: Container -->
            </section>
            <!-- End:: Inner intro section -->

            <?php if(svc_show('pricing')): ?><section class="section"><div class="container"><div class="section__head" data-animate="fade-up"><div class="section__subtitle"><?= svc_s('pricing_subtitle') ?></div><h2 class="section__title fw-normal"><?= svc_s('pricing_heading') ?> <span class="fw-light"><?= svc_s('pricing_highlight') ?></span> <?= svc_s('pricing_suffix') ?></h2></div><div id="pricing" class="swiper swiper--visible swiper--slide-stretch" data-animate="fade-up"><div class="swiper-wrapper">
            <?php foreach($plans as $plan): ?><div class="swiper-slide"><div class="card plan-card <?= !empty($plan['is_pro'])?'plan-card--pro':'' ?>"><div class="card__head text-center"><p class="fw-medium"><?= svc_e($plan['name']) ?></p><div class="h3 fw-normal"><?= svc_e($plan['price']) ?></div></div><div class="card__body"><ul class="plan-info"><?php foreach(preg_split('/\r\n|\n|\r/',(string)$plan['features']) as $feature): if(trim($feature)!==''): ?><li><?= svc_e(trim($feature)) ?></li><?php endif;endforeach; ?></ul></div><div class="card__foot text-center"><a href="<?= svc_e($plan['button_url']) ?>" class="button <?= !empty($plan['is_pro'])?'button--white':'button--primary' ?>"><div class="button__inner"><span data-text="<?= svc_e($plan['button_text']) ?>"><?= svc_e($plan['button_text']) ?></span></div></a></div></div></div><?php endforeach; ?>
            </div><div class="swiper-scrollbar"></div></div></div></section><?php endif; ?>
            <?php if(svc_show('faq')): ?><section class="section"><div class="container"><div class="section__head text-center" data-animate="fade-up"><h2 class="fw-normal"><?= svc_s('faq_heading') ?> <span class="fw-light"><?= svc_s('faq_highlight') ?></span> <?= svc_s('faq_suffix') ?></h2></div><div class="collapses">
            <?php foreach($faqs as $i=>$faq): ?><div class="collapse" data-animate="fade-up" data-animate-delay="<?= min(900,($i*200)+100) ?>"><a role="button" class="collapse__head <?= $i===0?'active':'' ?>"><span class="collapse__title fw-normal h4"><?= svc_e($faq['question']) ?></span><img src="assets/images/icons/arrow-down.svg" class="collapse__arrow" alt=""></a><div class="collapse__body <?= $i===0?'show':'' ?>"><div class="collapse__body__content"><p><?= nl2br(svc_e($faq['answer'])) ?></p></div></div></div><?php endforeach; ?>
            </div></div></section><?php endif; ?>

        </main>
        <!-- End:: Main -->

        <?php if(svc_show('footer')): ?><footer id="footer"><div class="container"><div class="footer-card"><div class="footer-top"><a role="button" class="footer-title fs-64" data-modal="#contact_modal"><?= svc_s('footer_heading') ?> <span class="fw-light"><?= svc_s('footer_highlight') ?></span> <?= svc_s('footer_suffix') ?></a><a role="button" class="footer-arrow" data-modal="#contact_modal"><img src="assets/images/icons/arrow-left-top.svg" alt=""><span class="hidden">Contact</span></a></div><div class="footer-content"><nav class="navbar"><ul><?php foreach($links as $link): ?><li><a href="<?= svc_e($link['url']) ?>"><?= svc_e($link['label']) ?></a></li><?php endforeach; ?></ul></nav><ul class="social"><?php foreach($socials as $soc): ?><li><a href="<?= svc_e($soc['url']) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= svc_e($soc['icon_path']) ?>" class="svg" alt=""><div class="hidden"><?= svc_e($soc['label']) ?></div></a></li><?php endforeach; ?></ul></div><div id="email" class="swiper" data-marquee="true" data-space="100"><div class="swiper-wrapper"><div class="swiper-slide fw-medium"><?= svc_s('email') ?></div></div></div></div><div class="footer-copy text-center"><?= svc_s('copyright') ?></div></div></footer><?php endif; ?>

        <?php if(svc_show('contact')): ?><div class="modal" id="contact_modal" tabindex="-1" aria-labelledby="contact_modal_label" aria-hidden="true"><div class="modal__container"><div class="modal__dialog"><a role="button" class="modal__close" data-close="modal"><img src="assets/images/icons/close.svg" alt=""><div class="hidden">Close</div></a><div class="text-center modal__dialog__head"><h2 class="fw-normal" id="contact_modal_label"><?= svc_s('modal_heading') ?> <span class="fw-light"><?= svc_s('modal_highlight') ?></span></h2><p><?= svc_s('modal_description') ?></p></div><form action="services.php#contact_modal" method="post"><input type="hidden" name="svc_action" value="contact"><input type="hidden" name="csrf" value="<?= svc_e($_SESSION['svc_csrf']) ?>"><input type="text" name="bot_trap" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true"><div class="form-group"><label for="name" class="form-label">Full Name</label><input type="text" id="name" name="name" class="form-control" maxlength="120" required></div><div class="form-group"><label for="mail" class="form-label">Email ID</label><input type="email" id="mail" name="email" class="form-control" maxlength="190" required></div><div class="form-group"><label for="message" class="form-label">Message</label><textarea name="message" id="message" rows="4" class="form-control" minlength="5" maxlength="5000" required></textarea></div><div class="text-center"><button type="submit" id="contact_btn" class="button button--white"><span class="button__inner"><span data-text="Send Now">Send Now</span></span></button></div></form><?php if($contact_notice): ?><p role="status" style="margin-top:15px"><?= svc_e($contact_notice) ?></p><?php endif; ?></div></div></div><?php endif; ?>

        <!-- Form message [[ Find at scss/components/forms.scss ]] -->
        <div id="form_message"></div>

    </div>


    <!-- Scripts -->
    <script src="assets/js/plugins.js"></script>
    <script src="assets/js/scripts.js"></script>
    
</body>
</html>