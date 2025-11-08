<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:520px;margin:30px auto;">
  <h2>Create an account</h2>
  <?php if(!empty($error)): ?><div class="error"><?= H::h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= H::csrfField() ?>
    <div class="row">
      <div>
        <label>Name</label>
        <input class="input" type="text" name="name" required>
      </div>
      <div>
        <label>Email</label>
        <input class="input" type="email" name="email" required>
      </div>
    </div>
    <label>Password</label>
    <input class="input" type="password" name="password" required>
    <button class="btn" type="submit">Register</button>
  </form>
</div>
