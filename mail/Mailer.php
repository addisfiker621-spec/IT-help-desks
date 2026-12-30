<?php

class Mailer
{
    private $smtpHost = 'smtp.gmail.com';
    private $smtpPort = 587;
    private $smtpUser = ''; // Configure with your email
    private $smtpPass = ''; // Configure with your email password
    private $fromEmail = ''; // Configure with your email
    private $fromName = 'IT Help Desk';

    public function __construct($config = [])
    {
        if (isset($config['smtp_host'])) {
            $this->smtpHost = $config['smtp_host'];
        }
        if (isset($config['smtp_port'])) {
            $this->smtpPort = $config['smtp_port'];
        }
        if (isset($config['smtp_user'])) {
            $this->smtpUser = $config['smtp_user'];
        }
        if (isset($config['smtp_pass'])) {
            $this->smtpPass = $config['smtp_pass'];
        }
        if (isset($config['from_email'])) {
            $this->fromEmail = $config['from_email'];
        }
        if (isset($config['from_name'])) {
            $this->fromName = $config['from_name'];
        }
    }

    /**
     * Send email
     */
    public function send($toEmail, $toName, $subject, $htmlContent, $textContent = '')
    {
        // For local development without SMTP configured, write to a file
        if (empty($this->smtpUser) || empty($this->smtpPass)) {
            return $this->logEmailToFile($toEmail, $toName, $subject, $htmlContent);
        }

        try {
            // Use PHP's mail() function with headers
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: {$this->fromName} <{$this->fromEmail}>\r\n";
            $headers .= "Reply-To: {$this->fromEmail}\r\n";

            $result = mail($toEmail, $subject, $htmlContent, $headers);

            if ($result) {
                error_log("Email sent to {$toEmail}");
                return true;
            } else {
                error_log("Failed to send email to {$toEmail}");
                return false;
            }
        } catch (Exception $e) {
            error_log("Email error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send password reset email
     */
    public function sendPasswordReset($email, $name, $resetLink)
    {
        $subject = 'Password Reset Request - IT Help Desk';

        $htmlContent = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 5px; }
                    .content { padding: 20px; background: #f9f9f9; margin: 20px 0; border-radius: 5px; }
                    .button { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0; }
                    .footer { color: #999; font-size: 12px; text-align: center; padding: 20px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>Password Reset Request</h1>
                    </div>
                    <div class='content'>
                        <p>Hi {$name},</p>
                        <p>We received a request to reset your password. If you didn't make this request, you can safely ignore this email.</p>
                        <p>Click the button below to reset your password:</p>
                        <p><a href='{$resetLink}' class='button'>Reset Password</a></p>
                        <p>Or copy this link:</p>
                        <p><code>{$resetLink}</code></p>
                        <p><strong>This link will expire in 1 hour.</strong></p>
                        <p>If you have any questions, contact our support team.</p>
                    </div>
                    <div class='footer'>
                        <p>© 2025 IT Help Desk. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
        ";

        return $this->send($email, $name, $subject, $htmlContent);
    }

    /**
     * Log email to file for local development (when SMTP not configured)
     */
    private function logEmailToFile($toEmail, $toName, $subject, $htmlContent)
    {
        $logDir = dirname(__DIR__) . '/uploads/temp/';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        $filename = $logDir . 'email_' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.html';
        
        $emailContent = "
            <html>
            <head>
                <style>
                    body { font-family: Arial; margin: 20px; }
                    .header { background: #f0f0f0; padding: 10px; border-bottom: 2px solid #333; }
                    .meta { background: #fff3cd; padding: 10px; margin: 10px 0; }
                    .content { margin: 20px 0; }
                </style>
            </head>
            <body>
                <div class='header'>
                    <h2>Email Log (Development Mode)</h2>
                </div>
                <div class='meta'>
                    <strong>To:</strong> {$toEmail} ({$toName})<br>
                    <strong>Subject:</strong> {$subject}<br>
                    <strong>Time:</strong> " . date('Y-m-d H:i:s') . "
                </div>
                <div class='content'>
                    {$htmlContent}
                </div>
            </body>
            </html>
        ";

        file_put_contents($filename, $emailContent);

        // Also write to PHP error log
        error_log("Email logged to: " . $filename);
        error_log("Email to: {$toEmail}, Subject: {$subject}");

        return true;
    }

    /**
     * Send account welcome email
     */
    public function sendWelcome($email, $name, $loginLink)
    {
        $subject = 'Welcome to IT Help Desk';

        $htmlContent = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 5px; }
                    .content { padding: 20px; background: #f9f9f9; margin: 20px 0; border-radius: 5px; }
                    .button { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>Welcome to IT Help Desk!</h1>
                    </div>
                    <div class='content'>
                        <p>Hi {$name},</p>
                        <p>Your account has been created successfully. You can now log in to our system.</p>
                        <p><a href='{$loginLink}' class='button'>Login Now</a></p>
                        <p>If you have any issues, contact our support team.</p>
                    </div>
                </div>
            </body>
            </html>
        ";

        return $this->send($email, $name, $subject, $htmlContent);
    }
}
?>
