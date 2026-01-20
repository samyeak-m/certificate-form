# Digital Signature Management System

A comprehensive web application for managing digital certificate applications for both individual and institutional users, with secure OTP-based authentication, admin management features, and old certificate tracking.

## Features

### For Users
- **Dual Application Types**: Support for both Individual and Institutional certificate applications
- **Secure OTP Login**: Email-based one-time password authentication
- **Certificate Classes**: Support for Class 2 and Class 3 certificates
- **Old Certificate Management**: 
  - View expired certificates with full details
  - Track renewal eligibility
  - Download supporting documents
  - Image previews for uploaded documents
- **Certificate Renewal**: 
  - Renew expiring or expired certificates
  - One-click renewal process for old certificates
  - Track certificate validity status
- **Document Upload**: Secure file upload system for required documents
- **Application Status Tracking**: Real-time status updates on certificate applications
- **Dashboard**: Overview of all certificates (individual, institutional, and old)

### For Administrators
- **Dashboard**: Overview of all applications with statistics
- **Admin Roles**: Support for Super Admin, Admin, and Viewer roles with granular permissions
- **Old Certificate Management**: 
  - Add/edit/delete historical certificates
  - Track expiring certificates
  - View detailed certificate information
  - Manage supporting documents with image previews
- **Certificate Tracking**: Monitor certificate expiry and send renewal reminders
- **Admin Management**: Super admins can add/edit/remove other administrators
- **Application Management**: View, edit, approve/reject applications
- **Payment Status Tracking**: Monitor payment status for all applications

### Automatic Features
- **Expiry Notifications**: Automated email notifications at 30 days and 7 days before expiry
- **Expired Alerts**: Notifications for expired certificates
- **OTP Cleanup**: Automatic removal of old OTP records

## Tech Stack

- **Backend**: PHP 7.4+ with PDO
- **Database**: MySQL 5.7+
- **Frontend**: Vanilla JavaScript, CSS3
- **Server**: Apache with mod_rewrite
- **Authentication**: Session-based with OTP verification
- **Email**: SMTP-based notifications

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with mod_rewrite enabled
- XAMPP/LAMP/WAMP (recommended for local development)
- SMTP server for email notifications (optional, can use log mode for development)

## Installation

### 1. Clone/Download the Repository

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/
git clone https://gitlab.com/system.mandala/ncc-form.git
cd ncc-form
```

### 2. Database Setup

The database is created automatically on first run. No manual setup required!

**Database Name**: `ncc_form_db`

The following tables will be created automatically:
- `users` - User accounts with OTP authentication
- `individual` - Individual certificate applications
- `institutional` - Institutional certificate applications
- `old_certificates` - Historical certificate records with documents
- `otp` - OTP codes with expiration tracking
- `admins` - Administrator accounts with role-based permissions

### 3. Configure Email (Optional)

Edit `app/config/mail.php` for SMTP settings:

```php
return [
    'driver' => 'smtp', // or 'log' for development
    'from' => [
        'email' => 'your-email@example.com',
        'name' => 'Your Organization'
    ],
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'port' => 465,
        'username' => 'your-email@gmail.com',
        'password' => 'your-app-password',
        'encryption' => 'ssl'
    ]
];
```

**For Gmail**: Use [App Passwords](https://support.google.com/accounts/answer/185833)

### 4. Set Permissions

```bash
chmod -R 775 static/uploads/
chmod -R 775 logs/
```

### 5. Apache Configuration

Ensure `.htaccess` is enabled in your Apache config:

```apache
<Directory "/Applications/XAMPP/xamppfiles/htdocs/ncc-form">
    AllowOverride All
    Require all granted
</Directory>
```

Restart Apache:
```bash
sudo /Applications/XAMPP/xamppfiles/xampp restart
```

## Usage

### Access the Application

- **Public Landing Page**: `http://localhost/ncc-form/`
- **User Dashboard**: `http://localhost/ncc-form/` (after login)
- **Renew Certificates**: `http://localhost/ncc-form/renew`
- **Admin Login**: `http://localhost/ncc-form/adminlogin`
- **Admin Dashboard**: `http://localhost/ncc-form/dashboard`

### Default Admin Credentials
https://digitalcert.cert.com.np/dashboard
```
Email: admin@ncc.gov.np
Password: Admin@123
info@cert.com.np
admin@ncc_123
```

**⚠️ Change this password immediately after first login!**

### User Flow

1. **Landing Page** → Select Individual or Institutional, or Renew existing
2. **Login/Register** → Enter email and receive OTP
3. **Verify OTP** → Enter 6-digit code from email
4. **Certificate Actions**:
   - **New**: Fill application form, upload documents, submit
   - **Renew**: Select expiring/expired certificate, update details, submit
   - **View Old**: View detailed information and documents of old certificates
5. **Dashboard** → Track all certificate applications and old certificates

### Admin Flow

1. **Login** → Use admin credentials
2. **Dashboard** → View statistics and recent applications
3. **Manage Applications** → View, edit, approve/reject applications
4. **Old Certificates** → Add/edit/delete old certificates, manage documents
5. **Admin Management** (Super Admin only) → Add/manage admins
6. **Track Expiry** → Automated notifications for expiring certificates

## API Endpoints

All API calls go through `/api` with the following parameters:

### Applications
- `GET /api?resource=individual` - List all individual applications
- `GET /api?resource=individual&id=1` - Get specific application
- `POST /api?resource=individual` - Create new application
- `PUT /api?resource=individual&id=1` - Update application
- `DELETE /api?resource=individual&id=1` - Delete application

### Institutional Applications
- `GET /api?resource=institutional` - List all institutional applications
- `GET /api?resource=institutional&id=1` - Get specific application
- `POST /api?resource=institutional` - Create new application
- `PUT /api?resource=institutional&id=1` - Update application
- `DELETE /api?resource=institutional&id=1` - Delete application

### Old Certificates
- `GET /api?resource=oldcertificate` - List all old certificates
- `GET /api?resource=oldcertificate&id=1` - Get specific old certificate
- `POST /api?resource=oldcertificate` - Add new old certificate
- `PUT /api?resource=oldcertificate&id=1` - Update old certificate
- `DELETE /api?resource=oldcertificate&id=1` - Delete old certificate

### OTP Authentication
- `POST /api?resource=otp` - Send OTP to email
  ```json
  {
    "email": "user@example.com",
    "type": "individual"
  }
  ```
- `PUT /api?resource=otp` - Verify OTP
  ```json
  {
    "email": "user@example.com",
    "otp": "123456",
    "type": "individual"
  }
  ```

### Admin Management
- `GET /api?resource=admin` - List all admins (Super Admin only)
- `GET /api?resource=admin&id=1` - Get specific admin
- `POST /api?resource=admin` - Create new admin (Super Admin only)
- `PUT /api?resource=admin&id=1` - Update admin
- `DELETE /api?resource=admin&id=1` - Delete admin (Super Admin only)

### Admin Login
- `POST /api?action=adminlogin` - Admin authentication
  ```json
  {
    "email": "admin@ncc.gov.np",
    "password": "Admin@123"
  }
  ```

## Database Schema

### users
- User accounts with email, type (individual/institutional), and activity tracking
- Auto-created on first login

### individual
- Individual certificate applications
- Includes personal info, address, citizenship, certificate preferences
- Tracks payment and certificate status

### institutional
- Institutional certificate applications
- Includes organization info, registration, authorized signatories
- Tracks payment and certificate status

### old_certificates
- Historical certificate records
- Stores email, certificate type, class, expiry date
- Includes documents_json field with file paths and descriptions
- Tracks company and notes for renewal context

### otp
- One-time passwords for email verification
- 10-minute validity for verification
- 1-day retention before physical deletion

### admins
- Administrator accounts with role-based access control
- Roles: super_admin, admin, viewer
- Permission-based action control

## File Structure

```
ncc-form/
├── app/
│   ├── config/
│   │   └── mail.php
│   ├── controller/
│   │   ├── controller.php
│   │   ├── adminController.php
│   │   ├── ApiController.php
│   │   ├── IndividualController.php
│   │   └── utilController.php
│   ├── cron/
│   │   ├── certificate_expiry_notifications.php
│   │   ├── certificate_notifications.php
│   │   └── cleanup-otps.php
│   └── model/
│       ├── database.php
│       ├── userModel.php
│       ├── individualModel.php
│       ├── institutionalModel.php
│       ├── oldCertificateModel.php
│       ├── otpModel.php
│       ├── adminModel.php
│       └── ...
├── view/
│   ├── admin/
│   │   ├── dashboard.php
│   │   ├── oldcertificates.php
│   │   ├── viewoldcertificate.php
│   │   ├── addoldcertificate.php
│   │   ├── editoldcertificate.php
│   │   └── ...
│   └── client/
│       ├── home.php
│       ├── renew.php
│       ├── viewoldcertificate.php
│       ├── form/
│       ├── security/
│       └── layout/
├── static/
│   ├── css/
│   ├── js/
│   │   ├── client/
│   │   │   ├── home.js
│   │   │   ├── renew.js
│   │   │   ├── viewoldcertificate.js
│   │   │   └── form/
│   │   ├── admin/
│   │   │   ├── oldcertificates.js
│   │   │   ├── viewoldcertificate.js
│   │   │   └── ...
│   │   └── service/
│   │       └── apiService.js
│   └── uploads/
│       ├── individual/
│       ├── institutional/
│       └── old_certificates/
├── logs/
├── index.php
└── README.md
```

## Testing

### Run User Model Tests

```
http://localhost/ncc-form/test
```

This will test:
- User creation
- User retrieval
- User updates
- User statistics

### Manual Testing Checklist

- [ ] User registration with OTP
- [ ] OTP verification
- [ ] Individual application submission
- [ ] Institutional application submission
- [ ] Old certificate viewing with image previews
- [ ] Certificate renewal (all types)
- [ ] Admin login
- [ ] Admin dashboard access
- [ ] Old certificate management (CRUD)
- [ ] Admin role permissions
- [ ] Expiry notification emails
- [ ] Payment status tracking

## Maintenance

### OTP Cleanup Cron Job

OTPs expire after 10 minutes and are deleted after 1 day. Set up a cron job:

```bash
0 0 * * * php /Applications/XAMPP/xamppfiles/htdocs/ncc-form/app/cron/cleanup-otps.php
```

Or trigger manually:
```
http://localhost/ncc-form/api?secret=cleanup_now_2024
```

### Certificate Expiry Notifications

Run the expiry notification job daily at 8 AM:

```bash
0 8 * * * php /Applications/XAMPP/xamppfiles/htdocs/ncc-form/app/cron/certificate_expiry_notifications.php
```

Or trigger manually:
```
http://localhost/ncc-form/expirycheck?secret=expiry_check_2024
```

### Database Maintenance

Regularly backup the database:
```bash
mysqldump -u root ncc_form_db > backup_$(date +%Y%m%d).sql
```

## Security Notes

- **Passwords**: All passwords are hashed using bcrypt
- **OTP**: Plain text OTPs in development, should be hashed in production
- **Sessions**: Session-based authentication with secure cookies
- **CSRF**: Implement CSRF tokens for production
- **SQL Injection**: Using prepared statements with PDO
- **File Upload**: Validating file types and sizes

## Troubleshooting

### Database Connection Issues
- Check MySQL is running
- Verify credentials in `app/model/database.php`
- Check socket path: `/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock`

### Email Not Sending
- Check SMTP credentials in `app/config/mail.php`
- Use `'driver' => 'log'` for testing (logs to `/logs/php_errors.log`)
- Check firewall allows SMTP port (typically 465, 587, or 25)

### File Upload Issues
- Check `static/uploads/` directory permissions (should be 775)
- Check disk space available
- Verify PHP `upload_max_filesize` and `post_max_size`

### Session Issues
- Ensure `session.save_path` is writable
- Check browser cookies are enabled
- Clear browser cache and cookies

## License

© National Cryptographic Center (NCC)

## Support

For issues or questions, contact the development team.
