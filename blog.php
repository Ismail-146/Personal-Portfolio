<?php
require_once __DIR__ . '/admin/config.php'; // Your existing MySQLi $conn
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
function blogH($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
/** Real image size (w,h) of a local image path; null for remote/missing files. */
function blogImgSize(string $path): ?array {
    $path=trim($path);
    if ($path==='' || preg_match('~^(https?:)?//~i',$path)) return null;
    $root=realpath(__DIR__); $file=realpath(__DIR__.'/'.ltrim($path,'/'));
    if (!$root || !$file || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !is_file($file)) return null;
    $i=@getimagesize($file);
    return ($i && $i[0]>0 && $i[1]>0) ? [(int)$i[0],(int)$i[1]] : null;
}
/** Aspect ratio (width/height) clamped so very tall/wide images stay presentable. */
function blogRatio(string $path): float {
    $d=blogImgSize($path); if(!$d) return 0.75;
    return round(max(0.5,min(2.0,$d[0]/$d[1])),4);
}
function blogRows(mysqli $conn, string $table, bool $active=true): array {
    $sql='SELECT * FROM '.$table.($active?' WHERE is_active=1':'').' ORDER BY sort_order,id';
    return mysqli_fetch_all(mysqli_query($conn,$sql), MYSQLI_ASSOC);
}
$blogSettings=[];
foreach(mysqli_query($conn,'SELECT setting_key,setting_value FROM blog_page_settings') as $r) $blogSettings[$r['setting_key']]=$r['setting_value'];
function bs(string $key): string { global $blogSettings; return (string)($blogSettings[$key]??''); }
function bshow(string $key): bool {return bs($key)==='1';}
$blogPosts=blogRows($conn,'blog_page_posts');
$blogLinks=blogRows($conn,'blog_page_links');
$blogSocial=blogRows($conn,'blog_page_social');
if (empty($_SESSION['blog_public_csrf'])) $_SESSION['blog_public_csrf']=bin2hex(random_bytes(24));
$blogContactNotice='';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['blog_contact']??'')==='send') {
    $name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$body=trim((string)($_POST['message']??''));
    if (!hash_equals($_SESSION['blog_public_csrf'],(string)($_POST['csrf']??'')) || !empty($_POST['bot_trap'])) $blogContactNotice='Invalid form. Please reload.';
    elseif(mb_strlen($name)<2 || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($body)<5 || mb_strlen($body)>5000) $blogContactNotice='Enter a valid name, email and message.';
    else {
        $stmt=mysqli_prepare($conn,'INSERT INTO blog_page_messages (sender_name,sender_email,body) VALUES (?,?,?)');
        mysqli_stmt_bind_param($stmt,'sss',$name,$email,$body);mysqli_stmt_execute($stmt);
        $_SESSION['blog_public_sent']=true;header('Location: blog.php?sent=1');exit;
    }
}
if (($_GET['sent']??'')==='1' && !empty($_SESSION['blog_public_sent'])) { $blogContactNotice='Message sent successfully.';unset($_SESSION['blog_public_sent']); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tag -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Seo Meta -->
    <meta name="description" content="<?= blogH(bs('meta_description')) ?>">
    <meta name="keywords" content="<?= blogH(bs('meta_keywords')) ?>">

    <title><?= blogH(bs('page_title')) ?></title>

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
        <?php if (bshow('show_header')): ?><header id="header">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Header left -->
                <div class="header-link">
                    <a href="index.php" class="brand">
                        <img src="<?= blogH(bs('logo')) ?>" alt="Logo">
                        <div class="hidden">Logo</div>
                    </a>
                </div>

                <!-- Header right -->
                <div class="header-link">
                    <a role="button" class="button button--primary" data-modal="#contact_modal">
                        <img src="assets/images/icons/email.svg" class="svg" alt="">
                        <div class="hidden">Contact</div>
                        <div class="button__inner">
                            <span data-text="<?= blogH(bs('contact_button')) ?>"><?= blogH(bs('contact_button')) ?></span>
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
                    <?php if (bshow('show_blog')): ?>
                    <h1 id="blog-title"><?= blogH(bs('blog_title')) ?></h1>
                    <div id="blog" class="swiper"><div class="swiper-wrapper">
                    <?php foreach($blogPosts as $post): ?>
                        <div class="swiper-slide"><div class="blog">
                            <?php $bRatio=blogRatio($post['image_path']); ?><a href="<?= blogH($post['details_url']) ?>" class="blog__image" style="--ratio:<?= $bRatio ?>"><img src="<?= blogH($post['image_path']) ?>" alt="<?= blogH($post['title']) ?>" loading="lazy" decoding="async"></a>
                            <div class="blog__content">
                                <div class="blog__subtitle"><?= blogH($post['author']) ?> | <?= blogH(date('M. d, Y',strtotime($post['publish_date']))) ?></div>
                                <div class="h4"><a href="<?= blogH($post['details_url']) ?>"><?= blogH($post['title']) ?></a></div>
                                <a href="<?= blogH($post['details_url']) ?>" class="blog__link"><img src="assets/images/icons/arrow-right.svg" alt=""><span class="hidden">Blog details</span></a>
                            </div></div></div>
                    <?php endforeach; ?>
                    </div><div class="swiper-scrollbar"></div></div>
                    <?php endif; ?>
                </div>
                <!-- End:: Container -->
            </section>
            <!-- End:: Inner intro section -->

        </main>
        <!-- End:: Main -->

        <!-- Start:: Footer [[ Find at scss/components/footer.scss ]] -->
        <?php if (bshow('show_footer')): ?><footer id="footer">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Start:: Footer card [[ Find at scss/components/footer.scss ]] -->
                <div class="footer-card">
                    <div class="footer-top">
                        <a role="button" class="footer-title fs-64" data-modal="#contact_modal">
                            <?= blogH(bs('footer_title')) ?>
                        </a>
                        <a role="button" class="footer-arrow" data-modal="#contact_modal">
                            <img src="assets/images/icons/arrow-left-top.svg" alt="">
                            <span class="hidden">Get in Touch</span>
                        </a>
                    </div>
                    <div class="footer-content">
                        <!-- Start:: navbar [[ Find at scss/components/navigation.scss ]] -->
                        <nav class="navbar"><ul><?php foreach($blogLinks as $link): ?><li><a href="<?= blogH($link['url']) ?>"><?= blogH($link['label']) ?></a></li><?php endforeach; ?></ul></nav>
                        <!-- End:: navbar -->

                        <!-- Start:: Social [[ Find at scss/components/social.scss ]] -->
                        <?php if (bshow('show_social')): ?><ul class="social"><?php foreach($blogSocial as $social): ?><li><a href="<?= blogH($social['url']) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= blogH($social['icon_path']) ?>" alt="<?= blogH($social['label']) ?>"><div class="hidden"><?= blogH($social['label']) ?></div></a></li><?php endforeach; ?></ul><?php endif; ?>
                        <!-- End:: Social -->
                    </div>

                    <!-- Email marquee slider  [[ Find at scss/framework/core.scss ]] -->
                    <?php if (bshow('show_marquee')): ?><div id="email" class="swiper" data-marquee="true" data-space="100">
                        <div class="swiper-wrapper">
                            <div class="swiper-slide fw-medium"><?= blogH(bs('footer_email')) ?></div>
                        </div>
                    </div><?php endif; ?>
                </div>
                <!-- End:: Footer card -->
                <div class="footer-copy text-center"><?= blogH(bs('copyright')) ?></div>
            </div>
            <!-- End:: Container -->
        </footer><?php endif; ?>
        <!-- End:: Footer -->


        <!-- Start:: Contact modal [[ Find at scss/components/modal.scss ]] -->
        <?php if (bshow('show_contact')): ?><div class="modal" id="contact_modal" tabindex="-1" aria-labelledby="contact_modal_label" aria-hidden="true">
            <div class="modal__container">
                <div class="modal__dialog">
                    <a role="button" class="modal__close" data-close="modal">
                        <img src="assets/images/icons/close.svg" alt="">
                        <div class="hidden">Close</div>
                    </a>
                    <div class="text-center modal__dialog__head">
                        <h2 class="fw-normal" id="contact_modal_label"><?= blogH(bs('modal_title')) ?></h2>
                        <p><?= blogH(bs('modal_desc')) ?></p>
                    </div>
                    <form action="blog.php" method="post"><input type="hidden" name="blog_contact" value="send"><input type="hidden" name="csrf" value="<?= blogH($_SESSION['blog_public_csrf']) ?>"><input type="text" name="bot_trap" autocomplete="off" tabindex="-1" style="position:absolute;left:-9999px">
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
                    </form><?php if ($blogContactNotice): ?><p role="status"><?= blogH($blogContactNotice) ?></p><?php endif; ?>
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