<h1>Verify your phone</h1>
<p class="hint">We send a one-time password to this number.</p>
<form method="post" novalidate>
  <?= Session::csrfField() ?>
  <label class="field">Phone number <input type="tel" name="phone" value="<?= e($phone) ?>" maxlength="16" autocomplete="tel" required>
    <?php if ($error): ?><span class="error" role="alert"><?= e($error) ?></span><?php endif ?></label>
  <button class="btn wide">Send code</button>
</form>
<p class="center"><a href="<?= Auth::user() ? url('profile') : url('signin') ?>">Skip for now</a></p>
