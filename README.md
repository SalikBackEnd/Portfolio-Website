# Salik Ahmed Portfolio Website

A professional portfolio website built with HTML, CSS, JavaScript, PHP, and MySQL. Features a modern design with animations, dynamic project management, and a secure admin panel.

## 🚀 Features

- **Modern Design**: Clean, professional layout with Tailwind CSS
- **Responsive**: Fully responsive design that works on all devices
- **Animations**: Smooth animations using AOS (Animate On Scroll) library
- **Dynamic Projects**: Projects are managed through a database and can be updated via admin panel
- **Contact Form**: Secure contact form with spam protection and rate limiting
- **Admin Panel**: Complete admin interface for managing projects and settings
- **Security**: Protection against XSS, SQL injection, and CSRF attacks
- **SEO Friendly**: Optimized for search engines

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Styling**: Tailwind CSS
- **Animations**: AOS (Animate On Scroll)
- **Icons**: Font Awesome
- **Charts**: Chart.js (Admin Panel)

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Modern web browser

## 🚀 Installation

### 1. Clone or Download the Project

```bash
git clone <repository-url>
cd portfolio
```

### 2. Database Setup

1. Create a MySQL database named `salik_portfolio`
2. Import the database schema:

```bash
mysql -u your_username -p salik_portfolio < src/database_schema.sql
```

Or manually run the SQL commands from `src/database_schema.sql`

### 3. Configuration

1. Open `src/includes/config.php`
2. Update the database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'salik_portfolio');
```

3. Update the site URL:

```php
define('SITE_URL', 'http://your-domain.com');
```

### 4. Web Server Setup

#### Apache (.htaccess)
Create a `.htaccess` file in the `src` directory:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^([^/]+)/?$ index.php [QSA,L]

# Security headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
Header always set Referrer-Policy "strict-origin-when-cross-origin"

# Prevent access to sensitive files
<Files "config.php">
    Order allow,deny
    Deny from all
</Files>
```

#### Nginx
Add this configuration to your Nginx server block:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}

# Security headers
add_header X-Content-Type-Options nosniff;
add_header X-Frame-Options DENY;
add_header X-XSS-Protection "1; mode=block";
add_header Referrer-Policy "strict-origin-when-cross-origin";
```

### 5. File Permissions

Set appropriate file permissions:

```bash
chmod 755 src/
chmod 644 src/*.php
chmod 600 src/includes/config.php
```

## 🔐 Default Admin Credentials

- **Username**: admin
- **Password**: admin123

**⚠️ Important**: Change the default password immediately after first login!

## 📁 Project Structure

```
src/
├── admin/                 # Admin panel files
│   ├── login.php         # Admin login page
│   ├── dashboard.php     # Admin dashboard
│   ├── projects.php      # Project management
│   └── logout.php        # Logout handler
├── assets/               # Static assets
│   ├── images/          # Project images
│   └── icons/           # Icons and favicons
├── css/                 # Stylesheets
│   └── style.css        # Custom CSS
├── includes/            # PHP includes
│   ├── config.php       # Configuration and database connection
│   └── contact_handler.php # Contact form handler
├── js/                  # JavaScript files
│   └── main.js          # Main JavaScript functionality
├── index.php            # Main portfolio page
└── database_schema.sql  # Database schema
```

## 🎨 Customization

### Adding Projects

1. Login to the admin panel at `/admin/login.php`
2. Go to Projects section
3. Click "Add Project"
4. Fill in the project details:
   - Title and descriptions
   - Image URL (upload images to `assets/images/`)
   - Project and GitHub URLs
   - Select technologies used
   - Set as featured if desired

### Customizing Content

1. **Site Settings**: Update content in the admin panel or directly in the database `site_settings` table
2. **Styling**: Modify `css/style.css` for custom styles
3. **Colors**: Update Tailwind CSS classes or add custom CSS variables
4. **Animations**: Adjust AOS settings in `index.php`

### Adding New Sections

1. Add HTML structure to `index.php`
2. Add corresponding CSS to `style.css`
3. Add JavaScript functionality to `main.js` if needed
4. Update navigation links

## 🔒 Security Features

- **CSRF Protection**: All forms use CSRF tokens
- **XSS Prevention**: All user input is sanitized
- **SQL Injection Protection**: Prepared statements used throughout
- **Rate Limiting**: Contact form has rate limiting
- **Session Security**: Secure session handling with timeout
- **Input Validation**: Comprehensive input validation
- **Spam Protection**: Basic spam detection in contact form

## 📱 Responsive Design

The website is fully responsive and optimized for:
- Desktop (1200px+)
- Tablet (768px - 1199px)
- Mobile (320px - 767px)

## 🚀 Performance Optimization

- **Lazy Loading**: Images are lazy loaded
- **Minification**: CSS and JS can be minified for production
- **Caching**: Implement browser caching headers
- **CDN**: External libraries loaded from CDN
- **Optimized Images**: Use WebP format for better performance

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Contact Form Not Working**
   - Check PHP mail configuration
   - Verify file permissions
   - Check error logs

3. **Admin Panel Access Issues**
   - Clear browser cache and cookies
   - Check session configuration
   - Verify database connection

4. **Images Not Loading**
   - Check image URLs in project settings
   - Verify file permissions on assets folder
   - Ensure images are uploaded to correct directory

### Error Logs

Check these locations for error logs:
- PHP error log (usually in `/var/log/php/` or similar)
- Web server error log
- Browser developer console

## 📞 Support

For support or questions:
- Email: contact@salikahmed.com
- GitHub Issues: [Create an issue](https://github.com/your-repo/issues)

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- [Tailwind CSS](https://tailwindcss.com/) for the CSS framework
- [AOS](https://michalsnik.github.io/aos/) for scroll animations
- [Font Awesome](https://fontawesome.com/) for icons
- [Chart.js](https://www.chartjs.org/) for admin panel charts

## 🔄 Updates

### Version 1.0.0
- Initial release
- Complete portfolio website
- Admin panel functionality
- Security implementations
- Responsive design

---

**Built with ❤️ by Salik Ahmed**
