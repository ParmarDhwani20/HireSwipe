<article class="detail">
  <div class="detail-head">
    <img class="photo logo" src="<?= fileUrl('logo', $job['employer_id'], $job['logo']) ?>" alt="">
    <div><p class="over"><?= e($job['company_name']) ?></p><h1><?= e($job['title']) ?></h1>
      <?php if ($job['is_deleted']): ?><span class="tag grey">Closed</span><?php endif ?></div>
  </div>
  <dl class="facts wide-facts">
    <div><?= icon('coin') ?><dt>Salary</dt><dd><?= e(money($job['salary'])) ?></dd></div>
    <div><?= icon('medal') ?><dt>Experience</dt><dd><?= years($job['experience']) ?></dd></div>
    <div><?= icon('clock') ?><dt>Employment</dt><dd><?= e($job['employment_type']) ?></dd></div>
    <div><?= icon('briefcase') ?><dt>Job type</dt><dd><?= e($job['job_type']) ?></dd></div>
    <div><?= icon('building') ?><dt>Workplace</dt><dd><?= e($job['workplace_type']) ?></dd></div>
    <div><?= icon('badge') ?><dt>Posted by</dt><dd><?= e($job['position']) ?></dd></div>
  </dl>
  <p class="place"><?= icon('pin') ?> <?= e($job['address']) ?></p>
  <?php if (trim((string) $job['description']) !== ''): ?><h2>Description</h2><p class="pre"><?= e($job['description']) ?></p><?php endif ?>
  <h2>About <?= e($job['company_name']) ?></h2><p class="pre"><?= e($job['job_detail']) ?></p>
  <?php if ($mine && !$seeker): ?>
    <a class="btn" href="<?= url('edit-job', ['id' => $job['id']]) ?>">Edit job</a>
  <?php elseif ($seeker && !$mine && !$job['is_deleted']): ?>
    <?php if (!empty($app['applied'])): ?>
      <p class="tag green">You applied to this job</p>
    <?php else: ?>
      <?php if (!$app): ?><?= View::partial('shared/swipe_form', ['page' => 'job-swipe', 'id' => $job['id']]) ?><?php endif ?>
      <form method="post" action="<?= url('apply-job') ?>"><?= Session::csrfField() ?><input type="hidden" name="id" value="<?= $job['id'] ?>">
        <button class="btn dark wide"><?= icon('send') ?> Apply for this job</button></form>
    <?php endif ?>
  <?php endif ?>
</article>
