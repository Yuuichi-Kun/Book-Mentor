<?php
session_start();
require_once 'includes/auth.php';

// Require admin level access
$auth->requireAdmin();

$db = $db->getConnection();
$error = '';
$success = '';

// Handle user management actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_user_status'])) {
        $user_id = $_POST['user_id'];
        $is_active = $_POST['is_active'];
        
        $stmt = $db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        if ($stmt->execute([$is_active, $user_id])) {
            $success = 'User status updated successfully!';
        } else {
            $error = 'Failed to update user status.';
        }
    }
    
    if (isset($_POST['update_user_level'])) {
        $user_id = $_POST['user_id'];
        $new_level = $_POST['new_level'];
        
        // Don't allow changing admin level
        $stmt = $db->prepare("SELECT user_level FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user['user_level'] == '3' && $new_level != '3') {
            $error = 'Cannot demote admin users.';
        } else {
            $stmt = $db->prepare("UPDATE users SET user_level = ? WHERE id = ?");
            if ($stmt->execute([$new_level, $user_id])) {
                $level_text = '';
                switch ($new_level) {
                    case '1': $level_text = 'Guest'; break;
                    case '2': $level_text = 'Mentor'; break;
                    case '3': $level_text = 'Admin'; break;
                }
                $success = 'User level updated to ' . $level_text . ' successfully!';
            } else {
                $error = 'Failed to update user level.';
            }
        }
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        
        // Don't allow deleting admin users
        $stmt = $db->prepare("SELECT user_level FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user['user_level'] == '3') {
            $error = 'Cannot delete admin users.';
        } else {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                $success = 'User deleted successfully!';
            } else {
                $error = 'Failed to delete user.';
            }
        }
    }
}

// Get statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_users,
        COUNT(CASE WHEN user_level = '1' THEN 1 END) as guests,
        COUNT(CASE WHEN user_level = '2' THEN 1 END) as mentors,
        COUNT(CASE WHEN user_level = '3' THEN 1 END) as admins,
        COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_users
    FROM users
");
$user_stats = $stmt->fetch();

$stmt = $db->query("
    SELECT 
        COUNT(*) as total_bookings,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_bookings,
        COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_bookings,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_bookings,
        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_bookings
    FROM bookings
");
$booking_stats = $stmt->fetch();

// Get all users
$stmt = $db->query("
    SELECT u.*, 
           COUNT(b.id) as total_bookings,
           COUNT(CASE WHEN b.status = 'completed' THEN 1 END) as completed_bookings
    FROM users u 
    LEFT JOIN bookings b ON u.id = b.guest_id OR u.id = b.mentor_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();

// Get recent bookings
$stmt = $db->query("
    SELECT b.*, 
           g.first_name as guest_first, g.last_name as guest_last,
           m.first_name as mentor_first, m.last_name as mentor_last
    FROM bookings b
    JOIN users g ON b.guest_id = g.id
    JOIN users m ON b.mentor_id = m.id
    ORDER BY b.created_at DESC
    LIMIT 10
");
$recent_bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Booker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <!-- Navigation -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container">
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-calendar-check me-2"></i>Booker
                </a>
                <div class="navbar-nav ms-auto">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="admin_dashboard.php"><i class="fas fa-cogs me-2"></i>Admin Panel</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <div class="container mt-4">
            <!-- Welcome Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="dashboard-card">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h3>Admin Dashboard</h3>
                                <p class="mb-0">Manage users, bookings, and system settings.</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <i class="fas fa-cogs icon"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-users fa-2x text-primary mb-2"></i>
                            <h4 class="text-primary"><?php echo $user_stats['total_users']; ?></h4>
                            <p class="text-muted mb-0">Total Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-user-graduate fa-2x text-info mb-2"></i>
                            <h4 class="text-info"><?php echo $user_stats['guests']; ?></h4>
                            <p class="text-muted mb-0">Guests</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-chalkboard-teacher fa-2x text-success mb-2"></i>
                            <h4 class="text-success"><?php echo $user_stats['mentors']; ?></h4>
                            <p class="text-muted mb-0">Mentors</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-calendar-alt fa-2x text-warning mb-2"></i>
                            <h4 class="text-warning"><?php echo $booking_stats['total_bookings']; ?></h4>
                            <p class="text-muted mb-0">Total Bookings</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Booking Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                            <h4 class="text-warning"><?php echo $booking_stats['pending_bookings']; ?></h4>
                            <p class="text-muted mb-0">Pending</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <h4 class="text-success"><?php echo $booking_stats['completed_bookings']; ?></h4>
                            <p class="text-muted mb-0">Completed</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                            <h4 class="text-danger"><?php echo $booking_stats['cancelled_bookings']; ?></h4>
                            <p class="text-muted mb-0">Cancelled</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-users fa-2x text-info mb-2"></i>
                            <h4 class="text-info"><?php echo $user_stats['active_users']; ?></h4>
                            <p class="text-muted mb-0">Active Users</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-alt me-2"></i>Recent Bookings
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_bookings)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No bookings found.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Guest</th>
                                                <th>Mentor</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Duration</th>
                                                <th>Cost</th>
                                                <th>Status</th>
                                                <th>Created</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_bookings as $booking): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($booking['guest_first'] . ' ' . $booking['guest_last']); ?></td>
                                                    <td><?php echo htmlspecialchars($booking['mentor_first'] . ' ' . $booking['mentor_last']); ?></td>
                                                    <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
                                                    <td><?php echo date('g:i A', strtotime($booking['start_time'])); ?></td>
                                                    <td><?php echo $booking['duration_minutes']; ?> min</td>
                                                    <td>Free</td>
                                                    <td>
                                                        <span class="badge status-<?php echo $booking['status']; ?>">
                                                            <?php echo ucfirst($booking['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Management -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-users me-2"></i>User Management
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Email</th>
                                            <th>Level</th>
                                            <th>Bookings</th>
                                            <th>Status</th>
                                            <th>Joined</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                                    <br><small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td>
                                                    <?php
                                                    $level_text = '';
                                                    $level_class = '';
                                                    switch ($user['user_level']) {
                                                        case '1':
                                                            $level_text = 'Guest';
                                                            $level_class = 'info';
                                                            break;
                                                        case '2':
                                                            $level_text = 'Mentor';
                                                            $level_class = 'success';
                                                            break;
                                                        case '3':
                                                            $level_text = 'Admin';
                                                            $level_class = 'danger';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?php echo $level_class; ?>"><?php echo $level_text; ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo $user['total_bookings']; ?></span>
                                                    <?php if ($user['completed_bookings'] > 0): ?>
                                                        <br><small class="text-success"><?php echo $user['completed_bookings']; ?> completed</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($user['is_active']): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <?php if ($user['user_level'] != '3'): ?>
                                                            <!-- Level Change Dropdown -->
                                                            <div class="dropdown me-2">
                                                                <button class="btn btn-sm btn-info dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                                    <i class="fas fa-user-tag"></i> Level
                                                                </button>
                                                                <ul class="dropdown-menu">
                                                                    <li><a class="dropdown-item" href="#" onclick="changeLevel(<?php echo $user['id']; ?>, '1')">Guest</a></li>
                                                                    <li><a class="dropdown-item" href="#" onclick="changeLevel(<?php echo $user['id']; ?>, '2')">Mentor</a></li>
                                                                    <li><a class="dropdown-item" href="#" onclick="changeLevel(<?php echo $user['id']; ?>, '3')">Admin</a></li>
                                                                </ul>
                                                            </div>
                                                            
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                                <input type="hidden" name="is_active" value="<?php echo $user['is_active'] ? '0' : '1'; ?>">
                                                                <button type="submit" name="update_user_status" class="btn btn-sm btn-<?php echo $user['is_active'] ? 'warning' : 'success'; ?>">
                                                                    <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>"></i>
                                                                    <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                                </button>
                                                            </form>
                                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                                <button type="submit" name="delete_user" class="btn btn-sm btn-danger">
                                                                    <i class="fas fa-trash"></i> Delete
                                                                </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <span class="text-muted">Admin User</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Level Change Form (Hidden) -->
    <form id="levelForm" method="POST" style="display: none;">
        <input type="hidden" name="update_user_level" value="1">
        <input type="hidden" name="user_id" id="level_user_id">
        <input type="hidden" name="new_level" id="level_value">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeLevel(userId, newLevel) {
            const levelText = newLevel === '1' ? 'Guest' : newLevel === '2' ? 'Mentor' : 'Admin';
            if (confirm('Are you sure you want to change this user\'s level to ' + levelText + '?')) {
                document.getElementById('level_user_id').value = userId;
                document.getElementById('level_value').value = newLevel;
                document.getElementById('levelForm').submit();
            }
        }
    </script>
</body>
</html>
