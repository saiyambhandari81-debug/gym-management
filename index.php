<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$services = $pdo->query('SELECT * FROM services ORDER BY price_monthly ASC')->fetchAll();
$equipment = $pdo->query('SELECT * FROM equipment ORDER BY category, name')->fetchAll();
$trainers = $pdo->query('SELECT * FROM trainers ORDER BY name')->fetchAll();

layout_head('Home', 'public');
layout_nav('public');
?>
<section class="hero" id="top">
    <div>
        <h1>Stay fit — no matter what.</h1>
        <p class="hero-lead">FitLife exists so every member keeps moving forward. We pair smart daily goals with real coaching and serious equipment — priced for real life.</p>
        <p style="margin-top:1.5rem;">
            <a class="btn btn-primary" href="register.php">Start your plan</a>
            <a class="btn btn-ghost" href="#services" style="margin-left:0.5rem;">See services</a>
        </p>
    </div>
    <div class="hero-card">
        <div class="hero-stat"><span>Vision</span><strong>Budget</strong></div>
        <div class="hero-stat"><span>Best-in-class gear</span><strong>100%</strong></div>
        <div class="hero-stat"><span>Daily goals</span><strong>On track</strong></div>
    </div>
</section>

<section id="mission">
    <h2 class="section-title">Mission</h2>
    <div class="card" style="max-width:720px;">
        <p>We assure that every member stays fit no matter what life throws at them — through structured goals, trainer support, and a community that shows up.</p>
    </div>
</section>

<section id="vision">
    <h2 class="section-title">Vision</h2>
    <div class="card" style="max-width:720px;">
        <p>Deliver the best services and equipment on a budget, so progress isn’t a luxury. Your plan adapts to your weight, height, and target — fat loss or muscle gain.</p>
    </div>
</section>

<section id="services">
    <h2 class="section-title">Services</h2>
    <div class="grid-cards">
        <?php foreach ($services as $s): ?>
            <article class="card">
                <h3><?= h($s['name']) ?></h3>
                <p><?= h($s['description']) ?></p>
                <?php if ($s['price_monthly'] !== null): ?>
                    <span class="price-tag">From $<?= h(number_format((float) $s['price_monthly'], 2)) ?>/mo</span>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section id="equipment">
    <h2 class="section-title">Equipment &amp; floor</h2>
    <div class="grid-cards">
        <?php foreach ($equipment as $e): ?>
            <article class="card">
                <h3><?= h($e['name']) ?></h3>
                <?php if ($e['category']): ?>
                    <p style="color:var(--accent);font-weight:600;font-size:0.85rem;margin:0 0 0.35rem;"><?= h($e['category']) ?></p>
                <?php endif; ?>
                <p><?= h($e['description']) ?></p>
                <p style="margin-top:0.75rem;color:var(--text-muted);font-size:0.9rem;">Qty: <strong style="color:var(--text);"><?= (int) $e['quantity'] ?></strong></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section id="team">
    <h2 class="section-title">Team</h2>
    <p class="subtle">Trainers who match your goal — names, specialties, and faces you’ll see on the floor.</p>
    <div class="team-grid">
        <?php foreach ($trainers as $t): ?>
            <article class="team-card">
                <img src="<?= h($t['photo_url']) ?>" alt="<?= h($t['name']) ?>" loading="lazy" width="400" height="400"
                     onerror="this.src='assets/img/trainer-placeholder.svg'">
                <div class="body">
                    <h3><?= h($t['name']) ?></h3>
                    <div class="role"><?= h($t['specialty']) ?></div>
                    <?php if (!empty($t['bio'])): ?>
                        <p style="color:var(--text-muted);font-size:0.9rem;margin:0;"><?= h($t['bio']) ?></p>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php layout_footer('public');
