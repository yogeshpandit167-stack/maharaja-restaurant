<?php
declare(strict_types=1);

function data_file(): string
{
    $dir = dirname(__DIR__) . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir . '/desk.json';
}

function default_state(): array
{
    $layout = [
        ['T1', 2, 'Window'],
        ['T2', 2, 'Window'],
        ['T3', 4, 'Main hall'],
        ['T4', 4, 'Main hall'],
        ['T5', 4, 'Main hall'],
        ['T6', 6, 'Main hall'],
        ['T7', 6, 'Garden'],
        ['T8', 8, 'Private room'],
    ];

    $tables = [];
    foreach ($layout as $index => $row) {
        $tables[] = [
            'id' => $index + 1,
            'name' => $row[0],
            'seats' => $row[1],
            'zone' => $row[2],
            'status' => 'free',
            'guest' => '',
            'party' => 0,
            'since' => '',
        ];
    }

    $today = date('Y-m-d');
    $reservations = [
        [
            'id' => 'seed-1',
            'name' => 'Meera Shah',
            'phone' => '98100 11021',
            'party' => 2,
            'date' => $today,
            'time' => '13:00',
            'notes' => 'Window if possible',
            'status' => 'booked',
            'table_id' => null,
            'source' => 'phone',
        ],
        [
            'id' => 'seed-2',
            'name' => 'Arjun Kapoor',
            'phone' => '98220 44810',
            'party' => 4,
            'date' => $today,
            'time' => '19:30',
            'notes' => 'Anniversary',
            'status' => 'booked',
            'table_id' => null,
            'source' => 'website',
        ],
        [
            'id' => 'seed-3',
            'name' => 'Gupta family',
            'phone' => '99001 22654',
            'party' => 6,
            'date' => $today,
            'time' => '20:15',
            'notes' => '',
            'status' => 'booked',
            'table_id' => null,
            'source' => 'phone',
        ],
    ];

    return ['tables' => $tables, 'reservations' => $reservations];
}

function load_state(): array
{
    $path = data_file();
    if (!is_file($path)) {
        $state = default_state();
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $state;
    }

    $data = json_decode((string) file_get_contents($path), true);
    if (!is_array($data) || !isset($data['tables'], $data['reservations'])) {
        return default_state();
    }

    return $data;
}

function mutate_state(callable $change): array
{
    $path = data_file();
    if (!is_file($path)) {
        file_put_contents($path, json_encode(default_state(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    $handle = fopen($path, 'c+');
    if ($handle === false) {
        throw new RuntimeException('The desk book could not be opened.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('The desk book is busy. Try again.');
        }

        $raw = stream_get_contents($handle);
        $state = json_decode($raw ?: '', true);
        if (!is_array($state) || !isset($state['tables'], $state['reservations'])) {
            $state = default_state();
        }

        $state = $change($state);
        $json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, $json === false ? '{}' : $json);
        fflush($handle);
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    return $state;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function clean(string $value): string
{
    $value = trim(preg_replace('/\s+/', ' ', $value) ?? '');
    return $value;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    $saved = $_SESSION['csrf'] ?? '';
    if (!is_string($sent) || !is_string($saved) || !hash_equals($saved, $sent)) {
        throw new RuntimeException('This form expired. Refresh the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function redirect_to(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function next_id(): string
{
    return 'r-' . bin2hex(random_bytes(4));
}

function find_table(array $tables, int $party): ?int
{
    $best = null;
    foreach ($tables as $index => $table) {
        if (($table['status'] ?? '') !== 'free') {
            continue;
        }
        if ((int) $table['seats'] < $party) {
            continue;
        }
        if ($best === null || (int) $table['seats'] < (int) $tables[$best]['seats']) {
            $best = $index;
        }
    }
    return $best;
}

function occupy_table(array &$table, string $guest, int $party): void
{
    $table['status'] = 'occupied';
    $table['guest'] = $guest;
    $table['party'] = $party;
    $table['since'] = date('H:i');
}

function clear_table(array &$table): void
{
    $table['status'] = 'free';
    $table['guest'] = '';
    $table['party'] = 0;
    $table['since'] = '';
}

function reservation_from_post(string $source): array
{
    $name = clean($_POST['name'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $party = (int) ($_POST['party'] ?? 0);
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    if (preg_match('/^(\d{2}:\d{2})/', $time, $match)) {
        $time = $match[1];
    }
    $notes = clean($_POST['notes'] ?? '');

    if ($name === '' || strlen($name) > 80) {
        throw new RuntimeException('Enter the guest name.');
    }
    if ($phone === '' || strlen($phone) > 20) {
        throw new RuntimeException('Enter a phone number.');
    }
    if ($party < 1 || $party > 12) {
        throw new RuntimeException('Party size must be between 1 and 12.');
    }
    $dateOk = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dateOk || $dateOk->format('Y-m-d') !== $date) {
        throw new RuntimeException('Choose a valid date.');
    }
    $timeOk = DateTime::createFromFormat('H:i', $time);
    if (!$timeOk || $timeOk->format('H:i') !== $time) {
        throw new RuntimeException('Choose a valid time.');
    }
    if (strlen($notes) > 160) {
        throw new RuntimeException('Keep the note under 160 characters.');
    }

    return [
        'id' => '',
        'name' => $name,
        'phone' => $phone,
        'party' => $party,
        'date' => $date,
        'time' => $time,
        'notes' => $notes,
        'status' => 'booked',
        'table_id' => null,
        'source' => $source,
    ];
}

function add_reservation(string $source): string
{
    $reservation = reservation_from_post($source);
    mutate_state(function (array $state) use ($reservation): array {
        $reservation['id'] = next_id();
        $state['reservations'][] = $reservation;
        usort($state['reservations'], function (array $a, array $b): int {
            return [$a['date'], $a['time']] <=> [$b['date'], $b['time']];
        });
        return $state;
    });

    return $reservation['name'] . ' is booked for ' . $reservation['party'] . ' at ' . $reservation['time'] . '.';
}

function seat_walk_in(): string
{
    $name = clean($_POST['name'] ?? '');
    $party = (int) ($_POST['party'] ?? 0);
    if ($name === '') {
        throw new RuntimeException('Enter the walk-in name.');
    }
    if ($party < 1 || $party > 12) {
        throw new RuntimeException('Party size must be between 1 and 12.');
    }

    $seated = false;
    $tableName = '';
    mutate_state(function (array $state) use ($name, $party, &$seated, &$tableName): array {
        $index = find_table($state['tables'], $party);
        if ($index === null) {
            return $state;
        }
        occupy_table($state['tables'][$index], $name, $party);
        $tableName = $state['tables'][$index]['name'];
        $seated = true;
        return $state;
    });

    if (!$seated) {
        throw new RuntimeException('No free table fits a party of ' . $party . '.');
    }

    return $name . ' is seated at ' . $tableName . '.';
}

function free_table(): string
{
    $id = (int) ($_POST['table_id'] ?? 0);
    $name = '';
    mutate_state(function (array $state) use ($id, &$name): array {
        foreach ($state['tables'] as &$table) {
            if ((int) $table['id'] !== $id) {
                continue;
            }
            $name = $table['name'];
            clear_table($table);
        }
        unset($table);
        foreach ($state['reservations'] as &$reservation) {
            if ((int) ($reservation['table_id'] ?? 0) === $id && $reservation['status'] === 'seated') {
                $reservation['status'] = 'done';
            }
        }
        unset($reservation);
        return $state;
    });

    if ($name === '') {
        throw new RuntimeException('That table was not found.');
    }

    return $name . ' is free.';
}

function seat_reservation(): string
{
    $id = $_POST['reservation_id'] ?? '';
    $guest = '';
    $tableName = '';
    $missing = false;
    mutate_state(function (array $state) use ($id, &$guest, &$tableName, &$missing): array {
        foreach ($state['reservations'] as &$reservation) {
            if ($reservation['id'] !== $id || $reservation['status'] !== 'booked') {
                continue;
            }
            $index = find_table($state['tables'], (int) $reservation['party']);
            if ($index === null) {
                $missing = true;
                unset($reservation);
                return $state;
            }
            occupy_table($state['tables'][$index], $reservation['name'], (int) $reservation['party']);
            $reservation['status'] = 'seated';
            $reservation['table_id'] = $state['tables'][$index]['id'];
            $guest = $reservation['name'];
            $tableName = $state['tables'][$index]['name'];
            break;
        }
        unset($reservation);
        return $state;
    });

    if ($missing) {
        throw new RuntimeException('No free table fits that party yet.');
    }
    if ($guest === '') {
        throw new RuntimeException('That booking is no longer waiting.');
    }

    return $guest . ' is seated at ' . $tableName . '.';
}

function cancel_reservation(): string
{
    $id = $_POST['reservation_id'] ?? '';
    $guest = '';
    mutate_state(function (array $state) use ($id, &$guest): array {
        foreach ($state['reservations'] as &$reservation) {
            if ($reservation['id'] === $id && $reservation['status'] === 'booked') {
                $reservation['status'] = 'cancelled';
                $guest = $reservation['name'];
            }
        }
        unset($reservation);
        return $state;
    });

    if ($guest === '') {
        throw new RuntimeException('That booking cannot be cancelled.');
    }

    return 'Cancelled the booking for ' . $guest . '.';
}

function handle_desk_post(): void
{
    check_csrf();
    $action = $_POST['action'] ?? '';
    $message = match ($action) {
        'walkin' => seat_walk_in(),
        'free' => free_table(),
        'book' => add_reservation('desk'),
        'seat' => seat_reservation(),
        'cancel' => cancel_reservation(),
        default => throw new RuntimeException('Unknown desk action.'),
    };
    flash('ok', $message);
}
