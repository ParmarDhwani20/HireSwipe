<?php
/** One form field. $form: employer, seeker or job. $wizard: the question is already shown above. */
$label  = fieldLabel($key, $form);
$long   = in_array($key, ['job_detail', 'about', 'description'], true);
$number = in_array($key, ['age', 'experience'], true);
$types  = $form === 'seeker' ? Lists::SEEKER_TYPES : Lists::EMPLOYER_TYPES;
$chips  = [
    'employment_type' => ['radio', array_combine($types, $types)],
    'work_type'       => ['radio', array_combine(array_keys(Lists::WORKPLACE_TYPES), array_keys(Lists::WORKPLACE_TYPES))],
    'workplace_type'  => ['radio', array_combine(array_keys(Lists::WORKPLACE_TYPES), array_keys(Lists::WORKPLACE_TYPES))],
][$key] ?? null;
if ($key === 'industries' || $key === 'traits') {
    $chips = ['checkbox', array_column($key === 'traits' ? Lists::traits() : Lists::industries(), 'name', 'id')];
}
$errorHtml = $error ? '<span class="error" role="alert">' . e($error) . '</span>' : '';
?>
<?php if ($chips): ?>
  <fieldset class="field chips">
    <legend<?= $wizard ? ' class="sr"' : '' ?>><?= e($label) ?></legend>
    <?php foreach ($chips[1] as $id => $text):
        $on = $chips[0] === 'radio' ? $value === (string) $id : in_array($id, (array) $value); ?>
      <label class="chip"><input type="<?= $chips[0] ?>" name="<?= e($key) . ($chips[0] === 'checkbox' ? '[]' : '') ?>" value="<?= e($id) ?>"<?= $on ? ' checked' : '' ?>><span><?= e($text) ?></span></label>
    <?php endforeach ?>
    <?= $errorHtml ?>
  </fieldset>

<?php elseif ($key === 'location'): ?>
  <fieldset class="field" data-map>
    <legend<?= $wizard ? ' class="sr"' : '' ?>><?= e($label) ?></legend>
    <div class="with-button">
      <input name="address" value="<?= e($value['address'] ?? '') ?>" maxlength="500" placeholder="Street, area, city" aria-label="Address" autocomplete="off">
      <button type="button" class="btn dark" data-find>Find</button>
    </div>
    <ul class="places" hidden></ul>
    <div class="map" role="application" aria-label="Map. Click to pin the place."></div>
    <div class="map-foot"><span data-pin-text></span><button type="button" class="link" data-locate><?= icon('pin') ?> Use my location</button></div>
    <input type="hidden" name="latitude" value="<?= e($value['latitude'] ?? '') ?>">
    <input type="hidden" name="longitude" value="<?= e($value['longitude'] ?? '') ?>">
    <?= $errorHtml ?>
  </fieldset>

<?php elseif ($key === 'tickets'): ?>
  <fieldset class="field tickets">
    <legend<?= $wizard ? ' class="sr"' : '' ?>><?= e($label) ?></legend>
    <?php for ($i = 1; $i <= 5; $i++): $t = $value[$i] ?? null; ?>
      <div class="ticket">
        <input name="ticket[<?= $i ?>]" value="<?= e($t['name'] ?? '') ?>" maxlength="255" placeholder="Ticket <?= $i ?>" aria-label="Ticket <?= $i ?>">
        <label class="attach"><?= icon('cv') ?><span data-file-name><?= e($t['file_name'] ?? '') ?: 'Attach PDF' ?></span>
          <input type="file" name="ticket_file[<?= $i ?>]" accept="application/pdf,.pdf" aria-label="PDF for ticket <?= $i ?>"></label>
        <?php if (!empty($t['file'])): ?><label class="mini"><input type="checkbox" name="ticket_remove[<?= $i ?>]" value="1"> Remove PDF</label><?php endif ?>
      </div>
    <?php endfor ?>
    <?= $errorHtml ?>
  </fieldset>

<?php elseif ($key === 'picture' || $key === 'logo'): ?>
  <div class="field uploader">
    <label class="photo-pick">
      <img data-crop-preview alt="" <?= $value ? 'src="' . e(url('file', ['kind' => 'draft', 'role' => $form, 'v' => substr(md5($value), 0, 6)])) . '"' : 'hidden' ?>>
      <span><?= icon('camera') ?> Choose <?= $key === 'logo' ? 'logo' : 'picture' ?></span>
      <input type="file" name="<?= $key ?>" accept="image/jpeg,image/png" data-crop>
    </label>
    <?= $errorHtml ?>
  </div>

<?php elseif ($key === 'cv'): ?>
  <div class="field uploader">
    <label class="cv-pick"><?= icon('cv') ?>
      <span data-file-name data-size><?= $value ? e($value['name']) . ' (' . sizeText($value['size']) . ')' : 'Choose a PDF' ?></span>
      <input type="file" name="cv" accept="application/pdf,.pdf"></label>
    <?= $errorHtml ?>
  </div>

<?php elseif ($key === 'industry_id' || $key === 'job_type'):
    $options = $key === 'job_type' ? array_combine(Lists::JOB_TYPES, Lists::JOB_TYPES) : array_column(Lists::industries(), 'name', 'id'); ?>
  <label class="field"><span<?= $wizard ? ' class="sr"' : '' ?>><?= e($label) ?></span>
    <select name="<?= $key ?>"><option value="">Choose</option>
      <?php foreach ($options as $id => $text): ?><option value="<?= e($id) ?>"<?= (string) $value === (string) $id ? ' selected' : '' ?>><?= e($text) ?></option><?php endforeach ?>
    </select><?= $errorHtml ?></label>

<?php elseif ($long): ?>
  <label class="field"><span<?= $wizard ? ' class="sr"' : '' ?>><?= e($label) ?></span>
    <textarea name="<?= $key ?>" rows="5" maxlength="<?= ProfileFields::LONG_TEXT ?>"><?= e($value) ?></textarea><?= $errorHtml ?></label>

<?php else: ?>
  <label class="field"><span<?= $wizard ? ' class="sr"' : '' ?>><?= e($label) ?></span>
    <?php if ($key === 'salary'): ?>
      <span class="money"><i><?= e(config('currency')) ?></i><input name="salary" inputmode="numeric" maxlength="11" data-money value="<?= is_numeric($value) ? number_format((float) $value) : e($value) ?>"></span>
    <?php else: ?>
      <input name="<?= $key ?>" value="<?= e($value) ?>" <?= $number ? 'inputmode="numeric" maxlength="3"'
          : ($key === 'company_email' ? 'type="email" maxlength="190"' : ($key === 'contact_number' ? 'type="tel" maxlength="16"' : 'maxlength="255"')) ?>>
    <?php endif ?>
    <?= $errorHtml ?></label>
<?php endif ?>
