<article class="item" data-item>
  <img src="<?= fileUrl('logo', $row['employer_id'], $row['logo']) ?>" alt="">
  <div class="grow"><h2><a href="<?= url('job', ['id' => $row['id']]) ?>"><?= e($row['title']) ?></a></h2><p><?= e($row['company_name']) ?></p>
    <p class="meta"><?= e($row['employment_type']) ?>, <?= e(money($row['salary'])) ?>, <?= e($row['address']) ?></p></div>
  <form method="post" action="<?= url('apply-job') ?>" data-ajax class="item-actions"><?= Session::csrfField() ?><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn small">Apply</button></form>
</article>
