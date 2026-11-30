<?php
require_once __DIR__.'/config.php';
$page = $_GET['page'] ?? 'home';
$allowed = ['home','register','login','logout','customer','redeem','rewards','history','admin','codes','customers','reward_manage'];
if (!in_array($page, $allowed, true)) $page = 'home';

if ($page === 'logout') {
    session_destroy(); header('Location: index.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        if ($page === 'register') {
            $name = trim($_POST['name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) throw new Exception('Enter a name, valid email and password of at least 8 characters.');
            $stmt = db()->prepare('INSERT INTO customers(name,email,password_hash) VALUES(?,?,?)');
            $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            flash('Registration successful. Please log in.'); header('Location: index.php?page=login'); exit;
        }
        if ($page === 'login') {
            $email = strtolower(trim($_POST['email'] ?? '')); $password = $_POST['password'] ?? '';
            $stmt = db()->prepare('SELECT id,name,email,password_hash FROM customers WHERE email=?');
            $stmt->execute([$email]); $u = $stmt->fetch();
            if (!$u || !password_verify($password,$u['password_hash'])) {
                $stmt = db()->prepare('SELECT id,username,password_hash FROM admins WHERE username=?');
                $stmt->execute([$email]); $a = $stmt->fetch();
                if (!$a || !password_verify($password,$a['password_hash'])) throw new Exception('Invalid login details.');
                session_regenerate_id(true); $_SESSION['user_id']=$a['id']; $_SESSION['name']=$a['username']; $_SESSION['role']='admin';
            } else {
                session_regenerate_id(true); $_SESSION['user_id']=$u['id']; $_SESSION['name']=$u['name']; $_SESSION['role']='customer';
            }
            header('Location: index.php?page='.(($_SESSION['role']==='admin')?'admin':'customer')); exit;
        }
        if ($page === 'redeem') {
            require_role('customer');
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $pdo = db(); $pdo->beginTransaction();
            $s = $pdo->prepare("SELECT id,points,status FROM reward_codes WHERE code=? FOR UPDATE");
            $s->execute([$code]); $r = $s->fetch();
            if (!$r || $r['status'] !== 'unused') throw new Exception('Code is invalid or has already been used.');
            $pdo->prepare("UPDATE reward_codes SET status='used', redeemed_by=?, redeemed_at=NOW() WHERE id=?")
                ->execute([$_SESSION['user_id'],$r['id']]);
            $pdo->prepare("UPDATE customers SET points=points+? WHERE id=?")->execute([$r['points'],$_SESSION['user_id']]);
            $pdo->prepare("INSERT INTO point_transactions(customer_id,points,transaction_type,description) VALUES(?,?,'earned',?)")
                ->execute([$_SESSION['user_id'],$r['points'],'Product code '.$code]);
            $pdo->commit(); flash('Code accepted! '.$r['points'].' points added to your account.');
            header('Location: index.php?page=customer'); exit;
        }
        if ($page === 'rewards') {
            require_role('customer');
            $rid=(int)($_POST['reward_id']??0); $pdo=db(); $pdo->beginTransaction();
            $s=$pdo->prepare('SELECT points FROM customers WHERE id=? FOR UPDATE'); $s->execute([$_SESSION['user_id']]); $balance=(int)$s->fetchColumn();
            $s=$pdo->prepare('SELECT id,name,points_required FROM rewards WHERE id=? AND active=1 FOR UPDATE'); $s->execute([$rid]); $rw=$s->fetch();
            if (!$rw || $balance < (int)$rw['points_required']) throw new Exception('Not enough points or reward unavailable.');
            $pdo->prepare('UPDATE customers SET points=points-? WHERE id=?')->execute([$rw['points_required'],$_SESSION['user_id']]);
            $pdo->prepare("INSERT INTO reward_redemptions(customer_id,reward_id,points_spent,status) VALUES(?,?,?,'requested')")
                ->execute([$_SESSION['user_id'],$rid,$rw['points_required']]);
            $pdo->prepare("INSERT INTO point_transactions(customer_id,points,transaction_type,description) VALUES(?,?,'spent',?)")
                ->execute([$_SESSION['user_id'],-$rw['points_required'],'Redeemed '.$rw['name']]);
            $pdo->commit(); flash('Reward redemption request recorded.'); header('Location: index.php?page=history'); exit;
        }
        if ($page === 'codes') {
            require_role('admin');
            $count=max(1,min(100,(int)($_POST['count']??1))); $points=max(1,min(10000,(int)($_POST['points']??10)));
            $pdo=db();
            for($i=0;$i<$count;$i++){
                $code='LOYAL-'.strtoupper(bin2hex(random_bytes(4)));
                $pdo->prepare('INSERT INTO reward_codes(code,points) VALUES(?,?)')->execute([$code,$points]);
            }
            flash($count.' unique code(s) generated.'); header('Location: index.php?page=codes'); exit;
        }
        if ($page === 'reward_manage') {
            require_role('admin');
            $name=trim($_POST['name']??''); $points=max(1,(int)($_POST['points']??0));
            if($name==='') throw new Exception('Reward name is required.');
            db()->prepare('INSERT INTO rewards(name,points_required,description) VALUES(?,?,?)')->execute([$name,$points,trim($_POST['description']??'')]);
            flash('Reward added.'); header('Location: index.php?page=reward_manage'); exit;
        }
    } catch(Throwable $ex) {
        if(isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
        flash('Error: '.$ex->getMessage());
        header('Location: index.php?page='.$page); exit;
    }
}

function header_html(string $title): void {
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?></title><link rel="stylesheet" href="style.css"></head><body><nav><a class="brand" href="index.php">BoxBonus</a><div><a href="index.php">Home</a><?php if(($_SESSION['role']??'')==='customer'): ?><a href="index.php?page=customer">Dashboard</a><a href="index.php?page=redeem">Enter code</a><a href="index.php?page=history">History</a><?php elseif(($_SESSION['role']??'')==='admin'): ?><a href="index.php?page=admin">Admin</a><a href="index.php?page=codes">Codes</a><a href="index.php?page=reward_manage">Rewards</a><?php else: ?><a href="index.php?page=login">Login</a><a href="index.php?page=register">Register</a><?php endif; ?><?php if(!empty($_SESSION['user_id'])): ?><a href="index.php?page=logout">Logout</a><?php endif; ?></div></nav><main><?php show_flash(); }
function footer_html(): void { echo '</main><footer>BoxBonus Customer Loyalty Rewards System · MCA Assignment</footer></body></html>'; }

switch($page) {
case 'home':
header_html('BoxBonus'); ?>
<section class="hero"><span class="tag">CUSTOMER LOYALTY PLATFORM</span><h1>Every box brings you<br><em>closer to a reward.</em></h1><p>Verify the unique code inside your product box, collect points and redeem rewards.</p><a class="btn" href="index.php?page=register">Join the rewards program</a></section>
<section class="grid"><article class="panel"><h2>1. Purchase</h2><p>Buy a participating product and find the unique code inside its box.</p></article><article class="panel"><h2>2. Verify</h2><p>Sign in and submit the code. Each code can be used only once.</p></article><article class="panel"><h2>3. Redeem</h2><p>Collect points and exchange them for available rewards.</p></article></section>
<?php footer_html(); break;
case 'register': header_html('Register'); ?>
<div class="formbox"><h1>Create customer account</h1><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Full name</label><input name="name" required><label>Email</label><input type="email" name="email" required><label>Password (minimum 8 characters)</label><input type="password" name="password" minlength="8" required><button>Create account</button></form></div>
<?php footer_html(); break;
case 'login': header_html('Login'); ?>
<div class="formbox"><h1>Sign in</h1><p>Customers use their email. Administrator uses username <b>admin</b>.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Email or admin username</label><input name="email" required><label>Password</label><input type="password" name="password" required><button>Sign in</button></form></div>
<?php footer_html(); break;
case 'customer': require_role('customer'); header_html('Customer dashboard'); $s=db()->prepare('SELECT points FROM customers WHERE id=?');$s->execute([$_SESSION['user_id']]);$points=(int)$s->fetchColumn(); ?>
<h1>Welcome, <?=e($_SESSION['name'])?></h1><div class="stat"><small>YOUR POINT BALANCE</small><strong><?=$points?></strong><span>points</span></div><div class="grid"><article class="panel"><h2>Have a product code?</h2><p>Enter the unique code printed inside your product box.</p><a class="btn" href="index.php?page=redeem">Verify purchase</a></article><article class="panel"><h2>Explore rewards</h2><p>Use your points to request available rewards.</p><a class="btn secondary" href="index.php?page=history">View activity</a></article></div>
<?php footer_html(); break;
case 'redeem': require_role('customer'); header_html('Verify code'); ?>
<div class="formbox"><h1>Verify your purchase</h1><p>Enter the unique code found inside your product box.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Reward code</label><input name="code" placeholder="LOYAL-XXXXXXXX" required><button>Verify and add points</button></form></div>
<?php footer_html(); break;
case 'history': require_role('customer'); header_html('Rewards and history'); $s=db()->prepare('SELECT * FROM point_transactions WHERE customer_id=? ORDER BY created_at DESC');$s->execute([$_SESSION['user_id']]);$tx=$s->fetchAll();$rw=db()->query('SELECT * FROM rewards WHERE active=1 ORDER BY points_required')->fetchAll(); ?>
<h1>Rewards catalogue</h1><div class="grid"><?php foreach($rw as $r): ?><article class="panel"><h2><?=e($r['name'])?></h2><p><?=e($r['description'])?></p><b><?= (int)$r['points_required']?> points</b><form method="post" action="index.php?page=rewards"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="reward_id" value="<?=$r['id']?>"><button>Redeem reward</button></form></article><?php endforeach; ?></div><h2>Point transaction history</h2><table><tr><th>Date</th><th>Type</th><th>Points</th><th>Description</th></tr><?php foreach($tx as $t): ?><tr><td><?=e($t['created_at'])?></td><td><?=e($t['transaction_type'])?></td><td><?= (int)$t['points']?></td><td><?=e($t['description'])?></td></tr><?php endforeach; ?></table>
<?php footer_html(); break;
case 'admin': require_role('admin'); header_html('Admin dashboard'); $pdo=db();$stats=[];foreach(['customers'=>'customers','codes'=>'reward_codes','used_codes'=>"reward_codes WHERE status='used'"] as $k=>$t){$stats[$k]=(int)$pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();}$total=(int)$pdo->query('SELECT COALESCE(SUM(points),0) FROM point_transactions WHERE transaction_type="earned"')->fetchColumn(); ?>
<h1>Administrator dashboard</h1><div class="grid"><div class="stat"><small>CUSTOMERS</small><strong><?=$stats['customers']?></strong></div><div class="stat"><small>GENERATED CODES</small><strong><?=$stats['codes']?></strong></div><div class="stat"><small>USED CODES</small><strong><?=$stats['used_codes']?></strong></div><div class="stat"><small>POINTS AWARDED</small><strong><?=$total?></strong></div></div><div class="grid"><article class="panel"><h2>Manage codes</h2><a class="btn" href="index.php?page=codes">Generate codes</a></article><article class="panel"><h2>Manage rewards</h2><a class="btn" href="index.php?page=reward_manage">Add rewards</a></article><article class="panel"><h2>Customers</h2><a class="btn secondary" href="index.php?page=customers">View customers</a></article></div>
<?php footer_html(); break;
case 'codes': require_role('admin'); header_html('Reward codes'); ?>
<h1>Generate product codes</h1><div class="formbox"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Number of codes (1–100)</label><input type="number" name="count" min="1" max="100" value="10"><label>Points per code</label><input type="number" name="points" min="1" max="10000" value="10"><button>Generate unique codes</button></form></div><h2>Recent codes</h2><table><tr><th>Code</th><th>Points</th><th>Status</th><th>Redeemed by</th></tr><?php foreach(db()->query('SELECT rc.*,c.name FROM reward_codes rc LEFT JOIN customers c ON c.id=rc.redeemed_by ORDER BY rc.id DESC LIMIT 100') as $c): ?><tr><td><?=e($c['code'])?></td><td><?=$c['points']?></td><td><?=e($c['status'])?></td><td><?=e($c['name']??'-')?></td></tr><?php endforeach; ?></table>
<?php footer_html(); break;
case 'customers': require_role('admin'); header_html('Customers'); ?><h1>Registered customers</h1><table><tr><th>Name</th><th>Email</th><th>Points</th><th>Joined</th></tr><?php foreach(db()->query('SELECT name,email,points,created_at FROM customers ORDER BY id DESC') as $c): ?><tr><td><?=e($c['name'])?></td><td><?=e($c['email'])?></td><td><?=$c['points']?></td><td><?=e($c['created_at'])?></td></tr><?php endforeach; ?></table><?php footer_html(); break;
case 'reward_manage': require_role('admin'); header_html('Manage rewards'); ?><h1>Add a reward</h1><div class="formbox"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Reward name</label><input name="name" required><label>Points required</label><input type="number" name="points" min="1" required><label>Description</label><textarea name="description"></textarea><button>Add reward</button></form></div><h2>Existing rewards</h2><table><tr><th>Name</th><th>Points required</th><th>Active</th></tr><?php foreach(db()->query('SELECT * FROM rewards ORDER BY id DESC') as $r): ?><tr><td><?=e($r['name'])?></td><td><?=$r['points_required']?></td><td><?=$r['active']?'Yes':'No'?></td></tr><?php endforeach; ?></table><?php footer_html(); break;
}
