<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/includes/store.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        handle_desk_post();
    } catch (Throwable $error) {
        flash('err', $error->getMessage());
    }
    redirect_to('desk.php');
}

$flash = take_flash();
$state = load_state();
$today = date('Y-m-d');

$free = 0;
$occupied = 0;
$seatedGuests = 0;
foreach ($state['tables'] as $table) {
    if ($table['status'] === 'free') {
        $free++;
    } else {
        $occupied++;
        $seatedGuests += (int) $table['party'];
    }
}

$todayBook = [];
$laterBook = [];
foreach ($state['reservations'] as $reservation) {
    if ($reservation['status'] === 'cancelled' || $reservation['status'] === 'done') {
        continue;
    }
    if ($reservation['date'] === $today) {
        $todayBook[] = $reservation;
    } elseif ($reservation['date'] > $today && $reservation['status'] === 'booked') {
        $laterBook[] = $reservation;
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Front desk · Maharaja</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/site.css">
</head>
<body>
  <div class="wrap">
    <header class="top">
      <a class="brand" href="index.php">
        <span class="mark">M</span>
        <span><strong>Maharaja</strong><span>Front desk</span></span>
      </a>
      <nav>
        <a href="index.php">Guest page</a>
        <a href="desk.php">Today</a>
      </nav>
    </header>

    <div class="desk-head">
      <div>
        <div class="eyebrow">Host stand</div>
        <h1>Tonight’s floor</h1>
      </div>
      <div><?= e(date('l, j F Y')) ?></div>
    </div>

    <?php if ($flash): ?>
      <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <section class="stats">
      <article class="stat"><span>Free tables</span><b><?= $free ?></b></article>
      <article class="stat"><span>Occupied</span><b><?= $occupied ?></b></article>
      <article class="stat"><span>Guests seated</span><b><?= $seatedGuests ?></b></article>
      <article class="stat"><span>Booked today</span><b><?= count($todayBook) ?></b></article>
    </section>

    <div class="desk-layout">
      <section>
        <h2>Tables</h2>
        <div class="floor">
          <?php foreach ($state['tables'] as $table): ?>
            <article class="table-card">
              <header>
                <h3><?= e($table['name']) ?></h3>
                <span class="pill <?= e($table['status']) ?>"><?= e($table['status']) ?></span>
              </header>
              <p><?= (int) $table['seats'] ?> seats · <?= e($table['zone']) ?></p>
              <?php if ($table['status'] !== 'free'): ?>
                <p><strong><?= e($table['guest']) ?></strong> · party of <?= (int) $table['party'] ?> · since <?= e($table['since']) ?></p>
                <form method="post">
                  <input type="hidden" name="csrf" value="<?= e($token) ?>">
                  <input type="hidden" name="action" value="free">
                  <input type="hidden" name="table_id" value="<?= (int) $table['id'] ?>">
                  <button class="small sage" type="submit">Clear table</button>
                </form>
              <?php else: ?>
                <p>Open for the next party.</p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>

        <h2 style="margin-top:28px">Today’s book</h2>
        <div class="book-list">
          <?php if ($todayBook === []): ?>
            <article class="book-card">No one is booked for today yet.</article>
          <?php endif; ?>
          <?php foreach ($todayBook as $reservation): ?>
            <article class="book-card">
              <div class="meta">
                <strong><?= e($reservation['time']) ?> · <?= e($reservation['name']) ?></strong>
                <span><?= (int) $reservation['party'] ?> guests</span>
              </div>
              <div><?= e($reservation['phone']) ?> · <?= e($reservation['source']) ?>
                <?php if ($reservation['notes'] !== ''): ?> · <?= e($reservation['notes']) ?><?php endif; ?>
              </div>
              <?php if ($reservation['status'] === 'booked'): ?>
                <div class="actions">
                  <form method="post">
                    <input type="hidden" name="csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="action" value="seat">
                    <input type="hidden" name="reservation_id" value="<?= e($reservation['id']) ?>">
                    <button class="small sage" type="submit">Seat</button>
                  </form>
                  <form method="post">
                    <input type="hidden" name="csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="reservation_id" value="<?= e($reservation['id']) ?>">
                    <button class="small danger" type="submit">Cancel</button>
                  </form>
                </div>
              <?php else: ?>
                <div>Seated</div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <aside class="stack">
        <form class="panel" method="post">
          <h3>Walk-in</h3>
          <input type="hidden" name="csrf" value="<?= e($token) ?>">
          <input type="hidden" name="action" value="walkin">
          <label>Guest <input name="name" required maxlength="80"></label>
          <label>Party <input name="party" type="number" min="1" max="12" value="2" required></label>
          <button class="btn" type="submit">Seat now</button>
        </form>

        <form class="panel" method="post">
          <h3>New booking</h3>
          <input type="hidden" name="csrf" value="<?= e($token) ?>">
          <input type="hidden" name="action" value="book">
          <label>Name <input name="name" required maxlength="80"></label>
          <label>Phone <input name="phone" required maxlength="20"></label>
          <div class="row">
            <label>Party <input name="party" type="number" min="1" max="12" value="2" required></label>
            <label>Time <input name="time" type="time" value="19:30" required></label>
          </div>
          <label>Date <input name="date" type="date" value="<?= e($today) ?>" required></label>
          <label>Note <input name="notes" maxlength="160"></label>
          <button class="btn" type="submit">Add to the book</button>
        </form>

        <?php if ($laterBook !== []): ?>
          <article class="panel">
            <h3>Coming up</h3>
            <?php foreach (array_slice($laterBook, 0, 5) as $reservation): ?>
              <div class="meta">
                <span><?= e($reservation['date']) ?> <?= e($reservation['time']) ?></span>
                <span><?= e($reservation['name']) ?> · <?= (int) $reservation['party'] ?></span>
              </div>
            <?php endforeach; ?>
          </article>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</body>
</html>
