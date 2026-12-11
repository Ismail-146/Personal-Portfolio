<?php
require_once __DIR__ . '/admin/config.php';
function rsEsc($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function rsAll(mysqli $conn,string $table,bool $onlyActive=true): array {
 $allowed=['resume_education','resume_skills','resume_experience','resume_awards','resume_footer_links','resume_social','resume_messages'];
 if (!in_array($table,$allowed,true)) throw new RuntimeException('Invalid table');
 $where=$onlyActive?' WHERE is_active=1':'';
 $sort=$table==='resume_messages'?'created_at DESC, id DESC':'sort_order ASC,id ASC';
 $res=mysqli_query($conn,"SELECT * FROM `$table`$where ORDER BY $sort");
 if (!$res) throw new RuntimeException(mysqli_error($conn));
 return mysqli_fetch_all($res,MYSQLI_ASSOC);
}
function rsSettings(mysqli $conn): array { $r=mysqli_query($conn,'SELECT * FROM resume_settings WHERE id=1');return mysqli_fetch_assoc($r) ?: []; }
function rsSafeUrl($url): string {
 $url=trim((string)$url);
 if ($url==='' || $url==='#') return '#';
 if (preg_match('~^https?://[^\s]+$~i',$url) || preg_match('~^mailto:[^\s@]+@[^\s@]+\.[^\s@]+$~i',$url) || preg_match('~^tel:[+0-9() -]+$~',$url)) return $url;
 if (!preg_match('~^(?!//)(?![a-z][a-z0-9+.-]*:)[a-zA-Z0-9_./?&=%#-]+$~i',$url)) throw new RuntimeException('Invalid URL');
 return $url;
}
$rs = rsSettings($conn);
$educations=rsAll($conn,'resume_education');
$skills=rsAll($conn,'resume_skills');
$experiences=rsAll($conn,'resume_experience');
$awards=rsAll($conn,'resume_awards');
$footerLinks=rsAll($conn,'resume_footer_links');
$socials=rsAll($conn,'resume_social');
if (empty($_SESSION['resume_csrf_public'])) $_SESSION['resume_csrf_public']=bin2hex(random_bytes(32));
$contactMessage='';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['resume_contact']??'')==='1') {
 try {
  if (!empty($_POST['bot_trap'])) throw new RuntimeException('Invalid submission');
  if (!hash_equals($_SESSION['resume_csrf_public'],(string)($_POST['token']??''))) throw new RuntimeException('Please reload the form.');
  $n=trim((string)($_POST['name']??''));$e=trim((string)($_POST['email']??''));$m=trim((string)($_POST['message']??''));
  if (mb_strlen($n)<2 || mb_strlen($n)>120 || !filter_var($e,FILTER_VALIDATE_EMAIL) || mb_strlen($e)>190 || mb_strlen($m)<5 || mb_strlen($m)>5000) throw new RuntimeException('Please enter valid name, email and message.');
  $stmt=mysqli_prepare($conn,'INSERT INTO resume_messages(sender_name,sender_email,message) VALUES(?,?,?)');
  mysqli_stmt_bind_param($stmt,'sss',$n,$e,$m);mysqli_stmt_execute($stmt);
  $_SESSION['resume_contact_notice']='Message sent successfully.';
  header('Location: resume.php?sent=1#contact_modal');exit;
 } catch(Throwable $ex) {$contactMessage=$ex->getMessage();}
}
if (isset($_GET['sent']) && !empty($_SESSION['resume_contact_notice'])) {$contactMessage=$_SESSION['resume_contact_notice'];unset($_SESSION['resume_contact_notice']);}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tag -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Seo Meta -->
    <meta name="description" content="<?= rsEsc($rs['meta_description']) ?>">
    <meta name="keywords" content="<?= rsEsc($rs['meta_keywords']) ?>">

    <title><?= rsEsc($rs['page_title']) ?></title>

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
    <style>
        /* Skill % badge: show below the bar so long names don't overlap */
.expertise .expertise__item {
  padding-bottom: 1.5rem;
}
.expertise .progress .progress__bar:after {
  top: 0.75rem;
}
    </style>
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
                    <?php if ($rs['show_logo']): ?><a href="index.php" class="brand">
                        <img src="<?= rsEsc($rs['logo_path']) ?>" alt="Logo">
                        <div class="hidden">Logo</div>
                    </a><?php endif; ?>
                </div>

                <!-- Header right -->
                <div class="header-link">
                    <?php if ($rs['show_contact']): ?><a role="button" class="button button--primary" data-modal="#contact_modal">
                        <img src="assets/images/icons/email.svg" class="svg" alt="">
                        <div class="hidden">Contact</div>
                        <div class="button__inner">
                            <span data-text="<?= rsEsc($rs['contact_button']) ?>"><?= rsEsc($rs['contact_button']) ?></span>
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
                    <!-- Start:: Page head [[ Find at scss/framework/core.scss ]] -->
                    <div class="page-head">
                        <div class="page-head__title">
                            <h1 class="fw-normal fs-64"><?= rsEsc($rs['intro_light']) ?> <span class="fw-light"><?= rsEsc($rs['intro_bold']) ?></span></h1>
                        </div>
                        <div class="page-head__content">
                            <p><?= rsEsc($rs['intro_description']) ?></p>
                        </div>
                    </div>
                    <!-- End:: Page head -->

                    <!-- Start:: Resume cover [[ Find at scss/framework/resume.scss ]] -->
                    <?php if ($rs['show_cover']): ?><div class="resume-cover" data-animate="fade-up">
                        <img src="<?= rsEsc($rs['cover_path']) ?>" alt="Resume cover">
                        <?php if (!empty($rs['cv_path'])): ?><a href="<?= rsEsc($rs['cv_path']) ?>" class="resume-cover__link" download>
                            <img src="assets/images/hero/download.svg" alt="">
                            <span class="hidden">Download</span>
                        </a><?php endif; ?>
                    </div><?php endif; ?>
                    <!-- End:: Resume cover -->
                </div>
                <!-- End:: Container -->
            </section>
            <!-- End:: Inner intro section -->

            <?php if ($rs['show_education']): ?><section class="section"><div class="container">
              <div class="section__head" data-animate="fade-up"><div class="section__subtitle"><?= rsEsc($rs['education_kicker']) ?></div><h2 class="section__title fw-normal"><?= rsEsc($rs['education_title']) ?></h2></div>
              <div class="row education">
              <?php $ei=0; foreach($educations as $ed): ?>
                <div class="education__item" data-animate="fade-up"><div class="card"><div class="card__body"><p class="fw-semibold"><?= rsEsc($ed['years']) ?></p><p class="fw-medium"><?= rsEsc($ed['institution']) ?></p></div><div class="card__foot"><div class="fw-normal h5"><?= rsEsc($ed['qualification']) ?></div></div></div></div>
                <?php $ei++; if ($ei===2 && $rs['show_education_note']): ?>
                <div class="education__content" data-animate="fade-up"><div class="card"><div class="card__body"><div class="fw-normal h4"><?= rsEsc($rs['education_note_title']) ?></div><p><?= rsEsc($rs['education_note_text']) ?></p></div></div></div>
                <div class="education__image" data-animate="fade-up"><div class="card card--cover"><img src="<?= rsEsc($rs['education_image']) ?>" alt="Education"></div></div>
                <?php endif; ?>
              <?php endforeach; ?>
              <?php if ($ei<2 && $rs['show_education_note']): ?><div class="education__content"><div class="card"><div class="card__body"><div class="fw-normal h4"><?= rsEsc($rs['education_note_title']) ?></div><p><?= rsEsc($rs['education_note_text']) ?></p></div></div></div><div class="education__image"><div class="card card--cover"><img src="<?= rsEsc($rs['education_image']) ?>" alt="Education"></div></div><?php endif; ?>
              </div></div></section><?php endif; ?>

            <?php if ($rs['show_skills'] || $rs['show_experience']): ?><section class="section overflow-visible"><div class="container">
             <div class="section__head" data-animate="fade-up"><h2 class="section__title fw-normal"><?= rsEsc($rs['experience_title']) ?></h2></div><div class="row">
             <?php if ($rs['show_skills']): ?><div class="expertise"><div class="card"><div class="card__body">
             <?php foreach($skills as $sk): ?><div class="expertise__item"><p class="fw-medium"><?= rsEsc($sk['name']) ?></p><div class="progress" role="progressbar" aria-label="<?= rsEsc($sk['name']) ?>" aria-valuenow="<?= (int)$sk['percent'] ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress__bar" data-animate="width" data-width="<?= (int)$sk['percent'] ?>%"></div></div></div><?php endforeach; ?>
             </div></div></div><?php endif; ?>
             <?php if ($rs['show_experience']): ?><div class="experience"><?php foreach($experiences as $ex): ?><div class="experience__item" data-animate="fade-up"><div class="row"><div class="experience__title"><p class="fw-semibold"><?= rsEsc($ex['years']) ?></p><div class="fw-normal h4"><?= rsEsc($ex['company']) ?></div></div><div class="experience__content"><p class="fw-semibold experience__content__title"><?= rsEsc($ex['role']) ?></p><p><?= nl2br(rsEsc($ex['description'])) ?></p></div></div></div><?php endforeach; ?></div><?php endif; ?>
             </div></div></section><?php endif; ?>

            <?php if ($rs['show_awards']): ?><section class="section"><div class="container"><div class="section__head text-center" data-animate="fade-up"><h2 class="fw-normal"><?= rsEsc($rs['awards_title']) ?></h2></div>
            <div class="swiper swiper--visible swiper--slide-stretch" data-marquee="true" data-animate="fade-up"><div class="swiper-wrapper">
            <?php foreach($awards as $aw): ?><div class="swiper-slide"><div class="card award-card"><div class="card__body"><p class="fw-semibold"><?= rsEsc($aw['year']) ?></p><div class="fw-normal h4"><?= rsEsc($aw['title']) ?></div></div><?php if ($aw['image_path']): ?><div class="card__foot text-right"><img src="<?= rsEsc($aw['image_path']) ?>" alt="Award"></div><?php endif; ?></div></div><?php endforeach; ?>
            </div></div></div></section><?php endif; ?>

        </main>
        <!-- End:: Main -->

        <!-- Start:: Footer [[ Find at scss/components/footer.scss ]] -->
        <?php if ($rs['show_footer']): ?><footer id="footer"><div class="container"><div class="footer-card"><div class="footer-top">
           <?php if ($rs['show_contact']): ?><a role="button" class="footer-title fs-64" data-modal="#contact_modal"><?= rsEsc($rs['footer_light']) ?> <span class="fw-light"><?= rsEsc($rs['footer_bold']) ?></span></a><a role="button" class="footer-arrow" data-modal="#contact_modal"><img src="assets/images/icons/arrow-left-top.svg" alt=""><span class="hidden">Get in Touch</span></a><?php endif; ?></div>
           <div class="footer-content"><nav class="navbar"><ul><?php foreach($footerLinks as $fl): ?><li><a href="<?= rsEsc($fl['url']) ?>"><?= rsEsc($fl['label']) ?></a></li><?php endforeach; ?></ul></nav>
           <ul class="social"><?php foreach($socials as $sl): ?><li><a href="<?= rsEsc($sl['url']) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= rsEsc($sl['icon_path']) ?>" alt=""><div class="hidden"><?= rsEsc($sl['label']) ?></div></a></li><?php endforeach; ?></ul></div>
           <div id="email" class="swiper" data-marquee="true" data-space="100"><div class="swiper-wrapper"><div class="swiper-slide fw-medium"><?= rsEsc($rs['footer_email']) ?></div></div></div>
           </div><div class="footer-copy text-center"><?= rsEsc($rs['footer_copy']) ?></div></div></footer><?php endif; ?>
        <!-- End:: Footer -->


        <!-- Start:: Contact modal [[ Find at scss/components/modal.scss ]] -->
        <?php if ($rs['show_contact']): ?><div class="modal" id="contact_modal" tabindex="-1" aria-labelledby="contact_modal_label" aria-hidden="true"><div class="modal__container"><div class="modal__dialog"><a role="button" class="modal__close" data-close="modal"><img src="assets/images/icons/close.svg" alt=""><div class="hidden">Close</div></a>
        <div class="text-center modal__dialog__head"><h2 class="fw-normal" id="contact_modal_label"><?= rsEsc($rs['contact_title']) ?></h2><p><?= rsEsc($rs['contact_description']) ?></p></div>
        <form action="resume.php#contact_modal" method="post"><input type="hidden" name="resume_contact" value="1"><input type="hidden" name="token" value="<?= rsEsc($_SESSION['resume_csrf_public']) ?>"><input type="text" name="bot_trap" autocomplete="off" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px">
        <div class="form-group"><label for="name" class="form-label">Full Name</label><input type="text" name="name" id="name" class="form-control" required maxlength="120"></div>
        <div class="form-group"><label for="mail" class="form-label">Email ID</label><input type="email" name="email" id="mail" class="form-control" required maxlength="190"></div>
        <div class="form-group"><label for="message" class="form-label">Message</label><textarea name="message" id="message" rows="4" class="form-control" minlength="5" maxlength="5000" required></textarea></div>
        <div class="text-center"><button type="submit" id="contact_btn" class="button button--white"><span class="button__inner"><span data-text="Send Now">Send Now</span></span></button></div></form>
        <?php if ($contactMessage): ?><p role="status" style="padding-top:15px"><?= rsEsc($contactMessage) ?></p><?php endif; ?>
        </div></div></div><?php endif; ?>
        <!-- End:: Contact modal -->

        <!-- Form message [[ Find at scss/components/forms.scss ]] -->
        <div id="form_message"></div>

    </div>


    <!-- Scripts -->
    <script src="assets/js/plugins.js"></script>
    <script src="assets/js/scripts.js"></script>
    
</body>
</html