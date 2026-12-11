<?php
require_once __DIR__.'/admin/config.php';
function bdE($v){return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function bdRows($conn,$sql){$r=mysqli_query($conn,$sql);if(!$r)throw new RuntimeException(mysqli_error($conn));return mysqli_fetch_all($r,MYSQLI_ASSOC);}
function bdSettings($conn,$table){$a=[];foreach(bdRows($conn,"SELECT setting_key,setting_value FROM $table") as $r)$a[$r['setting_key']]=$r['setting_value'];return $a;}
function bdSafeUrl($v){$v=trim((string)$v);return $v==='#'||(bool)preg_match('~^(https?://[^\s]+|[a-zA-Z0-9_./?=&%#-]+)$~',$v);}
/** Real image size (w,h) of a local image path; null for remote/missing files. */
function bdImgSize($path){$path=trim((string)$path);if($path===''||preg_match('~^(https?:)?//~i',$path))return null;$root=realpath(__DIR__);$file=realpath(__DIR__.'/'.ltrim($path,'/'));if(!$root||!$file||strpos($file,$root.DIRECTORY_SEPARATOR)!==0||!is_file($file))return null;$i=@getimagesize($file);return($i&&$i[0]>0&&$i[1]>0)?[(int)$i[0],(int)$i[1]]:null;}
/** Layout class from the real shape: portrait / square / landscape. */
function bdShape($w,$h){$r=$w/$h;return $r<0.9?'is-portrait':($r<1.25?'is-square':'is-landscape');}

$bdGlobal=bdSettings($conn,'blog_page_settings');
$bdCfg=bdSettings($conn,'blog_detail_settings');
$bdId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$bdId || $bdId<1){http_response_code(404);exit('Blog post not found');}
$stmt=mysqli_prepare($conn,'SELECT * FROM blog_page_posts WHERE id=? AND is_active=1 LIMIT 1');
mysqli_stmt_bind_param($stmt,'i',$bdId);mysqli_stmt_execute($stmt);
$post=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));mysqli_stmt_close($stmt);
if(!$post){http_response_code(404);exit('Blog post not found');}
$bdBlocks=bdRows($conn,'SELECT * FROM blog_detail_blocks WHERE post_id='.$bdId.' AND is_active=1 ORDER BY sort_order,id');
$bdLinks=bdRows($conn,'SELECT * FROM blog_page_links WHERE is_active=1 ORDER BY sort_order,id');
$bdSocial=bdRows($conn,'SELECT * FROM blog_page_social WHERE is_active=1 ORDER BY sort_order,id');
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(empty($_SESSION['bd_public_csrf']))$_SESSION['bd_public_csrf']=bin2hex(random_bytes(32));
$bdNotice='';
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['bd_action']??'')==='contact'){
 $name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$body=trim((string)($_POST['message']??''));
 if(!hash_equals($_SESSION['bd_public_csrf'],(string)($_POST['csrf']??''))||!empty($_POST['bot_trap'])){$bdNotice='Invalid submission';}
 elseif(mb_strlen($name)<2||mb_strlen($name)>120||!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($email)>190||mb_strlen($body)<5||mb_strlen($body)>5000){$bdNotice='Check name, email and message';}
 else{
  $stmt=mysqli_prepare($conn,'INSERT INTO blog_page_messages(sender_name,sender_email,body) VALUES(?,?,?)');mysqli_stmt_bind_param($stmt,'sss',$name,$email,$body);mysqli_stmt_execute($stmt);mysqli_stmt_close($stmt);
  $_SESSION['bd_sent']=1;header('Location: blog-details.php?id='.$bdId.'&sent=1');exit;
 }
}
if(isset($_GET['sent'])&&!empty($_SESSION['bd_sent'])){$bdNotice='Message sent successfully';unset($_SESSION['bd_sent']);}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tag -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Seo Meta -->
    <meta name="description" content="<?= bdE($bdGlobal['meta_description']??'') ?>">
    <meta name="keywords" content="<?= bdE($bdGlobal['meta_keywords']??'') ?>">

    <title><?= bdE($post['title']) ?> | <?= bdE($bdGlobal['page_title']??'Blog') ?></title>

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
        <?php if(($bdCfg['show_header']??'1')==='1'): ?><header id="header">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Header left -->
                <div class="header-link">
                    <a href="index.php" class="brand">
                        <img src="<?= bdE($bdGlobal['logo']??'assets/images/logos/logo.svg') ?>" alt="">
                        <div class="hidden">Logo</div>
                    </a>
                </div>

                <!-- Header right -->
                <div class="header-link">
                    <a role="button" class="button button--primary" data-modal="#contact_modal">
                        <img src="assets/images/icons/email.svg" class="svg" alt="">
                        <div class="hidden">Contact</div>
                        <div class="button__inner">
                            <span data-text="<?= bdE($bdGlobal['contact_button']??'Get in Touch') ?>"><?= bdE($bdGlobal['contact_button']??'Get in Touch') ?></span>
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
            <?php if(($bdCfg['show_article']??'1')==='1'): ?><section id="inner_intro"><div class="container">
<div class="detail-container detail-head"><a href="blog.php" class="detail-arrow"><img src="assets/images/icons/arrow-left.svg" alt=""><span class="hidden">Back to the blog</span></a>
<p><?= (int)($bdCfg['reading_minutes']??3) ?> min &nbsp;|&nbsp; <?= bdE(date('d M. Y',strtotime($post['publish_date']))) ?></p></div>
<?php $bdHeroSrc=$post['image_path']?:($bdCfg['hero_fallback']??'');$bdHd=bdImgSize($bdHeroSrc)?:[1696,840];$bdHr=round(max(0.4,min(2.5,$bdHd[0]/$bdHd[1])),4); ?>
<div class="detail-hero <?= bdShape($bdHd[0],$bdHd[1]) ?>" style="--ratio:<?= $bdHr ?>"><img src="<?= bdE($bdHeroSrc) ?>" width="<?= (int)$bdHd[0] ?>" height="<?= (int)$bdHd[1] ?>" alt="<?= bdE($post['title']) ?>" decoding="async"></div>
<div class="detail-container"><h1><?= bdE($post['title']) ?></h1>
<?php foreach($bdBlocks as $block): ?>
<?php if($block['block_type']==='paragraph'): ?><p><?= nl2br(bdE($block['content'])) ?></p>
<?php elseif($block['block_type']==='heading'): ?><h2><?= bdE($block['content']) ?></h2>
<?php elseif($block['block_type']==='quote'): ?><blockquote><?= bdE($block['content']) ?></blockquote>
<?php elseif($block['block_type']==='list'): ?><ul><?php foreach(preg_split('/\R/u',$block['content']) as $line):if(trim($line)!==''): ?><li><?= bdE(trim($line)) ?></li><?php endif;endforeach; ?></ul>
<?php elseif($block['block_type']==='image' && $block['image_path']): ?><?php $bdBd=bdImgSize($block['image_path']); ?><figure class="detail-figure <?= $bdBd?bdShape($bdBd[0],$bdBd[1]):'is-landscape' ?>"><img src="<?= bdE($block['image_path']) ?>"<?= $bdBd?' width="'.(int)$bdBd[0].'" height="'.(int)$bdBd[1].'"':'' ?> alt="<?= bdE($block['content']) ?>" loading="lazy" decoding="async"></figure><?php endif; ?>
<?php endforeach; ?>
<?php if(($bdCfg['show_share']??'1')==='1'): ?><div class="share"><span><?= bdE($bdCfg['share_title']??'Share:') ?></span><ul class="social">
<?php $shareUrl=urlencode('http'.(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'?'s':'').'://'.($_SERVER['HTTP_HOST']??'localhost').($_SERVER['REQUEST_URI']??'')); ?>
<?php if(($bdCfg['share_facebook']??'1')==='1'): ?><li><a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener noreferrer"><img src="assets/images/icons/facebook.svg" alt="Facebook share"></a></li><?php endif; ?>
<?php if(($bdCfg['share_x']??'1')==='1'): ?><li><a href="https://twitter.com/intent/tweet?url=<?= $shareUrl ?>" target="_blank" rel="noopener noreferrer"><img src="assets/images/icons/x.svg" alt="Share on X"></a></li><?php endif; ?>
<?php if(($bdCfg['share_linkedin']??'1')==='1'): ?><li><a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrl ?>" target="_blank" rel="noopener noreferrer"><img src="assets/images/icons/linkedin.svg" alt="LinkedIn share"></a></li><?php endif; ?>
</ul></div><?php endif; ?>
</div></div></section><?php endif; ?>
            <!-- End:: Inner intro section -->

        </main>
        <!-- End:: Main -->

        <!-- Start:: Footer [[ Find at scss/components/footer.scss ]] -->
        <?php if(($bdCfg['show_footer']??'1')==='1'): ?><footer id="footer">
            <!-- Start:: Container [[ Find at scss/utilities/grid.scss ]] -->
            <div class="container">
                <!-- Start:: Footer card [[ Find at scss/components/footer.scss ]] -->
                <div class="footer-card">
                    <div class="footer-top">
                        <a role="button" class="footer-title fs-64" data-modal="#contact_modal">
                            <?= bdE($bdGlobal['footer_title']??'Get in Touch') ?>
                        </a>
                        <a role="button" class="footer-arrow" data-modal="#contact_modal">
                            <img src="assets/images/icons/arrow-left-top.svg" alt="">
                            <span class="hidden">Get in Touch</span>
                        </a>
                    </div>
                    <div class="footer-content">
                        <!-- Start:: navbar [[ Find at scss/components/navigation.scss ]] -->
                        <nav class="navbar"><ul><?php foreach($bdLinks as $ln):if(!bdSafeUrl($ln['url']))continue; ?><li><a href="<?= bdE($ln['url']) ?>"><?= bdE($ln['label']) ?></a></li><?php endforeach; ?></ul></nav>
                        <!-- End:: navbar -->

                        <!-- Start:: Social [[ Find at scss/components/social.scss ]] -->
                        <ul class="social"><?php foreach($bdSocial as $sn):if(!bdSafeUrl($sn['url']))continue; ?><li><a href="<?= bdE($sn['url']) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= bdE($sn['icon_path']) ?>" alt=""><span class="hidden"><?= bdE($sn['label']) ?></span></a></li><?php endforeach; ?></ul>
                        <!-- End:: Social -->
                    </div>

                    <!-- Email marquee slider  [[ Find at scss/framework/core.scss ]] -->
                    <div id="email" class="swiper" data-marquee="true" data-space="100">
                        <div class="swiper-wrapper">
                            <div class="swiper-slide fw-medium"><?= bdE($bdGlobal['footer_email']??'') ?></div>
                        </div>
                    </div>
                </div>
                <!-- End:: Footer card -->
                <div class="footer-copy text-center"><?= bdE($bdGlobal['copyright']??'') ?></div>
            </div>
            <!-- End:: Container -->
        </footer><?php endif; ?>
        <!-- End:: Footer -->


        <!-- Start:: Contact modal [[ Find at scss/components/modal.scss ]] -->
        <?php if(($bdCfg['show_contact']??'1')==='1'): ?><div class="modal" id="contact_modal" tabindex="-1" aria-labelledby="contact_modal_label" aria-hidden="true"><div class="modal__container"><div class="modal__dialog">
<a role="button" class="modal__close" data-close="modal"><img src="assets/images/icons/close.svg" alt=""><div class="hidden">Close</div></a>
<div class="text-center modal__dialog__head"><h2 class="fw-normal" id="contact_modal_label"><?= bdE($bdGlobal['modal_title']??'Get in touch') ?></h2><p><?= bdE($bdGlobal['modal_desc']??'') ?></p></div>
<form action="blog-details.php?id=<?= $bdId ?>" method="post"><input type="hidden" name="bd_action" value="contact"><input type="hidden" name="csrf" value="<?= bdE($_SESSION['bd_public_csrf']) ?>"><input name="bot_trap" type="text" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
<div class="form-group"><label for="name" class="form-label">Full Name</label><input type="text" id="name" name="name" class="form-control" required maxlength="120"></div>
<div class="form-group"><label for="mail" class="form-label">Email ID</label><input type="email" id="mail" name="email" class="form-control" required maxlength="190"></div>
<div class="form-group"><label for="message" class="form-label">Message</label><textarea name="message" id="message" rows="4" class="form-control" required minlength="5" maxlength="5000"></textarea></div>
<div class="text-center"><button type="submit" id="contact_btn" class="button button--white"><span class="button__inner"><span data-text="Send Now">Send Now</span></span></button></div></form>
<?php if($bdNotice): ?><p role="status"><?= bdE($bdNotice) ?></p><?php endif; ?>
</div></div></div><?php endif; ?>
<!-- End:: Contact modal -->

        <!-- Form message [[ Find at scss/components/forms.scss ]] -->
        <div id="form_message"></div>

    </div>


    <!-- Scripts -->
    <script src="assets/js/plugins.js"></script>
    <script src="assets/js/scripts.js"></script>
    
</body>
</html>