<?php
require_once __DIR__.'/config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(empty($_SESSION['admin_id'])){header('Location: login.php');exit;}
header('Cache-Control: no-store, no-cache, must-revalidate');
function se($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function supload(string $field,string $old=''):string{
 if(empty($_FILES[$field]['name']))return $old;
 if(($_FILES[$field]['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Upload failed');
 if($_FILES[$field]['size']>5*1024*1024)throw new RuntimeException('Maximum image size is 5MB');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif','image/svg+xml'=>'svg'][$mime]??null;
 // SVG contains executable markup and is not accepted for uploads.
 if(!$ext||$ext==='svg')throw new RuntimeException('Only JPG, PNG, WEBP, GIF supported');
 $dir=dirname(__DIR__).'/assets/uploads/services';
 if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('Cannot make upload directory');
 $path='assets/uploads/services/'.bin2hex(random_bytes(16)).'.'.$ext;
 if(!move_uploaded_file($_FILES[$field]['tmp_name'],dirname(__DIR__).'/'.$path))throw new RuntimeException('Upload directory not writable');return $path;
}
$schema=['services'=>['title','description','icon_path','image_path','sort_order'],'plans'=>['name','price','features','button_text','button_url','is_pro','sort_order'],'faqs'=>['question','answer','sort_order'],'links'=>['label','url','sort_order'],'socials'=>['label','url','icon_path','sort_order']];
$uploadable=['services'=>['icon_path','image_path'],'socials'=>['icon_path']];
if(empty($_SESSION['svc_admin_csrf']))$_SESSION['svc_admin_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['svc_admin_csrf'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!hash_equals($csrf,(string)($_POST['csrf']??'')))throw new RuntimeException('Invalid CSRF token');
  $action=(string)($_POST['action']??'');$group=(string)($_POST['group']??'');
  if($action==='settings'){
   $allowed=['page_title','meta_description','meta_keywords','logo','header_button','heading_first','heading_light','intro_description','pricing_subtitle','pricing_heading','pricing_highlight','pricing_suffix','faq_heading','faq_highlight','faq_suffix','footer_heading','footer_highlight','footer_suffix','email','copyright','modal_heading','modal_highlight','modal_description','show_header','show_services','show_pricing','show_faq','show_footer','show_contact'];
   foreach($allowed as $key){$value=str_starts_with($key,'show_')?(empty($_POST[$key])?'0':'1'):trim((string)($_POST[$key]??''));if($key==='logo')$value=supload('upload_logo',$value);$st=$conn->prepare('INSERT INTO svc_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)');$st->bind_param('ss',$key,$value);$st->execute();}
  }elseif(in_array($group,array_keys($schema),true)){
   $table='svc_'.$group;$id=max(0,(int)($_POST['id']??0));
   if($action==='delete'){$st=$conn->prepare("DELETE FROM $table WHERE id=?");$st->bind_param('i',$id);$st->execute();}
   elseif($action==='toggle'){$active=empty($_POST['enabled'])?0:1;$st=$conn->prepare("UPDATE $table SET is_active=? WHERE id=?");$st->bind_param('ii',$active,$id);$st->execute();}
   elseif($action==='save'){
    $values=[];foreach($schema[$group] as $col){$value=trim((string)($_POST[$col]??''));if(in_array($col,['sort_order','is_pro'],true))$value=(string)(int)$value;if(in_array($col,$uploadable[$group]??[],true))$value=supload('upload_'.$col,$value);$values[]=$value;}
    // Prepared statements with positional parameters, no user-provided SQL identifiers.
    $columns=$schema[$group];$types=str_repeat('s',count($columns));
    if($id){$set=implode(', ',array_map(fn($x)=>"`$x`=?",$columns));$st=$conn->prepare("UPDATE $table SET $set WHERE id=?");$params=$values;$params[]=$id;$st->bind_param($types.'i',...$params);$st->execute();}
    else{$names=implode(',',array_map(fn($x)=>"`$x`",$columns));$placeholders=implode(',',array_fill(0,count($columns),'?'));$st=$conn->prepare("INSERT INTO $table ($names) VALUES ($placeholders)");$st->bind_param($types,...$values);$st->execute();}
   }else throw new RuntimeException('Unsupported operation');
  }elseif($group==='messages'&&$action==='delete'){$id=(int)($_POST['id']??0);$st=$conn->prepare('DELETE FROM svc_messages WHERE id=?');$st->bind_param('i',$id);$st->execute();}
  elseif($group==='messages'&&$action==='toggle'){$id=(int)($_POST['id']??0);$read=empty($_POST['enabled'])?0:1;$st=$conn->prepare('UPDATE svc_messages SET is_read=? WHERE id=?');$st->bind_param('ii',$read,$id);$st->execute();}
  else throw new RuntimeException('Invalid operation');
  $_SESSION['svc_flash']='Saved successfully';
 }catch(Throwable $e){$_SESSION['svc_flash']='Error: '.$e->getMessage();}
 header('Location: admin-services.php');exit;
}
$flash=$_SESSION['svc_flash']??'';unset($_SESSION['svc_flash']);
$settings=[];foreach($conn->query('SELECT `key`,`value` FROM svc_settings') as $row)$settings[$row['key']]=$row['value'];
$records=[];foreach($schema as $g=>$cols)$records[$g]=$conn->query('SELECT * FROM svc_'.$g.' ORDER BY sort_order,id')->fetch_all(MYSQLI_ASSOC);
$messages=$conn->query('SELECT * FROM svc_messages ORDER BY created_at DESC,id DESC LIMIT 100')->fetch_all(MYSQLI_ASSOC);
function sval(string $k):string{global $settings;return se($settings[$k]??'');}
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
<div class="svc-admin"><div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Services Page Management</h3><p class="text-muted">Update services, pricing plans, FAQ, footer and contact information.</p></div><a target="_blank" href="../services.php" class="btn btn-outline-primary"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Website</a></div>
<?php if($flash): ?><div class="alert <?= str_starts_with($flash,'Error:')?'alert-danger':'alert-success' ?>"><?= se($flash) ?></div><?php endif; ?>
<div class="card mb-4"><div class="card-body"><h4 class="card-title">Page Settings / SEO / Headings / Footer / Contact</h4><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="settings"><div class="row">
<div class="col-md-6 mb-3"><label class="font-weight-bold">Page Title</label><input class="form-control" name="page_title" value="<?= sval('page_title') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Meta Description</label><textarea class="form-control" name="meta_description" rows="3"><?= sval('meta_description') ?></textarea></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Meta Keywords</label><textarea class="form-control" name="meta_keywords" rows="3"><?= sval('meta_keywords') ?></textarea></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Logo</label><input class="form-control" name="logo" value="<?= sval('logo') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Header Button</label><input class="form-control" name="header_button" value="<?= sval('header_button') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Heading First</label><input class="form-control" name="heading_first" value="<?= sval('heading_first') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Heading Light</label><input class="form-control" name="heading_light" value="<?= sval('heading_light') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Intro Description</label><textarea class="form-control" name="intro_description" rows="3"><?= sval('intro_description') ?></textarea></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Pricing Subtitle</label><input class="form-control" name="pricing_subtitle" value="<?= sval('pricing_subtitle') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Pricing Heading</label><input class="form-control" name="pricing_heading" value="<?= sval('pricing_heading') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Pricing Highlight</label><input class="form-control" name="pricing_highlight" value="<?= sval('pricing_highlight') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Pricing Suffix</label><input class="form-control" name="pricing_suffix" value="<?= sval('pricing_suffix') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Faq Heading</label><input class="form-control" name="faq_heading" value="<?= sval('faq_heading') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Faq Highlight</label><input class="form-control" name="faq_highlight" value="<?= sval('faq_highlight') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Faq Suffix</label><input class="form-control" name="faq_suffix" value="<?= sval('faq_suffix') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Footer Heading</label><input class="form-control" name="footer_heading" value="<?= sval('footer_heading') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Footer Highlight</label><input class="form-control" name="footer_highlight" value="<?= sval('footer_highlight') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Footer Suffix</label><input class="form-control" name="footer_suffix" value="<?= sval('footer_suffix') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Email</label><input class="form-control" name="email" value="<?= sval('email') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Copyright</label><input class="form-control" name="copyright" value="<?= sval('copyright') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Modal Heading</label><input class="form-control" name="modal_heading" value="<?= sval('modal_heading') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Modal Highlight</label><input class="form-control" name="modal_highlight" value="<?= sval('modal_highlight') ?>"></div>
<div class="col-md-6 mb-3"><label class="font-weight-bold">Modal Description</label><textarea class="form-control" name="modal_description" rows="3"><?= sval('modal_description') ?></textarea></div>
<div class="col-md-6 mb-3"><label>Upload Logo (optional, PNG/JPG/WEBP)</label><input type="file" class="form-control" name="upload_logo" accept="image/png,image/jpeg,image/webp,image/gif"></div></div><h5>Section Visibility</h5><div class="d-flex flex-wrap gap-3 mb-3"><label class="svc-switch-row">Header <input class="svc-check" type="checkbox" name="show_header" value="1" <?= !empty($settings['show_header'])?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= !empty($settings['show_header'])?'Active':'Inactive' ?></b></label><label class="svc-switch-row">Services <input class="svc-check" type="checkbox" name="show_services" value="1" <?= !empty($settings['show_services'])?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= !empty($settings['show_services'])?'Active':'Inactive' ?></b></label><label class="svc-switch-row">Pricing <input class="svc-check" type="checkbox" name="show_pricing" value="1" <?= !empty($settings['show_pricing'])?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= !empty($settings['show_pricing'])?'Active':'Inactive' ?></b></label><label class="svc-switch-row">Faq <input class="svc-check" type="checkbox" name="show_faq" value="1" <?= !empty($settings['show_faq'])?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= !empty($settings['show_faq'])?'Active':'Inactive' ?></b></label><label class="svc-switch-row">Footer <input class="svc-check" type="checkbox" name="show_footer" value="1" <?= !empty($settings['show_footer'])?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= !empty($settings['show_footer'])?'Active':'Inactive' ?></b></label><label class="svc-switch-row">Contact <input class="svc-check" type="checkbox" name="show_contact" value="1" <?= !empty($settings['show_contact'])?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= !empty($settings['show_contact'])?'Active':'Inactive' ?></b></label></div><button type="submit" class="btn btn-success"><i class="fa-solid fa-check"></i> Update Settings</button> <button type="reset" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div>
<div class="card mb-4"><div class="card-body"><h4>Service Cards</h4><details class="mb-3"><summary class="btn btn-success"><i class="fa-solid fa-plus"></i> Add New</summary><form class="svc-create mt-3" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="services"><div class="row"><div class="col-md-6 mb-2"><label>Title</label><input class="form-control" name="title" value=""></div><div class="col-md-6 mb-2"><label>Description</label><textarea class="form-control" name="description" rows="3"></textarea></div><div class="col-md-6 mb-2"><label>Icon Path</label><input class="form-control" name="icon_path" value=""></div><div class="col-md-6 mb-2"><label>Upload icon path</label><input class="form-control" type="file" name="upload_icon_path" accept="image/png,image/jpeg,image/webp,image/gif"></div><div class="col-md-6 mb-2"><label>Image Path</label><input class="form-control" name="image_path" value=""></div><div class="col-md-6 mb-2"><label>Upload image path</label><input class="form-control" type="file" name="upload_image_path" accept="image/png,image/jpeg,image/webp,image/gif"></div><div class="col-md-6 mb-2"><label>Sort Order</label><input class="form-control" name="sort_order" value="0"></div></div><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button></form></details><div class="table-responsive"><table class="table table-bordered svc-table"><thead><tr><th>ID</th><th>Content / Edit</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($records['services'] as $row): ?><tr><td><?= (int)$row['id'] ?></td><td><form id="svc-services-<?= (int)$row['id'] ?>" method="post" enctype="multipart/form-data" class="svc-edit-form"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="services"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-mini-label">Title</label><input name="title" class="form-control mb-2" value="<?= se($row['title']) ?>" disabled><label class="svc-mini-label">Description</label><textarea name="description" class="form-control mb-2" rows="2" disabled><?= se($row['description']) ?></textarea><label class="svc-mini-label">Icon Path</label><input name="icon_path" class="form-control mb-2" value="<?= se($row['icon_path']) ?>" disabled><input type="file" name="upload_icon_path" class="form-control mb-2" accept="image/png,image/jpeg,image/webp,image/gif" disabled><label class="svc-mini-label">Image Path</label><input name="image_path" class="form-control mb-2" value="<?= se($row['image_path']) ?>" disabled><input type="file" name="upload_image_path" class="form-control mb-2" accept="image/png,image/jpeg,image/webp,image/gif" disabled><label class="svc-mini-label">Sort Order</label><input name="sort_order" class="form-control mb-2" value="<?= se($row['sort_order']) ?>" disabled></form></td><td><form class="svc-toggle-form" method="post"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="services"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-switch-row"><input class="svc-check svc-auto" type="checkbox" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td><td><div class="svc-actions"><button type="button" title="Edit" data-form="svc-services-<?= (int)$row['id'] ?>" class="btn btn-outline-primary btn-sm svc-edit"><i class="fa-solid fa-pen-to-square"></i></button><button title="Update" type="submit" form="svc-services-<?= (int)$row['id'] ?>" class="btn btn-success btn-sm svc-update d-none"><i class="fa-solid fa-check"></i></button><button title="Cancel" type="button" data-form="svc-services-<?= (int)$row['id'] ?>" class="btn btn-outline-secondary btn-sm svc-cancel d-none"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="services"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button title="Delete" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="card mb-4"><div class="card-body"><h4>Pricing Plans</h4><details class="mb-3"><summary class="btn btn-success"><i class="fa-solid fa-plus"></i> Add New</summary><form class="svc-create mt-3" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="plans"><div class="row"><div class="col-md-6 mb-2"><label>Name</label><input class="form-control" name="name" value=""></div><div class="col-md-6 mb-2"><label>Price</label><input class="form-control" name="price" value=""></div><div class="col-md-6 mb-2"><label>Features</label><textarea class="form-control" name="features" rows="3"></textarea></div><div class="col-md-6 mb-2"><label>Button Text</label><input class="form-control" name="button_text" value=""></div><div class="col-md-6 mb-2"><label>Button Url</label><input class="form-control" name="button_url" value=""></div><div class="col-md-6 mb-2"><label>Is Pro</label><input class="form-control" name="is_pro" value="0"></div><div class="col-md-6 mb-2"><label>Sort Order</label><input class="form-control" name="sort_order" value="0"></div></div><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button></form></details><div class="table-responsive"><table class="table table-bordered svc-table"><thead><tr><th>ID</th><th>Content / Edit</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($records['plans'] as $row): ?><tr><td><?= (int)$row['id'] ?></td><td><form id="svc-plans-<?= (int)$row['id'] ?>" method="post" enctype="multipart/form-data" class="svc-edit-form"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="plans"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-mini-label">Name</label><input name="name" class="form-control mb-2" value="<?= se($row['name']) ?>" disabled><label class="svc-mini-label">Price</label><input name="price" class="form-control mb-2" value="<?= se($row['price']) ?>" disabled><label class="svc-mini-label">Features</label><textarea name="features" class="form-control mb-2" rows="2" disabled><?= se($row['features']) ?></textarea><label class="svc-mini-label">Button Text</label><input name="button_text" class="form-control mb-2" value="<?= se($row['button_text']) ?>" disabled><label class="svc-mini-label">Button Url</label><input name="button_url" class="form-control mb-2" value="<?= se($row['button_url']) ?>" disabled><label class="svc-mini-label">Is Pro</label><input name="is_pro" class="form-control mb-2" value="<?= se($row['is_pro']) ?>" disabled><label class="svc-mini-label">Sort Order</label><input name="sort_order" class="form-control mb-2" value="<?= se($row['sort_order']) ?>" disabled></form></td><td><form class="svc-toggle-form" method="post"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="plans"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-switch-row"><input class="svc-check svc-auto" type="checkbox" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td><td><div class="svc-actions"><button type="button" title="Edit" data-form="svc-plans-<?= (int)$row['id'] ?>" class="btn btn-outline-primary btn-sm svc-edit"><i class="fa-solid fa-pen-to-square"></i></button><button title="Update" type="submit" form="svc-plans-<?= (int)$row['id'] ?>" class="btn btn-success btn-sm svc-update d-none"><i class="fa-solid fa-check"></i></button><button title="Cancel" type="button" data-form="svc-plans-<?= (int)$row['id'] ?>" class="btn btn-outline-secondary btn-sm svc-cancel d-none"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="plans"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button title="Delete" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="card mb-4"><div class="card-body"><h4>Frequently Asked Questions</h4><details class="mb-3"><summary class="btn btn-success"><i class="fa-solid fa-plus"></i> Add New</summary><form class="svc-create mt-3" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="faqs"><div class="row"><div class="col-md-6 mb-2"><label>Question</label><input class="form-control" name="question" value=""></div><div class="col-md-6 mb-2"><label>Answer</label><textarea class="form-control" name="answer" rows="3"></textarea></div><div class="col-md-6 mb-2"><label>Sort Order</label><input class="form-control" name="sort_order" value="0"></div></div><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button></form></details><div class="table-responsive"><table class="table table-bordered svc-table"><thead><tr><th>ID</th><th>Content / Edit</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($records['faqs'] as $row): ?><tr><td><?= (int)$row['id'] ?></td><td><form id="svc-faqs-<?= (int)$row['id'] ?>" method="post" enctype="multipart/form-data" class="svc-edit-form"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="faqs"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-mini-label">Question</label><input name="question" class="form-control mb-2" value="<?= se($row['question']) ?>" disabled><label class="svc-mini-label">Answer</label><textarea name="answer" class="form-control mb-2" rows="2" disabled><?= se($row['answer']) ?></textarea><label class="svc-mini-label">Sort Order</label><input name="sort_order" class="form-control mb-2" value="<?= se($row['sort_order']) ?>" disabled></form></td><td><form class="svc-toggle-form" method="post"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="faqs"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-switch-row"><input class="svc-check svc-auto" type="checkbox" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td><td><div class="svc-actions"><button type="button" title="Edit" data-form="svc-faqs-<?= (int)$row['id'] ?>" class="btn btn-outline-primary btn-sm svc-edit"><i class="fa-solid fa-pen-to-square"></i></button><button title="Update" type="submit" form="svc-faqs-<?= (int)$row['id'] ?>" class="btn btn-success btn-sm svc-update d-none"><i class="fa-solid fa-check"></i></button><button title="Cancel" type="button" data-form="svc-faqs-<?= (int)$row['id'] ?>" class="btn btn-outline-secondary btn-sm svc-cancel d-none"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="faqs"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button title="Delete" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="card mb-4"><div class="card-body"><h4>Footer Navigation</h4><details class="mb-3"><summary class="btn btn-success"><i class="fa-solid fa-plus"></i> Add New</summary><form class="svc-create mt-3" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="links"><div class="row"><div class="col-md-6 mb-2"><label>Label</label><input class="form-control" name="label" value=""></div><div class="col-md-6 mb-2"><label>Url</label><input class="form-control" name="url" value=""></div><div class="col-md-6 mb-2"><label>Sort Order</label><input class="form-control" name="sort_order" value="0"></div></div><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button></form></details><div class="table-responsive"><table class="table table-bordered svc-table"><thead><tr><th>ID</th><th>Content / Edit</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($records['links'] as $row): ?><tr><td><?= (int)$row['id'] ?></td><td><form id="svc-links-<?= (int)$row['id'] ?>" method="post" enctype="multipart/form-data" class="svc-edit-form"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="links"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-mini-label">Label</label><input name="label" class="form-control mb-2" value="<?= se($row['label']) ?>" disabled><label class="svc-mini-label">Url</label><input name="url" class="form-control mb-2" value="<?= se($row['url']) ?>" disabled><label class="svc-mini-label">Sort Order</label><input name="sort_order" class="form-control mb-2" value="<?= se($row['sort_order']) ?>" disabled></form></td><td><form class="svc-toggle-form" method="post"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="links"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-switch-row"><input class="svc-check svc-auto" type="checkbox" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td><td><div class="svc-actions"><button type="button" title="Edit" data-form="svc-links-<?= (int)$row['id'] ?>" class="btn btn-outline-primary btn-sm svc-edit"><i class="fa-solid fa-pen-to-square"></i></button><button title="Update" type="submit" form="svc-links-<?= (int)$row['id'] ?>" class="btn btn-success btn-sm svc-update d-none"><i class="fa-solid fa-check"></i></button><button title="Cancel" type="button" data-form="svc-links-<?= (int)$row['id'] ?>" class="btn btn-outline-secondary btn-sm svc-cancel d-none"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="links"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button title="Delete" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="card mb-4"><div class="card-body"><h4>Footer Social Links</h4><details class="mb-3"><summary class="btn btn-success"><i class="fa-solid fa-plus"></i> Add New</summary><form class="svc-create mt-3" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="socials"><div class="row"><div class="col-md-6 mb-2"><label>Label</label><input class="form-control" name="label" value=""></div><div class="col-md-6 mb-2"><label>Url</label><input class="form-control" name="url" value=""></div><div class="col-md-6 mb-2"><label>Icon Path</label><input class="form-control" name="icon_path" value=""></div><div class="col-md-6 mb-2"><label>Upload icon path</label><input class="form-control" type="file" name="upload_icon_path" accept="image/png,image/jpeg,image/webp,image/gif"></div><div class="col-md-6 mb-2"><label>Sort Order</label><input class="form-control" name="sort_order" value="0"></div></div><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button></form></details><div class="table-responsive"><table class="table table-bordered svc-table"><thead><tr><th>ID</th><th>Content / Edit</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($records['socials'] as $row): ?><tr><td><?= (int)$row['id'] ?></td><td><form id="svc-socials-<?= (int)$row['id'] ?>" method="post" enctype="multipart/form-data" class="svc-edit-form"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="socials"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-mini-label">Label</label><input name="label" class="form-control mb-2" value="<?= se($row['label']) ?>" disabled><label class="svc-mini-label">Url</label><input name="url" class="form-control mb-2" value="<?= se($row['url']) ?>" disabled><label class="svc-mini-label">Icon Path</label><input name="icon_path" class="form-control mb-2" value="<?= se($row['icon_path']) ?>" disabled><input type="file" name="upload_icon_path" class="form-control mb-2" accept="image/png,image/jpeg,image/webp,image/gif" disabled><label class="svc-mini-label">Sort Order</label><input name="sort_order" class="form-control mb-2" value="<?= se($row['sort_order']) ?>" disabled></form></td><td><form class="svc-toggle-form" method="post"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="socials"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="svc-switch-row"><input class="svc-check svc-auto" type="checkbox" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td><td><div class="svc-actions"><button type="button" title="Edit" data-form="svc-socials-<?= (int)$row['id'] ?>" class="btn btn-outline-primary btn-sm svc-edit"><i class="fa-solid fa-pen-to-square"></i></button><button title="Update" type="submit" form="svc-socials-<?= (int)$row['id'] ?>" class="btn btn-success btn-sm svc-update d-none"><i class="fa-solid fa-check"></i></button><button title="Cancel" type="button" data-form="svc-socials-<?= (int)$row['id'] ?>" class="btn btn-outline-secondary btn-sm svc-cancel d-none"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="socials"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button title="Delete" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="card mb-4"><div class="card-body"><h4>Contact Messages (latest 100)</h4><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Sender / Date</th><th>Message</th><th>Status</th><th>Delete</th></tr></thead><tbody><?php foreach($messages as $m): ?><tr><td><?= se($m['name']) ?><br><?= se($m['email']) ?><br><?= se($m['created_at']) ?></td><td style="white-space:normal;overflow-wrap:anywhere"><?= nl2br(se($m['message'])) ?></td><td><form method="post" class="svc-toggle-form"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="messages"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><label class="svc-switch-row"><input class="svc-check svc-auto" type="checkbox" name="enabled" value="1" <?= $m['is_read']?'checked':'' ?>><span class="svc-switch"></span><b class="svc-state"><?= $m['is_read']?'Read':'Unread' ?></b></label></form></td><td><form method="post" onsubmit="return confirm('Delete message?')"><input type="hidden" name="csrf" value="<?= se($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="messages"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></td></tr><?php endforeach; ?></tbody></table></div></div></div></div>

        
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
.svc-admin .card{border:1px solid #e7eaf0;border-radius:12px;box-shadow:0 3px 14px rgba(20,30,55,.04)}.svc-admin .card-body{padding:24px}.svc-admin .svc-table td{vertical-align:middle}.svc-admin .svc-table .form-control{min-width:220px}.svc-admin .svc-mini-label{display:block;font-size:12px;font-weight:600;color:#555;margin-bottom:3px}.svc-admin .svc-actions{display:flex;gap:5px;align-items:center}.svc-admin .svc-actions form{display:inline}.svc-admin .svc-switch-row{display:inline-flex;gap:8px;align-items:center;cursor:pointer;white-space:nowrap;margin:3px 8px 3px 0}.svc-admin .svc-check{position:absolute;opacity:0;width:1px;height:1px}.svc-admin .svc-switch{position:relative;width:43px;height:24px;background:#aab2bb;border-radius:20px;transition:.2s;flex-shrink:0}.svc-admin .svc-switch:before{content:'';position:absolute;width:18px;height:18px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 3px #7777}.svc-admin .svc-check:checked+.svc-switch{background:#198754}.svc-admin .svc-check:checked+.svc-switch:before{transform:translateX(19px)}.svc-admin .svc-check:focus-visible+.svc-switch{outline:3px solid #9cd7b0;outline-offset:2px}.svc-admin .svc-state{color:#6b7280;font-size:12px}.svc-admin .svc-check:checked~.svc-state{color:#198754}.svc-admin .d-none{display:none!important}.svc-admin summary{display:inline-block;cursor:pointer;list-style:none}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
 function edit(formId,on){const f=document.getElementById(formId);if(!f)return;f.querySelectorAll('input:not([type="hidden"]),textarea').forEach(x=>x.disabled=!on);const area=f.closest('tr').querySelector('.svc-actions');area.querySelector('.svc-edit').classList.toggle('d-none',on);area.querySelector('.svc-update').classList.toggle('d-none',!on);area.querySelector('.svc-cancel').classList.toggle('d-none',!on);}
 document.querySelectorAll('.svc-edit').forEach(b=>b.addEventListener('click',()=>edit(b.dataset.form,true)));
 document.querySelectorAll('.svc-cancel').forEach(b=>b.addEventListener('click',()=>{document.getElementById(b.dataset.form).reset();edit(b.dataset.form,false)}));
 document.querySelectorAll('.svc-auto').forEach(b=>b.addEventListener('change',()=>b.closest('form').requestSubmit()));
 document.querySelectorAll('.svc-check').forEach(b=>b.addEventListener('change',()=>{const x=b.closest('label').querySelector('.svc-state');const message=b.closest('form').querySelector('input[name="group"]')?.value==='messages';if(x)x.textContent=message?(b.checked?'Read':'Unread'):(b.checked?'Active':'Inactive');}));
});
</script>
</body>

</html>

