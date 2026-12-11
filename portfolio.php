<?php
require_once __DIR__.'/admin/config.php'; // existing MySQLi config only
function pf_h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function pf_rows(mysqli $conn,string $sql):array { $result=mysqli_query($conn,$sql);if(!$result)throw new RuntimeException(mysqli_error($conn));return mysqli_fetch_all($result,MYSQLI_ASSOC); }
function pf_exec(mysqli $conn,string $sql,string $types='',array $args=[]):void {
 $stmt=mysqli_prepare($conn,$sql);if(!$stmt)throw new RuntimeException(mysqli_error($conn));
 if($args){mysqli_stmt_bind_param($stmt,$types,...$args);}
 if(!mysqli_stmt_execute($stmt)){$error=mysqli_stmt_error($stmt);mysqli_stmt_close($stmt);throw new RuntimeException($error);}
 mysqli_stmt_close($stmt);
}
function pf_setting(mysqli $conn):array {return pf_rows($conn,'SELECT * FROM portfolio_page_settings WHERE id=1')[0]??[];}
function pf_items(mysqli $conn,string $type,bool $active=false):array {
 if(!in_array($type,['project','footer_nav','social'],true))return [];
 return pf_rows($conn,"SELECT * FROM portfolio_page_items WHERE item_type='".$type."'".($active?' AND is_active=1':'').' ORDER BY sort_order,id');
}
function pf_url(string $url):bool {
 if($url==='#' || $url==='')return true;
 if(preg_match('~^https?://~i',$url))return (bool)filter_var($url,FILTER_VALIDATE_URL);
 return (bool)preg_match('~^(?!//)(?![a-z][a-z0-9+.-]*:)[a-zA-Z0-9_./?#=&%+-]+$~i',$url);
}
$pfSettings=pf_setting($conn);
$pfData=[];foreach(['project','footer_nav','social'] as $kind)$pfData[$kind]=pf_items($conn,$kind,true);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(empty($_SESSION['pf_public_csrf']))$_SESSION['pf_public_csrf']=bin2hex(random_bytes(32));
$pfNotice='';
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['pf_contact_action']??'')==='send'){
 $name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$message=trim((string)($_POST['message']??''));
 if(!hash_equals($_SESSION['pf_public_csrf'],(string)($_POST['csrf']??'')) || !empty($_POST['bot_trap']) || mb_strlen($name)<2 || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>190 || mb_strlen($message)<5 || mb_strlen($message)>5000){$pfNotice='Please check your name, email and message.';}
 else{pf_exec($conn,'INSERT INTO portfolio_page_messages(sender_name,sender_email,message) VALUES(?,?,?)','sss',[$name,$email,$message]);$_SESSION['pf_sent']=1;header('Location: portfolio.php?sent=1#contact_modal');exit;}
}
if(($_GET['sent']??'')==='1' && !empty($_SESSION['pf_sent'])){$pfNotice='Your message was sent successfully.';unset($_SESSION['pf_sent']);}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tag -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Seo Meta -->
    <meta name="description" content="<?= pf_h($pfSettings['meta_description']) ?>">
    <meta name="keywords" content="<?= pf_h($pfSettings['meta_keywords']) ?>">

    <title><?= pf_h($pfSettings['page_title']) ?></title>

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
        <?php if($pfSettings['show_header']): ?><header id="header">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Header left -->
                <div class="header-link">
                    <a href="index.php" class="brand">
                        <img src="<?= pf_h($pfSettings['header_logo']) ?>" alt="">
                        <div class="hidden">Logo</div>
                    </a>
                </div>

                <!-- Header right -->
                <div class="header-link">
                    <a role="button" class="button button--primary" data-modal="#contact_modal">
                        <img src="assets/images/icons/email.svg" class="svg" alt="">
                        <div class="hidden">Contact</div>
                        <div class="button__inner">
                            <span data-text="<?= pf_h($pfSettings['header_contact_label']) ?>"><?= pf_h($pfSettings['header_contact_label']) ?></span>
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
            <section id="inner_intro">
                <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
                <div class="container">
                    <?php if(!empty($pfSettings['show_projects'])): ?>
                    <div class="portfolio">
                    <?php foreach($pfData['project'] as $project): ?>
                       <div class="portfolio__item" data-animate="fade-up">
                          <a href="<?= pf_h($project['url']) ?>" class="portfolio__hero"><img src="<?= pf_h($project['image_path']) ?>" alt="<?= pf_h($project['title']) ?>"></a>
                          <div class="portfolio__content">
                            <div class="portfolio__subtitle fw-semibold"><?= pf_h($project['subtitle']) ?></div>
                            <h2 class="fw-light"><a href="<?= pf_h($project['url']) ?>"><?= pf_h($project['title']) ?></a></h2>
                            <p><?= nl2br(pf_h($project['description'])) ?></p>
                            <a href="<?= pf_h($project['url']) ?>" class="portfolio__arrow"><img src="assets/images/icons/arrow-right.svg" alt=""><span class="hidden">View Project</span></a>
                          </div>
                       </div>
                    <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <!-- End:: Container -->
            </section>
            <!-- End:: Inner intro section -->

        </main>
        <!-- End:: Main -->

        <!-- Start:: Footer [[ Find at scss/components/footer.scss ]] -->
        <?php if(!empty($pfSettings['show_footer'])): ?><footer id="footer">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Start:: Footer card [[ Find at scss/components/footer.scss ]] -->
                <div class="footer-card">
                    <div class="footer-top">
                        <a role="button" class="footer-title fs-64" data-modal="#contact_modal">
                            <?= pf_h($pfSettings['footer_title']) ?>
                        </a>
                        <a role="button" class="footer-arrow" data-modal="#contact_modal">
                            <img src="assets/images/icons/arrow-left-top.svg" alt="">
                            <span class="hidden">Get in Touch</span>
                        </a>
                    </div>
                    <div class="footer-content">
                        <!-- Start:: navbar [[ Find at scss/components/navigation.scss ]] -->
                        <nav class="navbar"><ul><?php foreach($pfData['footer_nav'] as $item): ?><li><a href="<?= pf_h($item['url']) ?>"><?= pf_h($item['title']) ?></a></li><?php endforeach; ?></ul></nav>
                        <!-- End:: navbar -->

                        <!-- Start:: Social [[ Find at scss/components/social.scss ]] -->
                        <ul class="social"><?php foreach($pfData['social'] as $item): ?><li><a href="<?= pf_h($item['url']) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= pf_h($item['image_path']) ?>" alt="<?= pf_h($item['title']) ?>"><div class="hidden"><?= pf_h($item['title']) ?></div></a></li><?php endforeach; ?></ul>
                        <!-- End:: Social -->
                    </div>

                    <!-- Email marquee slider  [[ Find at scss/framework/core.scss ]] -->
                    <div id="email" class="swiper" data-marquee="true" data-space="100">
                        <div class="swiper-wrapper">
                            <div class="swiper-slide fw-medium"><?= pf_h($pfSettings['footer_email']) ?></div>
                        </div>
                    </div>
                </div>
                <!-- End:: Footer card -->
                <div class="footer-copy text-center"><?= pf_h($pfSettings['footer_copyright']) ?></div>
            </div>
            <!-- End:: Container -->
        </footer><?php endif; ?>
        <!-- End:: Footer -->


        <!-- Start:: Contact modal [[ Find at scss/components/modal.scss ]] -->
        <?php if(!empty($pfSettings['show_contact'])): ?><div class="modal" id="contact_modal" tabindex="-1" aria-labelledby="contact_modal_label" aria-hidden="true">
            <div class="modal__container">
                <div class="modal__dialog">
                    <a role="button" class="modal__close" data-close="modal">
                        <img src="assets/images/icons/close.svg" alt="">
                        <div class="hidden">Close</div>
                    </a>
                    <div class="text-center modal__dialog__head">
                        <h2 class="fw-normal" id="contact_modal_label"><?= pf_h($pfSettings['contact_title']) ?></h2>
                        <p><?= pf_h($pfSettings['contact_description']) ?></p>
                    </div>
                    <form action="portfolio.php#contact_modal" method="post"><input type="hidden" name="pf_contact_action" value="send"><input type="hidden" name="csrf" value="<?= pf_h($_SESSION['pf_public_csrf']) ?>"><input type="text" name="bot_trap" style="position:absolute;left:-9999px" tabindex="-1" autocomplete="off" aria-hidden="true">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" maxlength="120" required>
                        </div>
                        <div class="form-group">
                            <label for="mail" class="form-label">Email ID</label>
                            <input type="email" id="mail" name="email" class="form-control" maxlength="190" required>
                        </div>
                        <div class="form-group">
                            <label for="message" class="form-label">Message</label>
                            <textarea name="message" id="message" rows="4" class="form-control" minlength="5" maxlength="5000" required></textarea>
                        </div>
                        <div class="text-center">
                            <button type="submit" id="contact_btn" class="button button--white">
                                <span class="button__inner">
                                    <span data-text="Send Now">Send Now</span>
                                </span>
                            </button>
                        </div>
                    </form><?php if($pfNotice): ?><p role="status" style="padding:10px;color:#198754"><?= pf_h($pfNotice) ?></p><?php endif; ?>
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