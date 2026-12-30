<article class="item" data-item>
  <img src="<?= fileUrl('picture', $row['id'], $row['picture']) ?>" alt="">
  <div class="grow"><h2><a href="<?= url('candidate', ['id' => $row['id']]) ?>"><?= e($row['name']) ?></a></h2><p><?= e($row['industry']) ?></p>
    <p class="meta"><?= years($row['experience']) ?>, <?= e(money($row['salary'])) ?>, <?= e($row['address']) ?></p></div>
  <button type="button" class="btn small" data-invite="<?= $row['id'] ?>" data-name="<?= e($row['name']) ?>" data-invited="<?= e($row['invited_jobs']) ?>">Invite</button>
</article>
