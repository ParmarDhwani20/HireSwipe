<div class="page-head"><?= icon('pencil') ?><h1>Edit Basic Details</h1></div>
<form method="post" enctype="multipart/form-data" class="form" novalidate>
  <?= Session::csrfField() ?>
  <?php foreach ($keys as $key): ?>
    <?= View::partial('fields/field', ['form' => $role, 'key' => $key, 'value' => $values[$key] ?? null, 'error' => $errors[$key] ?? null, 'wizard' => false]) ?>
  <?php endforeach ?>
  <button class="btn wide">Save changes</button>
</form>
