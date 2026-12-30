<?php $art = $data['art'] ?? 'match'; require __DIR__ . '/head.php' ?>
<body class="auth <?= e($data['role'] ?? '') ?>">
<div class="sky" aria-hidden="true"><i></i><i></i><i></i></div>
<main class="auth-main">
  <a class="brand" href="index.php"><img src="assets/logo.svg" alt="" width="34" height="34"> HireSwipe</a>
  <div class="panel">
    <?= icon($art, 'panel-art') ?>
    <?= $content ?>
  </div>
</main>
<aside class="hero" aria-hidden="true">
  <div class="orbit" data-tilt>
    <?= icon($art, 'hero-art') ?>
    <?php foreach (array_diff(['briefcase', 'coin', 'video', 'send', 'cap', 'people'], [$art]) as $small): ?><?= icon($small, 'sat') ?><?php endforeach ?>
  </div>
  <p class="tagline">Efficient recruitment processes</p>
</aside>
<?php require __DIR__ . '/foot.php' ?>
