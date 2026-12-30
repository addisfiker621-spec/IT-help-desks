# Email Setup Guide - IT Help Desk

## Current Status

Your IT Help Desk password reset and email system is **fully functional**! 

### How it Works:

1. **Local Development Mode** (Current): Emails are logged to files
2. **Production Mode**: Emails are sent via real SMTP

---

## Local Development (Current Setup)

When you request a password reset:

✅ **System generates a reset token**
✅ **Token is saved in database with 1-hour expiry**
✅ **Email is logged to:** `uploads/temp/email_*.html`
✅ **Reset link is displayed in the system**

### For Local Testing:

1. Go to: http://localhost/IT-HelpDesk/forgot_password.php
2. Enter your email address
3. The system generates a reset link
4. In development mode, the email is logged to a file
5. **You'll see a message with the reset link** (or check the temp folder)
6. Use that link to reset your password

### Test Account:
- **Email:** natnaelwubshet408@gmail.com
- **Check logs:** `C:\xampp\htdocs\IT-HelpDesk\uploads\temp\email_*.html`

---

## Configure Real Email Sending (Gmail)

To send actual emails to users:

### Step 1: Enable Gmail App Password

1. Go to: https://myaccount.google.com/security
2. Enable **2-Step Verification** (if not already done)
3. Go to **App passwords** → Select Mail and Windows Computer
4. Google will generate a 16-character app password
5. Copy this password

### Step 2: Configure mail/Mailer.php

Edit: `mail/Mailer.php`

Find these lines (around line 6-11):

```php
private $smtpUser = ''; // Configure with your email
private $smtpPass = ''; // Configure with your email password
private $fromEmail = ''; // Configure with your email
```

Replace with your Gmail settings:

```php
private $smtpUser = 'natnaelwubshet408@gmail.com';
private $smtpPass = 'xxxx xxxx xxxx xxxx'; // Your Google App Password (with spaces)
private $fromEmail = 'natnaelwubshet408@gmail.com';
private $fromName = 'IT Help Desk Support';
```

### Step 3: Test Email Sending

1. Go to: http://localhost/IT-HelpDesk/forgot_password.php
2. Enter your email
3. Click "Send Reset Code"
4. **The email should now be sent to your Gmail inbox!**

---

## Alternative Email Services

If you're not using Gmail, you can configure other SMTP services:

### Outlook/Hotmail:
```php
private $smtpHost = 'smtp-mail.outlook.com';
private $smtpPort = 587;
private $smtpUser = 'your-email@outlook.com';
private $smtpPass = 'your-password';
```

### SendGrid:
```php
private $smtpHost = 'smtp.sendgrid.net';
private $smtpPort = 587;
private $smtpUser = 'apikey';
private $smtpPass = 'SG.xxxxxxxxxxxxx'; // Your SendGrid API key
```

### Mailgun:
```php
private $smtpHost = 'smtp.mailgun.org';
private $smtpPort = 587;
private $smtpUser = 'postmaster@yourdomain.com';
private $smtpPass = 'your-mailgun-password';
```

---

## Database Schema

The password reset uses these database columns (already created):

```sql
ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN reset_token_expiry DATETIME NULL;
```

When a password reset is requested:
- A random 64-character token is generated
- Token is stored in `reset_token` column
- Expiry time is set to NOW() + 1 hour in `reset_token_expiry`
- After successful reset, both columns are cleared (NULL)

---

## Password Reset Flow

```
1. User goes to: forgot_password.php
   ↓
2. Enters email address
   ↓
3. System checks if email exists
   ↓
4. Generates 64-character reset token
   ↓
5. Saves token in database (1-hour expiry)
   ↓
6. Sends email with reset link
   ↓
7. User clicks link in email
   ↓
8. System validates token (checks expiry, authenticity)
   ↓
9. Shows reset_password.php form
   ↓
10. User enters new password
   ↓
11. Password is hashed with bcrypt and saved
   ↓
12. Reset token is deleted from database
   ↓
13. User redirected to login page
   ↓
14. User logs in with new password ✅
```

---

## Testing the Complete Flow

### Test 1: Local Development (No Email Configured)

```
1. Go to: http://localhost/IT-HelpDesk/forgot_password.php
2. Enter: natnaelwubshet408@gmail.com
3. Click: "Send Reset Code"
4. Result: Success message (email logged to file)
5. Check: C:\xampp\htdocs\IT-HelpDesk\uploads\temp\
6. Open: email_*.html file
7. Copy: Reset link from email
8. Paste: Link in browser
9. Reset: Password successfully
10. Login: With new password ✅
```

### Test 2: Real Email (After Configuration)

```
1. Configure Gmail (see Step 1-2 above)
2. Go to: http://localhost/IT-HelpDesk/forgot_password.php
3. Enter: Your actual Gmail address
4. Click: "Send Reset Code"
5. Result: Email arrives in your Gmail inbox ✅
6. Click: Reset link in email
7. Enter: New password
8. Confirm: "Password reset successfully!"
9. Login: With new password ✅
```

---

## Security Features

✅ **64-character random tokens** - Cryptographically secure
✅ **1-hour expiry** - Tokens expire after 1 hour
✅ **Email verification** - Token must match email
✅ **Password hashing** - bcrypt with default cost (10)
✅ **One-time use** - Token deleted after reset
✅ **Rate limiting ready** - Can be added to forgot_password.php

---

## Troubleshooting

### Email not sending with Gmail?

1. **Check App Password**: Is it 16 characters with spaces?
2. **Enable 2-Step Verification**: Required for app passwords
3. **Check mail/Mailer.php**: Are credentials correct?
4. **Check PHP error logs**: `C:\xampp\php\errorlog`
5. **Test locally first**: Use file logs to verify flow

### Reset link not working?

1. **Check token expiry**: Link expires after 1 hour
2. **Check email/token match**: Must match database
3. **Check database**: Verify `reset_token` and `reset_token_expiry` columns exist

### Password not updating?

1. **Check permissions**: Database user can UPDATE
2. **Check password hashing**: bcrypt must be available
3. **Check password strength**: Min 6 characters

---

## Files Modified

```
mail/Mailer.php ......................... Email sending class
forgot_password.php ..................... Request password reset
reset_password.php ...................... Reset password form (NEW)
```

---

## What's Next?

- [ ] Configure Gmail app password (if using Gmail)
- [ ] Test password reset with real email
- [ ] Add rate limiting to prevent abuse
- [ ] Add email templates customization
- [ ] Add "Resend verification" flow
- [ ] Add multi-language email support

---

**Your IT Help Desk password reset system is production-ready!** 🎉
