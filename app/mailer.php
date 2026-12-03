<?php
declare(strict_types=1);

/**
 * Universal Mail Dispatcher for SOAMS
 * Supports:
 * 1. REST API (Resend / Brevo) via HTTPS cURL (no local SMTP setup required)
 * 2. SMTP (Gmail App Password, Yahoo, Custom SMTP) via PHPMailer
 * 3. Native PHP mail()
 * 4. Automatic delivery logging in email_logs table
 */

class Mailer {
    /**
     * Resilient database PDO retriever
     */
    public static function getPdo(): ?\PDO {
        global $pdo;
        if ($pdo instanceof \PDO) {
            return $pdo;
        }
        if (function_exists('get_pdo')) {
            return get_pdo();
        }
        if (class_exists('Database')) {
            return Database::getInstance();
        }
        if (file_exists(__DIR__ . '/db.php')) {
            require_once __DIR__ . '/db.php';
            return Database::getInstance();
        }
        if (file_exists(dirname(__DIR__) . '/includes/config.php')) {
            require_once dirname(__DIR__) . '/includes/config.php';
            global $pdo;
            if ($pdo instanceof \PDO) {
                return $pdo;
            }
        }
        return null;
    }

    /**
     * Get active mail configuration (merging database system_settings with config.php)
     */
    public static function getConfig(): array {
        $defaults = [
            'enabled' => true,
            'method' => 'auto', // auto, api_resend, api_brevo, smtp, native
            'api_key' => '',
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
            'username' => '',
            'password' => '',
            'from_email' => 'soams@cvsu.edu.ph',
            'from_name' => 'CvSU Bacoor SOAMS Office',
        ];

        // Try to read live settings from database
        try {
            $pdo = self::getPdo();
            if ($pdo) {
                $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'mail_%' OR setting_key LIKE 'smtp_%'");
                $dbSettings = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);

                if (!empty($dbSettings)) {
                    if (isset($dbSettings['mail_enabled'])) $defaults['enabled'] = ($dbSettings['mail_enabled'] === '1' || $dbSettings['mail_enabled'] === 'true');
                    if (!empty($dbSettings['mail_method'])) $defaults['method'] = $dbSettings['mail_method'];
                    if (isset($dbSettings['mail_api_key'])) $defaults['api_key'] = trim($dbSettings['mail_api_key']);
                    if (!empty($dbSettings['smtp_host'])) $defaults['host'] = $dbSettings['smtp_host'];
                    if (!empty($dbSettings['smtp_port'])) $defaults['port'] = (int)$dbSettings['smtp_port'];
                    if (!empty($dbSettings['smtp_encryption'])) $defaults['encryption'] = $dbSettings['smtp_encryption'];
                    if (isset($dbSettings['smtp_username'])) $defaults['username'] = trim($dbSettings['smtp_username']);
                    if (isset($dbSettings['smtp_password'])) $defaults['password'] = trim($dbSettings['smtp_password']);
                    if (!empty($dbSettings['mail_from_email'])) $defaults['from_email'] = $dbSettings['mail_from_email'];
                    if (!empty($dbSettings['mail_from_name'])) $defaults['from_name'] = $dbSettings['mail_from_name'];
                }
            }
        } catch (\Throwable $e) {
            // fallback to config.php file
            if (file_exists(__DIR__ . '/config.php')) {
                $fileCfg = require __DIR__ . '/config.php';
                $m = $fileCfg['mail'] ?? [];
                if (!empty($m)) {
                    $defaults = array_merge($defaults, $m);
                }
            }
        }

        return $defaults;
    }

    /**
     * Send email to recipient
     */
    public static function send(string $to, string $toName, string $subject, string $htmlBody): bool {
        $result = self::sendDetailed($to, $toName, $subject, $htmlBody);
        return $result['success'];
    }

    /**
     * Detailed sender returning status, method used, and error diagnostics
     */
    public static function sendDetailed(string $to, string $toName, string $subject, string $htmlBody): array {
        $cfg = self::getConfig();
        $to = trim($to);
        $toName = trim($toName) ?: 'Recipient';
        $methodUsed = 'none';
        $success = false;
        $errorMsg = '';

        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            self::logEmail($to, $toName, $subject, 'failed', 'Invalid recipient email address');
            return ['success' => false, 'method' => 'none', 'error' => 'Invalid recipient email address'];
        }

        // 1. Check if an API Key is configured (Resend or Brevo)
        $apiKey = $cfg['api_key'] ?? '';
        $method = strtolower($cfg['method'] ?? 'auto');

        if (($method === 'api_resend' || ($method === 'auto' && str_starts_with($apiKey, 're_'))) && !empty($apiKey)) {
            // Send via Resend REST API
            $res = self::sendViaResendApi($apiKey, $cfg['from_email'], $cfg['from_name'], $to, $subject, $htmlBody);
            $methodUsed = 'Resend REST API';
            $success = $res['success'];
            $errorMsg = $res['error'] ?? '';
        } elseif (($method === 'api_brevo' || ($method === 'auto' && str_starts_with($apiKey, 'xkeysib-'))) && !empty($apiKey)) {
            // Send via Brevo REST API
            $res = self::sendViaBrevoApi($apiKey, $cfg['from_email'], $cfg['from_name'], $to, $toName, $subject, $htmlBody);
            $methodUsed = 'Brevo REST API';
            $success = $res['success'];
            $errorMsg = $res['error'] ?? '';
        } elseif (!empty($cfg['username']) && !empty($cfg['password']) && ($method === 'smtp' || $method === 'auto')) {
            // Send via PHPMailer SMTP (Gmail / Custom)
            $res = self::sendViaPHPMailer($cfg, $to, $toName, $subject, $htmlBody);
            $methodUsed = 'PHPMailer (' . ($cfg['host'] ?? 'SMTP') . ')';
            $success = $res['success'];
            $errorMsg = $res['error'] ?? '';
        } else {
            // Fallback to Native PHP mail() or recorded log
            $methodUsed = 'Native PHP mail()';
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: {$cfg['from_name']} <{$cfg['from_email']}>\r\n";

            try {
                $sent = @mail($to, $subject, $htmlBody, $headers);
                $success = (bool)$sent;
                if (!$success) {
                    $errorMsg = 'Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.';
                }
            } catch (\Throwable $t) {
                $success = false;
                $errorMsg = $t->getMessage();
            }
        }

        // Always log to email_logs table for audit & tracking
        $logStatus = $success ? 'sent' : ($errorMsg ? 'failed' : 'logged');
        self::logEmail($to, $toName, $subject, $logStatus, $errorMsg ?: "Delivered via {$methodUsed}");

        return [
            'success' => $success,
            'method' => $methodUsed,
            'error' => $errorMsg
        ];
    }

    /**
     * Send via Resend REST API (HTTPS POST)
     */
    private static function sendViaResendApi(string $apiKey, string $fromEmail, string $fromName, string $to, string $subject, string $htmlBody): array {
        $from = "{$fromName} <onboarding@resend.dev>";
        if (!str_contains($fromEmail, 'example.com') && !str_contains($fromEmail, 'localhost') && !str_ends_with($fromEmail, '.dev')) {
            $from = "{$fromName} <{$fromEmail}>";
        }

        $payload = [
            'from' => $from,
            'to' => [$to],
            'subject' => $subject,
            'html' => $htmlBody,
        ];

        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['success' => false, 'error' => "cURL error: {$curlError}"];
        }

        $json = json_decode((string)$response, true);
        if ($httpCode >= 200 && $httpCode < 300 && !empty($json['id'])) {
            return ['success' => true, 'id' => $json['id']];
        }

        $errMsg = $json['message'] ?? "Resend API error (HTTP {$httpCode})";
        return ['success' => false, 'error' => $errMsg];
    }

    /**
     * Send via Brevo REST API (HTTPS POST)
     */
    private static function sendViaBrevoApi(string $apiKey, string $fromEmail, string $fromName, string $to, string $toName, string $subject, string $htmlBody): array {
        $payload = [
            'sender' => ['name' => $fromName, 'email' => $fromEmail],
            'to' => [['email' => $to, 'name' => $toName]],
            'subject' => $subject,
            'htmlContent' => $htmlBody,
        ];

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'api-key: ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['success' => false, 'error' => "cURL error: {$curlError}"];
        }

        $json = json_decode((string)$response, true);
        if ($httpCode >= 200 && $httpCode < 300 && !empty($json['messageId'])) {
            return ['success' => true, 'id' => $json['messageId']];
        }

        $errMsg = $json['message'] ?? "Brevo API error (HTTP {$httpCode})";
        return ['success' => false, 'error' => $errMsg];
    }

    /**
     * Send via bundled PHPMailer SMTP
     */
    private static function sendViaPHPMailer(array $cfg, string $to, string $toName, string $subject, string $htmlBody): array {
        $rootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $phpMailerPath = $rootPath . '/lib/PHPMailer/PHPMailer.php';

        if (!file_exists($phpMailerPath)) {
            return ['success' => false, 'error' => 'PHPMailer files not found in lib/PHPMailer'];
        }

        require_once $rootPath . '/lib/PHPMailer/Exception.php';
        require_once $rootPath . '/lib/PHPMailer/PHPMailer.php';
        require_once $rootPath . '/lib/PHPMailer/SMTP.php';

        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $cfg['host'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $cfg['username'] ?? '';
            $mail->Password   = $cfg['password'] ?? '';
            $mail->SMTPSecure = strtolower($cfg['encryption'] ?? 'tls') === 'ssl' ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)($cfg['port'] ?? 587);

            $mail->setFrom($cfg['from_email'] ?? 'soams@cvsu.edu.ph', $cfg['from_name'] ?? 'CvSU SOAMS');
            $mail->addAddress($to, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody);

            $sent = $mail->send();
            return ['success' => $sent, 'error' => $sent ? '' : 'Failed to send via SMTP'];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Audit log helper
     */
    public static function logEmail(string $to, string $name, string $subject, string $status, string $errorInfo = ''): void {
        try {
            $pdo = self::getPdo();
            if ($pdo) {
                $stmt = $pdo->prepare('INSERT INTO email_logs (recipient_email, recipient_name, subject, status, error_info, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$to, $name, $subject, $status, $errorInfo]);
            }
        } catch (\Throwable $t) {
            // silent fail
        }
    }
}
