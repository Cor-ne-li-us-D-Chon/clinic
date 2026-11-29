<?php
/**
 * Mailer Service
 * Sends emails using PHP mail() or SMTP via socket
 * Production: replace with PHPMailer/SwiftMailer if available
 */
class Mailer
{
    private static array $errors = [];

    /**
     * Send a plain text or HTML email
     */
    public static function send(
        string $to,
        string $subject,
        string $body,
        bool $isHtml = true,
        array $cc = [],
        array $bcc = []
    ): bool {
        self::$errors = [];

        $fromName    = env('MAIL_FROM_NAME',    'Clinic Management System');
        $fromAddress = env('MAIL_FROM_ADDRESS', 'noreply@clinic.rw');

        $contentType = $isHtml ? 'text/html' : 'text/plain';
        $headers     = [
            "From: {$fromName} <{$fromAddress}>",
            "Reply-To: {$fromAddress}",
            "MIME-Version: 1.0",
            "Content-Type: {$contentType}; charset=UTF-8",
            "X-Mailer: PHP/" . PHP_VERSION,
        ];

        if (!empty($cc)) {
            $headers[] = 'Cc: ' . implode(', ', $cc);
        }
        if (!empty($bcc)) {
            $headers[] = 'Bcc: ' . implode(', ', $bcc);
        }

        $headerStr = implode("\r\n", $headers);

        try {
            $result = mail($to, $subject, $body, $headerStr);
            if (!$result) {
                self::$errors[] = "mail() returned false for recipient: {$to}";
                Logger::warning("Email failed to {$to}: {$subject}");
                return false;
            }

            Logger::info("Email sent to {$to}: {$subject}");
            return true;
        } catch (Throwable $e) {
            self::$errors[] = $e->getMessage();
            Logger::error("Mailer exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send a password reset email
     */
    public static function sendPasswordReset(string $to, string $name, string $token): bool
    {
        $resetUrl = BASE_URL . '/reset-password/' . $token;
        $subject  = 'Password Reset - ' . env('APP_NAME', 'Clinic System');
        $appName  = env('APP_NAME', 'Clinic Management System');

        $body = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background:#f4f4f4; padding:20px;">
  <div style="max-width:600px; margin:0 auto; background:#fff; border-radius:8px; padding:30px;">
    <h2 style="color:#0d6efd;">Password Reset Request</h2>
    <p>Hello <strong>{$name}</strong>,</p>
    <p>We received a request to reset your password for your <strong>{$appName}</strong> account.</p>
    <p>Click the button below to reset your password. This link expires in <strong>1 hour</strong>.</p>
    <p style="text-align:center; margin:30px 0;">
      <a href="{$resetUrl}" style="background:#0d6efd; color:#fff; padding:12px 30px;
         border-radius:5px; text-decoration:none; font-weight:bold;">Reset Password</a>
    </p>
    <p>If you did not request a password reset, please ignore this email.</p>
    <p>If the button doesn't work, copy this link into your browser:<br>
    <small style="color:#666;">{$resetUrl}</small></p>
    <hr style="border:none; border-top:1px solid #eee; margin:20px 0;">
    <p style="color:#999; font-size:12px;">This email was sent from {$appName}.</p>
  </div>
</body>
</html>
HTML;

        return self::send($to, $subject, $body);
    }

    /**
     * Send appointment confirmation email
     */
    public static function sendAppointmentConfirmation(array $appointment, string $patientEmail): bool
    {
        $appName = env('APP_NAME', 'Clinic Management System');
        $subject = 'Appointment Confirmation - ' . $appName;

        $date   = date('d/m/Y', strtotime($appointment['appointment_date']));
        $time   = date('h:i A', strtotime($appointment['appointment_time']));
        $doctor = $appointment['doctor_name'] ?? 'Your Doctor';
        $ref    = $appointment['reference_no'] ?? '';

        $body = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background:#f4f4f4; padding:20px;">
  <div style="max-width:600px; margin:0 auto; background:#fff; border-radius:8px; padding:30px;">
    <h2 style="color:#198754;">Appointment Confirmed</h2>
    <p>Your appointment has been confirmed with the following details:</p>
    <table style="width:100%; border-collapse:collapse;">
      <tr><td style="padding:8px; border-bottom:1px solid #eee;"><strong>Reference</strong></td>
          <td style="padding:8px; border-bottom:1px solid #eee;">{$ref}</td></tr>
      <tr><td style="padding:8px; border-bottom:1px solid #eee;"><strong>Doctor</strong></td>
          <td style="padding:8px; border-bottom:1px solid #eee;">{$doctor}</td></tr>
      <tr><td style="padding:8px; border-bottom:1px solid #eee;"><strong>Date</strong></td>
          <td style="padding:8px; border-bottom:1px solid #eee;">{$date}</td></tr>
      <tr><td style="padding:8px;"><strong>Time</strong></td>
          <td style="padding:8px;">{$time}</td></tr>
    </table>
    <p style="margin-top:20px;">Please arrive 15 minutes before your scheduled time.</p>
    <hr style="border:none; border-top:1px solid #eee; margin:20px 0;">
    <p style="color:#999; font-size:12px;">{$appName}</p>
  </div>
</body>
</html>
HTML;

        return self::send($patientEmail, $subject, $body);
    }

    public static function getErrors(): array
    {
        return self::$errors;
    }
}
