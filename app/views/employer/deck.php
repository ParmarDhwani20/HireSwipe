<?php if (!$people): ?>
  <?= View::partial('shared/empty') ?>
<?php endif ?>
<?php foreach ($people as $i => $p): // the next cards wait behind the first ?>
<article class="swipe-card<?= $i ? ' behind' : '' ?>" style="--i:<?= $i ?>"<?= $i ? ' aria-hidden="true" inert' : '' ?>>
  <a class="card-link" href="<?= url('candidate', ['id' => $p['id']]) ?>" draggable="false">
    <span class="card-photo"><img src="<?= fileUrl('picture', $p['id'], $p['picture']) ?>" alt="" draggable="false"></span>
    <?php if ($p['liked_jobs']): ?><span class="liked"><?= icon('check') ?> Interested in <?= e($p['liked_jobs']) ?></span><?php endif ?>
    <h2><?= e($p['name']) ?>, <?= (int) $p['age'] ?></h2>
    <p class="over"><?= e($p['industry']) ?></p>
    <dl class="facts three">
      <div><?= icon('clock') ?><dt>Employment</dt><dd><?= e($p['employment_type']) ?></dd></div>
      <div><?= icon('medal') ?><dt>Experience</dt><dd><?= years($p['experience']) ?></dd></div>
      <div><?= icon('coin') ?><dt>Expects</dt><dd><?= e(money($p['salary'])) ?></dd></div>
    </dl>
    <span class="more">See full profile</span>
  </a>
  <?= View::partial('shared/swipe_form', ['page' => 'candidate-swipe', 'id' => $p['id'], 'deck' => true]) ?>
</article>
<?php endforeach ?>
