<?php
require_once __DIR__.'/config.php'; // Existing MySQLi connection $conn and session
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin_id'])) {header('Location: login.php');exit;}
header('Cache-Control: no-store');
function abH($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function abRows(mysqli $c,string $table): array {return mysqli_fetch_all(mysqli_query($c,'SELECT * FROM '.$table.' ORDER BY sort_order,id'),MYSQLI_ASSOC);}
function abSaveImage(string $field,string $old):string {
 if (empty($_FILES[$field]['name'])) return $old;
 if ($_FILES[$field]['error']!==UPLOAD_ERR_OK || $_FILES[$field]['size']>5*1024*1024) throw new RuntimeException('Image upload failed or exceeds 5MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime]??null;
 if (!$ext) throw new RuntimeException('Only JPG, PNG, WEBP, GIF accepted.');
 $dir=dirname(__DIR__).'/assets/uploads/blog';
 if (!is_dir($dir) && !mkdir($dir,0755,true)) throw new RuntimeException('Cannot create upload directory.');
 $rel='assets/uploads/blog/'.bin2hex(random_bytes(16)).'.'.$ext;
 if (!move_uploaded_file($_FILES[$field]['tmp_name'],dirname(__DIR__).'/'.$rel)) throw new RuntimeException('Upload directory is not writable.');
 return $rel;
}
function abUrl(string $v):bool {return $v==='#' || (bool)preg_match('~^(https?://[^\s]+|mailto:[^\s]+|[a-zA-Z0-9_./?=&%#-]+)$~',$v);}
if (empty($_SESSION['blog_admin_csrf'])) $_SESSION['blog_admin_csrf']=bin2hex(random_bytes(24));
$csrf=$_SESSION['blog_admin_csrf'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
 try {
  if (!hash_equals($csrf,(string)($_POST['csrf']??''))) throw new RuntimeException('Invalid CSRF token.');
  $action=(string)($_POST['action']??'');$group=(string)($_POST['group']??'');$id=(int)($_POST['id']??0);
  $tables=['posts'=>'blog_page_posts','links'=>'blog_page_links','social'=>'blog_page_social','messages'=>'blog_page_messages'];
  if ($action==='settings') {
   $keys=['page_title','meta_description','meta_keywords','blog_title','contact_button','footer_title','footer_email','copyright','modal_title','modal_desc'];
   $stmt=mysqli_prepare($conn,'INSERT INTO blog_page_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
   foreach($keys as $key){$value=trim((string)($_POST[$key]??''));mysqli_stmt_bind_param($stmt,'ss',$key,$value);mysqli_stmt_execute($stmt);}
   $old=mysqli_fetch_assoc(mysqli_query($conn,"SELECT setting_value FROM blog_page_settings WHERE setting_key='logo'"));
   $key='logo';$value=abSaveImage('logo',(string)($old['setting_value']??''));mysqli_stmt_bind_param($stmt,'ss',$key,$value);mysqli_stmt_execute($stmt);
   foreach(['show_header','show_blog','show_footer','show_social','show_contact','show_marquee'] as $key){$value=!empty($_POST[$key])?'1':'0';mysqli_stmt_bind_param($stmt,'ss',$key,$value);mysqli_stmt_execute($stmt);}
  } elseif ($action==='toggle' && isset($tables[$group]) && $group!=='messages' && $id>0) {
   $s=mysqli_prepare($conn,'UPDATE '.$tables[$group].' SET is_active=? WHERE id=?');$enabled=empty($_POST['enabled'])?0:1;mysqli_stmt_bind_param($s,'ii',$enabled,$id);mysqli_stmt_execute($s);
  } elseif($action==='delete' && isset($tables[$group]) && $id>0){$s=mysqli_prepare($conn,'DELETE FROM '.$tables[$group].' WHERE id=?');mysqli_stmt_bind_param($s,'i',$id);mysqli_stmt_execute($s);
  } elseif($action==='read' && $id>0){$v=empty($_POST['enabled'])?0:1;$s=mysqli_prepare($conn,'UPDATE blog_page_messages SET is_read=? WHERE id=?');mysqli_stmt_bind_param($s,'ii',$v,$id);mysqli_stmt_execute($s);
  } elseif($action==='save' && $group==='posts'){
   $title=trim((string)($_POST['title']??''));$author=trim((string)($_POST['author']??''));$date=(string)($_POST['publish_date']??'');$url=trim((string)($_POST['details_url']??''));$sort=(int)($_POST['sort_order']??0);
   if (!$title || !$author || !DateTime::createFromFormat('!Y-m-d',$date) || !abUrl($url)) throw new RuntimeException('Check title, author, date and URL.');
   $old='';if($id){$s=mysqli_prepare($conn,'SELECT image_path FROM blog_page_posts WHERE id=?');mysqli_stmt_bind_param($s,'i',$id);mysqli_stmt_execute($s);$old=(string)(mysqli_stmt_get_result($s)->fetch_assoc()['image_path']??'');}
   $image=abSaveImage('post_image',$old);if (!$image) throw new RuntimeException('Upload a post image.');
   if($id){$s=mysqli_prepare($conn,'UPDATE blog_page_posts SET title=?,author=?,publish_date=?,details_url=?,sort_order=?,image_path=? WHERE id=?');mysqli_stmt_bind_param($s,'ssssisi',$title,$author,$date,$url,$sort,$image,$id);}
   else{$s=mysqli_prepare($conn,'INSERT INTO blog_page_posts(title,author,publish_date,details_url,sort_order,image_path) VALUES(?,?,?,?,?,?)');mysqli_stmt_bind_param($s,'ssssis',$title,$author,$date,$url,$sort,$image);}mysqli_stmt_execute($s);
  } elseif($action==='save' && $group==='links'){
   $label=trim((string)($_POST['label']??''));$url=trim((string)($_POST['url']??''));$sort=(int)($_POST['sort_order']??0);if(!$label||!abUrl($url))throw new RuntimeException('Invalid label or URL');
   if($id){$s=mysqli_prepare($conn,'UPDATE blog_page_links SET label=?,url=?,sort_order=? WHERE id=?');mysqli_stmt_bind_param($s,'ssii',$label,$url,$sort,$id);}else{$s=mysqli_prepare($conn,'INSERT INTO blog_page_links(label,url,sort_order) VALUES(?,?,?)');mysqli_stmt_bind_param($s,'ssi',$label,$url,$sort);}mysqli_stmt_execute($s);
  } elseif($action==='save' && $group==='social'){
   $label=trim((string)($_POST['label']??''));$url=trim((string)($_POST['url']??''));$sort=(int)($_POST['sort_order']??0);if(!$label||!abUrl($url))throw new RuntimeException('Invalid label or URL');
   $old='';if($id){$s=mysqli_prepare($conn,'SELECT icon_path FROM blog_page_social WHERE id=?');mysqli_stmt_bind_param($s,'i',$id);mysqli_stmt_execute($s);$old=(string)(mysqli_stmt_get_result($s)->fetch_assoc()['icon_path']??'');}
   $icon=abSaveImage('social_icon',$old);if(!$icon)throw new RuntimeException('Upload social icon.');
   if($id){$s=mysqli_prepare($conn,'UPDATE blog_page_social SET label=?,url=?,sort_order=?,icon_path=? WHERE id=?');mysqli_stmt_bind_param($s,'ssisi',$label,$url,$sort,$icon,$id);}else{$s=mysqli_prepare($conn,'INSERT INTO blog_page_social(label,url,sort_order,icon_path) VALUES(?,?,?,?)');mysqli_stmt_bind_param($s,'ssis',$label,$url,$sort,$icon);}mysqli_stmt_execute($s);
  } else throw new RuntimeException('Invalid action.');
  $_SESSION['blog_flash']='Saved successfully.';
 }catch(Throwable $e){$_SESSION['blog_flash']='Error: '.$e->getMessage();}
 header('Location: admin-blog.php');exit;
}
$st=[];foreach(mysqli_query($conn,'SELECT setting_key,setting_value FROM blog_page_settings') as $r)$st[$r['setting_key']]=$r['setting_value'];
$posts=abRows($conn,'blog_page_posts');$links=abRows($conn,'blog_page_links');$social=abRows($conn,'blog_page_social');
$messages=mysqli_fetch_all(mysqli_query($conn,'SELECT * FROM blog_page_messages ORDER BY created_at DESC LIMIT 100'),MYSQLI_ASSOC);
$flash=$_SESSION['blog_flash']??'';unset($_SESSION['blog_flash']);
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
/* =====================================
   BLOG ADMIN ACTIVE / INACTIVE SWITCH
===================================== */

/* Section Visibility Layout */
.blog-admin .blog-switches {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 15px 25px !important;
    margin: 15px 0 25px !important;
}

/* Label */
.blog-admin .blog-switch-label {
    display: inline-flex !important;
    align-items: center !important;
    gap: 10px !important;
    position: relative !important;
    cursor: pointer !important;
    white-space: nowrap !important;
    margin: 5px 0 !important;
    font-size: 14px !important;
    font-weight: 500 !important;
}

/* Hide Default Checkbox */
.blog-admin input.blog-checkbox[type="checkbox"] {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    opacity: 0 !important;
    appearance: none !important;
    -webkit-appearance: none !important;
    margin: 0 !important;
    padding: 0 !important;
    border: 0 !important;
    pointer-events: none !important;
}

/* Toggle Background */
.blog-admin .blog-switch {
    display: inline-block !important;
    position: relative !important;
    width: 46px !important;
    min-width: 46px !important;
    height: 25px !important;
    background: #adb5bd !important;
    border-radius: 30px !important;
    flex-shrink: 0 !important;
    transition: background 0.2s ease !important;
}

/* White Toggle Circle */
.blog-admin .blog-switch::before {
    content: "" !important;
    position: absolute !important;
    width: 19px !important;
    height: 19px !important;
    top: 3px !important;
    left: 3px !important;
    background: #ffffff !important;
    border-radius: 50% !important;
    box-shadow: 0 1px 4px rgba(0,0,0,0.15);
    transition: transform 0.2s ease !important;
}

/* ACTIVE GREEN */
.blog-admin input.blog-checkbox:checked + .blog-switch {
    background: #198754 !important;
}

/* Move Circle Right */
.blog-admin input.blog-checkbox:checked + .blog-switch::before {
    transform: translateX(21px) !important;
}

/* Status Text */
.blog-admin .blog-state {
    display: inline-block !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #6c757d !important;
}

/* Active Status Text */
.blog-admin input.blog-checkbox:checked ~ .blog-state {
    color: #198754 !important;
}

/* Accessibility */
.blog-admin input.blog-checkbox:focus-visible + .blog-switch {
    outline: 3px solid #8cd7ab !important;
    outline-offset: 3px !important;
}

/* Toggle Forms */
.blog-admin .blog-toggle-form {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin: 0 !important;
}

/* Table Status Alignment */
.blog-admin .blog-table td:nth-child(3) {
    vertical-align: middle !important;
    text-align: center !important;
}

/* Mobile Responsive */
@media (max-width: 767px) {
    .blog-admin .blog-switches {
        gap: 12px 18px !important;
    }

    .blog-admin .blog-switch-label {
        font-size: 13px !important;
    }
}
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
<div class="blog-admin">
<div class="d-flex justify-content-between align-items-center mb-3"><div><h3>Blog Page Management</h3><p class="text-muted">Manage the blog slider, footer and contact form.</p></div><a class="btn btn-outline-primary" target="_blank" href="../blog.php"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Blog</a></div>
<?php if($flash): ?><div class="alert <?= str_starts_with($flash,'Error:')?'alert-danger':'alert-success' ?>"><?= abH($flash) ?></div><?php endif; ?>
<div class="card mb-4"><div class="card-body"><h4>Blog Page Settings</h4><form method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="settings"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><div class="row">
<div class="col-md-6 mb-3"><label class="form-label">SEO Title</label><input class="form-control" name="page_title" value="<?= abH($st['page_title']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">SEO Description</label><input class="form-control" name="meta_description" value="<?= abH($st['meta_description']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">SEO Keywords</label><input class="form-control" name="meta_keywords" value="<?= abH($st['meta_keywords']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Blog Heading</label><input class="form-control" name="blog_title" value="<?= abH($st['blog_title']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Header Contact Button</label><input class="form-control" name="contact_button" value="<?= abH($st['contact_button']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Footer Heading</label><input class="form-control" name="footer_title" value="<?= abH($st['footer_title']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Marquee Email</label><input class="form-control" name="footer_email" value="<?= abH($st['footer_email']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Copyright</label><input class="form-control" name="copyright" value="<?= abH($st['copyright']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Contact Modal Heading</label><input class="form-control" name="modal_title" value="<?= abH($st['modal_title']??'') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Contact Modal Description</label><input class="form-control" name="modal_desc" value="<?= abH($st['modal_desc']??'') ?>"></div>
<div class="col-md-6 mb-3"><label>Site Logo</label><br><?php if(!empty($st['logo'])): ?><img class="blog-thumb" src="../<?= abH($st['logo']) ?>" alt="Logo"><?php endif; ?><input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif" class="form-control"></div></div><h5>Section Visibility</h5><div class="blog-switches"><label class="blog-switch-label">Header <input class="blog-checkbox" type="checkbox" name="show_header" value="1" <?= !empty($st['show_header'])?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= !empty($st['show_header'])?'Active':'Inactive' ?></b></label><label class="blog-switch-label">Blog Slider <input class="blog-checkbox" type="checkbox" name="show_blog" value="1" <?= !empty($st['show_blog'])?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= !empty($st['show_blog'])?'Active':'Inactive' ?></b></label><label class="blog-switch-label">Footer <input class="blog-checkbox" type="checkbox" name="show_footer" value="1" <?= !empty($st['show_footer'])?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= !empty($st['show_footer'])?'Active':'Inactive' ?></b></label><label class="blog-switch-label">Footer Social <input class="blog-checkbox" type="checkbox" name="show_social" value="1" <?= !empty($st['show_social'])?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= !empty($st['show_social'])?'Active':'Inactive' ?></b></label><label class="blog-switch-label">Email Marquee <input class="blog-checkbox" type="checkbox" name="show_marquee" value="1" <?= !empty($st['show_marquee'])?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= !empty($st['show_marquee'])?'Active':'Inactive' ?></b></label><label class="blog-switch-label">Contact Modal <input class="blog-checkbox" type="checkbox" name="show_contact" value="1" <?= !empty($st['show_contact'])?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= !empty($st['show_contact'])?'Active':'Inactive' ?></b></label></div><button class="btn btn-success"><i class="fa-solid fa-check"></i> Update Settings</button> <button type="reset" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div>
<div class="card mb-4"><div class="card-body"><h4>Blog Posts</h4><p class="text-muted">Click edit, update, cancel, toggle active/inactive or delete.</p><div class="table-responsive"><table class="table table-bordered blog-table"><thead><tr><th>ID / Preview</th><th>Content</th><th>Status</th><th>Actions</th></tr></thead><tbody>
 <?php foreach($posts as $row): ?><tr><td>#<?= (int)$row['id'] ?><br><img class="blog-thumb" src="../<?= abH($row[image_path]) ?>"></td><td><form method="post" enctype="multipart/form-data" class="blog-edit-form" id="blog-posts-<?= (int)$row['id'] ?>"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="posts"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><div class="row"><div class="col-md-6 mb-2"><small>Title</small><input type="text" name="title" class="form-control" value="<?= abH($row['title']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Author</small><input type="text" name="author" class="form-control" value="<?= abH($row['author']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Publish Date</small><input type="date" name="publish_date" class="form-control" value="<?= abH($row['publish_date']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Details URL</small><input type="text" name="details_url" class="form-control" value="<?= abH($row['details_url']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Sort Order</small><input type="number" name="sort_order" class="form-control" value="<?= abH($row['sort_order']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Cover Image</small><input type="file" name="post_image" class="form-control"  accept="image/*" disabled></div></div></form></td><td><form method="post" class="blog-toggle-form"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="posts"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="blog-switch-label"><input class="blog-checkbox blog-auto" type="checkbox" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td><td><div class="blog-actions"><button type="button" class="btn btn-sm btn-outline-primary blog-edit" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button type="submit" form="blog-posts-<?= (int)$row['id'] ?>" class="btn btn-sm btn-success blog-update d-none" title="Update"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-sm btn-outline-secondary blog-cancel d-none" title="Cancel"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="posts"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div>
 <h5 class="mt-4"><i class="fa-solid fa-plus"></i> Add New</h5><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="posts"><div class="row"><div class="col-md-4 mb-3"><label>Title</label><input class="form-control" type="text" name="title"  required></div><div class="col-md-4 mb-3"><label>Author</label><input class="form-control" type="text" name="author"  required></div><div class="col-md-4 mb-3"><label>Publish Date</label><input class="form-control" type="date" name="publish_date"  required></div><div class="col-md-4 mb-3"><label>Details URL</label><input class="form-control" type="text" name="details_url"  required></div><div class="col-md-4 mb-3"><label>Sort Order</label><input class="form-control" type="number" name="sort_order"  ></div><div class="col-md-4 mb-3"><label>Cover Image</label><input class="form-control" type="file" name="post_image" accept="image/*" required></div></div><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button> <button class="btn btn-outline-secondary" type="reset"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div><div class="card mb-4"><div class="card-body"><h4>Footer Navigation</h4><p class="text-muted">Click edit, update, cancel, toggle active/inactive or delete.</p><div class="table-responsive"><table class="table table-bordered blog-table"><thead><tr><th>ID / Preview</th><th>Content</th><th>Status</th><th>Actions</th></tr></thead><tbody>
 <?php foreach($links as $row): ?><tr><td>#<?= (int)$row['id'] ?></td><td><form method="post" enctype="multipart/form-data" class="blog-edit-form" id="blog-links-<?= (int)$row['id'] ?>"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="links"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><div class="row"><div class="col-md-6 mb-2"><small>Label</small><input type="text" name="label" class="form-control" value="<?= abH($row['label']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Link URL</small><input type="text" name="url" class="form-control" value="<?= abH($row['url']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Sort Order</small><input type="number" name="sort_order" class="form-control" value="<?= abH($row['sort_order']??'') ?>"  disabled></div></div></form></td><td><form method="post" class="blog-toggle-form"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="links"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="blog-switch-label"><input class="blog-checkbox blog-auto" type="checkbox" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td><td><div class="blog-actions"><button type="button" class="btn btn-sm btn-outline-primary blog-edit" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button type="submit" form="blog-links-<?= (int)$row['id'] ?>" class="btn btn-sm btn-success blog-update d-none" title="Update"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-sm btn-outline-secondary blog-cancel d-none" title="Cancel"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="links"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div>
 <h5 class="mt-4"><i class="fa-solid fa-plus"></i> Add New</h5><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="links"><div class="row"><div class="col-md-4 mb-3"><label>Label</label><input class="form-control" type="text" name="label"  required></div><div class="col-md-4 mb-3"><label>Link URL</label><input class="form-control" type="text" name="url"  required></div><div class="col-md-4 mb-3"><label>Sort Order</label><input class="form-control" type="number" name="sort_order"  ></div></div><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button> <button class="btn btn-outline-secondary" type="reset"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div><div class="card mb-4"><div class="card-body"><h4>Footer Social Links</h4><p class="text-muted">Click edit, update, cancel, toggle active/inactive or delete.</p><div class="table-responsive"><table class="table table-bordered blog-table"><thead><tr><th>ID / Preview</th><th>Content</th><th>Status</th><th>Actions</th></tr></thead><tbody>
 <?php foreach($social as $row): ?><tr><td>#<?= (int)$row['id'] ?><br><img class="blog-thumb" src="../<?= abH($row[icon_path]) ?>"></td><td><form method="post" enctype="multipart/form-data" class="blog-edit-form" id="blog-social-<?= (int)$row['id'] ?>"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="social"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><div class="row"><div class="col-md-6 mb-2"><small>Platform</small><input type="text" name="label" class="form-control" value="<?= abH($row['label']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Link URL</small><input type="text" name="url" class="form-control" value="<?= abH($row['url']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Sort Order</small><input type="number" name="sort_order" class="form-control" value="<?= abH($row['sort_order']??'') ?>"  disabled></div><div class="col-md-6 mb-2"><small>Icon</small><input type="file" name="social_icon" class="form-control"  accept="image/*" disabled></div></div></form></td><td><form method="post" class="blog-toggle-form"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="social"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="blog-switch-label"><input class="blog-checkbox blog-auto" type="checkbox" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td><td><div class="blog-actions"><button type="button" class="btn btn-sm btn-outline-primary blog-edit" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button type="submit" form="blog-social-<?= (int)$row['id'] ?>" class="btn btn-sm btn-success blog-update d-none" title="Update"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-sm btn-outline-secondary blog-cancel d-none" title="Cancel"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="social"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div>
 <h5 class="mt-4"><i class="fa-solid fa-plus"></i> Add New</h5><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="social"><div class="row"><div class="col-md-4 mb-3"><label>Platform</label><input class="form-control" type="text" name="label"  required></div><div class="col-md-4 mb-3"><label>Link URL</label><input class="form-control" type="text" name="url"  required></div><div class="col-md-4 mb-3"><label>Sort Order</label><input class="form-control" type="number" name="sort_order"  ></div><div class="col-md-4 mb-3"><label>Icon</label><input class="form-control" type="file" name="social_icon" accept="image/*" required></div></div><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button> <button class="btn btn-outline-secondary" type="reset"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div><div class="card mb-4"><div class="card-body"><h4>Contact Messages</h4><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Date</th><th>Sender</th><th>Message</th><th>Read</th><th>Delete</th></tr></thead><tbody><?php foreach($messages as $m): ?><tr><td><?= abH($m['created_at']) ?></td><td><?= abH($m['sender_name']) ?><br><?= abH($m['sender_email']) ?></td><td style="white-space:normal"><?= nl2br(abH($m['body'])) ?></td><td><form method="post" class="blog-toggle-form"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><label class="blog-switch-label"><input type="checkbox" class="blog-checkbox blog-auto" name="enabled" value="1" <?= $m['is_read']?'checked':'' ?>><span class="blog-switch"></span><b class="blog-state"><?= $m['is_read']?'Read':'Unread' ?></b></label></form></td><td><form method="post" onsubmit="return confirm('Delete this message?')"><input type="hidden" name="csrf" value="<?= abH($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="messages"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn-outline-danger btn-sm" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></td></tr><?php endforeach; ?></tbody></table></div></div></div></div>

        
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
.blog-admin .card{border:1px solid #e6e9f0;border-radius:12px;margin-bottom:22px;box-shadow:0 3px 14px #14203709}.blog-admin .card-body{padding:24px}.blog-admin .blog-thumb{max-width:100px;max-height:72px;object-fit:contain;margin:8px 0;border-radius:6px}.blog-admin .blog-table td{vertical-align:middle}.blog-admin .blog-table input{min-width:140px}.blog-admin .blog-actions,.blog-admin .blog-switches{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.blog-admin .blog-actions form{margin:0}.blog-admin .blog-switch-label{display:inline-flex;align-items:center;gap:8px;cursor:pointer;margin:6px 12px 6px 0;white-space:nowrap}.blog-admin .blog-checkbox{position:absolute;opacity:0;width:1px;height:1px}.blog-admin .blog-switch{position:relative;width:43px;height:24px;border-radius:99px;background:#9ea8b3;display:inline-block;transition:.2s}.blog-admin .blog-switch:before{content:"";position:absolute;left:3px;top:3px;background:#fff;border-radius:50%;width:18px;height:18px;transition:.2s}.blog-admin .blog-checkbox:checked+.blog-switch{background:#198754}.blog-admin .blog-checkbox:checked+.blog-switch:before{transform:translateX(19px)}.blog-admin .blog-checkbox:focus-visible+.blog-switch{outline:3px solid #71c99a}.blog-admin .blog-state{font-size:12px;color:#6c757d}.blog-admin .blog-checkbox:checked~.blog-state{color:#198754}.blog-admin .d-none{display:none!important}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 document.querySelectorAll('.blog-admin .blog-auto').forEach(e=>e.addEventListener('change',()=>e.closest('form').requestSubmit()));
 document.querySelectorAll('.blog-admin .blog-checkbox').forEach(e=>e.addEventListener('change',()=>{let s=e.closest('label').querySelector('.blog-state');if(s)s.textContent=e.closest('form')?.querySelector('[name=action]')?.value==='read'?(e.checked?'Read':'Unread'):(e.checked?'Active':'Inactive')}));
 document.querySelectorAll('.blog-admin .blog-edit').forEach(b=>b.addEventListener('click',()=>{let tr=b.closest('tr');tr.querySelectorAll('.blog-edit-form input:not([type=hidden])').forEach(i=>i.disabled=false);tr.querySelector('.blog-edit').classList.add('d-none');tr.querySelector('.blog-update').classList.remove('d-none');tr.querySelector('.blog-cancel').classList.remove('d-none')}));
 document.querySelectorAll('.blog-admin .blog-cancel').forEach(b=>b.addEventListener('click',()=>{let tr=b.closest('tr'),f=tr.querySelector('.blog-edit-form');f.reset();f.querySelectorAll('input:not([type=hidden])').forEach(i=>i.disabled=true);tr.querySelector('.blog-edit').classList.remove('d-none');tr.querySelector('.blog-update').classList.add('d-none');b.classList.add('d-none')}));
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll(
        ".blog-admin .blog-checkbox"
    ).forEach(function (checkbox) {

        checkbox.addEventListener("change", function () {

            const label = this.closest(".blog-switch-label");
            const status = label.querySelector(".blog-state");

            if (!status) return;

            const action = this.closest("form")
                ?.querySelector('[name="action"]')?.value;

            if (action === "read") {
                status.textContent = this.checked ? "Read" : "Unread";
            } else {
                status.textContent = this.checked ? "Active" : "Inactive";
            }

        });

    });

});
</script>
  </body>

</html>

