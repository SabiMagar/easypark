<?php
// functions/helper.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

// ---------- AUTH HELPERS ----------

function redirect(string $path): void {
    header("Location: {$path}");
    exit;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function has_role(string $role): bool {
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === $role;
}

function require_login(): void {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_role(array $roles): void {
    require_login();
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        redirect('dashboard.php');
    }
}

// ---------- USER CRUD ----------

function find_user_by_email(string $email) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function create_user(string $name, string $email, string $password, string $role = 'user'): bool {
    global $pdo;
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    try {
        return $stmt->execute([$name, $email, $hashed, $role]);
    } catch (PDOException $e) {
        return false;
    }
}

function authenticate_user(string $email, string $password): ?array {
    $user = find_user_by_email($email);
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    return null;
}

// ---------- PARKING SPACES ----------

function create_parking_space(int $owner_id, string $name, string $address, float $price_per_hour, int $total_slots, string $vehicle_type): bool {
    global $pdo;
    $stmt = $pdo->prepare('
        INSERT INTO parking_spaces (owner_id, name, address, price_per_hour, total_slots, vehicle_type)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    return $stmt->execute([$owner_id, $name, $address, $price_per_hour, $total_slots, $vehicle_type]);
}

function update_parking_space(int $id, int $owner_id, string $name, string $address, float $price_per_hour, int $total_slots, string $vehicle_type): bool {
    global $pdo;
    $stmt = $pdo->prepare('
        UPDATE parking_spaces
        SET name = ?, address = ?, price_per_hour = ?, total_slots = ?, vehicle_type = ?
        WHERE id = ? AND owner_id = ?
    ');
    return $stmt->execute([$name, $address, $price_per_hour, $total_slots, $vehicle_type, $id, $owner_id]);
}

function delete_parking_space(int $id, int $owner_id, bool $is_admin = false): bool {
    global $pdo;
    if ($is_admin) {
        $stmt = $pdo->prepare('DELETE FROM parking_spaces WHERE id = ?');
        return $stmt->execute([$id]);
    }
    $stmt = $pdo->prepare('DELETE FROM parking_spaces WHERE id = ? AND owner_id = ?');
    return $stmt->execute([$id, $owner_id]);
}

function get_parking_spaces(?int $owner_id = null, ?string $vehicle_type = null, ?string $location = null): array {
    global $pdo;
    $sql = 'SELECT ps.*, u.name AS owner_name
            FROM parking_spaces ps
            JOIN users u ON u.id = ps.owner_id
            WHERE 1=1';
    $params = [];

    if ($owner_id !== null) {
        $sql .= ' AND ps.owner_id = ?';
        $params[] = $owner_id;
    }
    if ($vehicle_type) {
        $sql .= ' AND (ps.vehicle_type = ? OR ps.vehicle_type = "Both")';
        $params[] = $vehicle_type;
    }
    if ($location) {
        $sql .= ' AND (ps.address LIKE ? OR ps.name LIKE ?)';
        $params[] = '%' . $location . '%';
        $params[] = '%' . $location . '%';
    }

    $sql .= ' ORDER BY ps.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_parking_space(int $id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM parking_spaces WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// ---------- BOOKINGS ----------

function is_slot_available(int $parking_space_id, string $date, string $start_time, string $end_time): bool {
    global $pdo;

    // Get total slots
    $space = get_parking_space($parking_space_id);
    if (!$space) {
        return false;
    }
    $total_slots = (int)$space['total_slots'];

    // Count overlapping bookings with status Booked
    $stmt = $pdo->prepare('
        SELECT COUNT(*) AS cnt
        FROM bookings
        WHERE parking_space_id = ?
          AND date = ?
          AND status = "Booked"
          AND NOT (end_time <= ? OR start_time >= ?)
    ');
    $stmt->execute([$parking_space_id, $date, $start_time, $end_time]);
    $row = $stmt->fetch();
    $booked = (int)($row['cnt'] ?? 0);

    return $booked < $total_slots;
}

function create_booking(
    int $user_id,
    int $parking_space_id,
    string $date,
    string $start_time,
    string $end_time,
    string $vehicle_type
): bool {
    global $pdo;
    if (!is_slot_available($parking_space_id, $date, $start_time, $end_time)) {
        return false;
    }

    $stmt = $pdo->prepare('
        INSERT INTO bookings (user_id, parking_space_id, date, start_time, end_time, vehicle_type, status)
        VALUES (?, ?, ?, ?, ?, ?, "Booked")
    ');
    return $stmt->execute([$user_id, $parking_space_id, $date, $start_time, $end_time, $vehicle_type]);
}

function update_booking_status(int $booking_id, string $status, ?int $owner_id = null, bool $is_admin = false): bool {
    global $pdo;
    $allowed = ['Booked', 'Cancelled', 'Completed'];
    if (!in_array($status, $allowed, true)) {
        return false;
    }

    if ($is_admin) {
        $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?');
        return $stmt->execute([$status, $booking_id]);
    }

    if ($owner_id !== null) {
        $stmt = $pdo->prepare('
            UPDATE bookings b
            JOIN parking_spaces ps ON ps.id = b.parking_space_id
            SET b.status = ?
            WHERE b.id = ? AND ps.owner_id = ?
        ');
        return $stmt->execute([$status, $booking_id, $owner_id]);
    }

    return false;
}

function get_user_bookings(int $user_id): array {
    global $pdo;
    $stmt = $pdo->prepare('
        SELECT b.*, ps.name AS parking_name, ps.address, ps.price_per_hour
        FROM bookings b
        JOIN parking_spaces ps ON ps.id = b.parking_space_id
        WHERE b.user_id = ?
        ORDER BY b.date DESC, b.start_time DESC
    ');
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function get_owner_bookings(int $owner_id): array {
    global $pdo;
    $stmt = $pdo->prepare('
        SELECT b.*, ps.name AS parking_name, u.name AS user_name
        FROM bookings b
        JOIN parking_spaces ps ON ps.id = b.parking_space_id
        JOIN users u ON u.id = b.user_id
        WHERE ps.owner_id = ?
        ORDER BY b.date DESC, b.start_time DESC
    ');
    $stmt->execute([$owner_id]);
    return $stmt->fetchAll();
}

function get_all_bookings(): array {
    global $pdo;
    $stmt = $pdo->query('
        SELECT b.*, ps.name AS parking_name, u.name AS user_name
        FROM bookings b
        JOIN parking_spaces ps ON ps.id = b.parking_space_id
        JOIN users u ON u.id = b.user_id
        ORDER BY b.date DESC, b.start_time DESC
    ');
    return $stmt->fetchAll();
}

// ---------- ADMIN HELPERS ----------

function get_all_users(): array {
    global $pdo;
    $stmt = $pdo->query('SELECT * FROM users ORDER BY created_at DESC');
    return $stmt->fetchAll();
}

function delete_user(int $id): bool {
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    return $stmt->execute([$id]);
}

