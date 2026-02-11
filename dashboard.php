<?php
require_once __DIR__ . '/functions/helper.php';

require_login();
$user = current_user();

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    redirect('index.html');
}

// Handle booking submission (user role)
$booking_errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book') {
    $parking_space_id = (int)($_POST['parking_space_id'] ?? 0);
    $date            = $_POST['date'] ?? '';
    $start_time      = $_POST['start_time'] ?? '';
    $end_time        = $_POST['end_time'] ?? '';
    $vehicle_type    = $_POST['vehicle_type'] ?? '';

    if (!$parking_space_id || !$date || !$start_time || !$end_time || !$vehicle_type) {
        $booking_errors[] = 'All booking fields are required.';
    } elseif ($start_time >= $end_time) {
        $booking_errors[] = 'End time must be after start time.';
    } else {
        if (!create_booking($user['id'], $parking_space_id, $date, $start_time, $end_time, $vehicle_type)) {
            $booking_errors[] = 'No available slots for the selected time or invalid parking space.';
        }
    }
}

// Filter/search for parking spaces
$filter_vehicle = $_GET['vehicle_type'] ?? '';
$filter_location = trim($_GET['location'] ?? '');

// Data for views
$available_spaces = get_parking_spaces(null, $filter_vehicle ?: null, $filter_location ?: null);
$user_bookings    = get_user_bookings($user['id']);
$owner_spaces     = has_role('owner') ? get_parking_spaces($user['id']) : [];
$owner_bookings   = has_role('owner') ? get_owner_bookings($user['id']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EasyPark</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container header-inner">
            <div class="logo">EasyPark</div>
            <nav class="main-nav">
                <a href="index.html">Home</a>
                <a href="dashboard.php" class="active">Dashboard</a>
                <?php if (has_role('admin')): ?>
                    <a href="admin.php">Admin</a>
                <?php endif; ?>
                <span class="nav-user">Hi, <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['role']); ?>)</span>
                <a href="dashboard.php?action=logout" class="nav-logout">Logout</a>
            </nav>
        </div>
    </header>

    <main class="dashboard-main">
        <div class="container">
            <?php if (has_role('user')): ?>
                <section class="dashboard-section">
                    <h2>User Dashboard</h2>

                    <div class="card">
                        <h3>Search Parking Spaces</h3>
                        <form method="get" class="filter-form" id="search-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="location">Location</label>
                                    <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($filter_location); ?>" placeholder="City, area or address">
                                </div>
                                <div class="form-group">
                                    <label for="vehicle_type">Vehicle Type</label>
                                    <select id="vehicle_type" name="vehicle_type">
                                        <option value="">Any</option>
                                        <option value="Car" <?php echo $filter_vehicle === 'Car' ? 'selected' : ''; ?>>Car</option>
                                        <option value="Bike" <?php echo $filter_vehicle === 'Bike' ? 'selected' : ''; ?>>Bike</option>
                                        <option value="Both" <?php echo $filter_vehicle === 'Both' ? 'selected' : ''; ?>>Both</option>
                                    </select>
                                </div>
                                <div class="form-group align-end">
                                    <button type="submit" class="btn btn-primary">Search</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <?php if ($booking_errors): ?>
                        <div class="alert alert-error">
                            <?php foreach ($booking_errors as $e): ?>
                                <p><?php echo htmlspecialchars($e); ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="cards-grid">
                        <?php if ($available_spaces): ?>
                            <?php foreach ($available_spaces as $space): ?>
                                <div class="card space-card">
                                    <h3><?php echo htmlspecialchars($space['name']); ?></h3>
                                    <p class="muted"><?php echo htmlspecialchars($space['address']); ?></p>
                                    <p><strong>Price:</strong> $<?php echo htmlspecialchars($space['price_per_hour']); ?>/hour</p>
                                    <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($space['vehicle_type']); ?></p>
                                    <p><strong>Total Slots:</strong> <?php echo htmlspecialchars($space['total_slots']); ?></p>
                                    <button
                                        class="btn btn-outline btn-sm open-booking-modal"
                                        data-space-id="<?php echo (int)$space['id']; ?>"
                                        data-space-name="<?php echo htmlspecialchars($space['name']); ?>"
                                        data-space-vehicle="<?php echo htmlspecialchars($space['vehicle_type']); ?>"
                                    >
                                        Book Now
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No parking spaces found for your filters.</p>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <h3>Your Booking History</h3>
                        <?php if ($user_bookings): ?>
                            <div class="table-wrapper">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Parking</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Vehicle</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($user_bookings as $b): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($b['parking_name']); ?></td>
                                                <td><?php echo htmlspecialchars($b['date']); ?></td>
                                                <td><?php echo htmlspecialchars(substr($b['start_time'], 0, 5) . ' - ' . substr($b['end_time'], 0, 5)); ?></td>
                                                <td><?php echo htmlspecialchars($b['vehicle_type']); ?></td>
                                                <td><span class="status status-<?php echo strtolower($b['status']); ?>"><?php echo htmlspecialchars($b['status']); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>You have no bookings yet.</p>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if (has_role('owner')): ?>
                <section class="dashboard-section">
                    <h2>Owner Dashboard</h2>
                    <p><a href="add_parking.php" class="btn btn-primary btn-sm">Add Parking Space</a></p>

                    <div class="card">
                        <h3>Your Parking Spaces</h3>
                        <div class="cards-grid">
                            <?php if ($owner_spaces): ?>
                                <?php foreach ($owner_spaces as $space): ?>
                                    <div class="card space-card">
                                        <h3><?php echo htmlspecialchars($space['name']); ?></h3>
                                        <p class="muted"><?php echo htmlspecialchars($space['address']); ?></p>
                                        <p><strong>Price:</strong> $<?php echo htmlspecialchars($space['price_per_hour']); ?>/hour</p>
                                        <p><strong>Slots:</strong> <?php echo htmlspecialchars($space['total_slots']); ?></p>
                                        <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($space['vehicle_type']); ?></p>
                                        <div class="card-actions">
                                            <a href="add_parking.php?id=<?php echo (int)$space['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                            <a href="add_parking.php?delete=<?php echo (int)$space['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this parking space?');">Delete</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>You have not added any parking spaces yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card">
                        <h3>Bookings for Your Spaces</h3>
                        <?php if ($owner_bookings): ?>
                            <div class="table-wrapper">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Parking</th>
                                            <th>User</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($owner_bookings as $b): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($b['parking_name']); ?></td>
                                                <td><?php echo htmlspecialchars($b['user_name']); ?></td>
                                                <td><?php echo htmlspecialchars($b['date']); ?></td>
                                                <td><?php echo htmlspecialchars(substr($b['start_time'], 0, 5) . ' - ' . substr($b['end_time'], 0, 5)); ?></td>
                                                <td><span class="status status-<?php echo strtolower($b['status']); ?>"><?php echo htmlspecialchars($b['status']); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>No bookings for your spaces yet.</p>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <!-- Booking Modal -->
        <div id="booking-modal" class="modal hidden">
            <div class="modal-backdrop"></div>
            <div class="modal-content">
                <button class="modal-close" type="button">&times;</button>
                <h3 id="modal-space-name">Book Parking</h3>
                <form method="post" id="booking-form" class="modal-form">
                    <input type="hidden" name="action" value="book">
                    <input type="hidden" name="parking_space_id" id="modal-space-id">
                    <div class="form-group">
                        <label for="modal-date">Date</label>
                        <input type="date" id="modal-date" name="date" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="modal-start-time">Start Time</label>
                            <input type="time" id="modal-start-time" name="start_time" required>
                        </div>
                        <div class="form-group">
                            <label for="modal-end-time">End Time</label>
                            <input type="time" id="modal-end-time" name="end_time" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="modal-vehicle-type">Vehicle Type</label>
                        <select id="modal-vehicle-type" name="vehicle_type" required>
                            <option value="Car">Car</option>
                            <option value="Bike">Bike</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Confirm Booking</button>
                </form>
            </div>
        </div>
    </main>

    <script src="js/main.js"></script>
</body>
</html>

