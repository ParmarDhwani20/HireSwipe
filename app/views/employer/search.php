<div class="page-head"><?= icon('search') ?><h1>Search</h1></div>
<div class="pills">
  <?php foreach (SearchController::TABS as $id => $label): ?><a href="<?= url('search', ['tab' => $id]) ?>"<?= $tab === $id ? ' aria-current="true"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
</div>
<?php if ($tab === 'people'): ?>
<form class="search" method="get" data-search><input type="hidden" name="page" value="search"><input type="hidden" name="tab" value="people">
  <label class="searchbox"><?= icon('search') ?><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search by name" aria-label="Search people by name" autocomplete="off"></label>
  <div class="filters">
    <select name="industry" aria-label="Industry"><option value="">Any industry</option>
      <?php foreach (Lists::industries() as $i): ?><option value="<?= $i['id'] ?>"<?= $filters['industry'] == $i['id'] ? ' selected' : '' ?>><?= e($i['name']) ?></option><?php endforeach ?></select>
    <select name="experience" aria-label="Experience"><option value="">Any experience</option>
      <?php foreach ([1, 3, 5, 10] as $n): ?><option value="<?= $n ?>"<?= $filters['experience'] == $n ? ' selected' : '' ?>><?= $n ?>+ years</option><?php endforeach ?></select>
    <input name="location" value="<?= e($filters['location']) ?>" placeholder="City" aria-label="Location" autocomplete="off">
  </div></form>
<dialog id="invite-box" class="box">
  <h2>Invite <span data-name></span></h2>
  <?php if ($jobs): ?>
  <form method="post" action="<?= url('invite') ?>" data-ajax><?= Session::csrfField() ?><input type="hidden" name="seeker_id">
    <label class="field">Which job is this for?
      <select name="job_id"><?php foreach ($jobs as $j): ?><option value="<?= $j['id'] ?>"><?= e($j['title']) ?></option><?php endforeach ?></select></label>
    <p class="hint" data-all-invited hidden>You already invited this person to all your jobs.</p>
    <div class="row-actions"><button type="button" class="btn ghost" data-close>Cancel</button><button class="btn">Send invitation</button></div></form>
  <?php else: ?>
    <p><?= e(t('invite_no_jobs')) ?></p>
    <div class="row-actions"><button type="button" class="btn ghost" data-close>Cancel</button><a class="btn" href="<?= url('post-job') ?>">Post a job</a></div>
  <?php endif ?>
</dialog>
<?php endif ?>
<div class="list" data-list><?= $list ?></div>
