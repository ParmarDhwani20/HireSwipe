<?php if (!$jobs): ?>
  <?= View::partial('shared/empty') ?>
<?php endif ?>
<?php foreach ($jobs as $i => $j): // the next cards wait behind the first ?>
<article class="swipe-card<?= $i ? ' behind' : '' ?>" style="--i:<?= $i ?>"<?= $i ? ' aria-hidden="true" inert' : '' ?>>
  <a class="card-link" href="<?= url('job', ['id' => $j['id']]) ?>" draggable="false">
    <span class="card-photo logo"><img src="<?= fileUrl('logo', $j['employer_id'], $j['logo']) ?>" alt="" draggable="false"></span>
    <h2><?= e($j['title']) ?></h2>
    <p class="over"><?= e($j['company_name']) ?></p>
    <dl class="facts">
      <div><?= icon('clock') ?><dt>Employment</dt><dd><?= e($j['employment_type']) ?></dd></div>
      <div><?= icon('medal') ?><dt>Experience</dt><dd><?= years($j['experience']) ?></dd></div>
      <div><?= icon('coin') ?><dt>Salary</dt><dd><?= e(money($j['salary'])) ?></dd></div>
      <div><?= icon('building') ?><dt>Workplace</dt><dd><?= e($j['workplace_type']) ?></dd></div>
    </dl>
    <span class="more">See full details</span>
  </a>
  <?= View::partial('shared/swipe_form', ['page' => 'job-swipe', 'id' => $j['id'], 'deck' => true]) ?>
</article>
<?php endforeach ?>
