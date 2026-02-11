<?php
require_once __DIR__ . '/functions/helper.php';

require_role(['owner', 'admin']);
$user = current_user();
$is_admin = has_role('admin');

// Handle delete via GET
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    delete_parking_space($id, $user['id'], $is_admin);
    redirect('dashboard.php');
}

$editing = false;
$space = null;

if (isset($_GET['id'])) {
    $space = get_parking_space((int)$_GET['id']);
    if ($space) {
        // Only owner or admin can edit
        if (!$is_admin && (int)$space['owner_id'] !== (int)$user['id']) {
            redirect('dashboard.php');
        }
        $editing = true;
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id            = (int)($_POST['id'] ?? 0);
    $name          = trim($_POST['name'] ?? '');
    $address       = trim($_POST['address'] ?? '');
    $price_per_hour = (float)($_POST['price_per_hour'] ?? 0);
    $total_slots   = (int)($_POST['total_slots'] ?? 0);
    $vehicle_type  = $_POST['vehicle_type'] ?? 'Car';

    if ($name === '' || $address === '' || $price_per_hour <= 0 || $total_slots <= 0) {
        $errors[] = 'All fields are required and must be valid.';
    } elseif (!in_array($vehicle_type, ['Car', 'Bike', 'Both'], true)) {
        $errors[] = 'Invalid vehicle type.';
    } else {
        if ($id) {
            if (!update_parking_space($id, $user['id'], $name, $address, $price_per_hour, $total_slots, $vehicle_type)) {
                $errors[] = 'Failed to update parking space.';
            } else {
                redirect('dashboard.php');
            }
        } else {
            if (!create_parking_space($user['id'], $name, $address, $price_per_hour, $total_slots, $vehicle_type)) {
                $errors[] = 'Failed to create parking space.';
            } else {
                redirect('dashboard.php');
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editing ? 'Edit' : 'Add'; ?> Parking - EasyPark</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="main-header">
    <div class="container header-inner">
        <div class="logo">EasyPark</div>
        <nav class="main-nav">
            <a href="index.html">Home</a>
            <a href="dashboard.php">Dashboard</a>
            <?php if (has_role('admin')): ?>
                <a href="admin.php">Admin</a>
            <?php endif; ?>
            <span class="nav-user">Hi, <?php echo htmlspecialchars($user['name']); ?></span>
            <a href="dashboard.php?action=logout" class="nav-logout">Logout</a>
        </nav>
    </div>
</header>

<main class="auth-main">
    <div class="container auth-container">
        <div class="card auth-card">
            <h1><?php echo $editing ? 'Edit Parking Space' : 'Add Parking Space'; ?></h1>

            <?php if ($errors): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $e): ?>
                        <p><?php echo htmlspecialchars($e); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" id="parking-form" novalidate>
                <input type="hidden" name="id" value="<?php echo $space['id'] ?? 0; ?>">
                <div class="form-group">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($space['name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" required rows="3"><?php echo htmlspecialchars($space['address'] ?? ''); ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="price_per_hour">Price per Hour ($)</label>
                        <input type="number" step="0.01" id="price_per_hour" name="price_per_hour" required value="<?php echo htmlspecialchars($space['price_per_hour'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="total_slots">Total Slots</label>
                        <input type="number" id="total_slots" name="total_slots" required value="<?php echo htmlspecialchars($space['total_slots'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="vehicle_type">Vehicle Type</label>
                    <select id="vehicle_type" name="vehicle_type">
                        <?php
                        $vt = $space['vehicle_type'] ?? 'Car';
                        ?>
                        <option value="Car" <?php echo $vt === 'Car' ? 'selected' : ''; ?>>Car</option>
                        <option value="Bike" <?php echo $vt === 'Bike' ? 'selected' : ''; ?>>Bike</option>
                        <option value="Both" <?php echo $vt === 'Both' ? 'selected' : ''; ?>>Both</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">
                    <?php echo $editing ? 'Update Parking Space' : 'Create Parking Space'; ?>
                </button>
            </form>
        </div>
    </div>
</main>

<script src="js/main.js"></script>
</body>
</html>

