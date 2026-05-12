<?php
// register.php — admin only (staff cannot self-register)
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
admin_only();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $name = trim($_POST['name']); $email = trim($_POST['email']);
        $role = $_POST['role']; $pass = $_POST['password'];
        if (!in_array($role,['admin','manager','staff'],true)) throw new Exception('Bad role');
        $initials = strtoupper(substr($name,0,1) . (strpos($name,' ')!==false?substr($name,strpos($name,' ')+1,1):''));
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        db()->prepare("INSERT INTO users(name,email,password_hash,role,avatar_initials) VALUES(?,?,?,?,?)")
            ->execute([$name,$email,$hash,$role,$initials]);
        flash('User created.');
        header('Location: users.php'); exit;
    } catch (Throwable $e) { flash('Error: '.$e->getMessage(),'danger'); }
}
$pageTitle='Register User';
$breadcrumbs=[['label'=>'Users','url'=>'users.php'],['label'=>'Register']];
include 'includes/header.php'; ?>
<div class="card"><div class="card-header">Create User</div><div class="card-body">
<form method="post" class="row g-3">
  <div class="col-md-6"><label class="form-label">Full Name</label><input name="name" class="form-control" required></div>
  <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
  <div class="col-md-6"><label class="form-label">Role</label>
    <select name="role" class="form-select"><option value="staff">Staff</option><option value="manager">Manager</option><option value="admin">Admin</option></select></div>
  <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required minlength="6"></div>
  <div class="col-12"><button class="btn btn-primary">Create</button> <a href="users.php" class="btn btn-link">Cancel</a></div>
</form></div></div>
<?php include 'includes/footer.php'; ?>
