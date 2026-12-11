<?php
require_once __DIR__.'/admin/config.php';
// Shared functions inlined into the two top-blocks; NO extra connection files.
function pdE($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function pdRows(mysqli $conn, string $sql): array { $r=mysqli_query($conn,$sql); if (!$r) throw new RuntimeException(mysqli_error($conn)); return mysqli_fetch_all($r, MYSQLI_ASSOC); }
function pdRow(mysqli $conn, string $sql): ?array { return pdRows($conn,$sql)[0] ?? null; }
function pdExec(mysqli $conn,string $sql,string $types='',array $params=[]): void {
 $stmt=mysqli_prepare($conn,$sql); if (!$stmt) throw new RuntimeException(mysqli_error($conn));
 if ($types) mysqli_stmt_bind_param($stmt,$types,...$params);
 if (!mysqli_stmt_execute($stmt)) { $error=mysqli_stmt_error($stmt);mysqli_stmt_close($stmt);throw new RuntimeException($error); }
 mysqli_stmt_close($stmt);
}
function pdURL(string $u): string {
 $u=trim($u); if ($u==='#' || $u==='') return '#';
 if (preg_match('~^https?://[^\s]+$~i',$u)) return $u;
 if (preg_match('~^(?!/)(?!.*\.\.)[a-zA-Z0-9_./?=&%#-]+$~',$u)) return $u;
 throw new RuntimeException('Invalid URL.');
}

$pdSettings=pdRow($conn,'SELECT * FROM pd_settings WHERE id=1');
$pdSlug=trim((string)($_GET['slug']??''));$pdId=(int)($_GET['id']??0);
if ($pdSlug!=='') { $stmt=mysqli_prepare($conn,'SELECT * FROM pd_projects WHERE slug=? AND is_active=1 LIMIT 1');mysqli_stmt_bind_param($stmt,'s',$pdSlug); }
elseif($pdId>0) { $stmt=mysqli_prepare($conn,'SELECT * FROM pd_projects WHERE id=? AND is_active=1 LIMIT 1');mysqli_stmt_bind_param($stmt,'i',$pdId); }
else $stmt=mysqli_prepare($conn,'SELECT * FROM pd_projects WHERE is_active=1 ORDER BY sort_order,id LIMIT 1');
mysqli_stmt_execute($stmt);$pdProject=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));mysqli_stmt_close($stmt);
if (!$pdProject) {http_response_code(404);exit('Project not found.');}
$pdContents=pdRows($conn,'SELECT * FROM pd_content WHERE is_active=1 AND project_id='.(int)$pdProject['id'].' ORDER BY sort_order,id');
$pdLinks=pdRows($conn,'SELECT * FROM pd_footer_links WHERE is_active=1 ORDER BY sort_order,id');
$pdSocial=pdRows($conn,'SELECT * FROM pd_social_links WHERE is_active=1 ORDER BY sort_order,id');
if (empty($_SESSION['pd_public_csrf'])) $_SESSION['pd_public_csrf']=bin2hex(random_bytes(32));
$pdContactResult='';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['contact_action']??'')==='send_message') {
 try {
  if (!empty($_POST['bot_trap'])) throw new RuntimeException('Invalid request.');
  if (!hash_equals($_SESSION['pd_public_csrf'],(string)($_POST['csrf']??''))) throw new RuntimeException('Form expired. Refresh and retry.');
  $name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$msg=trim((string)($_POST['message']??''));
  if (mb_strlen($name)<2 || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($msg)<5 || mb_strlen($msg)>5000) throw new RuntimeException('Enter valid name, email and message.');
  pdExec($conn,'INSERT INTO pd_contact_messages(name,email,message) VALUES (?,?,?)','sss',[$name,$email,$msg]);
  $pdContactResult='Message sent successfully.';
 }catch(Throwable $e){$pdContactResult=$e->getMessage();}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tag -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Seo Meta -->
    <meta name="description" content="<?= pdE($pdSettings['meta_description']) ?>">
    <meta name="keywords" content="<?= pdE($pdSettings['meta_keywords']) ?>">

    <title><?= pdE($pdProject['title']) ?> | <?= pdE($pdSettings['page_title']) ?></title>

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
                    <?php if ($pdSettings['show_header']): ?><a href="index.php" class="brand">
                        <img src="<?= pdE($pdSettings['logo_path']) ?>" alt="Logo">
                        <div class="hidden">Logo</div>
                    </a><?php endif; ?>
                </div>

                <!-- Header right -->
                <div class="header-link">
                    <?php if ($pdSettings['show_contact']): ?><a role="button" class="button button--primary" data-modal="#contact_modal">
                        <img src="assets/images/icons/email.svg" class="svg" alt="">
                        <div class="hidden">Contact</div>
                        <div class="button__inner">
                            <span data-text="<?= pdE($pdSettings['contact_button']) ?>"><?= pdE($pdSettings['contact_button']) ?></span>
                        </div>
                    </a><?php endif; ?>
                </div>
            </div>
            <!-- End:: Container -->
        </header>
        <!-- End:: Header -->

        <!-- Start:: Main [[ Find at scss/framework/core.scss ]] -->
        <main id="main">
          <section id="inner_intro"><div class="container">
            <div class="detail-container detail-head">
              <a href="<?= pdE($pdProject['back_url']) ?>" class="detail-arrow"><img src="assets/images/icons/arrow-left.svg" alt=""><span class="hidden">Back to portfolio</span></a>
              <p><?= $pdProject['project_date'] ? pdE(date('M d, Y',strtotime($pdProject['project_date']))) : '' ?></p>
            </div>
            <?php if ($pdProject['hero_image']): ?><div class="detail-hero"><img src="<?= pdE($pdProject['hero_image']) ?>" alt="<?= pdE($pdProject['hero_alt']) ?>"></div><?php endif; ?>
            <div class="detail-container">
              <p>Client: <?= pdE($pdProject['client_name']) ?> &nbsp;|&nbsp; Project: <?= pdE($pdProject['project_label']) ?></p>
              <h1><?= pdE($pdProject['title']) ?></h1>
              <?php $pdImageOpen=false; foreach ($pdContents as $block): ?>
                <?php if ($block['content_type']==='image'): ?>
                  <?php if (!$pdImageOpen): ?><div class="image-collage"><?php $pdImageOpen=true; endif; ?>
                  <img src="<?= pdE($block['image_path']) ?>" alt="<?= pdE($block['image_alt']) ?>">
                <?php else: ?>
                  <?php if ($pdImageOpen): ?></div><?php $pdImageOpen=false; endif; ?>
                  <p><?= nl2br(pdE($block['body'])) ?></p>
                <?php endif; ?>
              <?php endforeach; if ($pdImageOpen): ?></div><?php endif; ?>
            </div>
          </div></section>
        </main>
        <!-- End:: Main -->

        <!-- Start:: Footer [[ Find at scss/components/footer.scss ]] -->
        <?php if ($pdSettings['show_footer']): ?><footer id="footer"><div class="container"><div class="footer-card">
          <div class="footer-top"><a role="button" class="footer-title fs-64" data-modal="#contact_modal"><?= pdE($pdSettings['footer_heading']) ?></a>
            <a role="button" class="footer-arrow" data-modal="#contact_modal"><img src="assets/images/icons/arrow-left-top.svg" alt=""><span class="hidden">Get in Touch</span></a></div>
          <div class="footer-content"><nav class="navbar"><ul><?php foreach($pdLinks as $link): ?><li><a href="<?= pdE($link['url']) ?>"><?= pdE($link['label']) ?></a></li><?php endforeach; ?></ul></nav>
          <?php if ($pdSettings['show_social']): ?><ul class="social"><?php foreach($pdSocial as $item): ?><li><a href="<?= pdE($item['url']) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= pdE($item['icon_path']) ?>" class="svg" alt="<?= pdE($item['label']) ?>"><div class="hidden"><?= pdE($item['label']) ?></div></a></li><?php endforeach; ?></ul><?php endif; ?></div>
          <?php if ($pdSettings['show_marquee']): ?><div id="email" class="swiper" data-marquee="true" data-space="100"><div class="swiper-wrapper"><div class="swiper-slide fw-medium"><?= pdE($pdSettings['marquee_email']) ?></div></div></div><?php endif; ?>
          </div><div class="footer-copy text-center"><?= pdE($pdSettings['copyright_text']) ?></div></div></footer><?php endif; ?>
        <!-- End:: Footer -->


        <!-- Start:: Contact modal [[ Find at scss/components/modal.scss ]] -->
        <?php if ($pdSettings['show_contact']): ?><div class="modal" id="contact_modal" tabindex="-1" aria-labelledby="contact_modal_label" aria-hidden="true"><div class="modal__container"><div class="modal__dialog">
          <a role="button" class="modal__close" data-close="modal"><img src="assets/images/icons/close.svg" alt=""><div class="hidden">Close</div></a>
          <div class="text-center modal__dialog__head"><h2 class="fw-normal" id="contact_modal_label"><?= pdE($pdSettings['contact_heading']) ?></h2><p><?= pdE($pdSettings['contact_description']) ?></p></div>
          <form method="post" action="portfolio-details.php?slug=<?= urlencode($pdProject['slug']) ?>#contact_modal">
            <input type="hidden" name="contact_action" value="send_message"><input type="hidden" name="csrf" value="<?= pdE($_SESSION['pd_public_csrf']) ?>"><input type="text" name="bot_trap" style="position:absolute;left:-9999px" tabindex="-1" autocomplete="off">
            <div class="form-group"><label for="name" class="form-label">Full Name</label><input type="text" id="name" name="name" class="form-control" required maxlength="120"></div>
            <div class="form-group"><label for="mail" class="form-label">Email ID</label><input type="email" id="mail" name="email" class="form-control" required maxlength="190"></div>
            <div class="form-group"><label for="message" class="form-label">Message</label><textarea name="message" id="message" rows="4" class="form-control" required minlength="5" maxlength="5000"></textarea></div>
            <div class="text-center"><button type="submit" id="contact_btn" class="button button--white"><span class="button__inner"><span data-text="Send Now">Send Now</span></span></button></div>
          </form><?php if($pdContactResult): ?><p role="status"><?= pdE($pdContactResult) ?></p><?php endif; ?>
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