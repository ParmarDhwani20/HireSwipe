<?php $err = fn($k) => isset($errors[$k]) ? '<span class="error" role="alert">' . e($errors[$k]) . '</span>' : ''; ?>
<h1>Create account</h1>
<form method="post" novalidate>
  <?= Session::csrfField() ?>
  <label class="field">Email <input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="190" autocomplete="email" required><?= $err('email') ?></label>
  <label class="field">Phone number <input type="tel" name="phone" value="<?= e($old['phone']) ?>" maxlength="16" autocomplete="tel" placeholder="Digits only" required><?= $err('phone') ?></label>
  <label class="field">Password <input type="password" name="password" autocomplete="new-password" required><?= $err('password') ?></label>
  <label class="field">Confirm password <input type="password" name="confirm" autocomplete="new-password" required><?= $err('confirm') ?></label>
  <button class="btn wide">Create account</button>
</form>
<p class="center">Already have an account? <a href="<?= url('signin') ?>">Sign in</a></p>
