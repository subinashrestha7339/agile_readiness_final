<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:480px;margin:30px auto;">
  <h2>Login</h2>
  <?php if(!empty($error)): ?><div class="error"><?= H::h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= H::csrfField() ?>
    <input type="hidden" name="next" value="<?= H::h($_GET['next'] ?? '') ?>">
    <label>Email</label>
    <input class="input" type="email" name="email" required>
    <label>Password</label>
    <input class="input" type="password" name="password" required>
    <button class="btn" type="submit">Login</button>
  </form>
</div>
