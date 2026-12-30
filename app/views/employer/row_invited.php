<article class="item" data-item>
  <img src="<?= fileUrl('picture', $row['seeker_id'], $row['picture']) ?>" alt="">
  <div class="grow"><h2><a href="<?= url('candidate', ['id' => $row['seeker_id']]) ?>"><?= e($row['name']) ?></a></h2><p><?= e($row['title']) ?><?= $row['job_deleted'] ? ' (closed)' : '' ?></p>
    <p class="meta">Invited <?= timeTag($row['created_at']) ?></p></div>
  <?= View::partial('shared/status', ['status' => $row['status']]) ?>
</article>
