<article class="detail">
  <div class="detail-head">
    <img class="photo" src="<?= fileUrl('picture', $person['id'], $person['picture']) ?>" alt="">
    <div><h1><?= e($person['name']) ?>, <?= (int) $person['age'] ?></h1><p class="over"><?= e($person['industry']) ?></p></div>
  </div>
  <dl class="facts wide-facts">
    <div><?= icon('coin') ?><dt>Expects</dt><dd><?= e(money($person['salary'])) ?></dd></div>
    <div><?= icon('medal') ?><dt>Experience</dt><dd><?= years($person['experience']) ?></dd></div>
    <div><?= icon('clock') ?><dt>Employment</dt><dd><?= e($person['employment_type']) ?></dd></div>
    <div><?= icon('building') ?><dt>Work type</dt><dd><?= e($person['work_type'] ?: 'Any') ?></dd></div>
    <div><?= icon('cap') ?><dt>Qualification</dt><dd><?= e($person['qualification']) ?></dd></div>
    <div><?= icon('globe') ?><dt>Nationality</dt><dd><?= e($person['nationality']) ?></dd></div>
  </dl>
  <p class="place"><?= icon('pin') ?> <?= e($person['address']) ?></p>
  <?php if ($person['about']): ?><h2>About</h2><p class="pre"><?= e($person['about']) ?></p><?php endif ?>
  <h2>Tickets</h2>
  <ul class="plain-list"><?php foreach ($person['tickets'] as $t): ?>
    <li><?= icon('medal') ?> <?= e($t['name']) ?><?php if ($t['file']): ?> <a href="<?= url('file', ['kind' => 'ticket', 'id' => $t['id']]) ?>">Download PDF</a><?php endif ?></li>
  <?php endforeach ?></ul>
  <?php if ($person['trait_names']): ?><h2>Looks for in a company</h2><p><?php foreach ($person['trait_names'] as $n): ?><span class="tag"><?= e($n) ?></span> <?php endforeach ?></p><?php endif ?>
  <a class="btn dark wide" href="<?= fileUrl('cv', $person['id'], $person['cv_file']) ?>"><?= icon('download') ?> Download CV (<?= sizeText($person['cv_size']) ?>)</a>
</article>
