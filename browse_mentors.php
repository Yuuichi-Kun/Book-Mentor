<?php
session_start();
require_once 'config/database.php';

$db = $db->getConnection();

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Mentors - Booker</title>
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
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-home me-1"></i>Home
                    </a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <?php if ($_SESSION['user_level'] == 1): ?>
                                    <li><a class="dropdown-item" href="guest_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                                <?php elseif ($_SESSION['user_level'] == 2): ?>
                                    <li><a class="dropdown-item" href="mentor_dashboard.php"><i class="fas fa-chalkboard-teacher me-2"></i>Mentor Dashboard</a></li>
                                <?php elseif ($_SESSION['user_level'] == 3): ?>
                                    <li><a class="dropdown-item" href="admin_dashboard.php"><i class="fas fa-cogs me-2"></i>Admin Panel</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>

        <div class="container mt-4">
            <!-- Header Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="text-center">
                        <h1 class="display-5 fw-bold text-primary">
                            <i class="fas fa-chalkboard-teacher me-3"></i>Available Mentors
                        </h1>
                        <p class="lead text-muted">Connect with experienced mentors for free guidance and support</p>
                    </div>
                </div>
            </div>

            <!-- Call to Action for Non-logged Users -->
            <?php if (!isset($_SESSION['user_id'])): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <h5><i class="fas fa-info-circle me-2"></i>Ready to book a session?</h5>
                            <p class="mb-3">Create a free account to book mentoring sessions with our qualified mentors.</p>
                            <a href="login.php" class="btn btn-primary me-2">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </a>
                            <a href="login.php" class="btn btn-outline-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Mentors Grid -->
            <div class="row">
                <?php if (empty($mentors)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-user-slash fa-4x text-muted mb-3"></i>
                            <h3 class="text-muted">No mentors available</h3>
                            <p class="text-muted">Check back later for available mentors.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($mentors as $mentor): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 80px; height: 80px;">
                                            <i class="fas fa-user fa-2x"></i>
                                        </div>
                                        <h5 class="card-title"><?php echo htmlspecialchars($mentor['first_name'] . ' ' . $mentor['last_name']); ?></h5>
                                        <p class="text-muted small"><?php echo htmlspecialchars($mentor['specialization'] ?? 'General Mentoring'); ?></p>
                                    </div>
                                    
                                    <?php if ($mentor['bio']): ?>
                                        <p class="card-text small"><?php echo htmlspecialchars(substr($mentor['bio'], 0, 120)) . '...'; ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-success fw-bold">
                                            <i class="fas fa-gift me-1"></i>Free Mentoring
                                        </span>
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
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar-alt me-1"></i>
                                            <?php echo $mentor['total_bookings']; ?> sessions completed
                                        </small>
                                    </div>
                                    
                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_level'] == '1'): ?>
                                        <!-- Logged in guest can book -->
                                        <?php if ($mentor['unique_guests'] >= 5): ?>
                                            <button class="btn btn-secondary w-100" disabled>
                                                <i class="fas fa-ban me-2"></i>Mentor Full
                                            </button>
                                        <?php else: ?>
                                            <a href="guest_dashboard.php" class="btn btn-primary w-100">
                                                <i class="fas fa-calendar-plus me-2"></i>Book Session
                                            </a>
                                        <?php endif; ?>
                                    <?php elseif (isset($_SESSION['user_id']) && $_SESSION['user_level'] == '2'): ?>
                                        <!-- Mentor viewing other mentors -->
                                        <button class="btn btn-outline-primary w-100" disabled>
                                            <i class="fas fa-user-tie me-2"></i>Fellow Mentor
                                        </button>
                                    <?php elseif (isset($_SESSION['user_id']) && $_SESSION['user_level'] == '3'): ?>
                                        <!-- Admin viewing mentors -->
                                        <a href="admin_dashboard.php" class="btn btn-outline-primary w-100">
                                            <i class="fas fa-cogs me-2"></i>Manage
                                        </a>
                                    <?php else: ?>
                                        <!-- Not logged in -->
                                        <a href="login.php" class="btn btn-primary w-100">
                                            <i class="fas fa-sign-in-alt me-2"></i>Login to Book
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Features Section -->
            <div class="row mt-5">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 class="mb-4">Why Choose Our Mentors?</h3>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <i class="fas fa-graduation-cap fa-2x text-primary mb-2"></i>
                                        <h5>Qualified Experts</h5>
                                        <p class="text-muted">All mentors are verified professionals in their fields</p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <i class="fas fa-heart fa-2x text-danger mb-2"></i>
                                        <h5>Free Mentoring</h5>
                                        <p class="text-muted">All mentoring sessions are completely free</p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <i class="fas fa-users fa-2x text-success mb-2"></i>
                                        <h5>Personalized Support</h5>
                                        <p class="text-muted">Get one-on-one guidance tailored to your needs</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
