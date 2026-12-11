<?php
require_once __DIR__.'/config.php';
if(empty($_SESSION['admin_id'])){header('Location: login.php');exit;}
header('Cache-Control: no-store, no-cache, must-revalidate');
function bdE($v){return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function bdRows($conn,$sql){$r=mysqli_query($conn,$sql);if(!$r)throw new RuntimeException(mysqli_error($conn));return mysqli_fetch_all($r,MYSQLI_ASSOC);}
function bdSettings($conn,$table){$a=[];foreach(bdRows($conn,"SELECT setting_key,setting_value FROM $table") as $r)$a[$r['setting_key']]=$r['setting_value'];return $a;}
function bdSafeUrl($v){$v=trim((string)$v);return $v==='#'||(bool)preg_match('~^(https?://[^\s]+|[a-zA-Z0-9_./?=&%#-]+)$~',$v);}

if(empty($_SESSION['bd_token']))$_SESSION['bd_token']=bin2hex(random_bytes(32));
$bdToken=$_SESSION['bd_token'];
function bdUpload($field,$old=''){
 if(!isset($_FILES[$field])||$_FILES[$field]['error']===UPLOAD_ERR_NO_FILE)return $old;
 if($_FILES[$field]['error']!==UPLOAD_ERR_OK||$_FILES[$field]['size']>5*1024*1024)throw new RuntimeException('Upload failed or file over 5MB');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime]??null;
 if(!$ext)throw new RuntimeException('Only JPG PNG WEBP GIF allowed');
 $dir=dirname(__DIR__).'/assets/uploads/blog-details';
 if(!is_dir($dir)&&!mkdir($dir,0755,true))throw new RuntimeException('Upload directory unavailable');
 $name=bin2hex(random_bytes(16)).'.'.$ext;
 if(!move_uploaded_file($_FILES[$field]['tmp_name'],$dir.'/'.$name))throw new RuntimeException('Failed to save upload');
 return 'assets/uploads/blog-details/'.$name;
}
function bdRun($conn,$sql,$types,$params){
 $stmt=mysqli_prepare($conn,$sql);if(!$stmt)throw new RuntimeException(mysqli_error($conn));
 if($types)mysqli_stmt_bind_param($stmt,$types,...$params);
 if(!mysqli_stmt_execute($stmt)){ $e=mysqli_stmt_error($stmt);mysqli_stmt_close($stmt);throw new RuntimeException($e); }
 mysqli_stmt_close($stmt);
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!hash_equals($bdToken,(string)($_POST['csrf']??'')))throw new RuntimeException('Security token mismatch');
  $action=$_POST['action']??''; $id=(int)($_POST['id']??0);
  if($action==='setting'){
   $allowed=['reading_minutes','hero_fallback','share_title','show_article','show_share','show_header','show_footer','show_contact','share_facebook','share_x','share_linkedin'];
   foreach($allowed as $key){
    $value=in_array($key,['show_article','show_share','show_header','show_footer','show_contact','share_facebook','share_x','share_linkedin'],true)?(isset($_POST[$key])?'1':'0'):trim((string)($_POST[$key]??''));
    bdRun($conn,'INSERT INTO blog_detail_settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)','ss',[$key,$value]);
   }
  } elseif($action==='post_save'){
   if(!$id)throw new RuntimeException('Select a post');
   $existing=bdRows($conn,'SELECT * FROM blog_page_posts WHERE id='.$id);
   if(!$existing)throw new RuntimeException('Post not found');
   $p=$existing[0]; $title=trim((string)($_POST['title']??''));$author=trim((string)($_POST['author']??''));$date=$_POST['publish_date']??'';
   if(!$title||!$author||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))throw new RuntimeException('Title, author and valid date required');
   $img=bdUpload('post_image',$p['image_path']);
   bdRun($conn,'UPDATE blog_page_posts SET title=?,author=?,publish_date=?,image_path=? WHERE id=?','ssssi',[$title,$author,$date,$img,$id]);
  } elseif($action==='post_toggle'){
   bdRun($conn,'UPDATE blog_page_posts SET is_active=? WHERE id=?','ii',[!empty($_POST['enabled'])?1:0,$id]);
  } elseif($action==='block_save'){
   $postId=(int)($_POST['post_id']??0);
   $exists=bdRows($conn,'SELECT id FROM blog_page_posts WHERE id='.$postId);
   if(!$exists)throw new RuntimeException('Unknown post');
   $type=$_POST['block_type']??'';
   if(!in_array($type,['paragraph','heading','list','quote','image'],true))throw new RuntimeException('Invalid block type');
   $content=trim((string)($_POST['content']??''));$sort=(int)($_POST['sort_order']??0);
   $old='';
   if($id){$r=bdRows($conn,'SELECT * FROM blog_detail_blocks WHERE id='.$id.' AND post_id='.$postId);if(!$r)throw new RuntimeException('Block not found');$old=$r[0]['image_path'];}
   $image=bdUpload('block_image',$old??'');
   if($type==='image'&&!$image)throw new RuntimeException('Image block needs an image');
   if($type!=='image'&&$content==='')throw new RuntimeException('Content required');
   if($id)bdRun($conn,'UPDATE blog_detail_blocks SET block_type=?,content=?,image_path=?,sort_order=? WHERE id=? AND post_id=?','sssiii',[$type,$content,$image,$sort,$id,$postId]);
   else bdRun($conn,'INSERT INTO blog_detail_blocks(post_id,block_type,content,image_path,sort_order) VALUES(?,?,?,?,?)','isssi',[$postId,$type,$content,$image,$sort]);
  } elseif($action==='block_toggle'){
   bdRun($conn,'UPDATE blog_detail_blocks SET is_active=? WHERE id=?','ii',[!empty($_POST['enabled'])?1:0,$id]);
  } elseif($action==='block_delete'){
   bdRun($conn,'DELETE FROM blog_detail_blocks WHERE id=?','i',[$id]);
  } else throw new RuntimeException('Invalid action');
  $_SESSION['bd_flash']='Saved successfully';
 }catch(Throwable $e){$_SESSION['bd_flash']='Error: '.$e->getMessage();}
 $to=(int)($_POST['post_id']??$_POST['id']??$_GET['post_id']??0);
 if($action==='block_toggle'||$action==='block_delete')$to=(int)($_POST['selected_post']??0);
 header('Location: admin-blog-single.php'.($to?'?post_id='.$to:''));exit;
}
$bdFlash=$_SESSION['bd_flash']??'';unset($_SESSION['bd_flash']);
$bdPosts=bdRows($conn,'SELECT * FROM blog_page_posts ORDER BY id DESC');
$bdSelected=(int)($_GET['post_id']??($bdPosts[0]['id']??0));
$bdSelectedPost=null;foreach($bdPosts as $p)if((int)$p['id']===$bdSelected)$bdSelectedPost=$p;
$bdBlocks=$bdSelected?bdRows($conn,'SELECT * FROM blog_detail_blocks WHERE post_id='.$bdSelected.' ORDER BY sort_order,id'):[];
$bdCfg=bdSettings($conn,'blog_detail_settings');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Ismail | Portfolio Admin</title>
  <link rel="stylesheet" href="vendors/ti-icons/css/themify-icons.css">
  <link rel="stylesheet" href="vendors/base/vendor.bundle.base.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="shortcut icon" href="images/fav.png" />
  <link rel="stylesheet" href="assets/css/all.min.css">

  <style>
    <style>
/* ==========================================
   BLOG DETAILS ADMIN - COMPLETE CSS FIX
========================================== */

/* Main Admin Container */
.bd-admin {
    width: 100%;
    max-width: 100%;
    padding: 0;
    box-sizing: border-box;
}

/* Cards */
.bd-admin .card {
    background: #ffffff;
    border: 1px solid #e5e9f1;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.bd-admin .card-body {
    padding: 25px !important;
}

.bd-admin h3 {
    font-size: 28px;
    font-weight: 600;
}

.bd-admin h4 {
    font-size: 20px;
    font-weight: 600;
    margin-bottom: 18px;
}

/* ==========================================
   INPUT, SELECT, TEXTAREA FIX
========================================== */

.bd-admin .form-control {
    display: block;
    width: 100% !important;
    min-width: 0;
    height: 46px !important;
    padding: 10px 14px !important;
    font-size: 14px !important;
    line-height: 1.5 !important;
    color: #343a40 !important;
    background-color: #ffffff !important;
    border: 1px solid #d5dce6 !important;
    border-radius: 6px !important;
    box-shadow: none !important;
    box-sizing: border-box;
}

/* Dropdown Fix */
.bd-admin select.form-control {
    width: 100% !important;
    min-width: 100%;
    height: 46px !important;
    min-height: 46px !important;
    padding: 8px 35px 8px 14px !important;
    line-height: normal !important;
    background-color: #ffffff !important;
    color: #343a40 !important;
    border: 1px solid #d5dce6 !important;
    border-radius: 6px !important;
    cursor: pointer;
    appearance: auto !important;
    -webkit-appearance: auto !important;
}

.bd-admin select.form-control option {
    color: #333333;
    background: #ffffff;
    padding: 10px;
}

/* Textarea Fix */
.bd-admin textarea.form-control {
    display: block;
    width: 100% !important;
    min-width: 0 !important;
    height: auto !important;
    min-height: 100px !important;
    padding: 12px 14px !important;
    line-height: 1.6 !important;
    resize: vertical;
}

/* Disabled Inputs */
.bd-admin .form-control:disabled,
.bd-admin .form-control[readonly] {
    background-color: #f8f9fc !important;
    color: #555555 !important;
    border-color: #dfe3e9 !important;
    opacity: 1 !important;
    cursor: not-allowed;
}

/* Focus */
.bd-admin .form-control:focus {
    border-color: #2684ff !important;
    background: #ffffff !important;
    box-shadow: 0 0 0 3px rgba(38,132,255,0.10) !important;
    outline: none !important;
}

/* Labels */
.bd-admin label {
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 8px;
}

.bd-admin .row {
    row-gap: 12px;
}

/* ==========================================
   IMAGE PREVIEW
========================================== */

.bd-admin .bd-preview {
    display: block;
    width: auto;
    max-width: 150px;
    height: auto;
    max-height: 110px;
    object-fit: contain;
    border: 1px solid #e3e7ee;
    border-radius: 7px;
    background: #f8f9fa;
    padding: 4px;
    margin: 10px 0 15px;
}

/* ==========================================
   ARTICLE CONTENT TABLE FIX
========================================== */

.bd-admin .table-responsive {
    display: block;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.bd-admin .bd-table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
    table-layout: fixed;
}

.bd-admin .bd-table th,
.bd-admin .bd-table td {
    padding: 15px 12px !important;
    vertical-align: middle !important;
    border: 1px solid #e0e5ed !important;
    white-space: normal !important;
    word-break: normal;
    overflow-wrap: anywhere;
}

.bd-admin .bd-table th {
    background: #f5f7fb;
    color: #343a40;
    font-size: 14px;
    font-weight: 600;
}

/* Column Width */
.bd-admin .bd-table th:nth-child(1) {
    width: 11%;
}

.bd-admin .bd-table th:nth-child(2) {
    width: 39%;
}

.bd-admin .bd-table th:nth-child(3) {
    width: 13%;
}

.bd-admin .bd-table th:nth-child(4) {
    width: 17%;
}

.bd-admin .bd-table th:nth-child(5) {
    width: 20%;
}

/* Table Input Fix */
.bd-admin .bd-table .form-control {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100%;
}

.bd-admin .bd-table textarea {
    width: 100% !important;
    min-width: 0 !important;
    height: 100px !important;
    min-height: 100px !important;
    resize: vertical;
}

.bd-admin .bd-table select {
    width: 100% !important;
    height: 42px !important;
    min-height: 42px !important;
}

.bd-admin .bd-table input[type="number"] {
    width: 100% !important;
    min-width: 0 !important;
}

/* ==========================================
   ACTION BUTTON FIX
========================================== */

.bd-admin .bd-actions {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: center !important;
    flex-wrap: wrap;
    gap: 7px !important;
    width: 100%;
}

.bd-admin .bd-actions form {
    display: inline-flex;
    margin: 0 !important;
    padding: 0 !important;
}

.bd-admin .bd-actions .btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    width: 38px !important;
    min-width: 38px !important;
    height: 38px !important;
    padding: 0 !important;
    margin: 0 !important;
    border-radius: 6px !important;
    font-size: 14px;
}

.bd-admin .bd-actions .btn i {
    font-size: 15px;
    line-height: 1;
}

/* Edit */
.bd-admin .bd-actions .btn-outline-primary {
    color: #0d6efd;
    border-color: #0d6efd;
}

/* Update */
.bd-admin .bd-actions .btn-success {
    background: #198754;
    border-color: #198754;
    color: #ffffff;
}

/* Cancel */
.bd-admin .bd-actions .btn-outline-secondary {
    color: #6c757d;
    border-color: #6c757d;
}

/* Delete */
.bd-admin .bd-actions .btn-outline-danger {
    color: #dc3545;
    border-color: #dc3545;
}

.bd-admin .bd-actions .btn-outline-danger:hover {
    background: #dc3545;
    color: #ffffff;
}

/* Preserve hidden buttons */
.bd-admin .bd-actions [hidden] {
    display: none !important;
}

/* ==========================================
   GREEN ACTIVE / INACTIVE SWITCH
========================================== */

.bd-admin .bd-switch-row {
    display: inline-flex;
    align-items: center;
    justify-content: flex-start;
    gap: 8px;
    white-space: nowrap;
    cursor: pointer;
    margin: 0;
}

.bd-admin .bd-check {
    position: absolute;
    opacity: 0;
    width: 1px;
    height: 1px;
}

.bd-admin .bd-switch {
    position: relative;
    display: inline-block;
    width: 44px;
    min-width: 44px;
    height: 24px;
    background: #adb5bd;
    border-radius: 30px;
    transition: background 0.2s ease;
}

.bd-admin .bd-switch::before {
    content: "";
    position: absolute;
    top: 3px;
    left: 3px;
    width: 18px;
    height: 18px;
    background: #ffffff;
    border-radius: 50%;
    transition: transform 0.2s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15);
}

/* Active Green */
.bd-admin .bd-check:checked + .bd-switch {
    background: #198754 !important;
}

.bd-admin .bd-check:checked + .bd-switch::before {
    transform: translateX(20px);
}

/* Status Text */
.bd-admin .bd-status {
    font-size: 12px;
    font-weight: 600;
    color: #6c757d;
}

.bd-admin .bd-check:checked ~ .bd-status {
    color: #198754;
}

/* ==========================================
   BUTTONS
========================================== */

.bd-admin .btn {
    border-radius: 6px;
    font-weight: 500;
    transition: 0.2s ease;
}

.bd-admin .btn-success {
    background-color: #198754;
    border-color: #198754;
    color: white;
}

.bd-admin .btn-primary {
    background-color: #2684ff;
    border-color: #2684ff;
    color: #ffffff;
}

/* ==========================================
   RESPONSIVE
========================================== */

@media (max-width: 991px) {

    .bd-admin .card-body {
        padding: 18px !important;
    }

    .bd-admin .bd-table {
        min-width: 950px;
    }

    .bd-admin h3 {
        font-size: 23px;
    }
}

@media (max-width: 576px) {

    .bd-admin .card-body {
        padding: 15px !important;
    }

    .bd-admin h3 {
        font-size: 21px;
    }

    .bd-admin .form-control {
        font-size: 13px !important;
    }

    .bd-admin .bd-table {
        min-width: 900px;
    }
}
</style>
  </style>

</head>
<body>
  <div class="container-scroller">
    <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
      <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center">
        <a class="navbar-brand brand-logo me-5" href="index.php">
          <img src="images/logo.png" class="me-2" alt="logo"/>
        </a>
        <a class="navbar-brand brand-logo-mini" href="index.php">
          <img src="images/logo-mini.png" alt="logo"/>
        </a>
      </div>

      <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
        <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
          <span class="fa-solid fa-bars"></span>
        </button>
        <ul class="navbar-nav navbar-nav-right">
          <li class="nav-item nav-profile dropdown">
            <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="profileDropdown">
            </div>
          </li>
        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
          <span class="fa-solid fa-bars"></span>
        </button>
      </div>
    </nav>

    <div class="container-fluid page-body-wrapper">
      <nav class="sidebar sidebar-offcanvas" id="sidebar">
        <ul class="nav" id="sidebarMenu">

          <!-- Admin Dashboard -->
          <li class="nav-item">
            <a class="nav-link" href="index.php">
              <i class="fa-solid fa-gauge-high menu-icon"></i>
              <span class="menu-title">Dashboard</span>
            </a>
          </li>

          <!-- Admin Portfolio Home -->
          <li class="nav-item">
            <a class="nav-link" href="admin-home.php">
              <i class="fa-solid fa-house menu-icon"></i>
              <span class="menu-title">Admin Home Page</span>
            </a>
          </li>

          <!-- Admin Portfolio About -->
          <li class="nav-item">
            <a class="nav-link" href="admin-about.php">
              <i class="fa-solid fa-house menu-icon"></i>
              <span class="menu-title">Admin About Page</span>
            </a>
          </li>

          <!-- Admin Portfolio -->
          <li class="nav-item">
            <a class="nav-link" href="admin-portfolio.php">
              <i class="fa-solid fa-briefcase menu-icon"></i>
              <span class="menu-title">Admin Portfolio</span>
            </a>
          </li>

          <!-- Admin Portfolio Single -->
          <li class="nav-item">
            <a class="nav-link" href="admin-portfolio-single.php">
              <i class="fa-solid fa-file-lines menu-icon"></i>
              <span class="menu-title">Admin Portfolio Single</span>
            </a>
          </li>

          <!-- Admin Portfolio Services -->
          <li class="nav-item">
            <a class="nav-link" href="admin-services.php">
              <i class="fa-solid fa-layer-group menu-icon"></i>
              <span class="menu-title">Admin Services</span>
            </a>
          </li>

          <!-- Admin Portfolio Contact -->
          <li class="nav-item">
            <a class="nav-link" href="admin-resume.php">
              <i class="fa-solid fa-address-book menu-icon"></i>
              <span class="menu-title">Admin Resume</span>
            </a>
          </li>

          <!-- Admin Portfolio Blog -->
          <li class="nav-item">
            <a class="nav-link" href="admin-blog.php">
              <i class="fa-solid fa-newspaper menu-icon"></i>
              <span class="menu-title">Admin Blog</span>
            </a>
          </li>

          <!-- Admin Portfolio Blog Single -->
          <li class="nav-item">
            <a class="nav-link" href="admin-blog-single.php">
              <i class="fa-solid fa-file-pen menu-icon"></i>
              <span class="menu-title">Admin Blog Single</span>
            </a>
          </li>

          <!-- Admin Logout -->
          <li class="nav-item">
            <a class="nav-link" href="logout.php">
              <i class="fa-solid fa-right-from-bracket menu-icon"></i>
              <span class="menu-title">Logout</span>
            </a>
          </li>

        </ul>
      </nav>

      <div class="main-panel">
        <div class="content-wrapper">

        
        <div class="bd-admin">
<div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Blog Details Management</h3><p class="text-muted">Manage article details, sections and visibility.</p></div><a class="btn btn-outline-primary" target="_blank" href="../blog-details.php?id=<?= $bdSelected ?>">View Blog</a></div>
<?php if($bdFlash): ?><div class="alert <?= str_starts_with($bdFlash,'Error:')?'alert-danger':'alert-success' ?>"><?= bdE($bdFlash) ?></div><?php endif; ?>
<div class="card mb-4"><div class="card-body"><h4>Select Blog Post</h4><form method="get"><select class="form-control" name="post_id" onchange="this.form.submit()">
<?php foreach($bdPosts as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $bdSelected===$p['id']?'selected':'' ?>>#<?= (int)$p['id'] ?> <?= bdE($p['title']) ?></option><?php endforeach; ?></select></form>
<small class="text-muted">Posts are shared with blog.php; create new posts from Admin Blog.</small></div></div>
<?php if($bdSelectedPost): ?>
<div class="card mb-4"><div class="card-body"><h4>Blog Post Information</h4>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= bdE($bdToken) ?>"><input type="hidden" name="action" value="post_save"><input type="hidden" name="id" value="<?= $bdSelected ?>">
<div class="row"><div class="col-md-6 mb-3"><label>Title</label><input class="form-control" name="title" value="<?= bdE($bdSelectedPost['title']) ?>" required></div><div class="col-md-3 mb-3"><label>Author</label><input class="form-control" name="author" value="<?= bdE($bdSelectedPost['author']) ?>" required></div><div class="col-md-3 mb-3"><label>Published</label><input type="date" class="form-control" name="publish_date" value="<?= bdE($bdSelectedPost['publish_date']) ?>" required></div></div>
<img class="bd-preview" src="../<?= bdE($bdSelectedPost['image_path']) ?>"><label>Replace Article Hero Image</label><input class="form-control mb-3" type="file" name="post_image" accept="image/png,image/jpeg,image/webp,image/gif">
<button class="btn btn-success"><i class="fa-solid fa-check"></i> Update Post</button><button type="reset" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button></form>
<form class="mt-3 bd-toggle" method="post"><input type="hidden" name="csrf" value="<?= bdE($bdToken) ?>"><input type="hidden" name="action" value="post_toggle"><input type="hidden" name="id" value="<?= $bdSelected ?>"><label class="bd-switch-row"><input class="bd-check" type="checkbox" name="enabled" value="1" <?= $bdSelectedPost['is_active']?'checked':'' ?>><span class="bd-switch"></span><b class="bd-status"><?= $bdSelectedPost['is_active']?'Active':'Inactive' ?></b></label></form>
</div></div>
<div class="card mb-4"><div class="card-body"><h4>Add Content Block</h4>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= bdE($bdToken) ?>"><input type="hidden" name="action" value="block_save"><input type="hidden" name="post_id" value="<?= $bdSelected ?>">
<div class="row"><div class="col-md-4 mb-3"><label>Type</label><select name="block_type" class="form-control"><option value="paragraph">Paragraph</option><option value="heading">Heading</option><option value="list">Bullet List (one per line)</option><option value="quote">Quote</option><option value="image">Image</option></select></div><div class="col-md-3 mb-3"><label>Sort Order</label><input class="form-control" type="number" name="sort_order" value="10"></div><div class="col-md-5 mb-3"><label>Image (Image type only)</label><input class="form-control" type="file" name="block_image" accept="image/jpeg,image/png,image/webp,image/gif"></div></div>
<label>Content / Alt Text</label><textarea class="form-control mb-3" name="content" rows="3"></textarea><button class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Block</button></form>
</div></div>
<div class="card mb-4"><div class="card-body"><h4>Article Content Blocks</h4><div class="table-responsive"><table class="table table-bordered bd-table"><thead><tr><th># / Type</th><th>Content & Image</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($bdBlocks as $b): ?><tr><td>#<?= (int)$b['id'] ?><br><?= bdE($b['block_type']) ?></td><td>
<form id="block-<?= (int)$b['id'] ?>" class="bd-edit-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= bdE($bdToken) ?>"><input type="hidden" name="action" value="block_save"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="post_id" value="<?= $bdSelected ?>">
<select class="form-control mb-2" name="block_type" disabled><?php foreach(['paragraph','heading','list','quote','image'] as $t): ?><option value="<?= $t ?>" <?= $b['block_type']===$t?'selected':'' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select><textarea class="form-control mb-2" name="content" rows="3" disabled><?= bdE($b['content']) ?></textarea>
<?php if($b['image_path']): ?><img class="bd-preview" src="../<?= bdE($b['image_path']) ?>" alt=""><?php endif; ?><input type="file" class="form-control" name="block_image" disabled accept="image/jpeg,image/png,image/webp,image/gif"></form></td>
<td><input class="form-control" form="block-<?= (int)$b['id'] ?>" type="number" name="sort_order" value="<?= (int)$b['sort_order'] ?>" disabled></td>
<td><form class="bd-toggle" method="post"><input type="hidden" name="csrf" value="<?= bdE($bdToken) ?>"><input type="hidden" name="action" value="block_toggle"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="selected_post" value="<?= $bdSelected ?>"><label class="bd-switch-row"><input class="bd-check" type="checkbox" name="enabled" value="1" <?= $b['is_active']?'checked':'' ?>><span class="bd-switch"></span><b class="bd-status"><?= $b['is_active']?'Active':'Inactive' ?></b></label></form></td>
<td><div class="bd-actions"><button type="button" class="btn btn-sm btn-outline-primary bd-edit" data-form="block-<?= (int)$b['id'] ?>" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button type="submit" form="block-<?= (int)$b['id'] ?>" class="btn btn-sm btn-success bd-update" hidden title="Update"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-sm btn-outline-secondary bd-cancel" data-form="block-<?= (int)$b['id'] ?>" hidden title="Cancel"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete this content block?')"><input type="hidden" name="csrf" value="<?= bdE($bdToken) ?>"><input type="hidden" name="action" value="block_delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="selected_post" value="<?= $bdSelected ?>"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?>
<?php if(!$bdBlocks): ?><tr><td colspan="5" class="text-center">No blocks for this blog yet.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php endif; ?>
<div class="card"><div class="card-body"><h4>Details Page Settings</h4><form method="post"><input type="hidden" name="csrf" value="<?= bdE($bdToken) ?>"><input type="hidden" name="action" value="setting"><div class="row"><div class="col-md-4 mb-3"><label>Default Read Time (minutes)</label><input class="form-control" name="reading_minutes" type="number" min="1" max="999" value="<?= bdE($bdCfg['reading_minutes']??'3') ?>"></div><div class="col-md-4 mb-3"><label>Fallback Hero Path</label><input class="form-control" name="hero_fallback" value="<?= bdE($bdCfg['hero_fallback']??'') ?>"></div><div class="col-md-4 mb-3"><label>Share Label</label><input class="form-control" name="share_title" value="<?= bdE($bdCfg['share_title']??'Share:') ?>"></div></div>
<div class="d-flex flex-wrap gap-3 my-3"><?php foreach(['show_article'=>'Article','show_share'=>'Share Buttons','show_header'=>'Header','show_footer'=>'Footer','show_contact'=>'Contact','share_facebook'=>'Facebook Share','share_x'=>'X Share','share_linkedin'=>'LinkedIn Share'] as $k=>$label): ?><label class="bd-switch-row"><span><?= bdE($label) ?></span><input class="bd-check" type="checkbox" name="<?= $k ?>" value="1" <?= !empty($bdCfg[$k])?'checked':'' ?>><span class="bd-switch"></span><b class="bd-status"><?= !empty($bdCfg[$k])?'Active':'Inactive' ?></b></label><?php endforeach; ?></div><button class="btn btn-success"><i class="fa-solid fa-check"></i> Update Settings</button><button type="reset" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button></form>
<p class="text-muted mt-3">Header logo, footer links, socials, email and contact form use your existing Blog Page settings and tables, managed through admin-blog.php.</p></div></div></div>
</div>
      </div>

  <script src="vendors/base/vendor.bundle.base.js"></script>
  <script src="vendors/chart.js/Chart.min.js"></script>
  <script src="js/jquery.cookie.js" type="text/javascript"></script>
  <script src="js/off-canvas.js"></script>
  <script src="js/hoverable-collapse.js"></script>
  <script src="js/template.js"></script>
  <script src="js/todolist.js"></script>
  <script src="js/dashboard.js"></script>
  <script src="js/bootstrap.bundle.min.js"></script>

  <script>
  document.addEventListener("DOMContentLoaded", function () {
    const toggleLinks = document.querySelectorAll('#sidebar .menu-toggle');

    toggleLinks.forEach(function (link) {
      link.addEventListener("click", function (e) {
        e.preventDefault();

        const targetSelector = this.getAttribute("href");
        const targetMenu = document.querySelector(targetSelector);

        if (!targetMenu) return;

        const isOpen = targetMenu.classList.contains("show");

        document.querySelectorAll('#sidebar .submenu.show').forEach(function (menu) {
          if (menu !== targetMenu) {
            menu.classList.remove("show");
          }
        });

        document.querySelectorAll('#sidebar .menu-toggle').forEach(function (item) {
          if (item !== link) {
            item.setAttribute("aria-expanded", "false");
          }
        });

        if (isOpen) {
          targetMenu.classList.remove("show");
          this.setAttribute("aria-expanded", "false");
        } else {
          targetMenu.classList.add("show");
          this.setAttribute("aria-expanded", "true");
        }
      });
    });
  });
</script>

  <style>
.bd-admin .card{border:1px solid #e7eaf0;border-radius:12px;margin-bottom:18px}.bd-admin .card-body{padding:24px}.bd-admin .bd-preview{max-width:150px;max-height:105px;object-fit:contain;display:block;margin:7px 0;border-radius:6px}.bd-admin .bd-table td{vertical-align:middle}.bd-admin .bd-table textarea{min-width:230px}.bd-admin .bd-actions{display:flex;align-items:center;gap:6px}.bd-admin .bd-switch-row{display:inline-flex;align-items:center;gap:9px;cursor:pointer;white-space:nowrap}.bd-admin .bd-check{position:absolute;opacity:0;width:1px;height:1px}.bd-admin .bd-switch{width:42px;height:23px;border-radius:22px;background:#aeb4ba;position:relative;transition:.2s}.bd-admin .bd-switch:before{content:"";position:absolute;top:3px;left:3px;width:17px;height:17px;background:#fff;border-radius:50%;transition:.2s}.bd-admin .bd-check:checked+.bd-switch{background:#198754}.bd-admin .bd-check:checked+.bd-switch:before{transform:translateX(19px)}.bd-admin .bd-check:focus-visible+.bd-switch{outline:3px solid #9bd8ac}.bd-admin .bd-status{font-size:12px;color:#687078}.bd-admin .bd-check:checked~.bd-status{color:#198754}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 document.querySelectorAll('.bd-admin .bd-check').forEach(ch=>ch.addEventListener('change',()=>{let l=ch.closest('label').querySelector('.bd-status');if(l)l.textContent=ch.checked?'Active':'Inactive';if(ch.closest('form').classList.contains('bd-toggle'))ch.closest('form').requestSubmit()}));
 function mode(id,on){let form=document.getElementById(id);if(!form)return;form.querySelectorAll('textarea,select,input:not([type=hidden])').forEach(x=>x.disabled=!on);document.querySelectorAll('.bd-actions [data-form="'+id+'"]').forEach(b=>b.hidden=on?b.classList.contains('bd-edit'):b.classList.contains('bd-cancel'));let update=form.closest('tr').querySelector('.bd-update');update.hidden=!on;}
 document.querySelectorAll('.bd-edit').forEach(b=>b.addEventListener('click',()=>mode(b.dataset.form,true)));
 document.querySelectorAll('.bd-cancel').forEach(b=>b.addEventListener('click',()=>{document.getElementById(b.dataset.form).reset();mode(b.dataset.form,false)}));
});
</script>
</body>

</html>

