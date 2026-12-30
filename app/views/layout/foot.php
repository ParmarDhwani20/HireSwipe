<div id="toasts" role="status" aria-live="polite">
  <?php foreach ($flashes as $f): ?>
    <p class="toast <?= e($f['type']) ?>"><?= icon($f['type'] === 'error' ? 'cross' : ($f['type'] === 'info' ? 'bell' : 'check')) ?><span><?= e($f['message']) ?></span></p>
  <?php endforeach ?>
</div>
<dialog id="confirm-box" class="box center">
  <?= icon('trash', 'big') ?>
  <p id="confirm-text"></p>
  <div class="row-actions">
    <button type="button" class="btn ghost" value="no">Cancel</button>
    <button type="button" class="btn danger" value="yes">Delete</button>
  </div>
</dialog>
<dialog id="match-box" class="box center">
  <div class="confetti" aria-hidden="true"></div>
  <?= icon('match', 'big pop') ?>
  <h2><?= e(t('match_title')) ?></h2>
  <p><?= e(t('match_text')) ?></p>
  <a class="btn wide" href="<?= url('interviews') ?>">Open interviews</a>
  <button type="button" class="btn ghost wide" data-close>Keep browsing</button>
</dialog>
<dialog id="crop-box" class="box center">
  <h2>Move and zoom</h2>
  <canvas id="crop-canvas" width="600" height="600" aria-label="Picture preview. Drag to move."></canvas>
  <label class="zoom">Zoom <input type="range" id="crop-zoom" min="1" max="4" step="0.01" value="1"></label>
  <div class="row-actions">
    <button type="button" class="btn ghost" data-close>Cancel</button>
    <button type="button" class="btn" id="crop-use">Use picture</button>
  </div>
</dialog>
<script type="application/json" id="messages"><?= json_encode([
    'error' => t('error'), 'pdf' => t('pdf_rules'), 'image' => t('image_rules'), 'limit' => t('char_limit'),
], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?></script>
<?php if (str_contains($content, 'data-map')): ?><script src="<?= asset('vendor/leaflet/leaflet.js') ?>"></script><?php endif ?>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
