<h1>Sign in</h1>
<form method="post" novalidate>
  <?= Session::csrfField() ?>
  <?php if ($error): ?><p class="alert" role="alert"><?= e($error) ?></p><?php endif ?>
  <label class="field">Email <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required></label>
  <label class="field">Password <input type="password" name="password" autocomplete="current-password" required></label>
  <button class="btn wide">Sign in</button>
</form>
<p class="or">or</p>
<a class="btn ghost wide" href="<?= url('google') ?>">Continue with Google</a>
<p class="center">New to HireSwipe? <a href="<?= url('signup') ?>">Create an account</a></p>
