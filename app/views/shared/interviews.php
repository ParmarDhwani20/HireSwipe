<div class="page-head"><?= icon('video') ?><h1>Interview</h1></div>
<h2 class="section">Schedule</h2>
<div class="list">
<?php foreach ($interviews as $n): $seeker = $role === 'seeker'; ?>
<article class="item">
  <img src="<?= $seeker ? fileUrl('logo', $n['employer_id'], $n['logo']) : fileUrl('picture', $n['seeker_id'], $n['picture']) ?>" alt="">
  <div class="grow"><h2><?= $seeker ? e($n['company_name']) : '<a href="' . url('candidate', ['id' => $n['seeker_id']]) . '">' . e($n['name']) . '</a>' ?></h2><p><?= e($n['title']) ?></p>
    <p class="meta"><?= $n['source'] === 'match' ? 'Match' : 'Accepted invitation' ?>, <?= timeTag($n['created_at']) ?></p></div>
  <a class="btn small" href="<?= e($n['meeting_link']) ?>" target="_blank" rel="noopener"><?= icon('video') ?> Join</a>
</article>
<?php endforeach ?>
<?= $interviews ? '' : View::partial('shared/empty') ?>
</div>
