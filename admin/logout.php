<?php
include("config.php");

session_unset();
session_destroy();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Tonmoy | Portfolio Admin Logout</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="images/fav.png" />

  <link rel="stylesheet" href="assets/css/all.min.css">

  <style>
    body{
      margin:0;
      padding:0;
      height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      font-family: Arial, Helvetica, sans-serif;
      background:#f5f6fa;
    }
    .logout-box{
      background:rgba(255,255,255,0.95);
      padding:40px;
      border-radius:18px;
      text-align:center;
      box-shadow:0 20px 50px rgba(0,0,0,.35);
      max-width:420px;
      width:100%;
    }
    .logout-box i{
      font-size:50px;
      color:#8b1538;
      margin-bottom:15px;
    }
    .logout-box h2{
      margin:10px 0;
      font-size:24px;
    }
    .logout-box p{
      color:#666;
      font-size:15px;
      margin-bottom:25px;
    }
    .logout-actions a{
      display:inline-block;
      padding:10px 18px;
      border-radius:8px;
      text-decoration:none;
      font-size:14px;
      margin:0 6px;
    }
    .btn-login{
      background:#8b1538;
      color:#fff;
    }
    .btn-home{
      border:1px solid #ccc;
      color:#333;
    }

    body{
      margin:0;
      padding:0;
      height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      font-family: Arial, Helvetica, sans-serif;
      background: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)),
                  url("images/logout_bg.jpg");
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
    }
  </style>
</head>

<body>

  <div class="logout-box">
    <i class="fa-solid fa-right-from-bracket"></i>
    <h2>You have been logged out</h2>
    <p>Your session has ended successfully.</p>

    <div class="logout-actions">
      <a href="login.php" class="btn-login">Login Again</a>
      <a href="../index.php" class="btn-home">Back to Home</a>
    </div>
  </div>

</body>
</html>