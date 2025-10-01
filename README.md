# Booker - Mentoring Booking System

A comprehensive PHP-based booking system for mentoring sessions with three user levels: Guests, Mentors, and Admins.

## Features

### User Levels
- **Level 1 (Guests)**: Can browse and book mentoring sessions
- **Level 2 (Mentors)**: Can manage their profile and view/confirm bookings
- **Level 3 (Admins)**: Can manage all users and view system statistics

### Key Functionality
- User authentication and registration
- Mentor profile management with specialization and hourly rates
- Booking system with 5 slots per mentor per day
- Real-time booking status updates
- Admin dashboard for user and booking management
- Responsive Bootstrap-based UI

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Instructions

1. **Clone or download the project files**
   ```bash
   git clone <repository-url>
   cd booker
   ```

2. **Database Setup**
   - Create a MySQL database named `booker_system`
   - Import the database schema:
     ```bash
     mysql -u root -p booker_system < database/schema.sql
     ```

3. **Configuration**
   - Update database credentials in `config/database.php`:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'booker_system');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     ```

4. **Web Server Setup**
   - Point your web server document root to the project directory
   - Ensure PHP sessions are enabled
   - Make sure the `assets/` directory is writable

5. **Default Login Credentials**
   - **Admin**: username: `admin`, password: `password`
   - **Sample Mentor**: username: `mentor1`, password: `password`
   - **Sample Guest**: username: `guest1`, password: `password`

## File Structure

```
booker/
├── assets/
│   └── css/
│       └── style.css          # Custom styles
├── config/
│   └── database.php           # Database configuration
├── database/
│   └── schema.sql             # Database schema
├── includes/
│   └── auth.php               # Authentication functions
├── index.php                  # Homepage
├── login.php                  # Login/Registration page
├── logout.php                 # Logout handler
├── guest_dashboard.php        # Guest user dashboard
├── mentor_dashboard.php       # Mentor dashboard
├── mentor_profile.php         # Mentor profile editor
├── admin_dashboard.php        # Admin panel
└── README.md                  # This file
```

## Usage

### For Guests (Level 1)
1. Register or login to access the guest dashboard
2. Browse available mentors and their specializations
3. Book mentoring sessions by selecting date, time, and duration
4. View booking status and manage existing bookings

### For Mentors (Level 2)
1. Login to access the mentor dashboard
2. View and manage incoming booking requests
3. Confirm or cancel bookings
4. Update profile information including specialization and hourly rate
5. Track earnings and booking statistics

### For Admins (Level 3)
1. Login to access the admin dashboard
2. View system-wide statistics
3. Manage user accounts (activate/deactivate/delete)
4. Monitor all bookings and system activity

## Database Schema

### Main Tables
- `users`: User accounts with different levels
- `bookings`: Mentoring session bookings
- `mentor_slots`: Available time slots for mentors
- `mentor_availability`: Mentor availability schedule
- `messages`: Communication between users
- `reviews`: Rating and feedback system

### Key Features
- 5 slots per mentor per day limit
- Booking status tracking (pending, confirmed, cancelled, completed)
- User level-based access control
- Comprehensive audit trail

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with `htmlspecialchars()`
- Session-based authentication
- User level access control

## Customization

### Adding New User Levels
1. Update the `user_level` ENUM in the database schema
2. Add corresponding checks in `includes/auth.php`
3. Create new dashboard pages for the user level

### Modifying Booking Limits
- Update the slot limit check in `guest_dashboard.php`
- Modify the database constraint if needed

### Styling
- Customize `assets/css/style.css` for branding
- Update Bootstrap theme variables as needed

## Troubleshooting

### Common Issues
1. **Database Connection Error**: Check credentials in `config/database.php`
2. **Session Issues**: Ensure PHP sessions are enabled
3. **Permission Errors**: Check file permissions on the project directory

### Debug Mode
Enable error reporting in PHP for development:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is open source and available under the MIT License.

## Support

For support and questions, please create an issue in the repository or contact the development team.
