<?php
require_once __DIR__ . '/config.php';
if (empty($_SESSION['admin_id'])) {header('Location: login.php');exit;}
header('Cache-Control: no-store, no-cache, must-revalidate');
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

function pdUpload(string $field,string $old=''): string {
 if (empty($_FILES[$field]['name'])) return $old;
 $f=$_FILES[$field];if (($f['error']??1)!==UPLOAD_ERR_OK || $f['size']>5*1024*1024) throw new RuntimeException('Upload failed or image larger than 5MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime]??null;
 if (!$ext) throw new RuntimeException('Only JPG, PNG, WEBP or GIF allowed.');
 $dir=dirname(__DIR__).'/assets/uploads/portfolio-details';
 if (!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) throw new RuntimeException('Cannot create upload directory.');
 $path='assets/uploads/portfolio-details/'.bin2hex(random_bytes(16)).'.'.$ext;
 if (!move_uploaded_file($f['tmp_name'],dirname(__DIR__).'/'.$path)) throw new RuntimeException('Image save failed.');
 return $path;
}
if (empty($_SESSION['pd_csrf'])) $_SESSION['pd_csrf']=bin2hex(random_bytes(32));
$pdError='';$pdSuccess='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 try {
  if (!hash_equals($_SESSION['pd_csrf'],(string)($_POST['csrf']??''))) throw new RuntimeException('Invalid CSRF token.');
  $act=$_POST['action']??'';$id=(int)($_POST['id']??0);
  if ($act==='settings') {
   $cols=['page_title','meta_description','meta_keywords','contact_button','footer_heading','marquee_email','copyright_text','contact_heading','contact_description'];
   $args=array_map(fn($k)=>trim((string)($_POST[$k]??'')),$cols);
   if (!filter_var($_POST['marquee_email']??'',FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Invalid marquee email.');
   $old=pdRow($conn,'SELECT logo_path FROM pd_settings WHERE id=1');$args[]=pdUpload('logo_file',$old['logo_path']??'');
   $toggles=['show_header','show_footer','show_social','show_contact','show_marquee'];
   foreach($toggles as $key) $args[]=isset($_POST[$key])?1:0;
   pdExec($conn,'UPDATE pd_settings SET '.implode(',',array_map(fn($k)=>"$k=?",array_merge($cols,['logo_path'],$toggles))).' WHERE id=1','ssssssssssiiiii',$args);
  } elseif ($act==='project_save') {
   $slug=trim((string)($_POST['slug']??''));if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$slug)) throw new RuntimeException('Slug must contain lowercase letters, numbers and hyphens.');
   $title=trim((string)($_POST['title']??''));if (!$title) throw new RuntimeException('Title required.');
   $date=trim((string)($_POST['project_date']??''));$date=$date?:null;
   $back=pdURL((string)($_POST['back_url']??'portfolio.php'));
   $old=$id?pdRow($conn,'SELECT hero_image FROM pd_projects WHERE id='.(int)$id):null;
   $image=pdUpload('hero_image',$old['hero_image']??'');
   $args=[$slug,$date,trim((string)($_POST['client_name']??'')),trim((string)($_POST['project_label']??'')),$title,$image,trim((string)($_POST['hero_alt']??'')),$back,(int)($_POST['sort_order']??0)];
   if ($id) { $args[]=$id;pdExec($conn,'UPDATE pd_projects SET slug=?,project_date=?,client_name=?,project_label=?,title=?,hero_image=?,hero_alt=?,back_url=?,sort_order=? WHERE id=?','ssssssssii',$args); }
   else pdExec($conn,'INSERT INTO pd_projects (slug,project_date,client_name,project_label,title,hero_image,hero_alt,back_url,sort_order) VALUES (?,?,?,?,?,?,?,?,?)','ssssssssi',$args);
  } elseif ($act==='content_save') {
   $project=(int)($_POST['project_id']??0);$type=($_POST['content_type']??'')==='image'?'image':'paragraph';
   if (!$project || !pdRow($conn,'SELECT id FROM pd_projects WHERE id='.$project)) throw new RuntimeException('Select a valid project.');
   $old=$id?pdRow($conn,'SELECT image_path FROM pd_content WHERE id='.$id):null;
   $img=pdUpload('content_image',$old['image_path']??'');$body=trim((string)($_POST['body']??''));
   if ($type==='paragraph' && $body==='') throw new RuntimeException('Paragraph is required.');
   if ($type==='image' && !$img) throw new RuntimeException('Image is required.');
   $args=[$project,$type,$body,$img,trim((string)($_POST['image_alt']??'')),(int)($_POST['sort_order']??0)];
   if ($id) {$args[]=$id;pdExec($conn,'UPDATE pd_content SET project_id=?,content_type=?,body=?,image_path=?,image_alt=?,sort_order=? WHERE id=?','issssii',$args);}
   else pdExec($conn,'INSERT INTO pd_content (project_id,content_type,body,image_path,image_alt,sort_order) VALUES (?,?,?,?,?,?)','issssi',$args);
  } elseif ($act==='link_save') {
   $group=$_POST['group']??'';$table=['footer'=>'pd_footer_links','social'=>'pd_social_links'][$group]??null;
   if (!$table) throw new RuntimeException('Invalid link group.');
   $label=trim((string)($_POST['label']??''));$url=pdURL((string)($_POST['url']??''));$sort=(int)($_POST['sort_order']??0);
   if (!$label) throw new RuntimeException('Label required.');
   if ($group==='social') {
    $icon=trim((string)($_POST['icon_path']??''));
    if ($id) pdExec($conn,"UPDATE $table SET label=?,url=?,icon_path=?,sort_order=? WHERE id=?",'sssii',[$label,$url,$icon,$sort,$id]);
    else pdExec($conn,"INSERT INTO $table(label,url,icon_path,sort_order) VALUES (?,?,?,?)",'sssi',[$label,$url,$icon,$sort]);
   } else {
    if ($id) pdExec($conn,"UPDATE $table SET label=?,url=?,sort_order=? WHERE id=?",'ssii',[$label,$url,$sort,$id]);
    else pdExec($conn,"INSERT INTO $table(label,url,sort_order) VALUES (?,?,?)",'ssi',[$label,$url,$sort]);
   }
  } elseif ($act==='toggle' || $act==='delete') {
   $table=['project'=>'pd_projects','content'=>'pd_content','footer'=>'pd_footer_links','social'=>'pd_social_links','message'=>'pd_contact_messages'][$_POST['group']??'']??null;
   if (!$table||$id<1) throw new RuntimeException('Invalid action.');
   if ($act==='delete') pdExec($conn,"DELETE FROM $table WHERE id=?",'i',[$id]);
   else { $col=$table==='pd_contact_messages'?'is_read':'is_active';pdExec($conn,"UPDATE $table SET $col=? WHERE id=?",'ii',[isset($_POST['enabled'])?1:0,$id]); }
  } else throw new RuntimeException('Unknown action.');
  $_SESSION['pd_flash']='Saved successfully.';
  header('Location: admin-portfolio-single.php'.(!empty($_POST['project_id'])?'?project_id='.(int)$_POST['project_id']:''));exit;
 } catch(Throwable $e) {$pdError=$e->getMessage();}
}
$pdSettings=pdRow($conn,'SELECT * FROM pd_settings WHERE id=1');
$pdProjects=pdRows($conn,'SELECT * FROM pd_projects ORDER BY sort_order,id');
$pdSelected=(int)($_GET['project_id']??($pdProjects[0]['id']??0));
$pdContents=$pdSelected?pdRows($conn,'SELECT * FROM pd_content WHERE project_id='.(int)$pdSelected.' ORDER BY sort_order,id'):[];
$pdLinks=pdRows($conn,'SELECT * FROM pd_footer_links ORDER BY sort_order,id');
$pdSocial=pdRows($conn,'SELECT * FROM pd_social_links ORDER BY sort_order,id');
$pdMessages=pdRows($conn,'SELECT * FROM pd_contact_messages ORDER BY created_at DESC LIMIT 100');
$pdSuccess=$_SESSION['pd_flash']??'';unset($_SESSION['pd_flash']);

function pdToggle(string $group,array $row): string {
 $checked=!empty($row['is_active']);$csrf=pdE($_SESSION['pd_csrf']);$label=$group==='message'?($checked?'Read':'Unread'):($checked?'Active':'Inactive');
 return '<form method="post" class="pd-toggle-form"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="'.pdE($group).'"><input type="hidden" name="id" value="'.(int)$row['id'].'"><label class="pd-toggle"><input class="pd-auto" type="checkbox" name="enabled" '.($checked?'checked':'').'><i></i><b>'.$label.'</b></label></form>';
}
function pdDelete(string $group,int $id): string {return '<form method="post" class="pd-delete"><input type="hidden" name="csrf" value="'.pdE($_SESSION['pd_csrf']).'"><input type="hidden" name="action" value="delete"><input type="hidden" name="group" value="'.pdE($group).'"><input type="hidden" name="id" value="'.$id.'"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form>';}
function pdContentForm(?array $item,int $project): string {
 ob_start(); ?>
 <form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= pdE($_SESSION['pd_csrf']) ?>"><input type="hidden" name="action" value="content_save"><input type="hidden" name="project_id" value="<?= $project ?>"><input type="hidden" name="id" value="<?= (int)($item['id']??0) ?>">
 <label style="padding: 5px">Type</label><select name="content_type" class="form-control mb-2" style="padding: 15px"><option value="paragraph" <?= ($item['content_type']??'')==='paragraph'?'selected':'' ?>>Paragraph</option><option value="image" <?= ($item['content_type']??'')==='image'?'selected':'' ?>>Collage Image</option></select>
 <label>Paragraph</label><textarea class="form-control mb-2" name="body" rows="4"><?= pdE($item['body']??'') ?></textarea>
 <label>Upload Image</label><input class="form-control mb-2" type="file" name="content_image" accept="image/*"><small><?= pdE($item['image_path']??'') ?></small>
 <label>Image Alt</label><input class="form-control mb-2" name="image_alt" value="<?= pdE($item['image_alt']??'') ?>"><label>Sort Order</label><input type="number" class="form-control mb-2" name="sort_order" value="<?= (int)($item['sort_order']??0) ?>">
 <button class="btn btn-success"><i class="fa-solid fa-check"></i> <?= $item?'Update':'Add' ?></button> <button type="button" class="btn btn-secondary pd-close"><i class="fa-solid fa-xmark"></i> Cancel</button></form>
 <?php return ob_get_clean();
}
function pdLinkForm(string $group,?array $item): string {ob_start(); ?>
<form method="post"><input type="hidden" name="csrf" value="<?= pdE($_SESSION['pd_csrf']) ?>"><input type="hidden" name="action" value="link_save"><input type="hidden" name="group" value="<?= pdE($group) ?>"><input type="hidden" name="id" value="<?= (int)($item['id']??0) ?>">
<label>Label</label><input class="form-control mb-2" name="label" required value="<?= pdE($item['label']??'') ?>"><label>URL</label><input class="form-control mb-2" name="url" required value="<?= pdE($item['url']??'') ?>">
<?php if ($group==='social'): ?><label>Icon Path</label><input class="form-control mb-2" name="icon_path" value="<?= pdE($item['icon_path']??'') ?>"><?php endif; ?>
<label>Sort Order</label><input class="form-control mb-2" type="number" name="sort_order" value="<?= (int)($item['sort_order']??0) ?>"><button class="btn btn-success"><i class="fa-solid fa-check"></i> <?= $item?'Update':'Add' ?></button> <button type="button" class="btn btn-secondary pd-close"><i class="fa-solid fa-xmark"></i> Cancel</button></form><?php return ob_get_clean();}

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
<div class="pd-admin">
<div class="d-flex justify-content-between align-items-center mb-4"><h3>Portfolio Details Management</h3><a class="btn btn-outline-primary" href="../portfolio-details.php" target="_blank">View Site</a></div>
<?php if ($pdError): ?><div class="alert alert-danger"><?= pdE($pdError) ?></div><?php endif; ?>
<?php if ($pdSuccess): ?><div class="alert alert-success"><?= pdE($pdSuccess) ?></div><?php endif; ?>
<div class="card mb-4"><div class="card-body"><h4>Site Settings / Header / Footer / Contact</h4>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= pdE($_SESSION['pd_csrf']) ?>"><input type="hidden" name="action" value="settings"><div class="row">
<?php foreach(['page_title'=>'Page Title','meta_description'=>'SEO Description','meta_keywords'=>'SEO Keywords','contact_button'=>'Header Contact Button','footer_heading'=>'Footer Heading','marquee_email'=>'Marquee Email','copyright_text'=>'Copyright','contact_heading'=>'Contact Heading'] as $field=>$label): ?>
<div class="col-md-6 mb-3"><label><?= pdE($label) ?></label><input class="form-control" name="<?= pdE($field) ?>" value="<?= pdE($pdSettings[$field]) ?>" required></div><?php endforeach; ?>
<div class="col-12 mb-3"><label>Contact Description</label><textarea name="contact_description" class="form-control" rows="3"><?= pdE($pdSettings['contact_description']) ?></textarea></div>
<div class="col-md-6 mb-3"><label>Header Logo</label><input type="file" name="logo_file" class="form-control" accept="image/*"><small><?= pdE($pdSettings['logo_path']) ?></small></div></div>
<div class="d-flex flex-wrap gap-3 my-3"><?php foreach(['show_header'=>'Header','show_footer'=>'Footer','show_social'=>'Social','show_contact'=>'Contact','show_marquee'=>'Marquee'] as $field=>$label): ?><label class="pd-toggle"><span><?= pdE($label) ?></span><input type="checkbox" name="<?= pdE($field) ?>" <?= $pdSettings[$field]?'checked':'' ?>><i></i><b><?= $pdSettings[$field]?'Active':'Inactive' ?></b></label><?php endforeach; ?></div>
<button class="btn btn-success"><i class="fa-solid fa-check"></i> Update</button> <button type="reset" class="btn btn-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div>
<div class="card mb-4"><div class="card-body"><h4>Projects <button class="btn btn-sm btn-primary pd-new" data-target="pd-project-new"><i class="fa-solid fa-plus"></i> Add</button></h4>
<div id="pd-project-new" class="pd-edit-box" hidden>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= pdE($_SESSION['pd_csrf']) ?>"><input type="hidden" name="action" value="project_save"><div class="row">
<?php foreach(['slug'=>'Slug (unique)','project_date'=>'Date (YYYY-MM-DD)','client_name'=>'Client','project_label'=>'Project Label','title'=>'Title','hero_alt'=>'Hero Alt Text','back_url'=>'Back URL','sort_order'=>'Sort Order'] as $f=>$label): ?><div class="col-md-6 mb-2"><label><?= pdE($label) ?></label><input class="form-control" name="<?= $f ?>" <?= $f==='slug'||$f==='title'?'required':'' ?> value="<?= $f==='back_url'?'portfolio.php':'' ?>"></div><?php endforeach; ?>
<div class="col-md-6 mb-2"><label>Hero Image</label><input type="file" name="hero_image" class="form-control" accept="image/*"></div></div>
<button class="btn btn-success"><i class="fa-solid fa-check"></i> Save</button> <button type="button" class="btn btn-secondary pd-close"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Project</th><th>Slug</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($pdProjects as $item): ?><tr><td><?= pdE($item['title']) ?></td><td><?= pdE($item['slug']) ?></td>
<td><?= pdToggle('project',$item) ?></td><td class="pd-actions"><a class="btn btn-sm btn-outline-info" href="?project_id=<?= (int)$item['id'] ?>" title="Manage content"><i class="fa-solid fa-file-lines"></i></a>
<button type="button" class="btn btn-sm btn-outline-primary pd-new" data-target="project-edit-<?= (int)$item['id'] ?>" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
<?= pdDelete('project',$item['id']) ?></td></tr>
<tr class="pd-row-edit"><td colspan="4"><div id="project-edit-<?= (int)$item['id'] ?>" class="pd-edit-box" hidden><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= pdE($_SESSION['pd_csrf']) ?>"><input type="hidden" name="action" value="project_save"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><div class="row">
<?php foreach(['slug','project_date','client_name','project_label','title','hero_alt','back_url','sort_order'] as $field): ?><div class="col-md-6 mb-2"><label><?= pdE(ucwords(str_replace('_',' ',$field))) ?></label><input class="form-control" name="<?= $field ?>" value="<?= pdE($item[$field]) ?>" <?= in_array($field,['slug','title'])?'required':'' ?>></div><?php endforeach; ?>
<div class="col-md-6 mb-2"><label>Replace Hero</label><input class="form-control" type="file" name="hero_image" accept="image/*"></div></div><button class="btn btn-success"><i class="fa-solid fa-check"></i> Update</button> <button type="button" class="btn btn-secondary pd-close"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div></div></div>
<div class="card mb-4"><div class="card-body"><h4>Project Content (Paragraphs & Collage Images)</h4>
<form method="get" class="mb-3"><select class="form-control" name="project_id" onchange="this.form.submit()" style="padding: 15px;"><option value="">Choose Project</option><?php foreach($pdProjects as $item): ?><option value="<?= $item['id'] ?>" <?= $pdSelected==(int)$item['id']?'selected':'' ?>><?= pdE($item['title']) ?></option><?php endforeach; ?></select></form>
<?php if($pdSelected): ?><button type="button" class="btn btn-sm btn-primary pd-new mb-3" data-target="content-new"><i class="fa-solid fa-plus"></i> Add Content</button><div id="content-new" class="pd-edit-box" hidden><?= pdContentForm(null,$pdSelected) ?></div>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Order</th><th>Type / Content</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($pdContents as $block): ?><tr><td><?= (int)$block['sort_order'] ?></td><td><?= pdE($block['content_type']) ?>: <?= pdE(mb_strimwidth($block['body']?:$block['image_path'],0,100,'...')) ?></td><td><?= pdToggle('content',$block) ?></td><td class="pd-actions"><button class="btn btn-sm btn-outline-primary pd-new" data-target="content-edit-<?= $block['id'] ?>"><i class="fa-solid fa-pen-to-square"></i></button><?= pdDelete('content',$block['id']) ?></td></tr>
<tr><td colspan="4"><div id="content-edit-<?= $block['id'] ?>" class="pd-edit-box" hidden><?= pdContentForm($block,$pdSelected) ?></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
<?php foreach(['footer'=>[$pdLinks,'Footer Navigation'],'social'=>[$pdSocial,'Social Links']] as $group=>$parts): ?>
<div class="card mb-4"><div class="card-body"><h4><?= pdE($parts[1]) ?> <button type="button" class="btn btn-sm btn-primary pd-new" data-target="<?= $group ?>-new"><i class="fa-solid fa-plus"></i> Add</button></h4><div id="<?= $group ?>-new" class="pd-edit-box" hidden><?= pdLinkForm($group,null) ?></div>
<table class="table table-bordered"><thead><tr><th>Label</th><th>URL</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($parts[0] as $link): ?><tr><td><?= pdE($link['label']) ?></td><td><?= pdE($link['url']) ?></td><td><?= pdToggle($group,$link) ?></td><td class="pd-actions"><button type="button" class="btn btn-sm btn-outline-primary pd-new" data-target="<?= $group ?>-<?= $link['id'] ?>"><i class="fa-solid fa-pen-to-square"></i></button><?= pdDelete($group,$link['id']) ?></td></tr><tr><td colspan="4"><div id="<?= $group ?>-<?= $link['id'] ?>" class="pd-edit-box" hidden><?= pdLinkForm($group,$link) ?></div></td></tr><?php endforeach; ?></tbody></table></div></div><?php endforeach; ?>
<div class="card"><div class="card-body"><h4>Contact Messages</h4><div class="table-responsive"><table class="table table-bordered"><tr><th>Date</th><th>Sender</th><th>Message</th><th>Read</th><th>Delete</th></tr><?php foreach($pdMessages as $item): ?><tr><td><?= pdE($item['created_at']) ?></td><td><?= pdE($item['name']) ?><br><?= pdE($item['email']) ?></td><td style="white-space:normal"><?= nl2br(pdE($item['message'])) ?></td><td><?= pdToggle('message',['id'=>$item['id'],'is_active'=>$item['is_read']]) ?></td><td><?= pdDelete('message',$item['id']) ?></td></tr><?php endforeach; ?></table></div></div></div>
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
.pd-admin .card{border-radius:12px;border:1px solid #e6e8ef;margin-bottom:20px}.pd-admin .card-body{padding:24px}.pd-admin .pd-edit-box{background:#f7f9fb;padding:18px;border:1px solid #dfe6ed;border-radius:9px;margin:14px 0}.pd-admin .pd-edit-box[hidden]{display:none!important}.pd-admin .pd-toggle{display:inline-flex;align-items:center;gap:8px;cursor:pointer;white-space:nowrap}.pd-admin .pd-toggle input{position:absolute;opacity:0;width:1px;height:1px}.pd-admin .pd-toggle i{width:42px;height:23px;background:#9ca3af;border-radius:30px;position:relative;transition:background .2s}.pd-admin .pd-toggle i:before{content:"";position:absolute;width:17px;height:17px;background:#fff;left:3px;top:3px;border-radius:100%;transition:transform .2s}.pd-admin .pd-toggle input:checked+i{background:#198754}.pd-admin .pd-toggle input:checked+i:before{transform:translateX(19px)}.pd-admin .pd-toggle b{font-size:12px;color:#6b7280}.pd-admin .pd-toggle input:checked~b{color:#198754}.pd-admin .pd-actions{white-space:nowrap}.pd-admin .pd-delete{display:inline-block;margin-left:5px}.pd-admin .table td{vertical-align:middle}.pd-admin label{font-weight:600}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 document.querySelectorAll('.pd-admin .pd-auto').forEach(el=>el.addEventListener('change',()=>el.closest('form').requestSubmit()));
 document.querySelectorAll('.pd-admin .pd-toggle input').forEach(el=>el.addEventListener('change',()=>{const b=el.closest('label').querySelector('b');if(b)b.textContent=el.closest('form')?.querySelector('[name="group"]')?.value==='message'?(el.checked?'Read':'Unread'):(el.checked?'Active':'Inactive');}));
 document.querySelectorAll('.pd-admin .pd-new').forEach(el=>el.addEventListener('click',()=>{const target=document.getElementById(el.dataset.target);if(target)target.hidden=!target.hidden;}));
 document.querySelectorAll('.pd-admin .pd-close').forEach(el=>el.addEventListener('click',()=>{const box=el.closest('.pd-edit-box');if(box){box.querySelector('form')?.reset();box.hidden=true;}}));
 document.querySelectorAll('.pd-admin .pd-delete').forEach(el=>el.addEventListener('submit',e=>{if(!confirm('Delete this item permanently?'))e.preventDefault();}));
});
</script>
  </body>

</html>

