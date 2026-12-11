<?php
require_once __DIR__.'/config.php'; // uses your existing $conn (MySQLi), no extra db file
if(empty($_SESSION['admin_id'])){header('Location: login.php');exit;}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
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
if(empty($_SESSION['pf_csrf']))$_SESSION['pf_csrf']=bin2hex(random_bytes(32));
$pfCsrf=$_SESSION['pf_csrf'];
function pf_upload(string $field,string $old=''):string {
 if(!isset($_FILES[$field]) || $_FILES[$field]['error']===UPLOAD_ERR_NO_FILE)return $old;
 if($_FILES[$field]['error']!==UPLOAD_ERR_OK || $_FILES[$field]['size']>5*1024*1024)throw new RuntimeException('File error or exceeds 5MB');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime]??null;
 if(!$ext)throw new RuntimeException('Use JPG PNG WEBP or GIF (SVG upload not allowed)');
 $dir=dirname(__DIR__).'/assets/uploads/portfolio';
 if(!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir))throw new RuntimeException('Cannot create upload folder');
 $name=bin2hex(random_bytes(16)).'.'.$ext;
 if(!move_uploaded_file($_FILES[$field]['tmp_name'],$dir.'/'.$name))throw new RuntimeException('Cannot save image');
 return 'assets/uploads/portfolio/'.$name;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!hash_equals($pfCsrf,(string)($_POST['csrf']??'')))throw new RuntimeException('Security token invalid, reload.');
  $act=(string)($_POST['action']??'');
  if($act==='settings'){
   $old=pf_setting($conn);
   $fields=['page_title','meta_description','meta_keywords','header_contact_label','footer_title','footer_email','footer_copyright','contact_title','contact_description'];
   $values=[];foreach($fields as $k)$values[]=trim((string)($_POST[$k]??''));
   if(!filter_var($_POST['footer_email']??'',FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid footer email');
   $values[]=pf_upload('header_logo_file',$old['header_logo']??'');
   $flags=['show_header','show_projects','show_footer','show_contact'];
   foreach($flags as $flag)$values[]=isset($_POST[$flag])?1:0;
   $columns=array_merge($fields,['header_logo'],$flags);
   $set=implode(',',array_map(fn($x)=>"`$x`=?",$columns));
   pf_exec($conn,"UPDATE portfolio_page_settings SET $set WHERE id=1",str_repeat('s',count($fields)+1).'iiii',$values);
  }elseif($act==='save'||$act==='add'){
   $type=(string)($_POST['item_type']??'');
   if(!in_array($type,['project','footer_nav','social'],true))throw new RuntimeException('Unknown item category');
   $id=(int)($_POST['id']??0);$old=[];
   if($act==='save'){$old=pf_rows($conn,'SELECT * FROM portfolio_page_items WHERE id='.$id)[0]??[];if(!$old || $old['item_type']!==$type)throw new RuntimeException('Item not found');}
   $title=trim((string)($_POST['title']??''));$sub=trim((string)($_POST['subtitle']??''));$desc=trim((string)($_POST['description']??''));$url=trim((string)($_POST['url']??''));$sort=(int)($_POST['sort_order']??0);
   if($title==='' || mb_strlen($title)>255 || mb_strlen($sub)>255 || mb_strlen($url)>500 || !pf_url($url))throw new RuntimeException('Invalid title or URL');
   $image=pf_upload('item_image',$old['image_path']??'');
   if($act==='save')pf_exec($conn,'UPDATE portfolio_page_items SET title=?,subtitle=?,description=?,url=?,image_path=?,sort_order=? WHERE id=?','sssssii',[$title,$sub,$desc,$url,$image,$sort,$id]);
   else pf_exec($conn,'INSERT INTO portfolio_page_items(item_type,title,subtitle,description,url,image_path,sort_order) VALUES(?,?,?,?,?,?,?)','ssssssi',[$type,$title,$sub,$desc,$url,$image,$sort]);
  }elseif($act==='toggle'){
   pf_exec($conn,'UPDATE portfolio_page_items SET is_active=? WHERE id=?','ii',[isset($_POST['enabled'])?1:0,(int)($_POST['id']??0)]);
  }elseif($act==='delete'){
   pf_exec($conn,'DELETE FROM portfolio_page_items WHERE id=?','i',[(int)($_POST['id']??0)]);
  }elseif($act==='message_read'){
   pf_exec($conn,'UPDATE portfolio_page_messages SET is_read=? WHERE id=?','ii',[isset($_POST['enabled'])?1:0,(int)($_POST['id']??0)]);
  }elseif($act==='message_delete'){
   pf_exec($conn,'DELETE FROM portfolio_page_messages WHERE id=?','i',[(int)($_POST['id']??0)]);
  }else throw new RuntimeException('Unknown action');
  $_SESSION['pf_flash']='Saved successfully';
 }catch(Throwable $e){$_SESSION['pf_flash']='Error: '.$e->getMessage();}
 header('Location: admin-portfolio.php');exit;
}
$pfSettings=pf_setting($conn);
$pfData=[];foreach(['project','footer_nav','social'] as $kind)$pfData[$kind]=pf_items($conn,$kind);
$pfMessages=pf_rows($conn,'SELECT * FROM portfolio_page_messages ORDER BY created_at DESC LIMIT 100');
$pfFlash=$_SESSION['pf_flash']??'';unset($_SESSION['pf_flash']);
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
<div class="pf-admin">
  <div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Portfolio Page Management</h3><p class="text-muted">Projects, footer and contact settings</p></div><a class="btn btn-outline-primary" href="../portfolio.php" target="_blank">View Portfolio</a></div>
  <?php if($pfFlash): ?><div class="alert <?= str_starts_with($pfFlash,'Error:')?'alert-danger':'alert-success' ?>"><?= pf_h($pfFlash) ?></div><?php endif; ?>
  <div class="card mb-4"><div class="card-body"><h4 class="card-title">Page Settings, Header, Footer & Contact</h4>
  <form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= pf_h($pfCsrf) ?>"><input type="hidden" name="action" value="settings"><div class="row">
  <?php foreach(['page_title'=>'SEO Page Title','meta_description'=>'Meta Description','meta_keywords'=>'Meta Keywords','header_contact_label'=>'Header Button Text','footer_title'=>'Footer Heading','footer_email'=>'Footer Marquee Email','footer_copyright'=>'Copyright','contact_title'=>'Contact Modal Heading'] as $field=>$label): ?>
   <div class="col-md-6 mb-3"><label><?= pf_h($label) ?></label><input class="form-control" name="<?= pf_h($field) ?>" value="<?= pf_h($pfSettings[$field]??'') ?>" maxlength="500"></div>
  <?php endforeach; ?>
  <div class="col-12 mb-3"><label>Contact Modal Description</label><textarea class="form-control" name="contact_description" rows="3"><?= pf_h($pfSettings['contact_description']??'') ?></textarea></div>
  <div class="col-md-6 mb-3"><label>Header Logo (JPG/PNG/WEBP/GIF)</label><?php if(!empty($pfSettings['header_logo'])): ?><img class="pf-thumb" src="../<?= pf_h($pfSettings['header_logo']) ?>" alt="Logo"><?php endif; ?><input type="file" name="header_logo_file" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control"></div>
  </div><h5>Section Visibility</h5><div class="pf-flags">
  <?php foreach(['show_header'=>'Header','show_projects'=>'Portfolio Projects','show_footer'=>'Footer','show_contact'=>'Contact Modal'] as $key=>$label): ?><label class="pf-switch-row"><span><?= pf_h($label) ?></span><input class="pf-check" type="checkbox" name="<?= pf_h($key) ?>" value="1" <?= !empty($pfSettings[$key])?'checked':'' ?>><span class="pf-switch"></span><b class="pf-status"><?= !empty($pfSettings[$key])?'Active':'Inactive' ?></b></label><?php endforeach; ?>
  </div><button class="btn btn-success" type="submit"><i class="fa-solid fa-check"></i> Update</button> <button class="btn btn-outline-secondary" type="reset"><i class="fa-solid fa-xmark"></i> Cancel</button></form></div></div>
  <?php foreach(['project'=>'Portfolio Projects','footer_nav'=>'Footer Navigation','social'=>'Social Media'] as $kind=>$label): ?>
  <div class="card mb-4"><div class="card-body"><h4 class="card-title"><?= pf_h($label) ?></h4>
  <h5>Add <?= pf_h($label) ?></h5><form method="post" enctype="multipart/form-data" class="row pf-add-form">
   <input type="hidden" name="csrf" value="<?= pf_h($pfCsrf) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="item_type" value="<?= pf_h($kind) ?>">
   <div class="col-md-6 mb-2"><input class="form-control" name="title" placeholder="Title / Label" required maxlength="255"></div>
   <?php if($kind==='project'): ?><div class="col-md-6 mb-2"><input class="form-control" name="subtitle" placeholder="Category"></div><div class="col-12 mb-2"><textarea class="form-control" name="description" placeholder="Project description" rows="2"></textarea></div><?php endif; ?>
   <div class="col-md-6 mb-2"><input class="form-control" name="url" value="<?= $kind==='project'?'portfolio-details.php':'#' ?>" placeholder="Link URL"></div>
   <div class="col-md-3 mb-2"><input class="form-control" type="number" name="sort_order" value="10" placeholder="Sort order"></div>
   <div class="col-md-6 mb-2"><label>Image (for projects/social icons)</label><input class="form-control" type="file" name="item_image" accept="image/jpeg,image/png,image/webp,image/gif"></div>
   <div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add New</button></div>
  </form><hr><div class="table-responsive"><table class="table table-bordered pf-table"><thead><tr><th>Image</th><th>Details</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach($pfData[$kind] as $r): $fid='pf-edit-'.$r['id']; ?><tr>
   <td><?php if($r['image_path']): ?><img class="pf-thumb" src="../<?= pf_h($r['image_path']) ?>" alt=""><?php else: ?>No image<?php endif; ?></td>
   <td><form id="<?= pf_h($fid) ?>" class="pf-edit-form" method="post" enctype="multipart/form-data">
   <input type="hidden" name="csrf" value="<?= pf_h($pfCsrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="item_type" value="<?= pf_h($kind) ?>">
   <label>Title</label><input class="form-control mb-2" name="title" value="<?= pf_h($r['title']) ?>" required maxlength="255" disabled>
   <?php if($kind==='project'): ?><label>Category</label><input class="form-control mb-2" name="subtitle" value="<?= pf_h($r['subtitle']) ?>" disabled><label>Description</label><textarea class="form-control mb-2" name="description" rows="2" disabled><?= pf_h($r['description']) ?></textarea><?php endif; ?>
   <label>Link</label><input class="form-control mb-2" name="url" value="<?= pf_h($r['url']) ?>" disabled><label>Order</label><input class="form-control mb-2" type="number" name="sort_order" value="<?= (int)$r['sort_order'] ?>" disabled>
   <label>Replace Image</label><input class="form-control" type="file" name="item_image" accept="image/jpeg,image/png,image/webp,image/gif" disabled></form></td>
   <td><form method="post" class="pf-toggle-form"><input type="hidden" name="csrf" value="<?= pf_h($pfCsrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><label class="pf-switch-row"><input type="checkbox" class="pf-check pf-auto" name="enabled" value="1" <?= $r['is_active']?'checked':'' ?>><span class="pf-switch"></span><b class="pf-status"><?= $r['is_active']?'Active':'Inactive' ?></b></label></form></td>
   <td><div class="pf-actions"><button type="button" class="btn btn-sm btn-outline-primary pf-edit" data-target="<?= pf_h($fid) ?>" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button class="btn btn-sm btn-success pf-update d-none" type="submit" form="<?= pf_h($fid) ?>" title="Update"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-sm btn-outline-secondary pf-cancel d-none" data-target="<?= pf_h($fid) ?>" title="Cancel"><i class="fa-solid fa-xmark"></i></button>
   <form method="post" onsubmit="return confirm('Delete this item?')"><input type="hidden" name="csrf" value="<?= pf_h($pfCsrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></div></td>
   </tr><?php endforeach; ?>
   <?php if(!$pfData[$kind]): ?><tr><td colspan="4" class="text-center">No items yet</td></tr><?php endif; ?>
  </tbody></table></div></div></div><?php endforeach; ?>
  <div class="card"><div class="card-body"><h4 class="card-title">Contact Messages</h4><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Date</th><th>Sender</th><th>Message</th><th>Read</th><th>Delete</th></tr></thead><tbody>
  <?php foreach($pfMessages as $msg): ?><tr><td><?= pf_h($msg['created_at']) ?></td><td><?= pf_h($msg['sender_name']) ?><br><?= pf_h($msg['sender_email']) ?></td><td style="white-space:normal;min-width:220px"><?= nl2br(pf_h($msg['message'])) ?></td><td><form method="post" class="pf-toggle-form"><input type="hidden" name="csrf" value="<?= pf_h($pfCsrf) ?>"><input type="hidden" name="action" value="message_read"><input type="hidden" name="id" value="<?= (int)$msg['id'] ?>"><label class="pf-switch-row"><input class="pf-check pf-auto" type="checkbox" name="enabled" value="1" <?= $msg['is_read']?'checked':'' ?>><span class="pf-switch"></span><b class="pf-status"><?= $msg['is_read']?'Read':'Unread' ?></b></label></form></td><td><form method="post" onsubmit="return confirm('Delete message?')"><input type="hidden" name="csrf" value="<?= pf_h($pfCsrf) ?>"><input type="hidden" name="action" value="message_delete"><input type="hidden" name="id" value="<?= (int)$msg['id'] ?>"><button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button></form></td></tr><?php endforeach; ?>
  <?php if(!$pfMessages): ?><tr><td colspan="5">No messages</td></tr><?php endif; ?></tbody></table></div></div></div>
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
.pf-admin .card{border:1px solid #e7eaf0;border-radius:12px;box-shadow:0 3px 14px #1420390a}.pf-admin .card-body{padding:24px}.pf-admin .pf-thumb{max-width:110px;max-height:85px;object-fit:contain;border:1px solid #ddd;border-radius:6px;padding:4px}.pf-admin label{font-weight:600}.pf-admin .pf-table td{vertical-align:middle}.pf-admin .pf-table input,.pf-admin .pf-table textarea{min-width:185px}.pf-admin .pf-actions{display:flex;align-items:center;gap:7px;white-space:nowrap}.pf-admin .pf-flags{display:flex;flex-wrap:wrap;gap:18px;margin:16px 0}.pf-admin .pf-switch-row{display:inline-flex;align-items:center;gap:8px;cursor:pointer;white-space:nowrap}.pf-admin .pf-check{position:absolute;opacity:0;width:1px;height:1px}.pf-admin .pf-switch{position:relative;display:inline-block;width:44px;height:24px;border-radius:50px;background:#adb5bd;flex-shrink:0;transition:.2s}.pf-admin .pf-switch:before{content:'';position:absolute;width:18px;height:18px;left:3px;top:3px;background:white;border-radius:50%;transition:.2s}.pf-admin .pf-check:checked+.pf-switch{background:#198754}.pf-admin .pf-check:checked+.pf-switch:before{transform:translateX(20px)}.pf-admin .pf-check:focus-visible+.pf-switch{outline:3px solid #7acc9a}.pf-admin .pf-status{color:#6c757d;font-size:12px}.pf-admin .pf-check:checked~.pf-status{color:#198754}.pf-admin .d-none{display:none!important}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
 document.querySelectorAll('.pf-admin .pf-check').forEach(function(el){el.addEventListener('change',function(){let label=el.closest('label').querySelector('.pf-status');if(label)label.textContent=el.closest('form').querySelector('input[name="action"]')?.value==='message_read'?(el.checked?'Read':'Unread'):(el.checked?'Active':'Inactive');});});
 document.querySelectorAll('.pf-admin .pf-auto').forEach(el=>el.addEventListener('change',()=>el.closest('form').requestSubmit()));
 function mode(id,edit){let f=document.getElementById(id);if(!f)return;f.querySelectorAll('input:not([type="hidden"]),textarea').forEach(x=>x.disabled=!edit);let cell=f.closest('tr');cell.querySelector('.pf-edit').classList.toggle('d-none',edit);cell.querySelector('.pf-update').classList.toggle('d-none',!edit);cell.querySelector('.pf-cancel').classList.toggle('d-none',!edit);}
 document.querySelectorAll('.pf-admin .pf-edit').forEach(x=>x.addEventListener('click',()=>mode(x.dataset.target,true)));
 document.querySelectorAll('.pf-admin .pf-cancel').forEach(x=>x.addEventListener('click',()=>{document.getElementById(x.dataset.target).reset();mode(x.dataset.target,false)}));
});
</script>
</body>

</html>

