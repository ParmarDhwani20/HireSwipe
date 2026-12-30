<h1>Enter the code</h1>
<p class="hint">Sent to <?= e($otp['phone']) ?>. It works for 5 minutes.</p>
<?php if ($otp['show']): ?><p class="alert info">Test mode: no SMS is sent. Your code is <b><?= e($otp['show']) ?></b></p><?php endif ?>
<form method="post" novalidate>
  <?= Session::csrfField() ?>
  <label class="field">One-time password <input name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
    <?php if ($error): ?><span class="error" role="alert"><?= e($error) ?></span><?php endif ?></label>
  <button class="btn wide">Verify</button>
</form>
<p class="center"><a href="<?= url('phone') ?>">Send a new code</a></p>
