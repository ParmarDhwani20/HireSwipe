<article class="item" data-item>
  <div class="grow"><h2><a href="<?= url('job', ['id' => $row['id']]) ?>"><?= e($row['title']) ?></a></h2>
    <p><?= e($row['job_type']) ?>, <?= e($row['workplace_type']) ?>, <?= e(money($row['salary'])) ?></p><p class="meta">Posted <?= timeTag($row['created_at']) ?></p></div>
  <div class="item-actions"><a class="btn small ghost" href="<?= url('edit-job', ['id' => $row['id']]) ?>"><?= icon('pencil') ?> Edit</a>
  <form method="post" action="<?= url('delete-job') ?>" data-ajax data-confirm="<?= e(t('job_delete_confirm')) ?>"><?= Session::csrfField() ?><input type="hidden" name="id" value="<?= $row['id'] ?>">
    <button class="btn small reject"><?= icon('trash') ?> Delete</button></form></div>
</article>
