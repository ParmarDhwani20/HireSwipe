<?php require __DIR__ . '/head.php' ?>
<body class="landing">
<div class="sky" aria-hidden="true"><i></i><i></i><i></i></div>
<header class="site-top">
  <a class="brand" href="index.php"><img src="assets/logo.svg" alt="" width="36" height="36"> HireSwipe</a>
  <a class="btn small ghost" href="<?= url('signin') ?>">Sign in</a>
</header>
<main><?= $content ?></main>
<script src="<?= asset('js/landing.js') ?>"></script>
</body>
</html>
