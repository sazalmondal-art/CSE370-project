<?php
require_once __DIR__ . '/inc/init.php';

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nid  = trim($_POST['nid'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($nid === '' || $pass === '') {
        $flash = ['type'=>'bad','msg'=>'Enter NID and Password.'];
    } else {
        $conn = db();
        $st = $conn->prepare("SELECT user_id,user_name,nid,password_hash,role FROM users WHERE nid=?");
        $st->bind_param("s", $nid);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();

        if (!$u || !password_verify($pass, $u['password_hash'])) {
            $flash = ['type'=>'bad','msg'=>'Invalid login.'];
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => (int)$u['user_id'],
                'user_name' => $u['user_name'],
                'role' => $u['role'],
                'nid' => $u['nid'],
            ];
            header("Location: index.php");
            exit;
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Login</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="wrap">
  <div class="card" style="max-width:520px">
    <h2 style="margin:0 0 6px">Login</h2>
    <div class="small">Use your NID and password.</div>

    <?php if ($flash): ?>
      <div class="flash <?=h($flash['type'])?>"><?=h($flash['msg'])?></div>
    <?php endif; ?>

    <form method="post">
      <label>NID</label>
      <input name="nid" required>
      <label>Password</label>
      <input type="password" name="password" required>

      <div class="row" style="margin-top:14px">
        <button class="btn">Login</button>
        <a class="btn ghost" href="signup.php">Create account</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
