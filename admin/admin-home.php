<?php
// ADMIN-HOME.PHP: put this PHP block at the very top, before <!DOCTYPE html>.
require_once __DIR__ . '/config.php'; // your existing login/session config
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Assumes admin-home.php is inside /admin/ and public index.php is one directory above.

// Use the existing MySQLi connection from config.php. No extra DB file.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function phEsc($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function phQuery(mysqli $conn, string $sql, array $params = []): mysqli_result|bool {
    $stmt = $conn->prepare($sql);
    try {
        if ($params) {
            $values = array_values($params);
            $types = '';
            foreach ($values as $v) $types .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
            $stmt->bind_param($types, ...$values);
        }
        $stmt->execute();
        if ($stmt->field_count > 0) {
            $result = $stmt->get_result();
            return $result;
        }
        return true;
    } finally { $stmt->close(); }
}
function phSetting(mysqli $conn): array {
    return phQuery($conn, 'SELECT * FROM portfolio_home_settings WHERE id=1')->fetch_assoc() ?: [];
}

$db = $conn;
if (empty($_SESSION['home_csrf'])) $_SESSION['home_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['home_csrf'];
$homeFlash = $_SESSION['home_flash'] ?? '';
unset($_SESSION['home_flash']);

function homeValidURL(string $url, bool $allowMail = false): bool {
    if ($url === '' || $url === '#') return true;
    if (str_starts_with($url, '//')) return false;
    if (preg_match('~^(https?://)~i', $url)) return true;
    if ($allowMail && preg_match('~^mailto:[^\s@]+@[^\s@]+\.[^\s@]+$~i', $url)) return true;
    return (bool)preg_match('~^(?![a-z][a-z0-9+.-]*:)[a-zA-Z0-9_./?#=&%+-]+$~i', $url);
}
function homeSaveImage(string $field, string $old): string {
    if (empty($_FILES[$field]['name'])) return $old;
    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Image upload failed.');
    if ($_FILES[$field]['size'] > 5 * 1024 * 1024) throw new RuntimeException('Maximum image size is 5 MB.');
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    $ext = ['image/jpeg'=>'jpg', 'image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$type] ?? null;
    if (!$ext) throw new RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.');
    $relative = 'assets/uploads/home/' . bin2hex(random_bytes(16)) . '.' . $ext;
    $path = dirname(__DIR__) . '/' . $relative;
    if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0755, true) && !is_dir(dirname($path))) throw new RuntimeException('Upload folder is not writable.');
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $path)) throw new RuntimeException('Could not save image.');
    return $relative;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Security token mismatch. Reload and retry.');
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'settings') {
            $allowed = ['page_title','meta_description','meta_keywords','hero_alt','intro_name','contact_button','contact_title','contact_description','marquee_email'];
            $values = [];
            foreach ($allowed as $key) $values[$key] = trim((string)($_POST[$key] ?? ''));
            if (!$values['intro_name'] || !filter_var($values['marquee_email'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a name and valid email.');
            $old = phSetting($db);
            $values['logo_path'] = homeSaveImage('logo_file', (string)($old['logo_path'] ?? ''));
            $values['hero_path'] = homeSaveImage('hero_file', (string)($old['hero_path'] ?? ''));
            foreach (['show_logo','show_hero','show_navigation','show_social','show_marquee','show_contact'] as $key) $values[$key] = !empty($_POST[$key]) ? 1 : 0;
            $sql = 'UPDATE portfolio_home_settings SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($values))) . ' WHERE id = 1';
            phQuery($db, $sql, array_values($values));
        } elseif ($action === 'nav_save') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $url = trim((string)($_POST['url'] ?? ''));
            if (!$id || !homeValidURL($url)) throw new RuntimeException('Invalid navigation item or URL.');
            phQuery($db, 'UPDATE portfolio_home_nav SET label=?, description=?, url=? WHERE id=?', [
                substr(trim((string)($_POST['label'] ?? '')),0,80), substr(trim((string)($_POST['description'] ?? '')),0,255), $url, $id
            ]);
        } elseif ($action === 'social_save') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $url = trim((string)($_POST['url'] ?? ''));
            if (!$id || !homeValidURL($url, true)) throw new RuntimeException('Invalid social item or URL.');
            phQuery($db, 'UPDATE portfolio_home_social SET label=?,url=? WHERE id=?', [substr(trim((string)($_POST['label'] ?? '')),0,60), $url, $id]);
        } elseif ($action === 'toggle') {
            $table = ['nav'=>'portfolio_home_nav','social'=>'portfolio_home_social'][$_POST['group'] ?? ''] ?? null;
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$table || !$id) throw new RuntimeException('Invalid status request.');
            phQuery($db, "UPDATE $table SET is_active = ? WHERE id = ?", [!empty($_POST['enabled']) ? 1 : 0, $id]);
        } elseif ($action === 'section_toggle') {
            $key = (string)($_POST['field'] ?? '');
            if (!in_array($key, ['show_logo','show_hero','show_navigation','show_social','show_marquee','show_contact'], true)) throw new RuntimeException('Invalid section.');
            phQuery($db, "UPDATE portfolio_home_settings SET $key=? WHERE id=1", [!empty($_POST['enabled']) ? 1 : 0]);
        } elseif ($action === 'message_read') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Invalid message.');
            phQuery($db, 'UPDATE portfolio_home_messages SET is_read=? WHERE id=?', [!empty($_POST['enabled']) ? 1 : 0,$id]);
        } elseif ($action === 'message_delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Invalid message.');
            phQuery($db, 'DELETE FROM portfolio_home_messages WHERE id=?', [$id]);
        } else throw new RuntimeException('Unknown action.');
        $_SESSION['home_flash'] = 'Saved successfully.';
    } catch (Throwable $e) {
        $_SESSION['home_flash'] = 'Error: ' . $e->getMessage();
    }
    header('Location: admin-home.php'); exit;
}
$home = phSetting($db);
$navRows = phQuery($db, 'SELECT * FROM portfolio_home_nav ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$socialRows = phQuery($db, 'SELECT * FROM portfolio_home_social ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$msgRows = phQuery($db, 'SELECT * FROM portfolio_home_messages ORDER BY created_at DESC,id DESC LIMIT 100')->fetch_all(MYSQLI_ASSOC);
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
<!-- ADMIN-HOME: paste inside <div class="content-wrapper"> -->
<div class="home-admin">
  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div><h3 class="mb-1">Home Page Management</h3><p class="text-muted mb-0">Control every section of your public home page.</p></div>
    <a href="../index.php" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Website</a>
  </div>
  <?php if ($homeFlash): ?><div class="alert <?= str_starts_with($homeFlash,'Error:')?'alert-danger':'alert-success' ?>"><?= phEsc($homeFlash) ?></div><?php endif; ?>

  <div class="card mb-4"><div class="card-body">
    <h4 class="card-title mb-3">General Settings, Branding & Contact</h4>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= phEsc($csrf) ?>"><input type="hidden" name="action" value="settings">
      <div class="row">
        <?php foreach (['page_title'=>'Page Title','meta_description'=>'Meta Description','meta_keywords'=>'Meta Keywords','intro_name'=>'Hero Name / Main Heading','hero_alt'=>'Hero Image Alt Text','contact_button'=>'Contact Button Text','contact_title'=>'Contact Modal Heading','marquee_email'=>'Email Marquee'] as $key=>$label): ?>
          <div class="col-md-6 mb-3"><label class="form-label fw-bold"><?= phEsc($label) ?></label><input class="form-control" name="<?= phEsc($key) ?>" value="<?= phEsc($home[$key] ?? '') ?>" required maxlength="<?= $key==='marquee_email'?'190':'500' ?>"></div>
        <?php endforeach; ?>
        <div class="col-12 mb-3"><label class="form-label fw-bold">Contact Modal Description</label><textarea class="form-control" name="contact_description" rows="3"><?= phEsc($home['contact_description'] ?? '') ?></textarea></div>
        <div class="col-md-6 mb-3"><label class="form-label fw-bold d-block">Logo (JPG, PNG, WEBP, GIF)</label><?php if (!empty($home['logo_path'])): ?><img class="home-preview" src="../<?= phEsc($home['logo_path']) ?>" alt="Current logo"><?php endif; ?><input class="form-control" type="file" name="logo_file" accept="image/png,image/jpeg,image/webp,image/gif"><small class="text-muted">Keep empty to retain existing file. Current: <?= phEsc($home['logo_path'] ?? '') ?></small></div>
        <div class="col-md-6 mb-3"><label class="form-label fw-bold d-block">Hero Image</label><?php if (!empty($home['hero_path'])): ?><img class="home-preview" src="../<?= phEsc($home['hero_path']) ?>" alt="Current hero"><?php endif; ?><input class="form-control" type="file" name="hero_file" accept="image/png,image/jpeg,image/webp,image/gif"><small class="text-muted">Keep empty to retain existing file. Current: <?= phEsc($home['hero_path'] ?? '') ?></small></div>
      </div>
      <h5 class="mt-2">Section Visibility</h5>
      <div class="d-flex flex-wrap gap-3 mb-4">
      <?php foreach (['show_logo'=>'Logo','show_hero'=>'Hero Image','show_navigation'=>'Navigation','show_social'=>'Social Links','show_marquee'=>'Email Marquee','show_contact'=>'Contact Modal & Button'] as $key=>$label): ?>
        <label class="home-switch-row"><span><?= phEsc($label) ?></span><input class="home-check" type="checkbox" name="<?= phEsc($key) ?>" value="1" <?= !empty($home[$key])?'checked':'' ?>><span class="home-switch"></span><b class="switch-label"><?= !empty($home[$key])?'Active':'Inactive' ?></b></label>
      <?php endforeach; ?>
      </div>
      <button class="btn btn-success" type="submit"><i class="fa-solid fa-floppy-disk"></i> Update Settings</button>
      <button class="btn btn-outline-secondary" type="reset"><i class="fa-solid fa-xmark"></i> Cancel</button>
    </form>
  </div></div>

  <div class="card mb-4"><div class="card-body"><h4 class="card-title">Navigation Cards</h4><p class="text-muted">Edit each card and toggle its visibility.</p>
    <div class="table-responsive"><table class="table table-bordered home-table"><thead><tr><th>Page</th><th>Label / Description / Link</th><th>Status</th><th>Actions</th></tr></thead><tbody>
      <?php foreach ($navRows as $row): ?><tr>
        <td><strong><?= phEsc(ucfirst($row['nav_key'])) ?></strong></td>
        <td><form id="nav-<?= (int)$row['id'] ?>" method="post" class="home-edit-form"><input type="hidden" name="csrf" value="<?= phEsc($csrf) ?>"><input type="hidden" name="action" value="nav_save"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
          <input class="form-control mb-2" name="label" value="<?= phEsc($row['label']) ?>" maxlength="80" required disabled placeholder="Label">
          <input class="form-control mb-2" name="description" value="<?= phEsc($row['description']) ?>" maxlength="255" disabled placeholder="Description">
          <input class="form-control" name="url" value="<?= phEsc($row['url']) ?>" maxlength="255" required disabled placeholder="Page URL"></form></td>
        <td><form method="post" class="home-toggle-form"><input type="hidden" name="csrf" value="<?= phEsc($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="nav"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="home-switch-row"><input type="checkbox" name="enabled" class="home-check auto-toggle" value="1" <?= $row['is_active']?'checked':'' ?>><span class="home-switch"></span><b class="switch-label"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td>
        <td><div class="home-actions"><button type="button" class="btn btn-sm btn-outline-primary home-edit" data-form="nav-<?= (int)$row['id'] ?>" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button type="submit" form="nav-<?= (int)$row['id'] ?>" class="btn btn-sm btn-success home-update d-none" title="Update"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-sm btn-outline-secondary home-cancel d-none" data-form="nav-<?= (int)$row['id'] ?>" title="Cancel"><i class="fa-solid fa-xmark"></i></button></div></td>
      </tr><?php endforeach; ?></tbody></table></div>
  </div></div>

  <div class="card mb-4"><div class="card-body"><h4 class="card-title">Social Media Links</h4>
    <div class="table-responsive"><table class="table table-bordered home-table"><thead><tr><th>Platform</th><th>Label / URL</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($socialRows as $row): ?><tr><td><i class="fa-solid fa-link"></i> <?= phEsc(ucfirst($row['social_key'])) ?></td>
      <td><form id="social-<?= (int)$row['id'] ?>" class="home-edit-form" method="post"><input type="hidden" name="csrf" value="<?= phEsc($csrf) ?>"><input type="hidden" name="action" value="social_save"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input class="form-control mb-2" name="label" value="<?= phEsc($row['label']) ?>" maxlength="60" required disabled><input class="form-control" name="url" value="<?= phEsc($row['url']) ?>" maxlength="500" required disabled></form></td>
      <td><form method="post" class="home-toggle-form"><input type="hidden" name="csrf" value="<?= phEsc($csrf) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="group" value="social"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><label class="home-switch-row"><input type="checkbox" name="enabled" class="home-check auto-toggle" value="1" <?= $row['is_active']?'checked':'' ?>><span class="home-switch"></span><b class="switch-label"><?= $row['is_active']?'Active':'Inactive' ?></b></label></form></td>
      <td><div class="home-actions"><button type="button" class="btn btn-sm btn-outline-primary home-edit" data-form="social-<?= (int)$row['id'] ?>" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button type="submit" form="social-<?= (int)$row['id'] ?>" class="btn btn-sm btn-success home-update d-none" title="Update"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-sm btn-outline-secondary home-cancel d-none" data-form="social-<?= (int)$row['id'] ?>" title="Cancel"><i class="fa-solid fa-xmark"></i></button></div></td>
    </tr><?php endforeach; ?></tbody></table></div>
  </div></div>

  <div class="card"><div class="card-body"><h4 class="card-title">Contact Messages (Latest 100)</h4>
    <div class="table-responsive"><table class="table table-bordered home-table"><thead><tr><th>Date</th><th>Sender</th><th>Message</th><th>Read / Unread</th><th>Delete</th></tr></thead><tbody>
    <?php foreach ($msgRows as $msg): ?><tr><td><?= phEsc($msg['created_at']) ?></td><td><strong><?= phEsc($msg['name']) ?></strong><br><a href="mailto:<?= phEsc($msg['email']) ?>"><?= phEsc($msg['email']) ?></a></td><td style="min-width:220px;white-space:normal;overflow-wrap:anywhere"><?= nl2br(phEsc($msg['message'])) ?></td><td><form class="home-toggle-form" method="post"><input type="hidden" name="csrf" value="<?= phEsc($csrf) ?>"><input type="hidden" name="action" value="message_read"><input type="hidden" name="id" value="<?= (int)$msg['id'] ?>"><label class="home-switch-row"><input class="home-check auto-toggle" type="checkbox" name="enabled" value="1" <?= $msg['is_read']?'checked':'' ?>><span class="home-switch"></span><b class="switch-label"><?= $msg['is_read']?'Read':'Unread' ?></b></label></form></td><td><form method="post" onsubmit="return confirm('Delete this message permanently?')"><input type="hidden" name="csrf" value="<?= phEsc($csrf) ?>"><input type="hidden" name="action" value="message_delete"><input type="hidden" name="id" value="<?= (int)$msg['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form></td></tr><?php endforeach; ?>
    <?php if (!$msgRows): ?><tr><td colspan="5" class="text-center text-muted">No messages yet.</td></tr><?php endif; ?></tbody></table></div>
  </div></div>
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

<!-- ADMIN-HOME: paste near closing </body>, after existing JS files -->
<style>
.home-admin .card{border:1px solid #e7eaf0;border-radius:12px;box-shadow:0 3px 14px rgba(20,30,55,.04)}
.home-admin .card-body{padding:24px}.home-admin .home-preview{display:block;max-width:150px;max-height:100px;object-fit:contain;margin:8px 0;background:#f6f7f9;border:1px solid #dee2e6;border-radius:6px}
.home-admin .home-table td{vertical-align:middle}.home-admin .home-table input.form-control{min-width:180px}.home-admin .home-actions{display:flex;align-items:center;gap:7px;white-space:nowrap}.home-admin .home-actions .btn{min-width:36px}
.home-admin .home-switch-row{display:inline-flex;align-items:center;gap:9px;white-space:nowrap;cursor:pointer;margin:4px 0}.home-admin .home-check{position:absolute;opacity:0;width:1px;height:1px}.home-admin .home-switch{position:relative;width:42px;height:23px;flex-shrink:0;background:#adb5bd;border-radius:50px;transition:background .15s}.home-admin .home-switch:before{content:"";position:absolute;top:3px;left:3px;width:17px;height:17px;border-radius:50%;background:#fff;transition:transform .15s;box-shadow:0 1px 3px #7776}.home-admin .home-check:checked+.home-switch{background:#198754}.home-admin .home-check:checked+.home-switch:before{transform:translateX(19px)}.home-admin .home-check:focus-visible+.home-switch{outline:3px solid #7ac59c;outline-offset:3px}.home-admin .switch-label{font-size:12px;color:#6c757d}.home-admin .home-check:checked~.switch-label{color:#198754}.home-admin .d-none{display:none!important}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('.home-admin .auto-toggle').forEach(el=>el.addEventListener('change',()=>el.closest('form').requestSubmit()));
  document.querySelectorAll('.home-admin .home-check').forEach(el=>el.addEventListener('change',()=>{const label=el.closest('label').querySelector('.switch-label');if(label)label.textContent=el.name==='enabled' && el.closest('form').querySelector('[name="action"]')?.value==='message_read' ? (el.checked?'Read':'Unread'):(el.checked?'Active':'Inactive');}));
  function state(formId, editing){const form=document.getElementById(formId);if(!form)return;form.querySelectorAll('input:not([type="hidden"])').forEach(x=>x.disabled=!editing);const buttons=form.closest('tr').querySelector('.home-actions');buttons.querySelector('.home-edit').classList.toggle('d-none',editing);buttons.querySelector('.home-update').classList.toggle('d-none',!editing);buttons.querySelector('.home-cancel').classList.toggle('d-none',!editing);}
  document.querySelectorAll('.home-admin .home-edit').forEach(btn=>btn.addEventListener('click',()=>state(btn.dataset.form,true)));
  document.querySelectorAll('.home-admin .home-cancel').forEach(btn=>btn.addEventListener('click',()=>{document.getElementById(btn.dataset.form).reset();state(btn.dataset.form,false)}));
});
</script>

  </body>

</html>

