<div class="wizard-top">
  <a class="round" href="<?= e($back) ?>" aria-label="Back"><?= icon('chevron-left') ?></a>
  <progress max="<?= $total ?>" value="<?= $number ?>" aria-label="Setup progress"></progress>
  <span><?= $number ?> of <?= $total ?></span>
</div>
<h1><?= e(t('questions')[$role][$key] ?? t('fields')[$key][0]) ?></h1>
<?php if ($hint = t('fields')[$key][2]): ?><p class="hint"><?= e($hint) ?></p><?php endif ?>
<form method="post" enctype="multipart/form-data" novalidate data-wizard>
  <?= Session::csrfField() ?>
  <?= View::partial('fields/field', ['form' => $role, 'key' => $key, 'value' => $value, 'error' => $error, 'wizard' => true]) ?>
  <button class="btn wide"><?= $number === $total ? 'Finish' : 'Next' ?></button>
</form>
