<?php $active = $current && $current['is_active']; $prices = config('plan_prices') ?>
<div class="page-head"><?= icon('card') ?><h1>Update Plan</h1></div>
<?php if ($active): ?>
  <p class="hint"><?= $current['plan'] === 'trial' ? 'Your free trial' : 'Your ' . e($current['plan']) . ' plan' ?> runs until <?= str_replace('<time ', '<time data-date ', timeTag($current['end_date'])) ?>.</p>
<?php else: ?>
  <p class="alert" role="alert"><?= e(t(($current['plan'] ?? 'trial') === 'trial' ? 'trial_expired' : 'plan_expired')) ?></p>
<?php endif ?>
<div class="plans">
  <?php foreach (['monthly' => ['Monthly', '1 month'], 'quarterly' => ['Quarterly', '3 months'], 'yearly' => ['Yearly', '12 months']] as $id => [$name, $time]): $is = $active && $current['plan'] === $id; ?>
  <form method="post" class="plan<?= $is ? ' on' : '' ?>"><?= Session::csrfField() ?><input type="hidden" name="plan" value="<?= $id ?>">
    <?= icon(['monthly' => 'calendar', 'quarterly' => 'coin', 'yearly' => 'medal'][$id]) ?><h2><?= $name ?></h2><p><?= $time ?></p><p class="price"><?= e($prices[$id] ?? 'Price to be confirmed') ?></p>
    <?php if ($is): ?><span class="tag green">Current plan</span><?php else: ?><button class="btn wide">Get Started</button><?php endif ?></form>
  <?php endforeach ?>
</div>
<p class="meta">No payment is taken in this version.</p>
