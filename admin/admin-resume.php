<?php
require_once __DIR__ . '/config.php';
if (empty($_SESSION['admin_id'])) { header('Location: login.php');exit; }
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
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
if (empty($_SESSION['resume_admin_csrf'])) $_SESSION['resume_admin_csrf']=bin2hex(random_bytes(32));
$token=$_SESSION['resume_admin_csrf'];
function rsUpload(string $field,string $old='',bool $pdf=false): string {
 if (empty($_FILES[$field]['name'])) return $old;
 if (($_FILES[$field]['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException('Upload error');
 if ($_FILES[$field]['size'] > ($pdf?10:5)*1048576) throw new RuntimeException('File too large');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
 $types=$pdf?['application/pdf'=>'pdf']:['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
 if (!isset($types[$mime])) throw new RuntimeException($pdf?'Only PDF allowed':'Only JPG, PNG, WEBP, GIF, SVG allowed');

 $folder=dirname(__DIR__).'/assets/uploads/resume';
 if (!is_dir($folder)&&!mkdir($folder,0755,true)) throw new RuntimeException('Cannot create upload folder');
 $rel='assets/uploads/resume/'.bin2hex(random_bytes(16)).'.'.$types[$mime];
 if(!move_uploaded_file($_FILES[$field]['tmp_name'],dirname(__DIR__).'/'.$rel))throw new RuntimeException('Cannot save file');
 return $rel;
}
$schemas=[
 'education'=>['table'=>'resume_education','fields'=>['years','institution','qualification','sort_order']],
 'skills'=>['table'=>'resume_skills','fields'=>['name','percent','sort_order']],
 'experience'=>['table'=>'resume_experience','fields'=>['years','company','role','description','sort_order']],
 'awards'=>['table'=>'resume_awards','fields'=>['year','title','image_path','sort_order'],'image'=>'image_path'],
 'footer_links'=>['table'=>'resume_footer_links','fields'=>['label','url','sort_order']],
 'social'=>['table'=>'resume_social','fields'=>['label','url','icon_path','sort_order'],'image'=>'icon_path'],
];
if ($_SERVER['REQUEST_METHOD']==='POST') {
 try {
 if (!hash_equals($token,(string)($_POST['token']??'')))throw new RuntimeException('Expired form token. Reload.');
 $action=(string)($_POST['action']??'');$group=(string)($_POST['group']??'');
 if($action==='settings') {
  $fields=['page_title','meta_description','meta_keywords','contact_button','intro_light','intro_bold','intro_description','education_kicker','education_title','education_note_title','education_note_text','experience_title','awards_title','footer_light','footer_bold','footer_email','footer_copy','contact_title','contact_description'];
  $values=[];foreach($fields as $field)$values[$field]=trim((string)($_POST[$field]??''));
  if (!filter_var($values['footer_email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid footer email');
  $old=rsSettings($conn);
  foreach(['logo_path'=>'logo_upload','cover_path'=>'cover_upload','education_image'=>'education_upload','cv_path'=>'cv_upload'] as $column=>$field)$values[$column]=rsUpload($field,(string)($old[$column]??''),$column==='cv_path');
  foreach(['show_logo','show_contact','show_cover','show_education','show_education_note','show_skills','show_experience','show_awards','show_footer'] as $flag)$values[$flag]=empty($_POST[$flag])?0:1;
  $columns=array_keys($values);$sql='UPDATE resume_settings SET '.implode(',',array_map(fn($x)=>"`$x`=?",$columns)).' WHERE id=1';
  $stmt=mysqli_prepare($conn,$sql);$params=array_values($values);mysqli_stmt_bind_param($stmt,str_repeat('s',count($params)),...$params);mysqli_stmt_execute($stmt);
 } elseif (isset($schemas[$group]) && in_array($action,['save','toggle','delete'],true)) {
  $sc=$schemas[$group];$table=$sc['table'];$id=max(0,(int)($_POST['id']??0));
  if($action==='delete') {if(!$id)throw new RuntimeException('Invalid ID');$stmt=mysqli_prepare($conn,"DELETE FROM `$table` WHERE id=?");mysqli_stmt_bind_param($stmt,'i',$id);mysqli_stmt_execute($stmt);}
  elseif($action==='toggle') {$status=empty($_POST['enabled'])?0:1;$stmt=mysqli_prepare($conn,"UPDATE `$table` SET is_active=? WHERE id=?");mysqli_stmt_bind_param($stmt,'ii',$status,$id);mysqli_stmt_execute($stmt);}
  else {
   $values=[];foreach($sc['fields'] as $field)$values[$field]=trim((string)($_POST[$field]??''));
   if(isset($values['url']))$values['url']=rsSafeUrl($values['url']);
   if(isset($values['percent']))$values['percent']=min(100,max(0,(int)$values['percent']));
   if(isset($values['sort_order']))$values['sort_order']=(int)$values['sort_order'];
   if(isset($sc['image'])){ $col=$sc['image'];$values[$col]=rsUpload('row_upload',(string)($_POST[$col]??'')); }
   $cols=array_keys($values);$params=array_values($values);
   if($id){$sql="UPDATE `$table` SET ".implode(',',array_map(fn($c)=>"`$c`=?",$cols)).' WHERE id=?';$params[]=$id;}
   else{$sql="INSERT INTO `$table` (".implode(',',array_map(fn($c)=>"`$c`",$cols)).") VALUES (".implode(',',array_fill(0,count($cols),'?')).')';}
   $stmt=mysqli_prepare($conn,$sql);mysqli_stmt_bind_param($stmt,str_repeat('s',count($params)),...$params);mysqli_stmt_execute($stmt);
  }
 } elseif($action==='message_toggle'||$action==='message_delete') {
  $id=(int)($_POST['id']??0);if(!$id)throw new RuntimeException('Invalid message');
  if($action==='message_delete'){$stmt=mysqli_prepare($conn,'DELETE FROM resume_messages WHERE id=?');mysqli_stmt_bind_param($stmt,'i',$id);}
  else{$status=empty($_POST['enabled'])?0:1;$stmt=mysqli_prepare($conn,'UPDATE resume_messages SET is_read=? WHERE id=?');mysqli_stmt_bind_param($stmt,'ii',$status,$id);}
  mysqli_stmt_execute($stmt);
 } else throw new RuntimeException('Unknown action');
 $_SESSION['resume_notice']='Saved successfully.';
 }catch(Throwable $e){$_SESSION['resume_notice']='Error: '.$e->getMessage();}
 header('Location: admin-resume.php');exit;
}
$rs=rsSettings($conn);
$rows=[];foreach($schemas as $key=>$sc)$rows[$key]=rsAll($conn,$sc['table'],false);
$messages=rsAll($conn,'resume_messages',false);
$notice=$_SESSION['resume_notice']??'';unset($_SESSION['resume_notice']);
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
<div class="resume-admin"><div class="d-flex align-items-center justify-content-between mb-4"><div><h3>Resume Page Management</h3><p class="text-muted">Update the full resume page from here.</p></div><a href="../resume.php" target="_blank" class="btn btn-outline-primary"><i class="fa-solid fa-eye"></i> View Page</a></div>
<?php if ($notice): ?><div class="alert <?= str_starts_with($notice,'Error:')?'alert-danger':'alert-success' ?>"><?= rsEsc($notice) ?></div><?php endif; ?>
<div class="card mb-4"><div class="card-body"><h4 class="card-title">Page Settings / Branding / CV / Contact / Footer</h4><form method="post" enctype="multipart/form-data"><input type="hidden" name="token" value="<?= rsEsc($token) ?>"><input type="hidden" name="action" value="settings"><div class="row">
<?php $labels=['page_title'=>'Browser Page Title','meta_description'=>'SEO Description','meta_keywords'=>'SEO Keywords','contact_button'=>'Header Contact Button','intro_light'=>'Intro Heading First Part','intro_bold'=>'Intro Heading Highlight','intro_description'=>'Intro Description','education_kicker'=>'Education Subtitle','education_title'=>'Education Heading','education_note_title'=>'Education Note Title','education_note_text'=>'Education Note Text','experience_title'=>'Experience Section Heading','awards_title'=>'Awards Section Heading','footer_light'=>'Footer Head First Part','footer_bold'=>'Footer Head Highlight','footer_email'=>'Footer Email','footer_copy'=>'Copyright Text','contact_title'=>'Contact Modal Title','contact_description'=>'Contact Modal Description']; ?>
<?php foreach($labels as $field=>$label): ?><div class="col-md-6 mb-3"><label class="font-weight-bold"><?= rsEsc($label) ?></label><?php if (str_contains($field,'description')||str_contains($field,'text')||$field==='meta_keywords'): ?><textarea class="form-control" name="<?= rsEsc($field) ?>" rows="3"><?= rsEsc($rs[$field]??'') ?></textarea><?php else: ?><input class="form-control" name="<?= rsEsc($field) ?>" value="<?= rsEsc($rs[$field]??'') ?>" maxlength="500"><?php endif; ?></div><?php endforeach; ?>
<?php foreach(['logo_upload'=>'Logo Image','cover_upload'=>'Resume Cover Image','education_upload'=>'Education Image','cv_upload'=>'Downloadable CV (PDF)'] as $field=>$label): $col=['logo_upload'=>'logo_path','cover_upload'=>'cover_path','education_upload'=>'education_image','cv_upload'=>'cv_path'][$field]; ?><div class="col-md-6 mb-3"><label class="font-weight-bold"><?= rsEsc($label) ?></label><input type="file" name="<?= $field ?>" class="form-control" accept="<?= $field==='cv_upload'?'application/pdf':'image/*' ?>"><small class="text-muted"><?= rsEsc($rs[$col]??'') ?></small><?php if($field!=='cv_upload'&&!empty($rs[$col])): ?><div><img class="rs-preview" src="../<?= rsEsc($rs[$col]) ?>" alt=""></div><?php endif; ?></div><?php endforeach; ?>
</div><h5 class="mt-3">Section Visibility</h5><div class="rs-switches mb-3">
<?php foreach(['show_logo'=>'Logo','show_contact'=>'Contact Button / Modal','show_cover'=>'Resume Cover / CV','show_education'=>'Education','show_education_note'=>'Education Note / Image','show_skills'=>'Skills','show_experience'=>'Experience','show_awards'=>'Awards','show_footer'=>'Footer'] as $field=>$label): ?><label class="rs-toggle"><span><?= rsEsc($label) ?></span><input class="rs-check" type="checkbox" name="<?= $field ?>" value="1" <?= !empty($rs[$field])?'checked':'' ?>><i class="rs-knob"></i><b class="rs-state"><?= !empty($rs[$field])?'Active':'Inactive' ?></b></label><?php endforeach; ?></div>
<button class="btn btn-success"><i class="fa-solid fa-check"></i> Update</button> <button type="reset" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div>
<?php $groups=['education'=>'Education','skills'=>'Skills & Progress Bars','experience'=>'Work Experience','awards'=>'Awards & Achievements','footer_links'=>'Footer Navigation','social'=>'Social Media'];$names=['years'=>'Year / Period','institution'=>'Institution','qualification'=>'Qualification','sort_order'=>'Order','name'=>'Skill Name','percent'=>'Percentage (0-100)','company'=>'Company','role'=>'Job Role','description'=>'Description','year'=>'Year','title'=>'Title','image_path'=>'Image Path','label'=>'Label','url'=>'Link URL','icon_path'=>'Icon Path']; ?>
<?php foreach($groups as $group=>$title): $sc=$schemas[$group]; ?><div class="card mb-4"><div class="card-body"><h4 class="card-title"><?= rsEsc($title) ?></h4>
<div class="table-responsive"><table class="table table-bordered rs-table"><thead><tr><th>ID</th><th>Details (click Edit)</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($rows[$group] as $row): $formId='rs-'.$group.'-'.$row['id']; ?><tr><td><?= (int)$row['id'] ?></td><td><form id="<?= rsEsc($formId) ?>" class="rs-row-form" method="post" enctype="multipart/form-data"><input type="hidden" name="token" value="<?= rsEsc($token) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="<?= rsEsc($group) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<?php foreach($sc['fields'] as $field): ?><div class="mb-2"><label><?= rsEsc($names[$field]??$field) ?></label><?php if ($field==='description'): ?><textarea disabled name="<?= $field ?>" class="form-control rs-input" rows="2"><?= rsEsc($row[$field]) ?></textarea><?php else: ?><input disabled name="<?= $field ?>" class="form-control rs-input" value="<?= rsEsc($row[$field]) ?>" <?= $field==='percent'?'type="number" min="0" max="100"':'type="text"' ?>></div><?php endif; ?><?php if($field==='description'): ?></div><?php endif; ?><?php endforeach; ?>
<?php if(isset($sc['image'])): ?><label>Replace Image</label><input disabled type="file" name="row_upload" accept="image/*" class="form-control rs-input"><?php if(!empty($row[$sc['image']])): ?><img class="rs-preview" src="../<?= rsEsc($row[$sc['image']]) ?>" alt=""><?php endif; ?><?php endif; ?></form></td>
<td><form method="post" class="rs-status-form"><input type="hidden" name="token" value="<?= rsEsc($token) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="<?= rsEsc($group) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="rs-toggle"><input type="checkbox" class="rs-check rs-auto" name="enabled" value="1" <?= $row['is_active']?'checked':'' ?>><i class="rs-knob"></i><b class="rs-state"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td>
<td><div class="rs-actions"><button type="button" class="btn btn-outline-primary btn-sm rs-edit" data-form="<?= rsEsc($formId) ?>" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button type="submit" form="<?= rsEsc($formId) ?>" class="btn btn-success btn-sm rs-update d-none" title="Update"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-outline-secondary btn-sm rs-cancel d-none" data-form="<?= rsEsc($formId) ?>" title="Cancel"><i class="fa-solid fa-xmark"></i></button><form method="post" onsubmit="return confirm('Delete this item permanently?')"><input type="hidden" name="token" value="<?= rsEsc($token) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="<?= rsEsc($group) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button title="Delete" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><details class="rs-add"><summary><i class="fa-solid fa-plus"></i> Add New <?= rsEsc($title) ?></summary><form method="post" enctype="multipart/form-data" class="row mt-3"><input type="hidden" name="token" value="<?= rsEsc($token) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="group" value="<?= rsEsc($group) ?>"><input type="hidden" name="id" value="0">
<?php foreach($sc['fields'] as $field): ?><div class="col-md-6 mb-2"><label><?= rsEsc($names[$field]??$field) ?></label><?php if($field==='description'): ?><textarea name="<?= $field ?>" class="form-control" rows="3"></textarea><?php else: ?><input name="<?= $field ?>" class="form-control" <?= $field==='percent'?'type="number" min="0" max="100"':'type="text"' ?> value="<?= $field==='sort_order'?'100':'' ?>"></div><?php endif; ?><?php if($field==='description'): ?></div><?php endif; ?><?php endforeach; ?>
<?php if(isset($sc['image'])): ?><div class="col-md-6 mb-2"><label>Upload Image</label><input name="row_upload" type="file" accept="image/*" class="form-control"></div><?php endif; ?><div class="col-12"><button class="btn btn-success"><i class="fa-solid fa-plus"></i> Add</button> <button type="reset" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button></div></form></details>
</div></div><?php endforeach; ?>
<div class="card"><div class="card-body"><h4 class="card-title">Contact Messages</h4><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Date</th><th>Sender</th><th>Message</th><th>Status</th><th>Delete</th></tr></thead><tbody><?php foreach($messages as $msg): ?><tr><td><?= rsEsc($msg['created_at']) ?></td><td><?= rsEsc($msg['sender_name']) ?><br><?= rsEsc($msg['sender_email']) ?></td><td style="max-width:320px;white-space:normal"><?= nl2br(rsEsc($msg['message'])) ?></td><td><form method="post"><input type="hidden" name="token" value="<?= rsEsc($token) ?>"><input type="hidden" name="action" value="message_toggle"><input type="hidden" name="id" value="<?= (int)$msg['id'] ?>"><label class="rs-toggle"><input type="checkbox" name="enabled" class="rs-check rs-auto" <?= $msg['is_read']?'checked':'' ?>><i class="rs-knob"></i><b class="rs-state"><?= $msg['is_read']?'Read':'Unread' ?></b></label></form></td><td><form method="post" onsubmit="return confirm('Delete message?')"><input type="hidden" name="token" value="<?= rsEsc($token) ?>"><input type="hidden" name="action" value="message_delete"><input type="hidden" name="id" value="<?= (int)$msg['id'] ?>"><button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></td></tr><?php endforeach; ?><?php if(!$messages): ?><tr><td colspan="5">No messages yet.</td></tr><?php endif; ?></tbody></table></div></div></div></div>


        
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
.resume-admin .card{border-radius:12px;border:1px solid #e5e9ef;box-shadow:0 3px 12px #19243a09}.resume-admin .card-body{padding:24px}.resume-admin label{font-weight:600;font-size:13px}.resume-admin .rs-preview{display:block;max-width:145px;max-height:90px;object-fit:contain;background:#f7f8fa;border:1px solid #ddd;border-radius:6px;margin:8px 0}.resume-admin .rs-switches{display:flex;flex-wrap:wrap;gap:16px}.resume-admin .rs-toggle{display:inline-flex;align-items:center;gap:8px;cursor:pointer;white-space:nowrap;margin:0;position:relative}.resume-admin .rs-check{position:absolute;opacity:0;width:1px;height:1px}.resume-admin .rs-knob{position:relative;display:inline-block;width:44px;height:24px;background:#9ca3af;border-radius:20px;transition:background .2s;flex:none}.resume-admin .rs-knob:before{content:'';position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:100%;background:white;box-shadow:0 1px 4px #0003;transition:transform .2s}.resume-admin .rs-check:checked+.rs-knob{background:#198754}.resume-admin .rs-check:checked+.rs-knob:before{transform:translateX(20px)}.resume-admin .rs-check:focus-visible+.rs-knob{outline:3px solid #a5dfbd}.resume-admin .rs-state{color:#6b7280;font-size:12px}.resume-admin .rs-check:checked~.rs-state{color:#198754}.resume-admin .rs-actions{display:flex;gap:6px;align-items:center}.resume-admin .rs-actions form{margin:0}.resume-admin .rs-table td{vertical-align:middle}.resume-admin .rs-table .form-control{min-width:170px}.resume-admin .d-none{display:none!important}.resume-admin details.rs-add{background:#f9fafb;padding:14px;border-radius:8px}.resume-admin details.rs-add summary{cursor:pointer;font-weight:600;color:#198754}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const root=document.querySelector('.resume-admin');if(!root)return;
 root.querySelectorAll('.rs-check').forEach(el=>el.addEventListener('change',()=>{const txt=el.closest('label').querySelector('.rs-state');if(txt)txt.textContent=el.closest('form')?.querySelector('[name=action]')?.value==='message_toggle'?(el.checked?'Read':'Unread'):(el.checked?'Active':'Inactive')}));
 root.querySelectorAll('.rs-auto').forEach(el=>el.addEventListener('change',()=>el.closest('form').requestSubmit()));
 function toggle(id,editing){const form=document.getElementById(id);if(!form)return;form.querySelectorAll('.rs-input').forEach(x=>x.disabled=!editing);const a=form.closest('tr').querySelector('.rs-actions');a.querySelector('.rs-edit').classList.toggle('d-none',editing);a.querySelector('.rs-update').classList.toggle('d-none',!editing);a.querySelector('.rs-cancel').classList.toggle('d-none',!editing)}
 root.querySelectorAll('.rs-edit').forEach(btn=>btn.addEventListener('click',()=>toggle(btn.dataset.form,true)));
 root.querySelectorAll('.rs-cancel').forEach(btn=>btn.addEventListener('click',()=>{document.getElementById(btn.dataset.form).reset();toggle(btn.dataset.form,false)}));
});
</script>

</body>

</html>

