<div class="page-head"><?= icon('post') ?><h1><?= $editing ? 'Edit Job Details' : 'Post Job' ?></h1></div>
<form method="post" class="form" novalidate>
  <?= Session::csrfField() ?>
  <label class="field">Company name <input value="<?= e($employer['company_name']) ?>" readonly></label>
  <?php foreach (ProfileFields::JOB as $key): ?>
    <?= View::partial('fields/field', ['form' => 'job', 'key' => $key, 'value' => $values[$key] ?? null, 'error' => $errors[$key] ?? null, 'wizard' => false]) ?>
  <?php endforeach ?>
  <button class="btn wide"><?= $editing ? 'Update Job' : 'Post Job' ?></button>
</form>
