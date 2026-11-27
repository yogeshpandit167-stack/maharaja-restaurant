<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/includes/store.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        $message = add_reservation('website');
        flash('ok', $message . ' The front desk can see it now.');
    } catch (Throwable $error) {
        flash('err', $error->getMessage());
    }
    redirect_to('index.php#reserve');
}

$flash = take_flash();
$dishes = [
    ['Butter chicken', 'Tomato gravy, kasuri methi, roomali roti', '₹420', 'Signature'],
    ['Dal makhani', 'Black lentils simmered overnight', '₹280', 'Vegetarian'],
    ['Paneer tikka', 'Charcoal, hung curd, mint chutney', '₹340', 'Starter'],
    ['Lucknowi biryani', 'Saffron rice, raita, burani', '₹460', 'Main'],
    ['Malabar fish curry', 'Coconut, kokum, steamed rice', '₹490', 'Coastal'],
    ['Gulab jamun', 'Warm, with saffron rabdi', '₹180', 'Sweet'],
];
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Maharaja Restaurant</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/site.css">
</head>
<body>
  <div class="wrap">
    <header class="top">
      <a class="brand" href="index.php">
        <span class="mark">M</span>
        <span><strong>Maharaja</strong><span>Restaurant</span></span>
      </a>
      <nav>
        <a href="#menu">Menu</a>
        <a href="#reserve">Reserve</a>
        <a href="desk.php">Front desk</a>
      </nav>
    </header>

    <section class="hero">
      <div class="hero-copy">
        <div class="eyebrow">North Indian dining room</div>
        <h1>Supper under the old brass lamps.</h1>
        <p>A neighbourhood restaurant for slow lunches and late tables. Book from here, and the host stand sees the name before you arrive.</p>
        <div class="hero-actions">
          <a class="btn" href="#reserve">Book a table</a>
          <a class="btn ghost" href="desk.php" style="color:#fff8ef;border-color:rgba(255,248,239,.45)">Open the desk</a>
        </div>
      </div>
      <div class="hero-side">
        <article class="panel">
          <h3>Hours</h3>
          <ul class="hours">
            <li><span>Lunch</span><span>12:00 – 15:30</span></li>
            <li><span>Dinner</span><span>18:30 – 23:00</span></li>
            <li><span>Monday</span><span>Closed</span></li>
          </ul>
        </article>
        <article class="panel">
          <h3>Find us</h3>
          <p>14 Palace Road, near the old clock tower. Call the desk on 011-4000-2210.</p>
        </article>
      </div>
    </section>

    <section class="section" id="menu">
      <h2>From the kitchen</h2>
      <p class="lead">A short card. The full menu is at the table.</p>
      <div class="grid">
        <?php foreach ($dishes as $dish): ?>
          <article class="dish">
            <div class="tag"><?= e($dish[3]) ?></div>
            <b><?= e($dish[0]) ?></b>
            <p><?= e($dish[1]) ?></p>
            <div class="price"><?= e($dish[2]) ?></div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="section" id="reserve">
      <h2>Reserve</h2>
      <p class="lead">Parties up to 12. Larger tables, call the desk.</p>
      <?php if ($flash): ?>
        <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
      <form class="panel" method="post" action="index.php#reserve">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="row">
          <label>Name <input name="name" required maxlength="80" autocomplete="name"></label>
          <label>Phone <input name="phone" required maxlength="20" autocomplete="tel"></label>
        </div>
        <div class="row">
          <label>Party <input name="party" type="number" min="1" max="12" value="2" required></label>
          <label>Date <input name="date" type="date" value="<?= e($today) ?>" required></label>
        </div>
        <div class="row">
          <label>Time <input name="time" type="time" value="19:30" required></label>
          <label>Note <input name="notes" maxlength="160" placeholder="Occasion, high chair, window"></label>
        </div>
        <button class="btn" type="submit">Send to the desk</button>
      </form>
    </section>

    <footer class="site-footer">
      <span>Maharaja Restaurant</span>
      <span>Host stand lives on the front desk page.</span>
    </footer>
  </div>
</body>
</html>
