<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booker - Mentoring Booking System</title>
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

        <!-- Main Content -->
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="text-center mb-5">
                        <h1 class="display-4 fw-bold text-primary">
                            <i class="fas fa-graduation-cap me-3"></i>Booker
                        </h1>
                        <p class="lead text-muted">Professional Mentoring Booking System</p>
                    </div>

                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <!-- Guest Options -->
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="card h-100 shadow-sm border-0">
                                    <div class="card-body text-center p-5">
                                        <div class="mb-4">
                                            <i class="fas fa-user-graduate fa-4x text-primary"></i>
                                        </div>
                                        <h3 class="card-title">Guest Access</h3>
                                        <p class="card-text text-muted">
                                            Browse available mentors and book mentoring sessions. 
                                            Perfect for students and professionals seeking guidance.
                                        </p>
                                        <a href="browse_mentors.php" class="btn btn-primary btn-lg">
                                            <i class="fas fa-search me-2"></i>Browse Mentors
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card h-100 shadow-sm border-0">
                                    <div class="card-body text-center p-5">
                                        <div class="mb-4">
                                            <i class="fas fa-chalkboard-teacher fa-4x text-success"></i>
                                        </div>
                                        <h3 class="card-title">Mentor Account</h3>
                                        <p class="card-text text-muted">
                                            Access your mentor dashboard to manage bookings, 
                                            view your schedule, and help others grow.
                                        </p>
                                        <a href="login.php" class="btn btn-success btn-lg">
                                            <i class="fas fa-sign-in-alt me-2"></i>Mentor Login
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Features Section -->
                        <div class="row mt-5">
                            <div class="col-12">
                                <h2 class="text-center mb-4">How It Works</h2>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center">
                                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                        <i class="fas fa-search fa-lg"></i>
                                    </div>
                                    <h5>1. Find a Mentor</h5>
                                    <p class="text-muted">Browse through our qualified mentors and their specializations.</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center">
                                    <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                        <i class="fas fa-calendar-plus fa-lg"></i>
                                    </div>
                                    <h5>2. Book a Session</h5>
                                    <p class="text-muted">Choose from available time slots and book your mentoring session.</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center">
                                    <div class="bg-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                        <i class="fas fa-video fa-lg"></i>
                                    </div>
                                    <h5>3. Get Mentored</h5>
                                    <p class="text-muted">Attend your session and get valuable insights from experienced mentors.</p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- User is logged in -->
                        <div class="alert alert-success text-center">
                            <h4>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h4>
                            <p>You are logged in as a <?php 
                                if ($_SESSION['user_level'] == 1) echo 'Guest';
                                elseif ($_SESSION['user_level'] == 2) echo 'Mentor';
                                elseif ($_SESSION['user_level'] == 3) echo 'Admin';
                            ?>.</p>
                            <a href="<?php 
                                if ($_SESSION['user_level'] == 1) echo 'guest_dashboard.php';
                                elseif ($_SESSION['user_level'] == 2) echo 'mentor_dashboard.php';
                                elseif ($_SESSION['user_level'] == 3) echo 'admin_dashboard.php';
                            ?>" class="btn btn-success">
                                Go to Dashboard
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
