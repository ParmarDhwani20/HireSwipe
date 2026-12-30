<article class="item" data-item>
  <img src="<?= fileUrl('logo', $row['employer_id'], $row['logo']) ?>" alt="">
  <div class="grow"><h2><a href="<?= url('job', ['id' => $row['job_id']]) ?>"><?= e($row['title']) ?></a></h2><p><?= e($row['company_name']) ?></p>
    <p class="meta">Applied <?= timeTag($row['applied_at']) ?></p></div>
  <?php if ($row['interview_id'] || $row['job_deleted']): ?><?= View::partial('shared/status', ['status' => $row['interview_id'] ? 'interview' : 'closed']) ?><?php endif ?>
</article>
