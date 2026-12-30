<?php $ico = ['match_found' => 'match', 'meetings' => 'video', 'invitations' => 'send', 'applicants' => 'user', 'relevant_jobs' => 'briefcase'][$row['type']] ?? 'megaphone' ?>
<article class="item note<?= $row['is_read'] ? '' : ' unread' ?>">
  <span class="note-icon"><?= icon($ico) ?></span>
  <div class="grow"><h2><?= e($row['title']) ?></h2><p><?= e($row['message']) ?></p><p class="meta"><?= timeTag($row['created_at']) ?></p></div>
</article>
