<?php
session_start();
require_once 'includes/auth.php';

// Require mentor level access
$auth->requireLevel('2');

$db = $db->getConnection();
$error = '';
$success = '';

// Handle booking status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $status = $_POST['status'];
    
    $stmt = $db->prepare("UPDATE bookings SET status = ? WHERE id = ? AND mentor_id = ?");
    if ($stmt->execute([$status, $booking_id, $_SESSION['user_id']])) {
        $success = 'Booking status updated successfully!';
    } else {
        $error = 'Failed to update booking status.';
    }
}

// Get mentor's bookings
$stmt = $db->prepare("
    SELECT b.*, u.first_name, u.last_name, u.email, u.phone
    FROM bookings b
    JOIN users u ON b.guest_id = u.id
    WHERE b.mentor_id = ?
    ORDER BY b.booking_date DESC, b.start_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

// Get mentor's statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_bookings,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_bookings,
        COUNT(DISTINCT guest_id) as unique_guests
    FROM bookings 
    WHERE mentor_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();

// Get mentor's profile
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$mentor_profile = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mentor Dashboard - Booker</title>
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
                            <li><a class="dropdown-item" href="mentor_dashboard.php"><i class="fas fa-chalkboard-teacher me-2"></i>Mentor Dashboard</a></li>
                            <li><a class="dropdown-item" href="mentor_profile.php"><i class="fas fa-user-edit me-2"></i>Edit Profile</a></li>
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
                                <h3>Welcome back, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</h3>
                                <p class="mb-0">Manage your mentoring sessions and help others grow.</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <i class="fas fa-chalkboard-teacher icon"></i>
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
                            <i class="fas fa-calendar-alt fa-2x text-primary mb-2"></i>
                            <h4 class="text-primary"><?php echo $stats['total_bookings']; ?></h4>
                            <p class="text-muted mb-0">Total Bookings</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                            <h4 class="text-warning"><?php echo $stats['pending_bookings']; ?></h4>
                            <p class="text-muted mb-0">Pending</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <h4 class="text-success"><?php echo $stats['completed_bookings']; ?></h4>
                            <p class="text-muted mb-0">Completed</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-users fa-2x text-info mb-2"></i>
                            <h4 class="text-info"><?php echo $stats['unique_guests']; ?>/5</h4>
                            <p class="text-muted mb-0">Guests Mentored</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Information -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-user me-2"></i>Profile Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Name:</strong> <?php echo htmlspecialchars($mentor_profile['first_name'] . ' ' . $mentor_profile['last_name']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($mentor_profile['email']); ?></p>
                                    <p><strong>Specialization:</strong> <?php echo htmlspecialchars($mentor_profile['specialization'] ?? 'Not specified'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Experience Level:</strong> <?php 
                                        $levels = ['Beginner', 'Intermediate', 'Advanced', 'Expert'];
                                        $level_index = intval($mentor_profile['hourly_rate'] ?? 0);
                                        echo $levels[$level_index];
                                    ?></p>
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($mentor_profile['phone'] ?? 'Not provided'); ?></p>
                                    <p><strong>Member Since:</strong> <?php echo date('M j, Y', strtotime($mentor_profile['created_at'])); ?></p>
                                </div>
                            </div>
                            <?php if ($mentor_profile['bio']): ?>
                                <div class="mt-3">
                                    <strong>Bio:</strong>
                                    <p class="mt-2"><?php echo nl2br(htmlspecialchars($mentor_profile['bio'])); ?></p>
                                </div>
                            <?php endif; ?>
                            <div class="mt-3">
                                <a href="mentor_profile.php" class="btn btn-primary">
                                    <i class="fas fa-edit me-2"></i>Edit Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bookings Section -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-alt me-2"></i>My Bookings
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($bookings)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">You don't have any bookings yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Guest</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Duration</th>
                                                <th>Cost</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($bookings as $booking): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($booking['email']); ?></small>
                                                        <?php if ($booking['phone']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($booking['phone']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
                                                    <td><?php echo date('g:i A', strtotime($booking['start_time'])); ?></td>
                                                    <td><?php echo $booking['duration_minutes']; ?> min</td>
                                                    <td>Free</td>
                                                    <td>
                                                        <span class="badge status-<?php echo $booking['status']; ?>">
                                                            <?php echo ucfirst($booking['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($booking['status'] == 'pending'): ?>
                                                            <div class="btn-group" role="group">
                                                                <button class="btn btn-sm btn-success" onclick="updateStatus(<?php echo $booking['id']; ?>, 'confirmed')">
                                                                    <i class="fas fa-check"></i> Confirm
                                                                </button>
                                                                <button class="btn btn-sm btn-danger" onclick="updateStatus(<?php echo $booking['id']; ?>, 'cancelled')">
                                                                    <i class="fas fa-times"></i> Cancel
                                                                </button>
                                                            </div>
                                                        <?php elseif ($booking['status'] == 'confirmed'): ?>
                                                            <div class="btn-group" role="group">
                                                                <button class="btn btn-sm btn-primary" onclick="startSession(<?php echo $booking['id']; ?>)">
                                                                    <i class="fas fa-video"></i> Start
                                                                </button>
                                                                <button class="btn btn-sm btn-success" onclick="updateStatus(<?php echo $booking['id']; ?>, 'completed')">
                                                                    <i class="fas fa-check-circle"></i> Complete
                                                                </button>
                                                            </div>
                                                        <?php elseif ($booking['status'] == 'completed'): ?>
                                                            <span class="text-success">
                                                                <i class="fas fa-check-circle"></i> Completed
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">
                                                                <i class="fas fa-times-circle"></i> Cancelled
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php if ($booking['notes']): ?>
                                                    <tr>
                                                        <td colspan="7">
                                                            <div class="alert alert-light mb-0">
                                                                <strong>Notes:</strong> <?php echo htmlspecialchars($booking['notes']); ?>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Form (Hidden) -->
    <form id="statusForm" method="POST" style="display: none;">
        <input type="hidden" name="update_status" value="1">
        <input type="hidden" name="booking_id" id="status_booking_id">
        <input type="hidden" name="status" id="status_value">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateStatus(bookingId, status) {
            if (confirm('Are you sure you want to ' + status + ' this booking?')) {
                document.getElementById('status_booking_id').value = bookingId;
                document.getElementById('status_value').value = status;
                document.getElementById('statusForm').submit();
            }
        }
        
        function startSession(bookingId) {
            // Here you would implement the session start functionality
            // For now, just show an alert
            alert('Session start functionality would be implemented here.\nBooking ID: ' + bookingId);
        }
    </script>
</body>
</html>
