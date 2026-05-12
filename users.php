<?php
// users.php — admin-only user management
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
admin_only();
$me = current_user();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $id=(int)($_POST['id']??0);
        if ($_POST['_action']==='deactivate' && $id) {
            if ($id===$me['id']) throw new Exception("Can't deactivate yourself");
            db()->prepare("UPDATE users SET is_active=1-is_active WHERE id=?")->execute([$id]);
            flash('Status toggled.');
        }
    } catch(Throwable $e){ flash('Error: '.$e->getMessage(),'danger'); }
    header('Location: users.php'); exit;
}

$rows = db()->query("
  SELECT u.*, MAX(s.last_seen) last_seen,
         TIMESTAMPDIFF(SECOND, MAX(s.last_seen), NOW()) sec
    FROM users u LEFT JOIN user_sessions s ON s.user_id=u.id
   GROUP BY u.id ORDER BY u.id")->fetchAll();

$pageTitle='Users'; $breadcrumbs=[['label'=>'Users']];
include 'includes/header.php'; ?>
<div class="d-flex justify-content-between mb-3">
  <h5 class="mb-0">User Management</h5>
  <a class="btn btn-primary btn-sm" href="register.php"><i class="bi bi-plus"></i> New User</a>
</div>
<div class="card"><div class="card-body"><table class="table datatable">
  <thead><tr><th></th><th>Name</th><th>Email</th><th>Role</th><th>Last seen</th><th>Status</th><th></th></tr></thead>
  <tbody><?php foreach($rows as $r): $online=($r['sec']!==null && $r['sec']<120); ?>
    <tr>
      <td><div class="avatar sm"><?= h($r['avatar_initials']) ?></div></td>
      <td><?= h($r['name']) ?></td>
      <td><?= h($r['email']) ?></td>
      <td><span class="badge bg-secondary text-capitalize"><?= h($r['role']) ?></span></td>
      <td><span class="online-dot <?= $online?'green':'gray' ?>"></span>
          <?= $r['last_seen'] ? timeAgo($r['last_seen']) : 'never' ?></td>
      <td><?= $r['is_active']?'<span class="badge bg-success">Active</span>':'<span class="badge bg-secondary">Inactive</span>' ?></td>
      <td>
        <?php if ($r['id']!==$me['id']): ?>
        <form method="post" class="d-inline">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="_action" value="deactivate">
          <button class="btn btn-sm btn-outline-secondary"><?= $r['is_active']?'Deactivate':'Activate' ?></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
