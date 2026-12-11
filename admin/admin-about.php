<?php
require_once __DIR__.'/config.php'; // your existing admin config.php ($conn, session)
if (empty($_SESSION['admin_id'])) {header('Location: login.php');exit;}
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

if (empty($_SESSION['about_csrf'])) $_SESSION['about_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['about_csrf'];
function ab_upload(string $field,string $old=''):string {
 if (!isset($_FILES[$field]) || $_FILES[$field]['error']===UPLOAD_ERR_NO_FILE) return $old;
 if ($_FILES[$field]['error']!==UPLOAD_ERR_OK || $_FILES[$field]['size']>5*1024*1024)throw new RuntimeException('Upload failed or exceeds 5 MB');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
 $extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif','image/svg+xml'=>'svg'];
 if(!isset($extensions[$mime]))throw new RuntimeException('Use JPG, PNG, WEBP, GIF or safe SVG');
 if($mime==='image/svg+xml'){
   // Do not accept arbitrary SVG scripts from uploads.
   throw new RuntimeException('SVG upload disabled for security; existing SVG asset paths may be retained. Upload PNG or WEBP.');
 }
 $dir=dirname(__DIR__).'/assets/uploads/about';
 if(!is_dir($dir) && !mkdir($dir,0755,true))throw new RuntimeException('Cannot create upload directory');
 $name=bin2hex(random_bytes(16)).'.'.$extensions[$mime];
 if(!move_uploaded_file($_FILES[$field]['tmp_name'],$dir.'/'.$name))throw new RuntimeException('Cannot save uploaded file');
 return 'assets/uploads/about/'.$name;
}
function ab_url(string $url):bool {return $url==='' || $url==='#' || (preg_match('~^https?://~i',$url) && filter_var($url,FILTER_VALIDATE_URL)) || preg_match('~^(?:tel:|mailto:)[^\s<>]+$~i',$url) || preg_match('~^(?!//)(?![a-z][a-z0-9+.-]*:)[a-zA-Z0-9_./?#=&%+-]+$~i',$url);}
if ($_SERVER['REQUEST_METHOD']==='POST') {
 try {
  if(!hash_equals($csrf,(string)($_POST['csrf']??'')))throw new RuntimeException('Session expired, refresh page.');
  $action=$_POST['action']??'';
  if($action==='settings') {
   $old=ab_settings($conn); $fields=['page_title','meta_description','meta_keywords','header_contact_label','intro_kicker','intro_light','intro_bold','intro_description','client_title','testimonial_heading','testimonial_feature_title','footer_title','footer_email','footer_copyright','contact_title','contact_description'];
   $vals=[];foreach($fields as $field)$vals[]=trim((string)($_POST[$field]??''));
   if(!filter_var($_POST['footer_email']??'',FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter valid footer email');
   $vals[]=ab_upload('header_logo_file',$old['header_logo']??'');
   $vals[]=ab_upload('feature_image_file',$old['testimonial_feature_image']??'');
   $flags=['show_header','show_intro','show_info','show_stats','show_clients','show_testimonials','show_footer','show_contact'];
   foreach($flags as $flag)$vals[]=isset($_POST[$flag])?1:0;
   $columns=array_merge($fields,['header_logo','testimonial_feature_image'],$flags);
   $set=implode(',',array_map(fn($c)=>"`$c`=?",$columns));
   ab_exec($conn,"UPDATE about_settings SET $set WHERE id=1",str_repeat('s',count($fields)+2).str_repeat('i',count($flags)),$vals);
  }elseif($action==='item_save'||$action==='item_add') {
   $kind=(string)($_POST['item_type']??'');
   if(!in_array($kind,['info','stat','client','testimonial','footer_nav','social'],true))throw new RuntimeException('Invalid item type');
   $id=(int)($_POST['id']??0);$old=[];
   if($action==='item_save') { $old=ab_rows($conn,'SELECT * FROM about_items WHERE id='.$id)[0]??[]; if(!$old || $old['item_type']!==$kind)throw new RuntimeException('Item not found');}
   $title=trim((string)($_POST['title']??''));$body=trim((string)($_POST['body']??''));$url=trim((string)($_POST['url']??''));$suffix=trim((string)($_POST['suffix']??''));$order=(int)($_POST['sort_order']??0);
   if($title==='' || mb_strlen($title)>255 || mb_strlen($url)>500 || !ab_url($url))throw new RuntimeException('Invalid title or URL');
   if($kind==='stat' && (!is_numeric($body) || (float)$body<0))throw new RuntimeException('Stat value must be numeric');
   $img=ab_upload('item_image',$old['image_path']??'');
   if($action==='item_save')ab_exec($conn,'UPDATE about_items SET title=?,body=?,url=?,image_path=?,suffix=?,sort_order=? WHERE id=?','sssssii',[$title,$body,$url,$img,$suffix,$order,$id]);
   else ab_exec($conn,'INSERT INTO about_items(item_type,title,body,url,image_path,suffix,sort_order) VALUES(?,?,?,?,?,?,?)','ssssssi',[$kind,$title,$body,$url,$img,$suffix,$order]);
  }elseif($action==='item_toggle'){
   $id=(int)($_POST['id']??0);$on=isset($_POST['enabled'])?1:0;
   ab_exec($conn,'UPDATE about_items SET is_active=? WHERE id=?','ii',[$on,$id]);
  }elseif($action==='item_delete'){
   ab_exec($conn,'DELETE FROM about_items WHERE id=?','i',[(int)($_POST['id']??0)]);
  }elseif($action==='message_read'){
   ab_exec($conn,'UPDATE about_messages SET is_read=? WHERE id=?','ii',[isset($_POST['enabled'])?1:0,(int)($_POST['id']??0)]);
  }elseif($action==='message_delete'){
   ab_exec($conn,'DELETE FROM about_messages WHERE id=?','i',[(int)($_POST['id']??0)]);
  }else throw new RuntimeException('Unknown action');
  $_SESSION['about_flash']='Saved successfully';
 }catch(Throwable $e){$_SESSION['about_flash']='Error: '.$e->getMessage();}
 header('Location: admin-about.php');exit;
}
$about=ab_settings($conn);$aboutFlash=$_SESSION['about_flash']??'';unset($_SESSION['about_flash']);
$aboutKinds=['info'=>'Personal Info','stat'=>'Counters','client'=>'Client Logos','testimonial'=>'Testimonials','footer_nav'=>'Footer Navigation','social'=>'Social Links'];
$aboutData=[];foreach($aboutKinds as $type=>$label)$aboutData[$type]=ab_items($conn,$type);
$aboutMsgs=ab_rows($conn,'SELECT * FROM about_messages ORDER BY created_at DESC LIMIT 100');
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

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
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
<div class="about-admin">
 <div class="d-flex justify-content-between align-items-center mb-3"><h3>About Page Management</h3><a class="btn btn-outline-primary" href="../about.php" target="_blank">View About Page</a></div>
 <?php if($aboutFlash):?><div class="alert <?=str_starts_with($aboutFlash,'Error:')?'alert-danger':'alert-success'?>"><?=ab_h($aboutFlash)?></div><?php endif;?>
 <div class="card mb-4"><div class="card-body"><h4>Page Content & Section Visibility</h4>
 <form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=ab_h($csrf)?>"><input type="hidden" name="action" value="settings">
 <div class="row">
 <?php $settingsLabels=['page_title'=>'SEO Page Title','meta_description'=>'SEO Description','meta_keywords'=>'SEO Keywords','header_contact_label'=>'Header Button Text','intro_kicker'=>'Intro Subtitle / Name','intro_light'=>'Intro Heading Light Part','intro_bold'=>'Intro Heading Bold Part','intro_description'=>'Intro Description','client_title'=>'Client Marquee Title','testimonial_heading'=>'Testimonial Section Heading','testimonial_feature_title'=>'Feature Card Title','footer_title'=>'Footer Contact Heading','footer_email'=>'Footer Email','footer_copyright'=>'Copyright','contact_title'=>'Contact Modal Heading','contact_description'=>'Contact Modal Description']; ?>
 <?php foreach($settingsLabels as $key=>$label):?><div class="col-md-6 mb-3"><label class="font-weight-bold"><?=ab_h($label)?></label><?php if(in_array($key,['intro_description','contact_description','meta_description'])): ?><textarea class="form-control" name="<?=ab_h($key)?>" rows="3"><?=ab_h($about[$key]??'')?></textarea><?php else:?><input class="form-control" type="text" name="<?=ab_h($key)?>" value="<?=ab_h($about[$key]??'')?>" maxlength="500"><?php endif;?></div><?php endforeach;?>
 <?php foreach(['header_logo_file'=>'header_logo','feature_image_file'=>'testimonial_feature_image'] as $field=>$dbkey):?><div class="col-md-6 mb-3"><label class="font-weight-bold"><?=ab_h($dbkey)?> (upload)</label><div><?php if(!empty($about[$dbkey])):?><img class="ab-preview" src="../<?=ab_h($about[$dbkey])?>" alt="Preview"><?php endif;?></div><input class="form-control" type="file" name="<?=ab_h($field)?>" accept="image/png,image/jpeg,image/webp,image/gif"><small>Leave blank to keep current image.</small></div><?php endforeach;?>
 </div><h5>Show / Hide Sections</h5><div class="ab-switches">
 <?php foreach(['show_header'=>'Header','show_intro'=>'Intro','show_info'=>'Personal Info','show_stats'=>'Counters','show_clients'=>'Clients','show_testimonials'=>'Testimonials','show_footer'=>'Footer','show_contact'=>'Contact Modal'] as $flag=>$label):?><label class="ab-toggle"><span><?=ab_h($label)?></span><input type="checkbox" name="<?=ab_h($flag)?>" value="1" <?=!empty($about[$flag])?'checked':''?>><span class="ab-track"></span><b class="ab-status"><?=!empty($about[$flag])?'Active':'Inactive'?></b></label><?php endforeach;?></div>
 <button class="btn btn-success"><i class="fa-solid fa-check"></i> Update</button><button type="reset" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div>
 <?php foreach($aboutKinds as $kind=>$sectionName): ?>
 <div class="card mb-4"><div class="card-body"><h4><?=ab_h($sectionName)?></h4><div class="table-responsive"><table class="table table-bordered ab-table"><thead><tr><th>Preview / Type</th><th>Content</th><th>Status</th><th>Actions</th></tr></thead><tbody>
 <?php foreach($aboutData[$kind] as $it): $fid='about-item-'.(int)$it['id'];?><tr><td><strong><?=ab_h($kind)?></strong><?php if($it['image_path']):?><br><img class="ab-preview" src="../<?=ab_h($it['image_path'])?>" alt="Preview"><?php endif;?></td><td>
 <form id="<?=ab_h($fid)?>" method="post" enctype="multipart/form-data" class="ab-edit-form"><input type="hidden" name="csrf" value="<?=ab_h($csrf)?>"><input type="hidden" name="action" value="item_save"><input type="hidden" name="id" value="<?=(int)$it['id']?>"><input type="hidden" name="item_type" value="<?=ab_h($kind)?>">
 <label>Title / Name</label><input disabled name="title" class="form-control mb-2" value="<?=ab_h($it['title'])?>" required maxlength="255">
 <label>Text / Value</label><textarea disabled name="body" class="form-control mb-2" rows="2"><?=ab_h($it['body'])?></textarea>
 <label>URL / Link</label><input disabled name="url" class="form-control mb-2" value="<?=ab_h($it['url'])?>" maxlength="500">
 <div class="row"><div class="col-md-6"><label>Suffix (+)</label><input disabled name="suffix" class="form-control mb-2" value="<?=ab_h($it['suffix'])?>" maxlength="20"></div><div class="col-md-6"><label>Sort Order</label><input disabled name="sort_order" type="number" class="form-control mb-2" value="<?=(int)$it['sort_order']?>"></div></div>
 <label>Replace Image</label><input disabled type="file" name="item_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif"></form></td>
 <td><form method="post" class="ab-auto-form"><input type="hidden" name="csrf" value="<?=ab_h($csrf)?>"><input type="hidden" name="action" value="item_toggle"><input type="hidden" name="id" value="<?=(int)$it['id']?>"><label class="ab-toggle"><input name="enabled" value="1" type="checkbox" class="ab-auto" <?=!empty($it['is_active'])?'checked':''?>><span class="ab-track"></span><b class="ab-status"><?=!empty($it['is_active'])?'Active':'Inactive'?></b></label></form></td>
 <td><div class="ab-actions"><button class="btn btn-sm btn-outline-primary ab-edit" type="button" data-form="<?=ab_h($fid)?>" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button class="btn btn-sm btn-success ab-update d-none" type="submit" form="<?=ab_h($fid)?>" title="Update"><i class="fa-solid fa-check"></i></button><button class="btn btn-sm btn-secondary ab-cancel d-none" type="button" data-form="<?=ab_h($fid)?>" title="Cancel"><i class="fa-solid fa-xmark"></i></button>
 <form method="post" onsubmit="return confirm('Delete this item permanently?')"><input type="hidden" name="csrf" value="<?=ab_h($csrf)?>"><input type="hidden" name="action" value="item_delete"><input type="hidden" name="id" value="<?=(int)$it['id']?>"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach;?></tbody></table></div>
 <details class="mt-3"><summary class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add <?=ab_h($sectionName)?></summary><form class="mt-3" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=ab_h($csrf)?>"><input type="hidden" name="action" value="item_add"><input type="hidden" name="item_type" value="<?=ab_h($kind)?>"><div class="row"><div class="col-md-6 mb-2"><label>Title / Name *</label><input required name="title" maxlength="255" class="form-control"></div><div class="col-md-6 mb-2"><label>URL</label><input name="url" maxlength="500" class="form-control"></div><div class="col-md-6 mb-2"><label>Text / Number</label><textarea name="body" class="form-control"></textarea></div><div class="col-md-3 mb-2"><label>Suffix</label><input name="suffix" maxlength="20" class="form-control"></div><div class="col-md-3 mb-2"><label>Sort Order</label><input name="sort_order" type="number" value="100" class="form-control"></div><div class="col-md-6 mb-2"><label>Image</label><input name="item_image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif"></div></div><button class="btn btn-success"><i class="fa-solid fa-check"></i> Save</button></form></details>
 </div></div><?php endforeach;?>
 <div class="card mb-4"><div class="card-body"><h4>Contact Messages</h4><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Date</th><th>Sender</th><th>Message</th><th>Read</th><th>Delete</th></tr></thead><tbody><?php foreach($aboutMsgs as $m):?><tr><td><?=ab_h($m['created_at'])?></td><td><?=ab_h($m['sender_name'])?><br><?=ab_h($m['sender_email'])?></td><td><?=nl2br(ab_h($m['message']))?></td><td><form method="post" class="ab-auto-form"><input type="hidden" name="csrf" value="<?=ab_h($csrf)?>"><input type="hidden" name="action" value="message_read"><input type="hidden" name="id" value="<?=(int)$m['id']?>"><label class="ab-toggle"><input type="checkbox" name="enabled" value="1" class="ab-auto" <?=!empty($m['is_read'])?'checked':''?>><span class="ab-track"></span><b class="ab-status"><?=!empty($m['is_read'])?'Read':'Unread'?></b></label></form></td><td><form method="post" onsubmit="return confirm('Delete message?')"><input type="hidden" name="csrf" value="<?=ab_h($csrf)?>"><input type="hidden" name="action" value="message_delete"><input type="hidden" name="id" value="<?=(int)$m['id']?>"><button class="btn btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></td></tr><?php endforeach;?></tbody></table></div></div></div>
</div>

        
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
.about-admin .card{border:1px solid #e7eaf0;border-radius:12px;box-shadow:0 3px 12px #0000000a}.about-admin .card-body{padding:24px}
.about-admin .ab-preview{width:85px;height:60px;object-fit:contain;border:1px solid #ddd;background:#fafafa;border-radius:6px;margin:6px 0}
.about-admin .ab-table td{vertical-align:middle}.about-admin .ab-table td:nth-child(2){min-width:290px}.about-admin .ab-actions{display:flex;gap:6px;align-items:center}.about-admin .ab-actions form{margin:0}
.about-admin .ab-switches{display:flex;flex-wrap:wrap;gap:14px;margin:15px 0}.about-admin .ab-toggle{display:inline-flex;align-items:center;gap:9px;cursor:pointer;white-space:nowrap;margin:3px 0}
.about-admin .ab-toggle input[type=checkbox]{position:absolute;opacity:0;width:1px;height:1px}.about-admin .ab-track{position:relative;width:43px;height:24px;border-radius:30px;background:#adb5bd;transition:.2s;flex:none}.about-admin .ab-track:before{content:'';position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:white;transition:.2s}.about-admin input:checked + .ab-track{background:#198754}.about-admin input:checked + .ab-track:before{transform:translateX(19px)}.about-admin input:focus-visible + .ab-track{outline:3px solid #5cbf8d}.about-admin .ab-status{font-size:12px;color:#666}.about-admin input:checked ~ .ab-status{color:#198754}.about-admin .d-none{display:none!important}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
 document.querySelectorAll('.about-admin .ab-auto').forEach(el=>el.addEventListener('change',()=>el.closest('form').requestSubmit()));
 document.querySelectorAll('.about-admin .ab-toggle input').forEach(el=>el.addEventListener('change',()=>{const label=el.closest('label').querySelector('.ab-status');if(label)label.textContent=el.closest('form')?.querySelector('[name=action]')?.value==='message_read'?(el.checked?'Read':'Unread'):(el.checked?'Active':'Inactive')}));
 function mode(id,on){const f=document.getElementById(id);if(!f)return;f.querySelectorAll('input:not([type=hidden]),textarea').forEach(x=>x.disabled=!on);const a=f.closest('tr').querySelector('.ab-actions');a.querySelector('.ab-edit').classList.toggle('d-none',on);a.querySelector('.ab-update').classList.toggle('d-none',!on);a.querySelector('.ab-cancel').classList.toggle('d-none',!on)}
 document.querySelectorAll('.about-admin .ab-edit').forEach(b=>b.addEventListener('click',()=>mode(b.dataset.form,true)));
 document.querySelectorAll('.about-admin .ab-cancel').forEach(b=>b.addEventListener('click',()=>{document.getElementById(b.dataset.form).reset();mode(b.dataset.form,false)}));
});</script>
</body>

</html>

