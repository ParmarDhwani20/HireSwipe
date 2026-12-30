<?php
$role   = Auth::role();
$unread = Notification::unread(Auth::id(), $role);
$here   = query('page') ?: 'home';
$tabs = $role === 'seeker'
    ? ['home' => ['Home', 'home'], 'apply' => ['Apply', 'briefcase'], 'interviews' => ['Interview', 'video'], 'profile' => ['Profile', 'user']]
    : ['home' => ['Home', 'home'], 'post-job' => ['Post Job', 'post'], 'interviews' => ['Interview', 'video'], 'profile' => ['Profile', 'user']];
// Inner pages keep their parent tab highlighted
$parent = ['job' => $role === 'seeker' ? 'apply' : 'home', 'candidate' => 'home', 'search' => 'home', 'edit-job' => 'post-job', 'notifications' => 'home',
    'edit-profile' => 'profile', 'notify-settings' => 'profile', 'plans' => 'profile'][$here] ?? $here;
require __DIR__ . '/head.php';
?>
<body class="main <?= $role ?>">
<div class="sky" aria-hidden="true"><i></i><i></i><i></i></div>
<a class="skip" href="#content">Skip to content</a>
<header class="top">
  <a class="brand" href="<?= url('home') ?>"><img src="assets/logo.svg" alt="" width="32" height="32"> HireSwipe</a>
  <span class="role"><?= $role === 'seeker' ? 'Job seeker' : 'Employer' ?></span>
  <a class="round" href="<?= $role === 'seeker' ? url('apply', ['tab' => 'more']) : url('search') ?>" aria-label="Search"><?= icon('search') ?></a>
  <a class="round" href="<?= url('notifications') ?>" aria-label="Notifications<?= $unread ? ", $unread unread" : '' ?>"><?= icon('bell') ?><?php if ($unread): ?><b class="count"><?= $unread > 99 ? '99+' : $unread ?></b><?php endif ?></a>
</header>
<nav class="tabs" aria-label="Main">
  <?php foreach ($tabs as $page => [$label, $ico]): ?>
    <a href="<?= url($page) ?>"<?= $parent === $page ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><span><?= e($label) ?></span></a>
  <?php endforeach ?>
</nav>
<main id="content"><?= $content ?></main>
<?php require __DIR__ . '/foot.php' ?>
