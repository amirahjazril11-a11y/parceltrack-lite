<?php
require_once __DIR__ . '/../app/bootstrap.php';
$me = require_role('admin');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $uid    = (int) ($_POST['user_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if ($uid === (int) $me['id']) {
        $error = 'You cannot change your own account here.';
    } elseif ($uid > 0 && in_array($action, ['disable', 'enable'], true)) {
        $active = $action === 'enable' ? 1 : 0;
        db()->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$active, $uid]);
        audit($active ? 'user_enabled' : 'user_disabled', (int) $me['id'], 'user_id=' . $uid);
        header('Location: ' . BASE_URL . '/user_list.php');
        exit;
    } else {
        $error = 'That action is not allowed.';
    }
}

$users = db()->query(
    'SELECT id, fullname, email, phone, role, is_active FROM users ORDER BY id'
)->fetchAll();

$title = 'Users';
require __DIR__ . '/_header.php';
?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<p><a class="btn btn-primary" href="<?= e(BASE_URL . '/user_new.php') ?>">Add a rider</a></p>

<div class="card">
  <div class="table-responsive">
    <table class="table table-striped mb-0">
      <thead>
        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['fullname']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['phone']) ?></td>
          <td><?= e($u['role']) ?></td>
          <td><?= (int) $u['is_active'] === 1 ? 'Active' : 'Disabled' ?></td>
          <td>
            <?php if ((int) $u['id'] !== (int) $me['id']): ?>
              <form method="post" action="" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                <input type="hidden" name="action" value="<?= (int) $u['is_active'] === 1 ? 'disable' : 'enable' ?>">
                <button type="submit" class="btn btn-sm btn-default">
                  <?= (int) $u['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                </button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/_footer.php'; ?>