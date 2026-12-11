<?php
include("config.php");

$message = "";

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $message = "All fields are required!";
    } elseif ($password != $confirm_password) {
        $message = "Password and Confirm Password do not match!";
    } else {
        $check_email = "SELECT * FROM admins WHERE email='$email'";
        $check_result = mysqli_query($conn, $check_email);

        if (mysqli_num_rows($check_result) > 0) {
            $message = "This email is already registered!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $insert_query = "INSERT INTO admins (username, email, password) 
                             VALUES ('$username', '$email', '$hashed_password')";

            if (mysqli_query($conn, $insert_query)) {
                $message = "Registration successful! You can login now.";
            } else {
                $message = "Something went wrong!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Tonmoy | Portfolio Admin Register</title>
  <link rel="stylesheet" href="vendors/ti-icons/css/themify-icons.css">
  <link rel="stylesheet" href="vendors/base/vendor.bundle.base.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="shortcut icon" href="images/fav.png" />
  <link rel="stylesheet" href="assets/css/all.min.css">

  <style>
  .content-wrapper{
  min-height:100vh;
  background: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)),
                url("images/logout_bg.jpg") !important;
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  }
  </style>
</head>

<body>
  <div class="container-scroller">
    <div class="container-fluid page-body-wrapper full-page-wrapper">
      <div class="content-wrapper d-flex align-items-center auth px-0">
        <div class="row w-100 mx-0">
          <div class="col-lg-4 mx-auto">
            <div class="auth-form-light text-left py-5 px-4 px-sm-5">
              <div class="brand-logo">
                <img src="images/logo.png" alt="logo">
              </div>
              <h4><i class="fa-solid fa-user-gear me-2"></i>Hello, Admin!</h4>
              <h6 class="font-weight-light">Let’s get your account ready—just a few quick steps.</h6>

              <?php if (!empty($message)) { ?>
                <div class="alert alert-info mt-3"><?php echo $message; ?></div>
              <?php } ?>

              <form class="pt-3" method="POST" action="">
                <div class="form-group">
                  <input type="text" class="form-control form-control-lg" name="username" placeholder="Username">
                </div>

                <div class="form-group">
                  <input type="email" class="form-control form-control-lg" name="email" placeholder="Email">
                </div>
                
                <div class="form-group">
                  <input type="password" class="form-control form-control-lg" name="password" placeholder="Password">
                </div>

                <div class="form-group">
                  <input type="password" class="form-control form-control-lg" name="confirm_password" placeholder="Confirm Password">
                </div>

                <div class="mt-3">
                  <button type="submit" name="register" class="btn btn-block btn-primary btn-lg font-weight-medium auth-form-btn">
                    SIGN UP
                  </button>
                </div>

                <div class="text-center mt-4 font-weight-light">
                  Already have an account? <a href="login.php" class="text-primary">Login</a>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="vendors/base/vendor.bundle.base.js"></script>
  <script src="js/off-canvas.js"></script>
  <script src="js/hoverable-collapse.js"></script>
  <script src="js/template.js"></script>
  <script src="js/todolist.js"></script>
</body>
</html>