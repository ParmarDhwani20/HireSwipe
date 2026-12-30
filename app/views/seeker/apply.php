<div class="page-head"><?= icon('briefcase') ?><h1>Apply</h1></div>
<div class="pills">
  <?php foreach (ApplyController::TABS as $id => $label): ?><a href="<?= url('apply', ['tab' => $id]) ?>"<?= $tab === $id ? ' aria-current="true"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
</div>
<?php if ($tab === 'more'): ?>
<form class="search" method="get" data-search><input type="hidden" name="page" value="apply"><input type="hidden" name="tab" value="more">
  <label class="searchbox"><?= icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Job title, company or city" aria-label="Search jobs" autocomplete="off"></label></form>
<?php endif ?>
<div class="list" data-list><?= $list ?></div>
