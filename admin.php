<?php
require_once __DIR__ . '/functions/helper.php';

require_role(['admin']);
$user = current_user();

// Handle admin actions
if (isset($_GET['delete_user'])) {
    $id = (int)$_GET['delete_user'];
    if ($id !== (int)$user['id']) { // prevent self-delete
        delete_user($id);
    }
    redirect('admin.php');
}

if (isset($_GET['delete_parking'])) {
    $id = (int)$_GET['delete_parking'];
    delete_parking_space($id, $user['id'], true);
    redirect('admin.php');
}

if (isset($_GET['booking_id'], $_GET['status'])) {
    $booking_id = (int)$_GET['booking_id'];
    $status = $_GET['status'];
    update_booking_status($booking_id, $status, null, true);
    redirect('admin.php');
}

$users = get_all_users();
$spaces = get_parking_spaces();
$bookings = get_all_bookings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - EasyPark</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="main-header">
    <div class="container header-inner">
        <div class="logo">EasyPark</div>
        <nav class="main-nav">
            <a href="index.html">Home</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="admin.php" class="active">Admin</a>
            <span class="nav-user">Hi, <?php echo htmlspecialchars($user['name']); ?> (Admin)</span>
            <a href="dashboard.php?action=logout" class="nav-logout">Logout</a>
        </nav>
    </div>
</header>

<main class="dashboard-main">
    <div class="container">
        <section class="dashboard-section">
            <h2>Manage Users</h2>
            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo (int)$u['id']; ?></td>
                                <td><?php echo htmlspecialchars($u['name']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><?php echo htmlspecialchars($u['role']); ?></td>
                                <td>
                                    <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                                        <a href="admin.php?delete_user=<?php echo (int)$u['id']; ?>" class="btn btn-danger btn-xs" onclick="return confirm('Delete this user?');">Delete</a>
                                    <?php else: ?>
                                        <span class="muted">You</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="dashboard-section">
            <h2>All Parking Spaces</h2>
            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Owner</th>
                            <th>Address</th>
                            <th>Price/hr</th>
                            <th>Slots</th>
                            <th>Vehicle</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($spaces as $s): ?>
                            <tr>
                                <td><?php echo (int)$s['id']; ?></td>
                                <td><?php echo htmlspecialchars($s['name']); ?></td>
                                <td><?php echo htmlspecialchars($s['owner_name']); ?></td>
                                <td><?php echo htmlspecialchars($s['address']); ?></td>
                                <td><?php echo htmlspecialchars($s['price_per_hour']); ?></td>
                                <td><?php echo htmlspecialchars($s['total_slots']); ?></td>
                                <td><?php echo htmlspecialchars($s['vehicle_type']); ?></td>
                                <td>
                                    <a href="add_parking.php?id=<?php echo (int)$s['id']; ?>" class="btn btn-outline btn-xs">Edit</a>
                                    <a href="admin.php?delete_parking=<?php echo (int)$s['id']; ?>" class="btn btn-danger btn-xs" onclick="return confirm('Delete this parking space?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="dashboard-section">
            <h2>All Bookings</h2>
            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Parking</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><?php echo (int)$b['id']; ?></td>
                                <td><?php echo htmlspecialchars($b['user_name']); ?></td>
                                <td><?php echo htmlspecialchars($b['parking_name']); ?></td>
                                <td><?php echo htmlspecialchars($b['date']); ?></td>
                                <td><?php echo htmlspecialchars(substr($b['start_time'], 0, 5) . ' - ' . substr($b['end_time'], 0, 5)); ?></td>
                                <td><span class="status status-<?php echo strtolower($b['status']); ?>"><?php echo htmlspecialchars($b['status']); ?></span></td>
                                <td>
                                    <a href="admin.php?booking_id=<?php echo (int)$b['id']; ?>&status=Booked" class="btn btn-xs">Booked</a>
                                    <a href="admin.php?booking_id=<?php echo (int)$b['id']; ?>&status=Completed" class="btn btn-xs">Completed</a>
                                    <a href="admin.php?booking_id=<?php echo (int)$b['id']; ?>&status=Cancelled" class="btn btn-danger btn-xs">Cancelled</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</main>

<script src="js/main.js"></script>
</body>
</html>

