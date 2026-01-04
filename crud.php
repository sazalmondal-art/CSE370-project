<?php
require_once __DIR__ . '/inc/init.php';
require_login();

$conn = db();
$user = current_user();
$role = $user['role'];
$uid  = (int)$user['user_id'];

function flash_set($msg,$type='ok'){ $_SESSION['flash']=['msg'=>$msg,'type'=>$type]; }
function flash_get(){ $f=$_SESSION['flash']??null; unset($_SESSION['flash']); return $f; }

$perms = [
  'customer' => ['room','reservation','payment','feedback'],
  'employee' => ['room','reservation','payment','feedback'],
  'admin'    => ['room','register'],
];

if (!isset($perms[$role])) $role='customer';
$allowed = $perms[$role];

$table  = $_GET['table'] ?? $allowed[0];
if (!in_array($table,$allowed,true)) $table = $allowed[0];

$mode = $_GET['mode'] ?? 'list'; // list/create/edit/delete
$id   = $_GET['id'] ?? null;-

$schema = [
  'room' => ['pk'=>'room_id','cols'=>['room_id','type','price','place','number']],
  'reservation' => ['pk'=>'reservation_id','cols'=>['reservation_id','customer_id','room_id','check_in_date','check_out_date','total_amount','status']],
  'payment' => ['pk'=>'payment_id','cols'=>['payment_id','reservation_id','amount','method','payment_date','status','approved_by']],
  'feedback' => ['pk'=>'review_id','cols'=>['review_id','customer_id','rating','comment']],
];

$enum = [
  'reservation.status' => ['pending','confirmed','checked_in','checked_out','cancelled'],
  'payment.method' => ['cash','card','bkash','nagad','rocket','bank'],
  'payment.status' => ['pending','paid','failed','refunded'],
];

function can_create($role,$table){
  if ($role==='admin') return in_array($table,['room','register'],true);
  if ($role==='employee') return false;
  if ($role==='customer') return in_array($table,['reservation','payment','feedback'],true);
  return false;
}
function can_edit($role,$table){
  if ($role==='admin') return $table==='room';
  if ($role==='employee') return in_array($table,['reservation','payment'],true);
  return false;
}
function can_delete($role,$table){
  if ($role==='admin') return $table==='room';
  if ($role==='customer') return in_array($table,['reservation','feedback'],true);
  return false;
}

/* =========================
   REGISTER (admin only)
========================= */
if ($table==='register') {
  require_role(['admin']);
  $flash = flash_get();

  if ($_SERVER['REQUEST_METHOD']==='POST') {
    $acc = $_POST['acc_type'] ?? 'customer'; // customer/employee/admin
    if (!in_array($acc,['customer','employee','admin'],true)) $acc='customer';

    $name = trim($_POST['user_name'] ?? '');
    $nid  = trim($_POST['nid'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($name==='' || $nid==='' || $pass==='') {
      flash_set("Missing required fields","bad");
      header("Location: crud.php?table=register"); exit;
    }

    // check nid unique
    $st=$conn->prepare("SELECT 1 FROM users WHERE nid=?");
    $st->bind_param("s",$nid); $st->execute();
    if ($st->get_result()->fetch_row()) {
      flash_set("NID already exists","bad");
      header("Location: crud.php?table=register"); exit;
    }

    $new_id = next_id('users');
    $hash   = password_hash($pass,PASSWORD_DEFAULT);

    $conn->begin_transaction();
    try{
      $st=$conn->prepare("INSERT INTO users (user_id,user_name,nid,password_hash,role) VALUES (?,?,?,?,?)");
      $st->bind_param("issss",$new_id,$name,$nid,$hash,$acc);
      $st->execute();

      if ($acc==='customer'){
        $email=trim($_POST['email']??''); $phone=trim($_POST['phone']??''); $address=trim($_POST['address']??'');
        $st=$conn->prepare("INSERT INTO customer (customer_id,email,phone,address) VALUES (?,?,?,?)");
        $st->bind_param("isss",$new_id,$email,$phone,$address); $st->execute();
      } else {
        $job=trim($_POST['job_role']??''); $pno=trim($_POST['phone_no']??'');
        $hire=trim($_POST['hire_date']??''); $status=trim($_POST['status']??'active');
        $st=$conn->prepare("INSERT INTO employee (emp_id,job_role,phone_no,hire_date,status) VALUES (?,?,?,?,?)");
        $st->bind_param("issss",$new_id,$job,$pno,$hire,$status); $st->execute();

        if ($acc==='admin'){
          $uname=trim($_POST['admin_username']??'');
          if ($uname==='') $uname="admin_$new_id";
          $st=$conn->prepare("INSERT INTO administrator (admin_id,username) VALUES (?,?)");
          $st->bind_param("is",$new_id,$uname); $st->execute();
        }
      }

      $conn->commit();
      flash_set("Registered successfully (ID: $new_id)","ok");
    }catch(Throwable $e){
      $conn->rollback();
      flash_set("Register failed: ".$e->getMessage(),"bad");
    }
    header("Location: crud.php?table=register"); exit;
  }

  ?>
  <!doctype html>
  <html><head>
    <meta charset="utf-8">
    <title>Register</title>
    <link rel="stylesheet" href="assets/style.css">
    <script>
      function toggleFields(){
        const t=document.getElementById('acc_type').value;
        document.getElementById('c').style.display = (t==='customer')?'block':'none';
        document.getElementById('e').style.display = (t==='employee' || t==='admin')?'block':'none';
        document.getElementById('a').style.display = (t==='admin')?'block':'none';
      }
      window.addEventListener('DOMContentLoaded',toggleFields);
    </script>
  </head><body>
  <div class="wrap">
    <div class="card">
      <div class="row" style="justify-content:space-between;align-items:center">
        <div>
          <h2 style="margin:0">Admin Register</h2>
          <div class="small">Admin can create Customer / Employee / Admin</div>
        </div>
        <a class="btn ghost" href="crud.php?table=room">Rooms</a>
        <a class="btn ghost" href="logout.php">Logout</a>
      </div>

      <?php if($flash): ?><div class="flash <?=h($flash['type'])?>"><?=h($flash['msg'])?></div><?php endif; ?>

      <form method="post">
        <div class="row">
          <div class="field">
            <label>Account type</label>
            <select id="acc_type" name="acc_type" onchange="toggleFields()">
              <option value="customer">customer</option>
              <option value="employee">employee</option>
              <option value="admin">admin</option>
            </select>
          </div>
          <div class="field"><label>Name</label><input name="user_name" required></div>
          <div class="field"><label>NID</label><input name="nid" required></div>
        </div>

        <div class="row">
          <div class="field"><label>Password</label><input type="password" name="password" required></div>
        </div>

        <div id="c">
          <hr><h3 style="margin:0 0 6px">Customer</h3>
          <div class="row">
            <div class="field"><label>Email</label><input name="email"></div>
            <div class="field"><label>Phone</label><input name="phone"></div>
            <div class="field"><label>Address</label><input name="address"></div>
          </div>
        </div>

        <div id="e">
          <hr><h3 style="margin:0 0 6px">Employee</h3>
          <div class="row">
            <div class="field"><label>Job role</label><input name="job_role"></div>
            <div class="field"><label>Phone no</label><input name="phone_no"></div>
            <div class="field"><label>Hire date</label><input type="date" name="hire_date"></div>
            <div class="field"><label>Status</label><input name="status" value="active"></div>
          </div>
        </div>

        <div id="a">
          <hr><h3 style="margin:0 0 6px">Admin</h3>
          <div class="row">
            <div class="field"><label>Admin username</label><input name="admin_username"></div>
          </div>
        </div>

        <button class="btn" style="margin-top:14px">Create</button>
      </form>
    </div>
  </div>
  </body></html>
  <?php
  exit;
}

/* =========================
   CRUD TABLE PAGES
========================= */
require_login();
$flash = flash_get();

if (!isset($schema[$table])) die("Invalid table");
$pk = $schema[$table]['pk'];
$cols = $schema[$table]['cols'];

/* ---- DELETE ---- */
if ($mode==='delete' && $id !== null) {
  if (!can_delete($role,$table)) die("Access denied");

  if ($role==='customer' && $table==='reservation') {
    $st=$conn->prepare("DELETE FROM reservation WHERE reservation_id=? AND customer_id=?");
    $st->bind_param("ii",$id,$uid); $st->execute();
  } elseif ($role==='customer' && $table==='feedback') {
    $st=$conn->prepare("DELETE FROM feedback WHERE review_id=? AND customer_id=?");
    $st->bind_param("ii",$id,$uid); $st->execute();
  } else {
    $sql="DELETE FROM `$table` WHERE `$pk`=?";
    $st=$conn->prepare($sql);
    $st->bind_param("s",$id); $st->execute();
  }

  flash_set("Deleted","ok");
  header("Location: crud.php?table=$table"); exit;
}

/* ---- CREATE ---- */
if ($mode==='create' && $_SERVER['REQUEST_METHOD']==='POST') {
  if (!can_create($role,$table)) die("Access denied");

  try{
    if ($table==='room'){
      $new = next_id('room');
      $type=trim($_POST['type']??'');
      $price=(float)($_POST['price']??0);
      $place=trim($_POST['place']??'');
      $number=(int)($_POST['number']??0);

      $st=$conn->prepare("INSERT INTO room (room_id,type,price,place,number) VALUES (?,?,?,?,?)");
      $st->bind_param("isdsi",$new,$type,$price,$place,$number);
      $st->execute();
      flash_set("Room created (ID: $new)","ok");
    }

    if ($table==='reservation'){
      $new = next_id('reservation');
      $room_id=(int)($_POST['room_id']??0);
      $cin=trim($_POST['check_in_date']??'');
      $cout=trim($_POST['check_out_date']??'');
      $total=(float)($_POST['total_amount']??0);
      $status='pending';

      $st=$conn->prepare("INSERT INTO reservation (reservation_id,customer_id,room_id,check_in_date,check_out_date,total_amount,status) VALUES (?,?,?,?,?,?,?)");
      $st->bind_param("iiissds",$new,$uid,$room_id,$cin,$cout,$total,$status);
      $st->execute();
      flash_set("Reservation created (ID: $new)","ok");
    }

    if ($table==='payment'){
      $new = next_id('payment');
      $rid=(int)($_POST['reservation_id']??0);
      $amount=(float)($_POST['amount']??0);
      $method=$_POST['method']??'cash';
      $pdate=trim($_POST['payment_date']??date('Y-m-d'));
      $status='pending';

      // must be their reservation
      $st=$conn->prepare("SELECT 1 FROM reservation WHERE reservation_id=? AND customer_id=?");
      $st->bind_param("ii",$rid,$uid); $st->execute();
      if (!$st->get_result()->fetch_row()) throw new Exception("You can pay only for your reservation.");

      $st=$conn->prepare("INSERT INTO payment (payment_id,reservation_id,amount,method,payment_date,status,approved_by) VALUES (?,?,?,?,?,?,NULL)");
      $st->bind_param("iidsss",$new,$rid,$amount,$method,$pdate,$status);
      $st->execute();
      flash_set("Payment created (ID: $new)","ok");
    }

    if ($table==='feedback'){
      $new = next_id('feedback');
      $rating=(int)($_POST['rating']??5);
      $comment=trim($_POST['comment']??'');

      $st=$conn->prepare("INSERT INTO feedback (review_id,customer_id,rating,comment) VALUES (?,?,?,?)");
      $st->bind_param("iiis",$new,$uid,$rating,$comment);
      $st->execute();
      flash_set("Feedback submitted (ID: $new)","ok");
    }
  } catch(Throwable $e){
    flash_set("Create failed: ".$e->getMessage(),"bad");
  }

  header("Location: crud.php?table=$table"); exit;
}

/* ---- UPDATE (employee: reservation/payment status, admin: room) ---- */
if ($mode==='edit' && $_SERVER['REQUEST_METHOD']==='POST' && $id!==null) {
  if (!can_edit($role,$table)) die("Access denied");

  try{
    if ($table==='room' && $role==='admin'){
      $type=trim($_POST['type']??'');
      $price=(float)($_POST['price']??0);
      $place=trim($_POST['place']??'');
      $number=(int)($_POST['number']??0);

      $st=$conn->prepare("UPDATE room SET type=?, price=?, place=?, number=? WHERE room_id=?");
      $st->bind_param("sdsii",$type,$price,$place,$number,$id);
      $st->execute();
      flash_set("Room updated","ok");
    }

    if ($table==='reservation' && $role==='employee'){
      $status=$_POST['status']??'pending';
      $st=$conn->prepare("UPDATE reservation SET status=? WHERE reservation_id=?");
      $st->bind_param("si",$status,$id); $st->execute();
      flash_set("Reservation status updated","ok");
    }

    if ($table==='payment' && $role==='employee'){
      $status=$_POST['status']??'pending';
      $st=$conn->prepare("UPDATE payment SET status=? WHERE payment_id=?");
      $st->bind_param("si",$status,$id); $st->execute();
      flash_set("Payment status updated","ok");
    }

  } catch(Throwable $e){
    flash_set("Update failed: ".$e->getMessage(),"bad");
  }

  header("Location: crud.php?table=$table"); exit;
}

/* ---- LOAD LIST (scoped) ---- */
$where=""; $bindTypes=""; $bindVals=[];
if ($role==='customer' && $table==='reservation'){ $where="WHERE customer_id=?"; $bindTypes="i"; $bindVals=[$uid]; }
if ($role==='customer' && $table==='feedback'){ $where="WHERE customer_id=?"; $bindTypes="i"; $bindVals=[$uid]; }
if ($role==='customer' && $table==='payment'){
  $where="WHERE reservation_id IN (SELECT reservation_id FROM reservation WHERE customer_id=?)";
  $bindTypes="i"; $bindVals=[$uid];
}

$sql="SELECT * FROM `$table` $where ORDER BY `$pk` DESC";
$st=$conn->prepare($sql);
if ($bindTypes!=="") $st->bind_param($bindTypes, ...$bindVals);
$st->execute();
$list=$st->get_result();

/* ---- LOAD EDIT ROW ---- */
$editRow=null;
if ($mode==='edit' && $id!==null && can_edit($role,$table)) {
  $st=$conn->prepare("SELECT * FROM `$table` WHERE `$pk`=?");
  $st->bind_param("s",$id);
  $st->execute();
  $editRow=$st->get_result()->fetch_assoc();
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title><?=h(strtoupper($table))?></title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .layout{display:flex; gap:16px; width:min(1200px,96vw)}
    .side{width:240px}
    .nav a{display:block; margin:10px 0; padding:10px 12px; border-radius:14px;
      background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.14);
      text-decoration:none}
    .nav a.active{outline:2px solid rgba(124,174,255,.7)}
    table{width:100%; border-collapse:separate; border-spacing:0 10px}
    th{font-size:12px;text-align:left;opacity:.85;padding:0 10px}
    td{padding:12px 10px;background:rgba(0,0,0,.22);border:1px solid rgba(255,255,255,.10)}
    tr td:first-child{border-top-left-radius:14px;border-bottom-left-radius:14px}
    tr td:last-child{border-top-right-radius:14px;border-bottom-right-radius:14px}
  </style>
</head>
<body>
<div class="wrap">
  <div class="layout">
    <div class="card side">
      <h3 style="margin:0 0 8px">Menu</h3>
      <div class="small">User: <b><?=h($user['user_name'])?></b><br>Role: <b><?=h($role)?></b></div>
      <hr>
      <div class="nav">
        <?php foreach($allowed as $t): ?>
          <a class="<?=($t===$table?'active':'')?>" href="crud.php?table=<?=h($t)?>"><?=h(ucfirst($t))?></a>
        <?php endforeach; ?>
        <a href="logout.php">Logout</a>
      </div>
    </div>

    <div class="card" style="flex:1">
      <div class="row" style="justify-content:space-between;align-items:center">
        <div>
          <h2 style="margin:0"><?=h(strtoupper($table))?></h2>
          <div class="small">Allowed: create(<?=can_create($role,$table)?'yes':'no'?>), edit(<?=can_edit($role,$table)?'yes':'no'?>), delete(<?=can_delete($role,$table)?'yes':'no'?>)</div>
        </div>
        <?php if ($role==='admin'): ?>
          <a class="btn ghost" href="crud.php?table=register">Register</a>
        <?php endif; ?>
      </div>

      <?php if($flash): ?><div class="flash <?=h($flash['type'])?>"><?=h($flash['msg'])?></div><?php endif; ?>

      <?php if (can_create($role,$table) && $mode!=='edit'): ?>
        <hr>
        <h3 style="margin:0 0 8px">Create</h3>

        <form method="post" action="crud.php?table=<?=h($table)?>&mode=create">
          <?php if ($table==='room'): ?>
            <div class="row">
              <div class="field"><label>Type</label><input name="type"></div>
              <div class="field"><label>Price</label><input type="number" step="0.01" name="price" required></div>
              <div class="field"><label>Place</label><input name="place"></div>
              <div class="field"><label>Room Number</label><input type="number" name="number" required></div>
            </div>
          <?php elseif ($table==='reservation'): ?>
            <div class="row">
              <div class="field"><label>Room ID</label><input type="number" name="room_id" required></div>
              <div class="field"><label>Check-in</label><input type="date" name="check_in_date" required></div>
              <div class="field"><label>Check-out</label><input type="date" name="check_out_date" required></div>
              <div class="field"><label>Total Amount</label><input type="number" step="0.01" name="total_amount" required></div>
            </div>
          <?php elseif ($table==='payment'): ?>
            <div class="row">
              <div class="field"><label>Reservation ID</label><input type="number" name="reservation_id" required></div>
              <div class="field"><label>Amount</label><input type="number" step="0.01" name="amount" required></div>
              <div class="field"><label>Method</label>
                <select name="method">
                  <?php foreach($enum['payment.method'] as $o) echo "<option>".h($o)."</option>"; ?>
                </select>
              </div>
              <div class="field"><label>Payment Date</label><input type="date" name="payment_date" value="<?=h(date('Y-m-d'))?>" required></div>
            </div>
          <?php elseif ($table==='feedback'): ?>
            <div class="row">
              <div class="field"><label>Rating (1-5)</label><input type="number" min="1" max="5" name="rating" required></div>
              <div class="field" style="min-width:360px"><label>Comment</label><textarea name="comment"></textarea></div>
            </div>
          <?php endif; ?>
          <button class="btn" style="margin-top:12px">Create</button>
        </form>
      <?php endif; ?>

      <?php if ($mode==='edit' && $editRow): ?>
        <hr>
        <h3 style="margin:0 0 8px">Edit</h3>
        <form method="post" action="crud.php?table=<?=h($table)?>&mode=edit&id=<?=h((string)$id)?>">
          <?php if ($table==='room' && $role==='admin'): ?>
            <div class="row">
              <div class="field"><label>Type</label><input name="type" value="<?=h((string)$editRow['type'])?>"></div>
              <div class="field"><label>Price</label><input type="number" step="0.01" name="price" value="<?=h((string)$editRow['price'])?>"></div>
              <div class="field"><label>Place</label><input name="place" value="<?=h((string)$editRow['place'])?>"></div>
              <div class="field"><label>Number</label><input type="number" name="number" value="<?=h((string)$editRow['number'])?>"></div>
            </div>
          <?php elseif ($table==='reservation' && $role==='employee'): ?>
            <div class="row">
              <div class="field"><label>Status</label>
                <select name="status">
                  <?php foreach($enum['reservation.status'] as $o):
                    $sel = ($editRow['status']===$o) ? 'selected':'';
                    echo "<option $sel>".h($o)."</option>";
                  endforeach; ?>
                </select>
              </div>
            </div>
          <?php elseif ($table==='payment' && $role==='employee'): ?>
            <div class="row">
              <div class="field"><label>Status</label>
                <select name="status">
                  <?php foreach($enum['payment.status'] as $o):
                    $sel = ($editRow['status']===$o) ? 'selected':'';
                    echo "<option $sel>".h($o)."</option>";
                  endforeach; ?>
                </select>
              </div>
            </div>
          <?php endif; ?>
          <button class="btn" style="margin-top:12px">Save</button>
          <a class="btn ghost" href="crud.php?table=<?=h($table)?>">Back</a>
        </form>
      <?php endif; ?>

      <hr>
      <h3 style="margin:0 0 8px">List</h3>
      <table>
        <thead>
          <tr>
            <?php foreach($schema[$table]['cols'] as $c): ?><th><?=h($c)?></th><?php endforeach; ?>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while($r=$list->fetch_assoc()): ?>
            <tr>
              <?php foreach($schema[$table]['cols'] as $c): ?>
                <td><?=h((string)($r[$c] ?? ''))?></td>
              <?php endforeach; ?>
              <td>
                <?php if (can_edit($role,$table)): ?>
                  <a class="btn ghost" href="crud.php?table=<?=h($table)?>&mode=edit&id=<?=h((string)$r[$pk])?>">Edit</a>
                <?php endif; ?>
                <?php if (can_delete($role,$table)): ?>
                  <a class="btn ghost" onclick="return confirm('Delete?')" href="crud.php?table=<?=h($table)?>&mode=delete&id=<?=h((string)$r[$pk])?>">Delete</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>

    </div>
  </div>
</div>
</body>
</html>
