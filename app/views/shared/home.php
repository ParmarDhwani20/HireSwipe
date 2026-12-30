<h1 class="sr"><?= $role === 'seeker' ? 'Job cards' : 'Candidate cards' ?></h1>
<div class="home">
  <div class="stage">
    <div id="deck" data-action="<?= url($role === 'seeker' ? 'job-swipe' : 'candidate-swipe') ?>"><?= $cards ?></div>
  </div>
  <nav class="waiting" aria-label="Waiting for you">
    <?php foreach ($waiting as [$ico, $label, $count, $link]): ?>
    <a href="<?= e($link) ?>"><?= icon($ico) ?><b><?= $count ?></b><span><?= e($label) ?></span></a>
    <?php endforeach ?>
  </nav>
</div>
