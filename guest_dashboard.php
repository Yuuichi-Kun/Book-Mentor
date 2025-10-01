<?php
session_start();
require_once 'includes/auth.php';

// Require guest level access
$auth->requireLevel('1');

$db = $db->getConnection();
$error = '';
$success = '';

// Get available mentors with guest count
$stmt = $db->prepare("
    SELECT u.*, 
           COUNT(b.id) as total_bookings,
           COUNT(DISTINCT b.guest_id) as unique_guests,
           AVG(r.rating) as avg_rating
    FROM users u 
    LEFT JOIN bookings b ON u.id = b.mentor_id AND b.status IN ('pending', 'confirmed', 'completed')
    LEFT JOIN reviews r ON u.id = r.reviewee_id
    WHERE u.user_level = '2' AND u.is_active = 1 
    GROUP BY u.id
    ORDER BY avg_rating DESC, total_bookings DESC
");
$stmt->execute();
$mentors = $stmt->fetchAll();

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_mentor'])) {
    $mentor_id = $_POST['mentor_id'];
    $booking_date = $_POST['booking_date'];
    $start_time = $_POST['start_time'];
    $duration = $_POST['duration'];
    $notes = trim($_POST['notes']);
    
    // Calculate end time
    $start_timestamp = strtotime($start_time);
    $end_timestamp = $start_timestamp + ($duration * 60);
    $end_time = date('H:i:s', $end_timestamp);
    
    // Check if mentor has reached guest limit (5 unique guests)
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT guest_id) as unique_guests 
        FROM bookings 
        WHERE mentor_id = ? AND status IN ('pending', 'confirmed', 'completed')
    ");
    $stmt->execute([$mentor_id]);
    $guest_count = $stmt->fetch();
    
    // Check if this guest has already booked with this mentor
    $stmt = $db->prepare("
        SELECT COUNT(*) as existing_booking 
        FROM bookings 
        WHERE mentor_id = ? AND guest_id = ? AND status IN ('pending', 'confirmed', 'completed')
    ");
    $stmt->execute([$mentor_id, $_SESSION['user_id']]);
    $existing_booking = $stmt->fetch();
    
    if ($guest_count['unique_guests'] >= 5 && $existing_booking['existing_booking'] == 0) {
        $error = 'This mentor has reached their maximum of 5 guests.';
    } else {
        // Check if time slot is available
        $stmt = $db->prepare("
            SELECT id FROM mentor_slots 
            WHERE mentor_id = ? AND slot_date = ? AND slot_time = ? AND is_booked = 0
        ");
        $stmt->execute([$mentor_id, $booking_date, $start_time]);
        $slot = $stmt->fetch();
        
        if (!$slot) {
            // Create new slot
            $stmt = $db->prepare("
                INSERT INTO mentor_slots (mentor_id, slot_date, slot_time, is_booked) 
                VALUES (?, ?, ?, 1)
            ");
            $stmt->execute([$mentor_id, $booking_date, $start_time]);
            $slot_id = $db->lastInsertId();
        } else {
            $slot_id = $slot['id'];
            // Mark slot as booked
            $stmt = $db->prepare("UPDATE mentor_slots SET is_booked = 1 WHERE id = ?");
            $stmt->execute([$slot_id]);
        }
        
        // Create booking (free system, no cost)
        $stmt = $db->prepare("
            INSERT INTO bookings (guest_id, mentor_id, booking_date, start_time, end_time, duration_minutes, notes, total_cost, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'pending')
        ");
        
        if ($stmt->execute([$_SESSION['user_id'], $mentor_id, $booking_date, $start_time, $end_time, $duration, $notes])) {
            $booking_id = $db->lastInsertId();
            
            // Update slot with booking_id
            $stmt = $db->prepare("UPDATE mentor_slots SET booking_id = ? WHERE id = ?");
            $stmt->execute([$booking_id, $slot_id]);
            
            $success = 'Booking request submitted successfully! The mentor will confirm your session.';
        } else {
            $error = 'Failed to create booking. Please try again.';
        }
    }
}

// Get user's bookings
$stmt = $db->prepare("
    SELECT b.*, u.first_name, u.last_name, u.specialization, u.hourly_rate
    FROM bookings b
    JOIN users u ON b.mentor_id = u.id
    WHERE b.guest_id = ?
    ORDER BY b.booking_date DESC, b.start_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$my_bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guest Dashboard - Booker</title>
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
                            <li><a class="dropdown-item" href="guest_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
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
                                <p class="mb-0">Find and book mentoring sessions with our qualified mentors.</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <i class="fas fa-user-graduate icon"></i>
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

            <!-- My Bookings Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-alt me-2"></i>My Bookings
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($my_bookings)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">You haven't made any bookings yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Mentor</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Duration</th>
                                                <th>Cost</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($my_bookings as $booking): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($booking['specialization']); ?></small>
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
                                                            <button class="btn btn-sm btn-warning" onclick="cancelBooking(<?php echo $booking['id']; ?>)">
                                                                <i class="fas fa-times"></i> Cancel
                                                            </button>
                                                        <?php elseif ($booking['status'] == 'confirmed'): ?>
                                                            <button class="btn btn-sm btn-success">
                                                                <i class="fas fa-video"></i> Join
                                                            </button>
                                                        <?php endif; ?>
                                                    </td>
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

            <!-- Available Mentors Section -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-chalkboard-teacher me-2"></i>Available Mentors
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($mentors)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-user-slash fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No mentors available at the moment.</p>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($mentors as $mentor): ?>
                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <div class="card h-100">
                                                <div class="card-body">
                                                    <div class="text-center mb-3">
                                                        <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                                                            <i class="fas fa-user fa-lg"></i>
                                                        </div>
                                                        <h6 class="card-title"><?php echo htmlspecialchars($mentor['first_name'] . ' ' . $mentor['last_name']); ?></h6>
                                                        <p class="text-muted small"><?php echo htmlspecialchars($mentor['specialization']); ?></p>
                                                    </div>
                                                    
                                                    <?php if ($mentor['bio']): ?>
                                                        <p class="card-text small"><?php echo htmlspecialchars(substr($mentor['bio'], 0, 100)) . '...'; ?></p>
                                                    <?php endif; ?>
                                                    
                                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                                        <span class="text-success fw-bold">Free Mentoring</span>
                                                        <?php if ($mentor['avg_rating']): ?>
                                                            <span class="text-warning">
                                                                <i class="fas fa-star"></i> <?php echo number_format($mentor['avg_rating'], 1); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <small class="text-muted">
                                                            <i class="fas fa-users me-1"></i>
                                                            <?php echo $mentor['unique_guests']; ?>/5 guests mentored
                                                            <?php if ($mentor['unique_guests'] >= 5): ?>
                                                                <span class="text-danger">(Full)</span>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                    
                                                    <?php if ($mentor['unique_guests'] >= 5): ?>
                                                        <button class="btn btn-secondary w-100" disabled>
                                                            <i class="fas fa-ban me-2"></i>Mentor Full
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#bookingModal" 
                                                                onclick="setMentor(<?php echo $mentor['id']; ?>, '<?php echo htmlspecialchars($mentor['first_name'] . ' ' . $mentor['last_name']); ?>')">
                                                            <i class="fas fa-calendar-plus me-2"></i>Book Session
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Booking Modal -->
    <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Book Mentoring Session</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="mentor_id" id="mentor_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Mentor</label>
                            <input type="text" class="form-control" id="mentor_name" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="booking_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="booking_date" name="booking_date" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="start_time" class="form-label">Start Time</label>
                            <input type="time" class="form-control" id="start_time" name="start_time" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="duration" class="form-label">Duration (minutes)</label>
                            <select class="form-select" id="duration" name="duration" required>
                                <option value="30">30 minutes</option>
                                <option value="60" selected>60 minutes</option>
                                <option value="90">90 minutes</option>
                                <option value="120">120 minutes</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                      placeholder="Any specific topics you'd like to discuss..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Cost:</strong> Free mentoring session
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="book_mentor" class="btn btn-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Book Session
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setMentor(mentorId, mentorName) {
            document.getElementById('mentor_id').value = mentorId;
            document.getElementById('mentor_name').value = mentorName;
        }
        
        function cancelBooking(bookingId) {
            if (confirm('Are you sure you want to cancel this booking?')) {
                // Here you would implement the cancel booking functionality
                alert('Cancel booking functionality would be implemented here.');
            }
        }
    </script>
</body>
</html>
