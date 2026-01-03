<?php require_once __DIR__ . '/inc/init.php'; ?>

<?php if (!is_logged_in()): ?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Hotel System</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="wrap">
  <div class="card">
    <h2 style="margin:0 0 6px">Hotel Operations & Reservation</h2>
    <p class="small">Login or create a new account.</p>
    <div class="row">
      <a class="btn" href="login.php">Login</a>
      <a class="btn ghost" href="signup.php">Sign up</a>
    </div>
  </div>
</div>
</body>
</html>
<?php exit; endif; ?>

<?php
$role = current_user()['role'];
if ($role === 'admin') header("Location: crud.php?table=room");
elseif ($role === 'employee') header("Location: crud.php?table=reservation");
else header("Location: crud.php?table=reservation");
exit;
