<?php $key = $role === 'employer' ? 'logo' : 'picture' ?>
<section class="me">
  <form method="post" enctype="multipart/form-data" action="<?= url('profile-picture') ?>"><?= Session::csrfField() ?>
    <label class="me-photo"><img src="<?= fileUrl($key, $profile['id'], $profile[$key]) ?>" alt="Your <?= $key ?>"><span><?= icon('camera') ?></span>
      <input type="file" name="<?= $key ?>" accept="image/jpeg,image/png" data-crop="submit" aria-label="Change <?= $key ?>"></label></form>
  <h1><?= e($profile[$role === 'employer' ? 'company_name' : 'name']) ?></h1>
  <p class="meta"><?= e($user['email']) ?></p>
</section>
<nav class="menu" aria-label="Profile">
  <a href="<?= url('edit-profile') ?>"><?= icon('pencil') ?><span>Edit profile</span><?= icon('chevron-right') ?></a>
  <a href="<?= url('notify-settings') ?>"><?= icon('bell') ?><span>Push notification</span><?= icon('chevron-right') ?></a>
  <a href="<?= url('plans') ?>"><?= icon('card') ?><span>Update plan</span><small><?= e(ucfirst($plan['plan'] ?? '')) ?></small><?= icon('chevron-right') ?></a>
  <?php if (!$user['phone_verified_at']): ?><a href="<?= url('phone') ?>"><?= icon('phone') ?><span>Verify phone number</span><?= icon('chevron-right') ?></a><?php endif ?>
  <form method="post" action="<?= url('switch') ?>"><?= Session::csrfField() ?><button><?= icon('switch') ?><span>Switch user</span><small>to <?= $role === 'employer' ? 'job seeker' : 'employer' ?></small><?= icon('chevron-right') ?></button></form>
  <form method="post" action="<?= url('signout') ?>"><?= Session::csrfField() ?><button><?= icon('exit') ?><span>Sign out</span></button></form>
</nav>
<?php if ($role === 'seeker'): ?>
<section class="cv-box"><h2><?= icon('cv') ?> Your CV</h2>
  <p><a href="<?= fileUrl('cv', $profile['id'], $profile['cv_file']) ?>"><?= e($profile['cv_name']) ?></a> (<?= sizeText($profile['cv_size']) ?>)</p>
  <form method="post" enctype="multipart/form-data" action="<?= url('profile-cv') ?>"><?= Session::csrfField() ?>
    <label class="cv-pick"><?= icon('download') ?><span data-file-name data-size>Choose a new PDF</span><input type="file" name="cv" accept="application/pdf,.pdf"></label>
    <button class="btn dark">Upload CV</button></form></section>
<?php endif ?>
