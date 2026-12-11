<?php
include("config.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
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

    <!-- Page Title -->
    <div class="row">
      <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h4 class="font-weight-bold mb-0">
              Md. Ismail Hossen | Portfolio Dashboard
            </h4>
          </div>
        </div>
      </div>
    </div>

    <!-- Portfolio Statistics -->
    <div class="row">

      <!-- Total Projects -->
      <div class="col-md-3 grid-margin stretch-card">
        <div class="card">
          <div class="card-body">
            <p class="card-title text-md-center text-xl-left">
              Portfolio Projects
            </p>

            <div class="d-flex flex-wrap justify-content-between justify-content-md-center justify-content-xl-between align-items-center">
              <h3 class="mb-0 mb-md-2 mb-xl-0 order-md-1 order-xl-0">
                20
              </h3>

              <i class="ti-layout-grid2 icon-md text-muted mb-0 mb-md-3 mb-xl-0"></i>
            </div>

            <p class="mb-0 mt-2 text-success">
              Web Development
              <span class="text-black ms-1">
                <small>(Portfolio Projects)</small>
              </span>
            </p>
          </div>
        </div>
      </div>

      <!-- Technologies -->
      <div class="col-md-3 grid-margin stretch-card">
        <div class="card">
          <div class="card-body">
            <p class="card-title text-md-center text-xl-left">
              Technologies &amp; Tools
            </p>

            <div class="d-flex flex-wrap justify-content-between justify-content-md-center justify-content-xl-between align-items-center">
              <h3 class="mb-0 mb-md-2 mb-xl-0 order-md-1 order-xl-0">
                7
              </h3>

              <i class="ti-settings icon-md text-muted mb-0 mb-md-3 mb-xl-0"></i>
            </div>

            <p class="mb-0 mt-2 text-success">
              Development Skills
              <span class="text-black ms-1">
                <small>(Technical Expertise)</small>
              </span>
            </p>
          </div>
        </div>
      </div>

      <!-- Completed Projects -->
      <div class="col-md-3 grid-margin stretch-card">
        <div class="card">
          <div class="card-body">
            <p class="card-title text-md-center text-xl-left">
              Completed Projects
            </p>

            <div class="d-flex flex-wrap justify-content-between justify-content-md-center justify-content-xl-between align-items-center">
              <h3 class="mb-0 mb-md-2 mb-xl-0 order-md-1 order-xl-0">
                15
              </h3>

              <i class="ti-check-box icon-md text-muted mb-0 mb-md-3 mb-xl-0"></i>
            </div>

            <p class="mb-0 mt-2 text-success">
              Project Delivery
              <span class="text-black ms-1">
                <small>(Completed Works)</small>
              </span>
            </p>
          </div>
        </div>
      </div>

      <!-- Client Projects -->
      <div class="col-md-3 grid-margin stretch-card">
        <div class="card">
          <div class="card-body">
            <p class="card-title text-md-center text-xl-left">
              Client &amp; Professional Projects
            </p>

            <div class="d-flex flex-wrap justify-content-between justify-content-md-center justify-content-xl-between align-items-center">
              <h3 class="mb-0 mb-md-2 mb-xl-0 order-md-1 order-xl-0">
                8
              </h3>

              <i class="ti-briefcase icon-md text-muted mb-0 mb-md-3 mb-xl-0"></i>
            </div>

            <p class="mb-0 mt-2 text-success">
              Professional Work
              <span class="text-black ms-1">
                <small>(Client Projects)</small>
              </span>
            </p>
          </div>
        </div>
      </div>

    </div>

    <!-- Portfolio Overview -->
    <div class="row">
      <div class="col-md-12 grid-margin stretch-card">

        <div class="card position-relative">
          <div class="card-body">

            <p class="card-title">
              Md. Ismail Hossen | Development Portfolio Overview
            </p>

            <div class="row">

              <!-- Featured Projects -->
              <div class="col-md-12 col-xl-3 d-flex flex-column justify-content-center">
                <div class="ml-xl-4">

                  <h1>20</h1>

                  <h3 class="font-weight-light mb-xl-4">
                    Featured Web Projects
                  </h3>

                  <p class="text-muted mb-2 mb-xl-0">
                    Explore my web development portfolio featuring responsive
                    websites, modern user interfaces, dynamic web applications,
                    and creative digital solutions. I focus on building
                    professional websites using HTML, CSS, JavaScript,
                    Bootstrap, PHP, and MySQL.
                  </p>

                </div>
              </div>

              <!-- Chart -->
              <div class="col-md-12 col-xl-9">
                <div class="row">

                  <div class="col-md-6 mt-3 col-xl-5">

                    <div class="chartjs-size-monitor">
                      <div class="chartjs-size-monitor-expand">
                        <div></div>
                      </div>

                      <div class="chartjs-size-monitor-shrink">
                        <div></div>
                      </div>
                    </div>

                    <canvas
                      id="north-america-chart"
                      width="608"
                      height="304"
                      style="display:block;height:152px;width:304px;"
                      class="chartjs-render-monitor">
                    </canvas>

                    <!-- Portfolio Chart Legend -->
                    <div id="north-america-legend">
                      <div class="report-chart">

                        <!-- Frontend Development -->
                        <div class="d-flex justify-content-between mx-4 mx-xl-5 mt-3">
                          <div class="d-flex align-items-center">

                            <div
                              class="me-3"
                              style="width:20px;height:20px;border-radius:50%;background-color:#71c016;">
                            </div>

                            <p class="mb-0">
                              Frontend Development
                            </p>

                          </div>

                          <p class="mb-0">12</p>
                        </div>

                        <!-- Backend Development -->
                        <div class="d-flex justify-content-between mx-4 mx-xl-5 mt-3">
                          <div class="d-flex align-items-center">

                            <div
                              class="me-3"
                              style="width:20px;height:20px;border-radius:50%;background-color:#8caaff;">
                            </div>

                            <p class="mb-0">
                              Backend Development
                            </p>

                          </div>

                          <p class="mb-0">5</p>
                        </div>

                        <!-- Full Stack Development -->
                        <div class="d-flex justify-content-between mx-4 mx-xl-5 mt-3">
                          <div class="d-flex align-items-center">

                            <div
                              class="me-3"
                              style="width:20px;height:20px;border-radius:50%;background-color:#248afd;">
                            </div>

                            <p class="mb-0">
                              Full-Stack Development
                            </p>

                          </div>

                          <p class="mb-0">3</p>
                        </div>

                      </div>
                    </div>

                  </div>

                  <!-- Skills & Technologies -->
                  <div class="col-md-6 col-xl-7">

                    <div class="table-responsive mb-3 mb-md-0">
                      <table class="table table-borderless report-table">
                        <tbody>

                          <!-- HTML & CSS -->
                          <tr>
                            <td class="text-muted">HTML5 &amp; CSS3</td>

                            <td class="w-100 px-0">
                              <div class="progress progress-md mx-4">
                                <div
                                  class="progress-bar bg-primary"
                                  role="progressbar"
                                  style="width:90%"
                                  aria-valuenow="90"
                                  aria-valuemin="0"
                                  aria-valuemax="100">
                                </div>
                              </div>
                            </td>

                            <td>
                              <h5 class="font-weight-bold mb-0">90%</h5>
                            </td>
                          </tr>

                          <!-- JavaScript -->
                          <tr>
                            <td class="text-muted">JavaScript</td>

                            <td class="w-100 px-0">
                              <div class="progress progress-md mx-4">
                                <div
                                  class="progress-bar bg-primary"
                                  role="progressbar"
                                  style="width:80%"
                                  aria-valuenow="80"
                                  aria-valuemin="0"
                                  aria-valuemax="100">
                                </div>
                              </div>
                            </td>

                            <td>
                              <h5 class="font-weight-bold mb-0">80%</h5>
                            </td>
                          </tr>

                          <!-- PHP & MySQL -->
                          <tr>
                            <td class="text-muted">PHP &amp; MySQL</td>

                            <td class="w-100 px-0">
                              <div class="progress progress-md mx-4">
                                <div
                                  class="progress-bar bg-primary"
                                  role="progressbar"
                                  style="width:75%"
                                  aria-valuenow="75"
                                  aria-valuemin="0"
                                  aria-valuemax="100">
                                </div>
                              </div>
                            </td>

                            <td>
                              <h5 class="font-weight-bold mb-0">75%</h5>
                            </td>
                          </tr>

                          <!-- Bootstrap -->
                          <tr>
                            <td class="text-muted">Bootstrap</td>

                            <td class="w-100 px-0">
                              <div class="progress progress-md mx-4">
                                <div
                                  class="progress-bar bg-primary"
                                  role="progressbar"
                                  style="width:85%"
                                  aria-valuenow="85"
                                  aria-valuemin="0"
                                  aria-valuemax="100">
                                </div>
                              </div>
                            </td>

                            <td>
                              <h5 class="font-weight-bold mb-0">85%</h5>
                            </td>
                          </tr>

                          <!-- UI/UX Design -->
                          <tr>
                            <td class="text-muted">UI/UX Design</td>

                            <td class="w-100 px-0">
                              <div class="progress progress-md mx-4">
                                <div
                                  class="progress-bar bg-primary"
                                  role="progressbar"
                                  style="width:70%"
                                  aria-valuenow="70"
                                  aria-valuemin="0"
                                  aria-valuemax="100">
                                </div>
                              </div>
                            </td>

                            <td>
                              <h5 class="font-weight-bold mb-0">70%</h5>
                            </td>
                          </tr>

                          <!-- Responsive Web Design -->
                          <tr>
                            <td class="text-muted">Responsive Web Design</td>

                            <td class="w-100 px-0">
                              <div class="progress progress-md mx-4">
                                <div
                                  class="progress-bar bg-primary"
                                  role="progressbar"
                                  style="width:90%"
                                  aria-valuenow="90"
                                  aria-valuemin="0"
                                  aria-valuemax="100">
                                </div>
                              </div>
                            </td>

                            <td>
                              <h5 class="font-weight-bold mb-0">90%</h5>
                            </td>
                          </tr>

                        </tbody>
                      </table>
                    </div>

                  </div>

                </div>
              </div>

            </div>

          </div>
        </div>

      </div>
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

  </body>

</html>

