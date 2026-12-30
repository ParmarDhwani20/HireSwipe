<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#fff3ea">
  <meta name="description" content="HireSwipe matches employers and job seekers one card at a time.">
  <title><?= e($title ? "$title - HireSwipe" : 'HireSwipe') ?></title>
  <link rel="icon" href="assets/logo.svg" type="image/svg+xml">
  <link rel="preload" href="assets/fonts/gabarito.woff2" as="font" type="font/woff2" crossorigin>
  <?php if (str_contains($content, 'data-map')): ?><link rel="stylesheet" href="<?= asset('vendor/leaflet/leaflet.css') ?>"><?php endif ?>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <?php if ($layout === 'landing'): ?><link rel="stylesheet" href="<?= asset('css/landing.css') ?>"><?php endif ?>
  <script src="<?= asset('js/transitions.js') ?>"></script>
</head>
