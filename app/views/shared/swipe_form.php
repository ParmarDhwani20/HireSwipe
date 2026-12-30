<form method="post" action="<?= url($page) ?>" class="swipe-actions"<?= empty($deck) ? "" : " data-swipe" ?>>
  <?= Session::csrfField() ?><input type="hidden" name="id" value="<?= (int) $id ?>">
  <button class="btn reject" name="choice" value="reject"><?= icon('cross') ?> Reject</button>
  <button class="btn" name="choice" value="accept"><?= icon('check') ?> Accept</button>
</form>
