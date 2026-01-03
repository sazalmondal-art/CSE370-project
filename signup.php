<?php
require_once __DIR__ . '/inc/init.php';

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? 'customer'; // customer / employee / admin
    if (!in_array($type, ['customer','employee','admin'], true)) $type = 'customer';

    $user_name = trim($_POST['user_name'] ?? '');
    $nid       = trim($_POST['nid'] ?? '');
    $pass      = $_POST['password'] ?? '';
    $pass2     = $_POST['password2'] ?? '';

    if ($user_name === '' || $nid === '' || $pass === '') {
        $flash = ['type'=>'bad','msg'=>'Please fill all required fields.'];
    } elseif ($pass !== $pass2) {
        $flash = ['type'=>'bad','msg'=>'Passwords do not match.'];
    } else {
        $conn = db();

        // check NID unique
        $st = $conn->prepare("SELECT 1 FROM users WHERE nid=?");
        $st->bind_param("s", $nid);
        $st->execute();

        if ($st->get_result()->fetch_row()) {
            $flash = ['type'=>'bad','msg'=>'This NID already exists. Use another.'];
        } else {
            $new_id = next_id('users');
            $hash   = password_hash($pass, PASSWORD_DEFAULT);

            $role = $type; // customer / employee / admin

            $conn->begin_transaction();
            try {
                // 1) users
                $st = $conn->prepare("INSERT INTO users (user_id,user_name,nid,password_hash,role) VALUES (?,?,?,?,?)");
                $st->bind_param("issss", $new_id, $user_name, $nid, $hash, $role);
                $st->execute();

                // 2) customer child
                if ($type === 'customer') {
                    $email   = trim($_POST['email'] ?? '');
                    $phone   = trim($_POST['phone'] ?? '');
                    $address = trim($_POST['address'] ?? '');

                    $st = $conn->prepare("INSERT INTO customer (customer_id,email,phone,address) VALUES (?,?,?,?)");
                    $st->bind_param("isss", $new_id, $email, $phone, $address);
                    $st->execute();
                }

                // 3) employee child (for employee + admin)
                if ($type === 'employee' || $type === 'admin') {
                    $job_role  = trim($_POST['job_role'] ?? '');
                    $phone_no  = trim($_POST['phone_no'] ?? '');
                    $hire_date = trim($_POST['hire_date'] ?? '');
                    $status    = trim($_POST['status'] ?? 'active');

                    $st = $conn->prepare("INSERT INTO employee (emp_id,job_role,phone_no,hire_date,status) VALUES (?,?,?,?,?)");
                    $st->bind_param("issss", $new_id, $job_role, $phone_no, $hire_date, $status);
                    $st->execute();
                }

                // 4) administrator child (only for admin)
                if ($type === 'admin') {
                    $admin_username = trim($_POST['admin_username'] ?? '');
                    if ($admin_username === '') $admin_username = "admin_" . $new_id;

                    $st = $conn->prepare("INSERT INTO administrator (admin_id,username) VALUES (?,?)");
                    $st->bind_param("is", $new_id, $admin_username);
                    $st->execute();
                }

                $conn->commit();

                // auto login
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'user_id' => $new_id,
                    'user_name' => $user_name,
                    'role' => $role,
                    'nid' => $nid
                ];
                header("Location: index.php");
                exit;

            } catch (Throwable $e) {
                $conn->rollback();
                $flash = ['type'=>'bad','msg'=>"Signup failed: ".$e->getMessage()];
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Sign up</title>
  <link rel="stylesheet" href="assets/style.css">
  <script>
    function toggleFields(){
      const t = document.getElementById('type').value;
      document.getElementById('customer_fields').style.display = (t==='customer') ? 'block' : 'none';
      document.getElementById('employee_fields').style.display = (t==='employee' || t==='admin') ? 'block' : 'none';
      document.getElementById('admin_fields').style.display    = (t==='admin') ? 'block' : 'none';
    }
    window.addEventListener('DOMContentLoaded', toggleFields);
  </script>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h2 style="margin:0 0 6px">Create Account</h2>
    <div class="small">Anyone can signup as Customer / Employee / Admin.</div>

    <?php if ($flash): ?>
      <div class="flash <?=h($flash['type'])?>"><?=h($flash['msg'])?></div>
    <?php endif; ?>

    <form method="post">
      <div class="row">
        <div class="field">
          <label>Account Type</label>
          <select id="type" name="type" onchange="toggleFields()">
            <option value="customer">customer</option>
            <option value="employee">employee</option>
            <option value="admin">admin</option>
          </select>
        </div>
        <div class="field">
          <label>Name</label>
          <input name="user_name" required>
        </div>
        <div class="field">
          <label>NID (Login ID)</label>
          <input name="nid" required>
        </div>
      </div>

      <div class="row">
        <div class="field">
          <label>Password</label>
          <input type="password" name="password" required>
        </div>
        <div class="field">
          <label>Confirm Password</label>
          <input type="password" name="password2" required>
        </div>
      </div>

      <div id="customer_fields">
        <hr>
        <h3 style="margin:0 0 6px">Customer Info</h3>
        <div class="row">
          <div class="field"><label>Email</label><input name="email"></div>
          <div class="field"><label>Phone</label><input name="phone"></div>
          <div class="field" style="min-width:300px"><label>Address</label><input name="address"></div>
        </div>
      </div>

      <div id="employee_fields">
        <hr>
        <h3 style="margin:0 0 6px">Employee Info</h3>
        <div class="row">
          <div class="field"><label>Job role</label><input name="job_role"></div>
          <div class="field"><label>Phone no</label><input name="phone_no"></div>
          <div class="field"><label>Hire date</label><input type="date" name="hire_date"></div>
          <div class="field"><label>Status</label><input name="status" value="active"></div>
        </div>
      </div>

      <div id="admin_fields">
        <hr>
        <h3 style="margin:0 0 6px">Admin Info</h3>
        <div class="row">
          <div class="field"><label>Admin username</label><input name="admin_username" placeholder="admin_1001"></div>
        </div>
      </div>

      <div class="row" style="margin-top:14px">
        <button class="btn">Sign up</button>
        <a class="btn ghost" href="login.php">Already have account?</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
