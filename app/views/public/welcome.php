<?php
/** Public front page. landing.js moves everything marked data-k as the page scrolls. */
$card = fn(string $k, string $class, string $img, string $title, string $sub, array $facts, string $stamp) =>
    '<article class="show-card ' . $class . '" data-k="' . $k . '"><span class="show-photo"><img src="assets/img/' . $img . '.webp" alt="" width="360" height="360"></span>'
    . '<h3>' . e($title) . '</h3><p>' . e($sub) . '</p><ul>'
    . implode('', array_map(fn($f) => '<li>' . icon($f[0]) . e($f[1]) . '</li>', $facts)) . '</ul><b class="stamp ' . strtolower($stamp) . '" data-k="' . $k . '-stamp">' . $stamp . '</b></article>';
$steps = [
    ['See one job at a time', 'Swipe left and that job never comes back. Swipe right to show interest.'],
    ['Employers see the other side', 'They get one person at a time, with experience, expected salary and a CV to download.'],
    ['Both say yes', 'When the interest is shared, it is a match. An accepted invitation counts too.'],
    ['The interview link is ready', 'A video room is created for both of you straight away. Press Join.'],
];
$ring = [['badge', 'Name'], ['calendar', 'Age'], ['pin', 'Location'], ['globe', 'Nationality'], ['cap', 'Qualification'], ['medal', 'Tickets'],
    ['briefcase', 'Experience'], ['coin', 'Expected salary'], ['clock', 'Employment type'], ['building', 'Industries'], ['camera', 'Picture'], ['cv', 'CV']];
?>
<section class="story" data-story>
  <div class="story-pin">
    <div class="story-text">
      <div class="step first on">
        <h1>Hiring, one card at a time</h1>
        <p>Job seekers swipe through jobs. Employers swipe through people. When both say yes, the interview is one tap away.</p>
        <p class="cta"><a class="btn" href="<?= url('signup') ?>">Create account</a> <a class="btn ghost" href="<?= url('signin') ?>">Sign in</a></p>
      </div>
      <?php foreach ($steps as [$title, $text]): ?>
      <div class="step"><h2><?= e($title) ?></h2><p><?= e($text) ?></p></div>
      <?php endforeach ?>
    </div>
    <div class="scene" aria-hidden="true">
      <div class="camera">
        <?php foreach (['briefcase', 'coin', 'cap', 'send', 'clock', 'medal', 'bell', 'pin'] as $i => $n): ?><span class="float f<?= $i + 1 ?>"><?= icon($n) ?></span><?php endforeach ?>
        <div class="world" data-k="world">
          <?= $card('c3', 'job', 'logo-kite', 'Front End Intern', 'Bluekite Software', [['coin', '₹12,000'], ['building', 'Hybrid']], 'Reject') ?>
          <?= $card('c1', 'job', 'logo-arrow', 'Fleet App Developer', 'Swiftway Logistics', [['coin', '₹42,000'], ['building', 'Remote']], 'Accept') ?>
          <?= $card('c2', 'job', 'logo-cup', 'Weekend Cook', 'Harbour Cafe', [['coin', '₹12,000'], ['building', 'On-site']], 'Reject') ?>
          <?= $card('p', 'person', 'person-arjun', 'Arjun Mehta, 24', 'Information & Communication Technology', [['coin', '₹38,000'], ['medal', '1 year']], 'Accept') ?>
        </div>
        <span class="medal" data-k="medal"><?= icon('match') ?></span>
        <div class="call" data-k="call">
          <div class="faces"><img src="assets/img/person-arjun.webp" alt="" width="360" height="360"><img src="assets/img/person-sneha.webp" alt="" width="360" height="360"></div>
          <p><?= icon('video') ?> Fleet App Developer <span class="btn small">Join</span></p>
        </div>
      </div>
    </div>
    <div class="story-dots" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
  </div>
</section>

<section class="ring-story" data-ring>
  <div class="ring-pin">
    <h2>Twelve short questions, no long form</h2>
    <p>Setup asks one thing per screen and keeps your answers if you stop halfway.</p>
    <div class="ring-scene"><ol class="ring">
      <?php foreach ($ring as $i => [$n, $label]): ?><li style="--n:<?= $i ?>"><?= icon($n) ?><span><?= e($label) ?></span></li><?php endforeach ?>
    </ol></div>
  </div>
</section>

<section class="sides">
  <h2>One account, both sides</h2>
  <p>Hire today and look for work tomorrow. Switch roles from your profile without signing out.</p>
  <div class="side-grid">
    <article class="side-panel seekers" data-lean="1">
      <?= icon('briefcase') ?>
      <h3>Looking for work</h3>
      <ul>
        <li><?= icon('search') ?> Search jobs by title, company or city</li>
        <li><?= icon('send') ?> Accept or decline invitations</li>
        <li><?= icon('cv') ?> Keep one profile and one CV up to date</li>
      </ul>
      <a class="btn" href="<?= url('signup') ?>">Create a job seeker profile</a>
    </article>
    <article class="side-panel hirers" data-lean="-1">
      <?= icon('building') ?>
      <h3>Looking for an employee</h3>
      <ul>
        <li><?= icon('post') ?> Post as many jobs as you need</li>
        <li><?= icon('people') ?> Invite people to a chosen job</li>
        <li><?= icon('bell') ?> See who applied and open their CV</li>
      </ul>
      <a class="btn" href="<?= url('signup') ?>">Create an employer profile</a>
    </article>
  </div>
</section>

<footer class="site-foot">
  <p class="brand"><img src="assets/logo.svg" alt="" width="36" height="36"> HireSwipe</p>
  <p>Efficient recruitment processes</p>
</footer>
