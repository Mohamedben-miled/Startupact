# HomeyHub - Real Estate Platform

A modern, full-featured real estate platform built with PHP for listing and searching properties in Tunisia.

## Features

- ✅ User authentication (register, login, logout)
- ✅ Property listing and search
- ✅ Advanced filtering (type, price, location, etc.)
- ✅ Property detail pages with image galleries
- ✅ Interactive Google Maps integration
- ✅ Property management (add, edit, delete)
- ✅ Image upload and management
- ✅ Contact/messaging system
- ✅ Responsive, mobile-first design
- ✅ Chat widget support

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB)
- Apache web server with mod_rewrite enabled
- Google Maps API key

## Installation

1. **Clone or download the project**
   ```bash
   cd Homeyhub2
   ```

2. **Create the database**
   - Create a MySQL database named `homeyhub`
   - Import the schema:
   ```bash
   mysql -u root -p homeyhub < database/schema.sql
   ```

3. **Configure database connection**
   - Edit `config/database.php`
   - Update database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'homeyhub');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

4. **Configure Google Maps API**
   - Get a Google Maps API key from [Google Cloud Console](https://console.cloud.google.com/)
   - Enable these APIs:
     - Maps JavaScript API
     - Places API
     - Geocoding API
   - Edit `config/config.php`:
   ```php
   define('GOOGLE_MAPS_API_KEY', 'YOUR_API_KEY_HERE');
   ```

5. **Set up file permissions**
   ```bash
   chmod -R 755 public/uploads
   ```

6. **Configure web server**
   - Point your web server document root to the project directory
   - Ensure mod_rewrite is enabled for Apache
   - For development, you can use PHP's built-in server:
   ```bash
   php -S localhost:8000
   ```

## Default Admin Account

After importing the database, you can login with:
- **Username:** admin
- **Password:** admin123

**⚠️ IMPORTANT:** Change the admin password immediately after first login!

## Project Structure

```
Homeyhub2/
├── api/                 # API endpoints
│   ├── send-message.php
│   ├── delete-image.php
│   └── get-properties.php
├── config/              # Configuration files
│   ├── config.php
│   └── database.php
├── database/            # Database schema
│   └── schema.sql
├── includes/           # Shared PHP files
│   ├── functions.php
│   ├── header.php
│   └── footer.php
├── public/             # Public assets
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   └── js/
│   │       ├── map.js
│   │       └── property-form.js
│   ├── images/         # Logo and hero images
│   └── uploads/        # User uploaded images
│       └── properties/
├── add-property.php    # Add new property
├── edit-property.php   # Edit property
├── index.php           # Homepage
├── login.php           # User login
├── logout.php          # User logout
├── my-properties.php   # User's properties
├── properties.php      # Property listings
├── property.php        # Property detail page
├── register.php        # User registration
└── .htaccess          # Apache configuration
```

## Usage

1. **Register a new account** or login with admin credentials
2. **Add properties** via the "Add Property" link
3. **Browse properties** on the homepage or properties page
4. **Search and filter** properties by various criteria
5. **View property details** and contact owners
6. **Manage your properties** from "My Properties" page

## API Endpoints

- `GET /api/get-properties.php` - Get properties (JSON)
- `POST /api/send-message.php` - Send message to property owner
- `GET /api/delete-image.php?id=X` - Delete property image

## Security Notes

- All user inputs are sanitized
- Passwords are hashed using PHP's `password_hash()`
- SQL injection protection via prepared statements
- XSS protection via `htmlspecialchars()`
- File upload validation
- Session-based authentication

## Troubleshooting

**Database connection errors:**
- Check database credentials in `config/database.php`
- Ensure MySQL service is running
- Verify database exists

**Google Maps not loading:**
- Verify API key is set in `config/config.php`
- Check API key has required APIs enabled
- Check browser console for errors

**Image upload issues:**
- Check `public/uploads/properties/` directory permissions
- Verify PHP upload limits in `.htaccess` or `php.ini`
- Check file size limits

**404 errors:**
- Ensure mod_rewrite is enabled
- Check `.htaccess` file exists
- Verify web server configuration

## License

This project is open source and available for use.

## Support

For issues or questions, please check the code comments or create an issue in the repository.

