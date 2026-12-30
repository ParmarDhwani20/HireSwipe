<article class="item" data-item>
  <img src="<?= fileUrl('logo', $row['employer_id'], $row['logo']) ?>" alt="">
  <div class="grow"><h2><a href="<?= url('job', ['id' => $row['job_id']]) ?>"><?= e($row['company_name']) ?></a></h2><p><?= e($row['title']) ?></p>
    <p class="meta"><?= e($row['employment_type']) ?>, <?= e($row['address']) ?></p></div>
  <?php if ($row['status'] === 'pending'): ?>
  <form method="post" action="<?= url('answer-invite') ?>" data-ajax class="item-actions"><?= Session::csrfField() ?><input type="hidden" name="id" value="<?= $row['id'] ?>">
    <button class="btn small reject" name="choice" value="decline">Decline</button><button class="btn small" name="choice" value="accept">Accept</button></form>
  <?php else: ?><?= View::partial('shared/status', ['status' => $row['status']]) ?><?php endif ?>
</article>
