<div class="page-head"><?= icon('megaphone') ?><h1>Notification Center</h1></div>
<form method="post" class="switches" data-switches><?= Session::csrfField() ?>
  <label class="switch master"><span>All notifications</span><input type="checkbox" role="switch" data-key="all"<?= $master ? ' checked' : '' ?>></label>
  <?php foreach (t('settings')[$role] as $key => $label): ?>
  <label class="switch"><span><?= e($label) ?></span><input type="checkbox" role="switch" data-key="<?= e($key) ?>"<?= $settings[$key] ? ' checked' : '' ?>></label>
  <?php endforeach ?>
</form>
