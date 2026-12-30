<article class="item" data-item>
  <img src="<?= fileUrl('picture', $row['seeker_id'], $row['picture']) ?>" alt="">
  <div class="grow"><h2><a href="<?= url('candidate', ['id' => $row['seeker_id']]) ?>"><?= e($row['name']) ?></a></h2><p>Applied to <?= e($row['title']) ?></p>
    <p class="meta"><?= years($row['experience']) ?>, <?= timeTag($row['applied_at']) ?></p></div>
  <?php if ($row['interview_id'] || $row['job_deleted']): ?><?= View::partial('shared/status', ['status' => $row['interview_id'] ? 'interview' : 'closed']) ?>
  <?php else: ?><form method="post" action="<?= url('like-applicant') ?>" data-ajax class="item-actions"><?= Session::csrfField() ?><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn small">Interested</button></form><?php endif ?>
</article>
