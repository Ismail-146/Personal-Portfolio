<?php
require_once __DIR__.'/admin/config.php';
// Uses existing admin/config.php with $conn = mysqli_connect(...).
function ab_h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ab_rows(mysqli $conn, string $query): array { $r=mysqli_query($conn,$query); if (!$r) throw new RuntimeException(mysqli_error($conn)); return mysqli_fetch_all($r,MYSQLI_ASSOC); }
function ab_exec(mysqli $conn,string $sql,string $types='',array $params=[]): void {
 $stmt=mysqli_prepare($conn,$sql); if (!$stmt) throw new RuntimeException(mysqli_error($conn));
 if ($params) { $refs=[]; foreach ($params as $i=>$val) $refs[$i]=&$params[$i]; mysqli_stmt_bind_param($stmt,$types,...$refs); }
 if (!mysqli_stmt_execute($stmt)) { $err=mysqli_stmt_error($stmt);mysqli_stmt_close($stmt);throw new RuntimeException($err); }
 mysqli_stmt_close($stmt);
}
function ab_settings(mysqli $conn):array {return ab_rows($conn,'SELECT * FROM about_settings WHERE id=1')[0] ?? [];}
function ab_items(mysqli $conn,string $kind,bool $activeOnly=false):array {
 $allowed=['info','stat','client','testimonial','footer_nav','social'];if(!in_array($kind,$allowed,true))return [];
 return ab_rows($conn,"SELECT * FROM about_items WHERE item_type='".$kind."'".($activeOnly?' AND is_active=1':'').' ORDER BY sort_order,id');
}

$about=ab_settings($conn);
$aboutData=[];foreach(['info','stat','client','testimonial','footer_nav','social'] as $type)$aboutData[$type]=ab_items($conn,$type,true);
if (session_status()!==PHP_SESSION_ACTIVE)session_start();
if (empty($_SESSION['about_public_csrf']))$_SESSION['about_public_csrf']=bin2hex(random_bytes(32));
$aboutNotice='';
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['about_contact_action']??'')==='send'){
 $name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$message=trim((string)($_POST['message']??''));
 if(!hash_equals($_SESSION['about_public_csrf'],(string)($_POST['csrf']??'')) || !empty($_POST['bot_trap']) || mb_strlen($name)<2 || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>190 || mb_strlen($message)<5 || mb_strlen($message)>5000){$aboutNotice='Please check your input and try again.';}
 else{ab_exec($conn,'INSERT INTO about_messages(sender_name,sender_email,message) VALUES(?,?,?)','sss',[$name,$email,$message]);$_SESSION['about_contact_sent']=true;header('Location: about.php?sent=1#contact_modal');exit;}
}
if(($_GET['sent']??'')==='1' && !empty($_SESSION['about_contact_sent'])){$aboutNotice='Your message was sent successfully.';unset($_SESSION['about_contact_sent']);}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tag -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Seo Meta -->
    <meta name="description" content="<?=ab_h($about['meta_description'])?>">
    <meta name="keywords" content="<?=ab_h($about['meta_keywords'])?>">

    <title><?=ab_h($about['page_title'])?></title>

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
        <?php if(!empty($about['show_header'])): ?><header id="header">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Header left -->
                <div class="header-link">
                    <a href="index.php" class="brand">
                        <img src="<?=ab_h($about['header_logo'])?>" alt="">
                        <div class="hidden">Logo</div>
                    </a>
                </div>

                <!-- Header right -->
                <div class="header-link">
                    <a role="button" class="button button--primary" data-modal="#contact_modal">
                        <img src="assets/images/icons/email.svg" class="svg" alt="">
                        <div class="hidden">Contact</div>
                        <div class="button__inner">
                            <span data-text="<?=ab_h($about['header_contact_label'])?>"><?=ab_h($about['header_contact_label'])?></span>
                        </div>
                    </a>
                </div>
            </div>
            <!-- End:: Container -->
        </header><?php endif; ?>
        <!-- End:: Header -->

        <!-- Start:: Main [[ Find at scss/framework/core.scss ]] -->
        <main id="main">

            <!-- Start:: Inner intro section [[ Find at scss/components/intro.scss ]] -->
            <?php if(!empty($about['show_intro'])): ?><section id="inner_intro">
                <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
                <div class="container">
                    <!-- Start:: Page head [[ Find at scss/framework/core.scss ]] -->
                    <div class="page-head">
                        <div class="text-center">
                            <div class="section__subtitle"><?=ab_h($about['intro_kicker'])?></div>
                            <h1 class="fw-normal fs-64"><span class="fw-light"><?=ab_h($about['intro_light'])?></span> <?=ab_h($about['intro_bold'])?></h1>
                            <p><?=ab_h($about['intro_description'])?></p>
                        </div>
                    </div>
                    <!-- End:: Page head -->
                    
                    <!-- Start:: Card [[ Find at scss/components/card.scss ]] -->
<?php if(!empty($about['show_info'])): ?><div class="card info-card" data-animate="fade-up"><div class="card__body"><div class="row">
<?php foreach($aboutData['info'] as $it):?><div class="info-card__item"><div class="info-card__icon"><?php if($it['image_path']):?><img src="<?=ab_h($it['image_path'])?>" alt=""><?php endif;?></div><div class="info-card__content"><div class="fw-normal h4"><?=ab_h($it['title'])?></div><?php if($it['url']):?><a href="<?=ab_h($it['url'])?>"><?=ab_h($it['body'])?></a><?php else:?><p><?=ab_h($it['body'])?></p><?php endif;?></div></div><?php endforeach;?>
</div></div></div><?php endif;?>

                    <!-- Start:: Analytics [[ Find at scss/framework/about.scss ]] -->
<?php if(!empty($about['show_stats'])): ?><div class="row analytics"><?php foreach($aboutData['stat'] as $it):?><div class="analytics__item"><div class="h1 fs-64"><span data-counter><?=ab_h($it['body'])?></span><?=ab_h($it['suffix'])?></div><div class="h5 fw-normal"><?=ab_h($it['title'])?></div></div><?php endforeach;?></div><?php endif;?>
                    <!-- End:: Analytics -->
                </div>
                <!-- End:: Container -->
            </section><?php endif; ?>
            <!-- End:: Inner intro section -->

            <!-- Start:: Section [[ Find at scss/framework/core.scss ]] -->
<?php if(!empty($about['show_clients'])): ?><div class="section"><div class="container"><div class="swiper swiper--visible swiper--slide-stretch" data-marquee="true" data-animate="fade-up"><div class="swiper-wrapper">
<?php foreach($aboutData['client'] as $i=>$it):?><?php if($i===3):?><div class="swiper-slide"><div class="card logo-title text-center"><div class="card__body"><div class="h3"><?=ab_h($about['client_title'])?></div></div></div></div><?php endif;?>
<div class="swiper-slide"><div class="card logo-card"><div class="card__body"><?php if($it['url']):?><a href="<?=ab_h($it['url'])?>"><?php endif;?><img src="<?=ab_h($it['image_path'])?>" alt="<?=ab_h($it['title'])?>"><?php if($it['url']):?></a><?php endif;?></div></div></div><?php endforeach;?>
</div></div></div></div><?php endif;?>
            <!-- End:: Section -->

            <!-- Start:: Section [[ Find at scss/framework/core.scss ]] -->
<?php if(!empty($about['show_testimonials'])): ?><section class="section"><div class="container"><div class="section__head text-center" data-animate="fade-up"><h2 class="fw-normal"><?=ab_h($about['testimonial_heading'])?></h2></div><div class="row testimonial">
<?php foreach($aboutData['testimonial'] as $i=>$it):?><?php if($i===2):?><div class="testimonial__image" data-animate="fade-up"><div class="card card--cover"><img src="<?=ab_h($about['testimonial_feature_image'])?>" alt=""></div></div><div class="testimonial__title" data-animate="fade-up"><div class="card text-center"><div class="card__body"><h3><?=ab_h($about['testimonial_feature_title'])?></h3></div></div></div><?php endif;?>
<div class="testimonial__item" data-animate="fade-up"><div class="card testimonial__card"><img src="assets/images/icons/quote.svg" class="quote" alt=""><div class="card__body"><p><?=nl2br(ab_h($it['body']))?></p><div class="testimonial__card__avatar"><div class="testimonial__card__avatar__image"><?php if($it['image_path']):?><img src="<?=ab_h($it['image_path'])?>" alt=""><?php endif;?></div><div class="testimonial__card__avatar__name"><?=ab_h($it['title'])?></div></div></div></div></div><?php endforeach;?>
</div></div></section><?php endif;?>
            <!-- End:: Section -->

        </main>
        <!-- End:: Main -->

        <!-- Start:: Footer [[ Find at scss/components/footer.scss ]] -->
<?php if(!empty($about['show_footer'])): ?><footer id="footer"><div class="container"><div class="footer-card"><div class="footer-top"><a role="button" class="footer-title fs-64" data-modal="#contact_modal"><?=ab_h($about['footer_title'])?></a><a role="button" class="footer-arrow" data-modal="#contact_modal"><img src="assets/images/icons/arrow-left-top.svg" alt=""><span class="hidden">Get in Touch</span></a></div><div class="footer-content"><nav class="navbar"><ul><?php foreach($aboutData['footer_nav'] as $it):?><li><a href="<?=ab_h($it['url'])?>"><?=ab_h($it['title'])?></a></li><?php endforeach;?></ul></nav><ul class="social"><?php foreach($aboutData['social'] as $it):?><li><a href="<?=ab_h($it['url'])?>" target="_blank" rel="noopener noreferrer"><img src="<?=ab_h($it['image_path'])?>" class="svg" alt=""><div class="hidden"><?=ab_h($it['title'])?></div></a></li><?php endforeach;?></ul></div><div id="email" class="swiper" data-marquee="true" data-space="100"><div class="swiper-wrapper"><div class="swiper-slide fw-medium"><?=ab_h($about['footer_email'])?></div></div></div></div><div class="footer-copy text-center"><?=ab_h($about['footer_copyright'])?></div></div></footer><?php endif;?>
        <!-- End:: Footer -->


        <!-- Start:: Contact modal [[ Find at scss/components/modal.scss ]] -->
<?php if(!empty($about['show_contact'])): ?><div class="modal" id="contact_modal" tabindex="-1" aria-labelledby="contact_modal_label" aria-hidden="true"><div class="modal__container"><div class="modal__dialog"><a role="button" class="modal__close" data-close="modal"><img src="assets/images/icons/close.svg" alt=""><div class="hidden">Close</div></a><div class="text-center modal__dialog__head"><h2 class="fw-normal" id="contact_modal_label"><?=ab_h($about['contact_title'])?></h2><p><?=ab_h($about['contact_description'])?></p></div><form action="about.php#contact_modal" method="post"><input type="hidden" name="about_contact_action" value="send"><input type="hidden" name="csrf" value="<?=ab_h($_SESSION['about_public_csrf'])?>"><input type="text" name="bot_trap" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true"><div class="form-group"><label for="name" class="form-label">Full Name</label><input type="text" name="name" id="name" class="form-control" required maxlength="120"></div><div class="form-group"><label for="mail" class="form-label">Email ID</label><input type="email" name="email" id="mail" class="form-control" required maxlength="190"></div><div class="form-group"><label for="message" class="form-label">Message</label><textarea name="message" id="message" rows="4" class="form-control" required minlength="5" maxlength="5000"></textarea></div><div class="text-center"><button type="submit" id="contact_btn" class="button button--white"><span class="button__inner"><span data-text="Send Now">Send Now</span></span></button></div></form><?php if($aboutNotice):?><p role="status"><?=ab_h($aboutNotice)?></p><?php endif;?></div></div></div><?php endif;?>
        <!-- End:: Contact modal -->

        <!-- Form message [[ Find at scss/components/forms.scss ]] -->
        <div id="form_message"></div>

    </div>


    <!-- Scripts -->
    <script src="assets/js/plugins.js"></script>
    <script src="assets/js/scripts.js"></script>
    
</body>
</html>