# HomeyHub - Complete Project Documentation

## 📋 Table of Contents
1. [Project Overview](#project-overview)
2. [Features Implemented](#features-implemented)
3. [Technology Stack](#technology-stack)
4. [Database Schema](#database-schema)
5. [File Structure](#file-structure)
6. [Setup Instructions](#setup-instructions)
7. [API Endpoints](#api-endpoints)
8. [Messaging System](#messaging-system)
9. [Design Decisions](#design-decisions)
10. [Development History](#development-history)

---

## 🏠 Project Overview

**HomeyHub** is a modern real estate platform for Tunisia that allows users to:
- Browse and search property listings
- Post properties for rent or sale
- Manage their property listings
- Communicate with property owners/tenants via in-app messaging
- View properties on an interactive map

The platform features a clean, modern UI with a SaaS-style design, responsive layout, and full CRUD functionality for property management.

---

## ✨ Features Implemented

### 1. **User Authentication**
- User registration with validation
- Login/logout functionality
- Session management
- Role-based access (user/admin)
- Password hashing (bcrypt)

### 2. **Property Listings**
- **Browse Properties Page** (`properties.php`)
  - Advanced filtering (type, listing type, city, price range)
  - Pagination
  - Clean card-based layout
  - Property images with placeholders
  - Background image with subtle overlay
  - Slide-in property details panel when clicking property cards (same as home page)
  - No page navigation - opens panel instead
  
- **Property Detail Page** (`property.php`)
  - Full property information
  - Image gallery with thumbnails
  - Property features list
  - Google Maps integration
  - "Message Owner" button
  - Similar properties suggestions

- **Featured Properties** (Homepage)
  - Displays 4-6 featured properties
  - Vertical card design in grid layout
  - Side-by-side with map preview
  - Slide-in property details panel (no page navigation)
  - Hover highlighting on map pins

### 3. **Property Management**
- **Add Property** (`add-property.php` - Now Modal)
  - Modal dialog interface
  - Manual address input
  - Optional Google Maps integration
  - Image upload (multiple files)
  - Features management
  - Property details (bedrooms, bathrooms, area)

- **Edit Property** (Modal in `my-properties.php`)
  - Inline modal editing
  - Pre-populated form
  - Update images
  - Update features
  - Optional map for location

- **My Properties Page** (`my-properties.php`)
  - Dashboard-style layout
  - Property preview blocks
  - Status badges (RENT/SALE, Active/Inactive)
  - Quick actions menu (Edit/Delete)
  - Property details panel (slides in from right)
  - Clean, structured layout

### 4. **Property Details Panel** (Reusable Component)
- Slides in from right side (0.35s ease-out animation)
- Used on: Home page, Properties page, My Properties page
- Shows property images carousel with thumbnails
- Full property information (price, location, stats, description, features)
- Action buttons:
  - "Message Owner" (if logged in and not owner)
  - "View Full Page" (opens property detail page)
  - "Edit Property" (My Properties page only)
  - "Delete Property" (My Properties page only)
- Smooth animations
- Background overlay with dimming
- Disables background scrolling while open
- Focus trap for accessibility
- Keyboard navigation (ESC to close)
- Click overlay to close
- API endpoint: `/api/get-property.php` (allows viewing any active property)

### 5. **Messaging System**
- **Conversations List**
  - Shows all conversations
  - Last message preview
  - Unread message count
  - Timestamp display
  
- **Chat Interface**
  - Real-time message display
  - Sent vs received message styling
  - Auto-scroll to latest message
  - Message input with send button
  - Auto-polling for new messages (every 3 seconds)
  - Mark messages as read

- **Message Property Owners**
  - "Message Owner" button on property pages
  - Auto-creates conversation
  - Redirects to messages page

### 6. **Homepage**
- Hero section with background image (`herose.png`)
- Search bar with filters (Location, Property Type, Max Budget)
- Improved dropdown styling with better visual design
- Featured Properties section with side-by-side layout:
  - Left column (65%): Featured property cards in vertical grid layout
  - Right column (35%): Map preview showing featured properties
  - 3 cards per row (desktop), 2 (tablet), 1 (mobile)
- Slide-in property details panel when clicking property cards
- Dark mode support with theme toggle button
- Single background image with theme-specific overlays
- Modern, clean design
- Semi-transparent navbar

### 7. **Navigation & UI**
- **Homepage Navbar**
  - Semi-transparent blue gradient
  - White logo and text
  - Blends with hero image
  - Non-sticky (scrolls away)
  
- **Properties/My Properties Navbar**
  - Solid white background
  - Sticky positioning
  - Dark text
  - Active link highlighting

- **Footer**
  - 3-column layout
  - Logo and tagline
  - Navigation links
  - Utility links
  - Copyright bar
  - Clean, minimal design

---

## 🛠 Technology Stack

### Backend
- **PHP 7.4+** (Native, no frameworks)
- **MySQL/MariaDB** database
- **PDO** for database operations
- **Session-based** authentication

### Frontend
- **HTML5** with semantic markup
- **CSS3** (Custom styles, no frameworks)
  - CSS Variables for theme support (light/dark mode)
  - Responsive grid layouts
  - Smooth transitions and animations
- **Vanilla JavaScript** (No frameworks)
  - Property panel management
  - Theme toggle functionality
  - Google Maps integration
- **Google Maps API** for location services
  - AdvancedMarkerElement for markers
  - Muted map styles for preview sections
- **Google Fonts** (Inter font family)
- **Dark Mode** support with manual toggle

### Libraries & APIs
- Google Maps JavaScript API
- Google Places API (for address autocomplete)
- Via.placeholder.com (for property images)

---

## 🗄 Database Schema

### Tables

#### 1. `users`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- username (VARCHAR(50), UNIQUE)
- email (VARCHAR(100), UNIQUE)
- password (VARCHAR(255)) - bcrypt hashed
- full_name (VARCHAR(100))
- phone (VARCHAR(20))
- role (ENUM: 'user', 'admin')
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

#### 2. `properties`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- user_id (INT, FOREIGN KEY -> users.id)
- title (VARCHAR(200))
- description (TEXT)
- property_type (ENUM: 'apartment', 'house', 'villa', 'land', 'commercial', 'office')
- listing_type (ENUM: 'rent', 'sale')
- price (DECIMAL(12, 2))
- address (VARCHAR(255))
- city (VARCHAR(100))
- latitude (DECIMAL(10, 8))
- longitude (DECIMAL(11, 8))
- bedrooms (INT, DEFAULT 0)
- bathrooms (INT, DEFAULT 0)
- area (DECIMAL(10, 2), DEFAULT 0)
- status (ENUM: 'active', 'sold', 'rented', 'inactive')
- featured (BOOLEAN, DEFAULT FALSE)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

#### 3. `property_images`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- property_id (INT, FOREIGN KEY -> properties.id)
- image_path (VARCHAR(255))
- is_primary (BOOLEAN, DEFAULT FALSE)
- display_order (INT, DEFAULT 0)
- created_at (TIMESTAMP)
```

#### 4. `property_features`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- property_id (INT, FOREIGN KEY -> properties.id)
- feature_name (VARCHAR(100))
```

#### 5. `conversations` (Messaging System)
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- user_one_id (INT, FOREIGN KEY -> users.id)
- user_two_id (INT, FOREIGN KEY -> users.id)
- created_at (TIMESTAMP)
- last_message_at (TIMESTAMP)
- UNIQUE KEY (user_one_id, user_two_id)
```

#### 6. `messages` (Messaging System)
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- conversation_id (INT, FOREIGN KEY -> conversations.id)
- sender_id (INT, FOREIGN KEY -> users.id)
- message (TEXT)
- is_read (BOOLEAN, DEFAULT FALSE)
- created_at (TIMESTAMP)
```

#### 7. `messages` (Legacy - for property inquiries)
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- property_id (INT, FOREIGN KEY -> properties.id)
- sender_id (INT, FOREIGN KEY -> users.id)
- sender_name (VARCHAR(100))
- sender_email (VARCHAR(100))
- sender_phone (VARCHAR(20))
- message (TEXT)
- status (ENUM: 'unread', 'read', 'replied')
- created_at (TIMESTAMP)
```

---

## 📁 File Structure

```
HomeyHub/
├── api/                          # API endpoints
│   ├── create-property.php      # Create new property
│   ├── delete-image.php         # Delete property image
│   ├── fetch_conversations.php  # Get user conversations
│   ├── fetch_messages.php       # Get messages for conversation
│   ├── get-properties.php       # Get properties (AJAX)
│   ├── get-property.php         # Get single property data
│   ├── send_message.php         # Send new message
│   ├── start_conversation.php   # Create/find conversation
│   └── update-property.php      # Update property data
│
├── config/                       # Configuration files
│   ├── config.php               # Site constants, API keys
│   └── database.php             # Database connection (EXCLUDED from git)
│
├── database/                     # Database files
│   ├── messaging-schema.sql      # Messaging system tables
│   └── schema.sql               # Main database schema
│
├── includes/                     # Shared PHP files
│   ├── functions.php            # Utility functions
│   ├── header.php               # Page header (navbar, meta tags)
│   └── footer.php               # Page footer
│
├── public/                       # Public assets
│   ├── assets/
│   │   ├── css/
│   │   │   ├── homepage-exact.css  # Homepage-specific styles
│   │   │   └── style.css          # Main stylesheet
│   │   └── js/
│   │       ├── map.js            # Google Maps integration
│   │       └── property-form.js  # Property form handling
│   └── images/                   # Image assets
│       ├── heroe.png            # Hero image variant
│       ├── herose.png           # Hero image (main)
│       ├── logoh.png            # Logo
│       ├── prop.png             # Property background
│       └── no-image.jpg         # Placeholder image
│
├── add-property.php              # Add property page (legacy, now modal)
├── edit-property.php             # Edit property page (legacy, now modal)
├── index.php                     # Homepage
├── login.php                     # User login
├── logout.php                    # User logout
├── messages.php                  # Messaging system main page
├── my-properties.php             # User's property management
├── properties.php                 # Browse properties page
├── property.php                  # Property detail page
├── register.php                  # User registration
├── .htaccess                     # Apache rewrite rules
├── .gitignore                    # Git ignore file
├── README.md                     # Basic project readme
└── details.md                    # This file - complete documentation
```

---

## 🚀 Setup Instructions

### 1. **Database Setup**

#### Option A: Using SQL File
```bash
# Import the schema
mysql -u root -p < database/schema.sql

# Import messaging tables (if not included in main schema)
mysql -u root -p < database/messaging-schema.sql
```

#### Option B: Using PHP Script
```bash
# Run the setup script
php setup-messaging-tables.php
```

### 2. **Configuration**

Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'homeyhub');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
```

Edit `config/config.php`:
```php
define('SITE_NAME', 'HomeyHub');
define('GOOGLE_MAPS_API_KEY', 'your_google_maps_api_key');
```

### 3. **Google Maps API Setup**

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select existing
3. Enable "Maps JavaScript API" and "Places API"
4. Create API key
5. Add to `config/config.php`

### 4. **File Permissions**

```bash
# Make uploads directory writable
mkdir -p public/uploads
chmod 755 public/uploads
```

### 5. **Web Server Configuration**

#### Apache (.htaccess already configured)
- Ensure mod_rewrite is enabled
- Document root should point to project root

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### 6. **Initial Data**

```bash
# Seed database with sample data (if script exists)
php seed-database.php

# Add property images
php update-properties-with-local-images.php
```

### 7. **Default Admin User**

Created automatically in schema:
- **Username:** admin
- **Email:** admin@homeyhub.tn
- **Password:** admin123 (change immediately!)

---

## 🔌 API Endpoints

### Property Management

#### `POST /api/create-property.php`
Create a new property.
- **Auth Required:** Yes
- **Parameters:**
  - `title` (string, required)
  - `description` (string)
  - `property_type` (enum, required)
  - `listing_type` (enum: 'rent'/'sale', required)
  - `price` (float, required)
  - `address` (string, required)
  - `city` (string, required)
  - `latitude` (float, optional)
  - `longitude` (float, optional)
  - `bedrooms` (int)
  - `bathrooms` (int)
  - `area` (float)
  - `features` (string, newline-separated)
  - `images[]` (file array)
- **Response:** `{success: true, property_id: int}`

#### `GET /api/get-property.php?id={id}`
Get property data for viewing/editing.
- **Auth Required:** No (but allows viewing own properties even if inactive)
- **Access Rules:**
  - Logged in users: Can view own properties (any status) OR any active property
  - Non-logged in users: Can only view active properties
- **Response:** `{success: true, property: {...}, images: [...], features: string}`

#### `POST /api/update-property.php`
Update existing property.
- **Auth Required:** Yes
- **Parameters:** Same as create-property
- **Additional:** `property_id` (int, required)
- **Response:** `{success: true, message: string}`

### Messaging System

#### `POST /api/start_conversation.php`
Create or find conversation between users.
- **Auth Required:** Yes
- **Parameters:**
  - `receiver_id` (int, required)
- **Response:** `{success: true, conversation_id: int}`

#### `GET /api/fetch_conversations.php`
Get all conversations for logged-in user.
- **Auth Required:** Yes
- **Response:** `{success: true, conversations: [...]}`

#### `GET /api/fetch_messages.php?conversation_id={id}`
Get messages for a conversation.
- **Auth Required:** Yes
- **Response:** `{success: true, messages: [...]}`
- **Side Effect:** Marks messages as read

#### `POST /api/send_message.php`
Send a new message.
- **Auth Required:** Yes
- **Parameters:**
  - `conversation_id` (int, required)
  - `message` (string, required, max 5000 chars)
- **Response:** `{success: true, message: {...}}`

---

## 💬 Messaging System Details

### Architecture
- **Two-column layout:** Conversations list (left) + Chat window (right)
- **Real-time updates:** Polling every 3 seconds
- **Auto-read:** Messages marked as read when conversation opens
- **Focus management:** Keyboard navigation and focus trap

### Conversation Management
- Conversations are created automatically when user clicks "Message Owner"
- Conversation ID stored as: `min(user1_id, user2_id)` and `max(user1_id, user2_id)`
- Prevents duplicate conversations between same users

### Message Flow
1. User clicks "Message Owner" on property page
2. `start_conversation.php` creates/finds conversation
3. Redirects to `messages.php?conversation_id={id}`
4. Page auto-opens conversation
5. Messages load via `fetch_messages.php`
6. User can send messages via `send_message.php`
7. Polling updates conversation list and messages

### Security
- All endpoints require authentication
- Conversation access validation (users can only access their conversations)
- Input sanitization on all messages
- Prepared statements (SQL injection protection)
- Self-messaging prevention

---

## 🎨 Design Decisions

### 1. **Homepage Navbar**
- **Semi-transparent blue gradient** to blend with hero image
- **Non-sticky** - scrolls away naturally
- **White text/logo** for contrast
- **Thin, airy design** - doesn't compete with hero content

### 2. **Properties Page Navbar**
- **Solid white background** (light mode) / **Dark background** (dark mode)
- **Sticky positioning** for easy navigation
- **Theme-aware text colors** for readability
- **Active link highlighting**
- **Theme toggle button** in navbar

### 3. **Property Cards**
- **Home Page:** Vertical cards in grid (3 per row desktop, 2 tablet, 1 mobile)
- **Properties Page:** Card-based layout with refined styling
- **Price-first hierarchy** - most important info first
- **Clean, scannable layout**
- **Neutral image placeholders**
- **Subtle shadows and borders**
- **Click opens slide-in panel** instead of navigating to new page
- **Hover effects** with lift and shadow

### 4. **My Properties Page**
- **Dashboard-style** layout
- **Property preview blocks** with structured information
- **Hidden actions** behind "⋯" menu
- **Property details panel** slides in from right

### 5. **Home Page Featured Properties**
- **Two-column layout:** Listings (65%) + Map (35%)
- **Vertical property cards** in grid layout
- **Map preview** shows only featured properties
- **Sticky map column** that stays visible while scrolling
- **Hover highlighting:** Property card hover highlights corresponding map pin
- **Non-interactive map** (preview only, click to open full map)
- **Slide-in panel** for property details

### 6. **Messaging Interface**
- **Two-column layout** for desktop
- **Full-width** on mobile
- **Chat bubbles** with different styles for sent/received
- **Auto-scroll** to latest message

### 7. **Search & Filters**
- **Improved dropdown styling** with better visual design
- **Property Type dropdown:** Organized options with better spacing
- **Max Budget dropdown:** Clear price ranges with better formatting
- **Custom arrow icons** and hover effects
- **Theme-aware styling** for dark mode support

### 6. **Color Palette & Theme System**
- **Light Mode:**
  - Primary Blue: #3b82f6 (buttons, links)
  - Accent Orange: #ff7a18 (primary CTA)
  - Text Dark: #0f172a (headings)
  - Text Medium: #334155 (body)
  - Text Light: #64748b (muted)
  - Background: #f8fafc (light gray)
  - Borders: #e2e8f0 (subtle gray)
- **Dark Mode:**
  - Background: #0f172a (main), #111827 (secondary), #1f2933 (cards)
  - Text: #f1f5f9 (primary), #cbd5e1 (secondary), #94a3b8 (muted)
  - Borders: #334155
  - Accent: #ff7a18 (same as light mode)
- **Theme Toggle:** Manual toggle button in navbar, persists in localStorage
- **CSS Variables:** All colors use CSS variables for easy theme switching

---

## 📝 Development History

### Phase 1: Initial Setup
- Database schema creation
- User authentication system
- Basic property CRUD operations
- Homepage with hero section

### Phase 2: UI Refinement
- Pixel-perfect homepage recreation
- Navbar styling (transparent for homepage, solid for other pages)
- Footer implementation
- Property listing page redesign
- Property detail page

### Phase 3: Property Management
- My Properties page redesign
- Property details panel (slide-in from right)
- Edit property modal
- Add property modal
- Image management

### Phase 4: Messaging System
- Database tables (conversations, messages)
- API endpoints for messaging
- Messages page with two-column layout
- Real-time message polling
- "Message Owner" integration

### Phase 5: Polish & Optimization
- Image handling (local images from public/images folder)
- Responsive design improvements
- Accessibility features
- Error handling
- Code cleanup

---

## 🔧 Utility Functions

Located in `includes/functions.php`:

- `getDBConnection()` - Database connection
- `getCurrentUser()` - Get logged-in user data
- `isLoggedIn()` - Check if user is logged in
- `sanitize($string)` - Sanitize user input
- `formatPrice($price)` - Format price with currency
- `getPropertyImages($id)` - Get property images
- `getPropertyFeatures($id)` - Get property features
- `uploadPropertyImage($file, $propertyId)` - Upload image
- `redirect($url)` - Redirect helper
- `setFlashMessage($type, $message)` - Set flash message
- `getFlashMessage()` - Get and clear flash message
- `paginate($current, $total, $baseUrl)` - Pagination HTML

---

## 🐛 Known Issues & Notes

### Current Issues
1. **Messaging:** Messages may not display initially - check browser console for errors
2. **Images:** Using placeholder images from `public/images/` folder
3. **Google Maps:** Requires valid API key with billing enabled

### Future Improvements
- WebSocket support for real-time messaging (instead of polling)
- Image optimization and resizing
- Email notifications for new messages
- Advanced search filters
- Property favorites/saved listings
- Admin dashboard
- Property analytics
- Property comparison feature
- Saved searches
- Email alerts for new matching properties

---

## 📦 Dependencies

### PHP Extensions Required
- `pdo`
- `pdo_mysql`
- `mbstring`
- `session`
- `fileinfo` (for image uploads)

### External Services
- **Google Maps API** - For maps and location services
- **Via.placeholder.com** - For placeholder images (optional)

---

## 🔐 Security Considerations

### Implemented
- ✅ Password hashing (bcrypt)
- ✅ Prepared statements (SQL injection protection)
- ✅ Input sanitization
- ✅ Session-based authentication
- ✅ CSRF protection (via sessions)
- ✅ File upload validation
- ✅ Access control (users can only edit their own properties)

### Recommended Additions
- Rate limiting for API endpoints
- Email verification
- Password reset functionality
- Two-factor authentication
- File upload size limits
- Image type validation

---

## 📱 Responsive Design

### Breakpoints
- **Desktop:** 1024px+
- **Tablet:** 768px - 1023px
- **Mobile:** < 768px

### Mobile Optimizations
- Stacked layouts
- Touch-friendly buttons
- Simplified navigation
- Full-width messaging on mobile

---

## 🧪 Testing

### Test Files Created
- `test-messaging-api.php` - Test messaging API endpoints
- `test-messaging-complete.php` - Complete messaging system test
- `test-messages-simple.html` - Simple API testing interface

### Manual Testing Checklist
- [ ] User registration and login
- [ ] Property creation
- [ ] Property editing
- [ ] Property deletion
- [ ] Image upload
- [ ] Property search and filters
- [ ] Messaging between users
- [ ] Message read status
- [ ] Responsive design on mobile

---

## 📚 Code Style

### PHP
- PSR-12 coding standards (loosely followed)
- Descriptive function names
- Comments for complex logic
- Error handling with try-catch

### JavaScript
- Vanilla JS (no frameworks)
- ES6+ features
- Descriptive variable names
- Console logging for debugging

### CSS
- BEM-like naming (loosely)
- CSS variables for colors
- Mobile-first approach
- Organized by component

---

## 🚨 Important Notes for Future Development

1. **Database Credentials:** Never commit `config/database.php` - it's in `.gitignore`
2. **API Keys:** Keep `GOOGLE_MAPS_API_KEY` secure
3. **Upload Directory:** Ensure `public/uploads/` is writable
4. **Session Security:** Configure secure session settings for production
5. **Error Logging:** Enable error logging in production
6. **Backup:** Regular database backups recommended

---

## 📞 Support & Maintenance

### Common Tasks

#### Add New Property Type
1. Update `property_type` ENUM in database
2. Add option in `add-property.php` and `my-properties.php` forms
3. Update filter dropdown in `properties.php`

#### Add New Message Status
1. Update `status` ENUM in `messages` table
2. Update status display in UI
3. Add filtering if needed

#### Change Color Scheme
1. Update CSS variables in `public/assets/css/style.css`
2. Search and replace color values
3. Test across all pages

---

## 🎯 Project Goals Achieved

✅ Complete property listing system
✅ User authentication and authorization
✅ Property CRUD operations
✅ Image management
✅ Advanced search and filtering
✅ Messaging system
✅ Responsive design
✅ Modern, clean UI
✅ Google Maps integration
✅ Property management dashboard

---

## 📄 License

This project is private and proprietary.

---

## 👥 Credits

**Developed with:** AI Assistant (Claude/Cursor)
**Project Owner:** Mohamed Ben Miled
**Repository:** https://github.com/Mohamedben-miled/HomeyHub.git

---

**Last Updated:** January 2025
**Version:** 1.1.0

---

## 🔄 Update Log

### Version 1.0.0 (Initial Release)
- Complete property listing system
- User authentication
- Property management (CRUD)
- Messaging system
- Responsive design
- Google Maps integration
- Image management
- Advanced search and filters

### Version 1.1.0 (Recent Updates)
- **Home Page Redesign:**
  - Featured Properties with side-by-side layout (listings + map)
  - Vertical property cards in responsive grid
  - Integrated map preview showing featured properties
  - Removed "Browse by Category" section
  
- **Property Details Panel:**
  - Reusable slide-in panel component
  - Implemented on Home, Properties, and My Properties pages
  - No page navigation - opens panel instead
  - Improved UX with smooth animations
  
- **Properties Page:**
  - Now uses slide-in panel instead of navigating to detail page
  - Consistent experience across all pages
  
- **Dark Mode:**
  - Full dark mode support with theme toggle
  - CSS variables for all colors
  - Theme persists in localStorage
  - Hero section with theme-specific overlays
  
- **Search Improvements:**
  - Better visual styling for dropdowns
  - Improved Property Type and Max Budget selectors
  - Theme-aware styling
  
- **API Updates:**
  - `get-property.php` now allows viewing any active property
  - Better access control (logged in users can view own properties even if inactive)

---

**This documentation should be updated as the project evolves.**

