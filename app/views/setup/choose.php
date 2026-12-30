<h1>What brings you here?</h1>
<p class="hint">You can add the other role later from your profile.</p>
<div class="choices">
  <a class="to-employer" href="<?= url('setup', ['role' => 'employer']) ?>"><?= icon('building') ?><b>Looking for an Employee</b><span>Post jobs and meet candidates</span></a>
  <a class="to-seeker" href="<?= url('setup', ['role' => 'seeker']) ?>"><?= icon('briefcase') ?><b>Looking for Work</b><span>Browse jobs and get invited</span></a>
</div>
<form method="post" action="<?= url('signout') ?>" class="center"><?= Session::csrfField() ?><button class="link">Sign out</button></form>
