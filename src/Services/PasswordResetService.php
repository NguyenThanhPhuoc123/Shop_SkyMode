<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use Throwable;

final class PasswordResetService
{
    public const OTP_LENGTH = 6;
    public const TTL_MINUTES = 15;
    public const MAX_ATTEMPTS = 5;
    public const MIN_PASSWORD_LENGTH = 6;

    public function __construct(
        private ?UserRepository $users = null,
        private ?PasswordResetRepository $resets = null,
        private bool $skipExternalMail = false,
    ) {
        $this->users = $users ?? new UserRepository();
        $this->resets = $resets ?? new PasswordResetRepository();
    }

    /**
     * @return array{ok: bool, error?: string, email?: string, otp?: string, expires_at?: string, delivery?: string, message?: string}
     */
    public function requestReset(string $email): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '' || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Vui lòng nhập địa chỉ email hợp lệ!'];
        }

        $user = $this->users->findByEmail($cleanEmail);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Email này chưa được đăng ký tài khoản tại SkyMode!'];
        }

        $otp = str_pad((string) random_int(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);
        $tokenHash = password_hash($otp, PASSWORD_DEFAULT);
        $expiresAt = date('Y-m-d H:i:s', time() + self::TTL_MINUTES * 60);

        $this->resets->createToken((int) $user['id'], (string) $user['email'], $tokenHash, $expiresAt);

        // Trong chế độ kiểm thử tự động (test suite), không gọi ra máy chủ mail bên ngoài
        if ($this->skipExternalMail) {
            return [
                'ok' => true,
                'email' => (string) $user['email'],
                'otp' => $otp,
                'expires_at' => $expiresAt,
                'delivery' => 'test_stub',
                'message' => 'Mã OTP kiểm thử đã được khởi tạo.',
            ];
        }

        if (!$this->hasAnyMailConfig()) {
            return [
                'ok' => false,
                'error' =>
                    'Hệ thống chưa cấu hình dịch vụ gửi email (BREVO_API_KEY hoặc Gmail SMTP trong tệp .env). Vui lòng cấu hình để gửi mã OTP về hộp thư thật!',
            ];
        }

        $fullName = (string) ($user['full_name'] ?? 'Khách hàng');
        $sendResult = $this->sendOtpEmail((string) $user['email'], $fullName, $otp);

        if (!$sendResult['ok']) {
            return [
                'ok' => false,
                'error' => $sendResult['error'] ?? 'Không thể gửi email xác nhận lúc này. Vui lòng thử lại sau!',
            ];
        }

        return [
            'ok' => true,
            'email' => (string) $user['email'],
            'expires_at' => $expiresAt,
            'delivery' => 'email',
            'message' => sprintf(
                'Mã OTP gồm 6 chữ số đã được gửi tới email %s (có hiệu lực 15 phút). Vui lòng kiểm tra Hộp thư đến hoặc mục Thư rác (Spam).',
                (string) $user['email'],
            ),
        ];
    }

    /**
     * @return array{ok: bool, error?: string, message?: string}
     */
    public function resetPassword(string $email, string $otp, string $newPassword, string $confirmPassword): array
    {
        $cleanEmail = strtolower(trim($email));
        $cleanOtp = preg_replace('/\D+/', '', trim($otp)) ?? '';

        if ($cleanEmail === '' || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Địa chỉ email không hợp lệ!'];
        }

        if (strlen($cleanOtp) !== self::OTP_LENGTH) {
            return ['ok' => false, 'error' => 'Mã OTP phải gồm đúng 6 chữ số!'];
        }

        if (strlen($newPassword) < self::MIN_PASSWORD_LENGTH) {
            return [
                'ok' => false,
                'error' => sprintf('Mật khẩu mới phải có ít nhất %d ký tự!', self::MIN_PASSWORD_LENGTH),
            ];
        }

        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'error' => 'Mật khẩu xác nhận không khớp với mật khẩu mới!'];
        }

        $record = $this->resets->findLatestActiveByEmail($cleanEmail);
        if ($record === null) {
            return ['ok' => false, 'error' => 'Không tìm thấy yêu cầu đặt lại mật khẩu hoặc mã OTP đã được sử dụng!'];
        }

        $resetId = (int) $record['id'];
        $attempts = (int) ($record['attempts'] ?? 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->resets->markUsed($resetId);
            return [
                'ok' => false,
                'error' => 'Bạn đã nhập sai mã OTP quá 5 lần. Vui lòng yêu cầu gửi lại mã mới!',
            ];
        }

        $expiresTs = strtotime((string) ($record['expires_at'] ?? ''));
        if ($expiresTs === false || $expiresTs < time()) {
            $this->resets->markUsed($resetId);
            return ['ok' => false, 'error' => 'Mã OTP đã hết hạn (quá 15 phút). Vui lòng yêu cầu mã mới!'];
        }

        if (!password_verify($cleanOtp, (string) ($record['token_hash'] ?? ''))) {
            $this->resets->incrementAttempts($resetId);
            $remaining = max(0, self::MAX_ATTEMPTS - ($attempts + 1));
            if ($remaining === 0) {
                $this->resets->markUsed($resetId);
                return [
                    'ok' => false,
                    'error' => 'Mã OTP không chính xác và đã hết lượt thử. Vui lòng yêu cầu gửi lại mã mới!',
                ];
            }

            return [
                'ok' => false,
                'error' => sprintf('Mã OTP không chính xác! Bạn còn %d lần thử.', $remaining),
            ];
        }

        $userId = (int) ($record['user_id'] ?? 0);
        if ($userId <= 0) {
            return ['ok' => false, 'error' => 'Tài khoản không hợp lệ!'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->users->updatePassword($userId, $newHash);
        $this->resets->markUsed($resetId);

        return [
            'ok' => true,
            'message' => 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập bằng mật khẩu mới.',
        ];
    }

    private function hasAnyMailConfig(): bool
    {
        $brevo = trim((string) Config::get('app.mail.brevo_api_key', ''));
        $resend = trim((string) Config::get('app.mail.resend_api_key', ''));
        $smtpHost = trim((string) Config::get('app.mail.smtp_host', ''));
        $smtpUser = trim((string) Config::get('app.mail.smtp_user', ''));
        $smtpPass = trim((string) Config::get('app.mail.smtp_pass', ''));

        return $brevo !== '' || $resend !== '' || ($smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '');
    }

    /**
     * Gửi email OTP thật: ưu tiên Brevo / Resend HTTPS API (chạy được cả InfinityFree),
     * sau đó tới Gmail / SMTP trực tiếp (chạy trên Local XAMPP / VPS).
     *
     * @return array{ok: bool, error?: string}
     */
    private function sendOtpEmail(string $toEmail, string $toName, string $otp): array
    {
        $smtpUser = trim((string) Config::get('app.mail.smtp_user', ''));
        $fromEmail = trim((string) Config::get('app.mail.from_email', ''));
        if ($fromEmail === '' && $smtpUser !== '') {
            $fromEmail = $smtpUser;
        }
        $fromName = trim((string) Config::get('app.mail.from_name', 'SkyMode Fashion'));
        if ($fromName === '') {
            $fromName = 'SkyMode Fashion';
        }

        $subject = '[SkyMode] Mã OTP đặt lại mật khẩu của bạn';
        $html = sprintf(
            '<div style="font-family:Arial,Helvetica,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;">' .
                '<h2 style="color:#075fb8;margin:0 0 12px 0;">SkyMode — Khôi phục mật khẩu</h2>' .
                '<p style="color:#1e293b;font-size:14px;">Xin chào <strong>%s</strong>,</p>' .
                '<p style="color:#334155;font-size:14px;">Bạn vừa yêu cầu đặt lại mật khẩu cho tài khoản tại <strong>SkyMode Fashion</strong>. Vui lòng nhập mã OTP bên dưới:</p>' .
                '<div style="font-size:30px;font-weight:700;letter-spacing:8px;color:#075fb8;background:#f0f9ff;border:1px dashed #38bdf8;padding:16px 20px;text-align:center;border-radius:10px;margin:18px 0;">%s</div>' .
                '<p style="color:#475569;font-size:13px;line-height:1.5;">Mã có hiệu lực trong <strong>%d phút</strong> và chỉ sử dụng một lần duy nhất. Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.</p>' .
                '<hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">' .
                '<p style="color:#94a3b8;font-size:12px;margin:0;">SkyMode Fashion • Hệ thống tự động, vui lòng không trả lời email này.</p>' .
                '</div>',
            htmlspecialchars($toName, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($otp, ENT_QUOTES, 'UTF-8'),
            self::TTL_MINUTES,
        );

        // 1. Brevo HTTPS API (miễn phí 300 mail/ngày tới mọi Gmail, tương thích InfinityFree)
        $brevoKey = trim((string) Config::get('app.mail.brevo_api_key', ''));
        if ($brevoKey !== '') {
            if ($fromEmail === '') {
                return ['ok' => false, 'error' => 'Thiếu MAIL_FROM_EMAIL (email người gửi đã xác minh trong Brevo)!'];
            }
            $res = $this->postJson(
                'https://api.brevo.com/v3/smtp/email',
                ['api-key: ' . $brevoKey, 'Content-Type: application/json', 'Accept: application/json'],
                [
                    'sender' => ['name' => $fromName, 'email' => $fromEmail],
                    'to' => [['email' => $toEmail, 'name' => $toName]],
                    'subject' => $subject,
                    'htmlContent' => $html,
                ],
            );
            if ($res['ok']) {
                return ['ok' => true];
            }
            Logger::error('Brevo email error: ' . ($res['detail'] ?? 'unknown'));
        }

        // 2. Resend HTTPS API
        $resendKey = trim((string) Config::get('app.mail.resend_api_key', ''));
        if ($resendKey !== '') {
            $sender = $fromEmail !== '' ? $fromEmail : 'onboarding@resend.dev';
            $res = $this->postJson(
                'https://api.resend.com/emails',
                ['Authorization: Bearer ' . $resendKey, 'Content-Type: application/json'],
                [
                    'from' => $fromName . ' <' . $sender . '>',
                    'to' => [$toEmail],
                    'subject' => $subject,
                    'html' => $html,
                ],
            );
            if ($res['ok']) {
                return ['ok' => true];
            }
            Logger::error('Resend email error: ' . ($res['detail'] ?? 'unknown'));
        }

        // 3. Gmail / SMTP SSL/TLS trực tiếp (thuần PHP, không cần thư viện ngoài)
        $smtpHost = trim((string) Config::get('app.mail.smtp_host', ''));
        $smtpPort = (int) Config::get('app.mail.smtp_port', 465);
        $smtpPass = trim((string) Config::get('app.mail.smtp_pass', ''));
        if ($smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '') {
            $sender = $fromEmail !== '' ? $fromEmail : $smtpUser;
            $smtpRes = $this->sendViaSmtp(
                $smtpHost,
                $smtpPort,
                $smtpUser,
                $smtpPass,
                $sender,
                $fromName,
                $toEmail,
                $subject,
                $html,
            );
            if ($smtpRes['ok']) {
                return ['ok' => true];
            }
            Logger::error('SMTP email error: ' . ($smtpRes['detail'] ?? 'unknown'));
        }

        return [
            'ok' => false,
            'error' =>
                'Không thể gửi email OTP. Vui lòng kiểm tra lại cấu hình BREVO_API_KEY / Gmail SMTP trong .env (chi tiết đã ghi vào storage/logs/app.log).',
        ];
    }

    /**
     * @param array<int, string> $headers
     * @param array<string, mixed> $payload
     * @return array{ok: bool, detail?: string}
     */
    private function postJson(string $url, array $headers, array $payload): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'detail' => 'PHP cURL extension unavailable'];
        }
        try {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['ok' => false, 'detail' => 'curl_init failed'];
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $body = curl_exec($ch);
            $curlErr = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code >= 200 && $code < 300) {
                return ['ok' => true];
            }
            return [
                'ok' => false,
                'detail' => sprintf('HTTP %d | %s | %s', $code, $curlErr, is_string($body) ? $body : ''),
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'detail' => $e->getMessage()];
        }
    }

    /**
     * Trình gửi SMTP thuần PHP hỗ trợ SSL (465) và STARTTLS (587) cho Gmail App Password.
     *
     * @return array{ok: bool, detail?: string}
     */
    private function sendViaSmtp(
        string $host,
        int $port,
        string $username,
        string $password,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody,
    ): array {
        $transport = $port === 465 ? 'ssl://' . $host . ':' . $port : 'tcp://' . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client($transport, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($socket)) {
            return ['ok' => false, 'detail' => "Connect failed ({$errno}): {$errstr}"];
        }

        stream_set_timeout($socket, 10);

        $readResponse = static function () use ($socket): string {
            $resp = '';
            while (($line = fgets($socket, 515)) !== false) {
                $resp .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') {
                    break;
                }
            }
            return $resp;
        };

        $sendCmd = static function (string $cmd, int $expectCode) use ($socket, $readResponse): array {
            fwrite($socket, $cmd . "\r\n");
            $resp = $readResponse();
            $ok = str_starts_with(trim($resp), (string) $expectCode);
            return ['ok' => $ok, 'resp' => trim($resp)];
        };

        try {
            $greeting = $readResponse();
            if (!str_starts_with(trim($greeting), '220')) {
                return ['ok' => false, 'detail' => 'Bad greeting: ' . trim($greeting)];
            }

            $ehlo = $sendCmd('EHLO skymode.local', 250);
            if (!$ehlo['ok']) {
                return ['ok' => false, 'detail' => 'EHLO failed: ' . $ehlo['resp']];
            }

            if ($port === 587) {
                $tls = $sendCmd('STARTTLS', 220);
                if (!$tls['ok']) {
                    return ['ok' => false, 'detail' => 'STARTTLS failed: ' . $tls['resp']];
                }
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    return ['ok' => false, 'detail' => 'TLS negotiation failed'];
                }
                $ehlo2 = $sendCmd('EHLO skymode.local', 250);
                if (!$ehlo2['ok']) {
                    return ['ok' => false, 'detail' => 'EHLO after TLS failed: ' . $ehlo2['resp']];
                }
            }

            $auth = $sendCmd('AUTH LOGIN', 334);
            if (!$auth['ok']) {
                return ['ok' => false, 'detail' => 'AUTH LOGIN failed: ' . $auth['resp']];
            }
            $uRes = $sendCmd(base64_encode($username), 334);
            if (!$uRes['ok']) {
                return ['ok' => false, 'detail' => 'SMTP username rejected: ' . $uRes['resp']];
            }
            $pRes = $sendCmd(base64_encode($password), 235);
            if (!$pRes['ok']) {
                return ['ok' => false, 'detail' => 'SMTP password rejected: ' . $pRes['resp']];
            }

            $fromRes = $sendCmd('MAIL FROM:<' . $fromEmail . '>', 250);
            if (!$fromRes['ok']) {
                return ['ok' => false, 'detail' => 'MAIL FROM failed: ' . $fromRes['resp']];
            }
            $rcptRes = $sendCmd('RCPT TO:<' . $toEmail . '>', 250);
            if (!$rcptRes['ok']) {
                return ['ok' => false, 'detail' => 'RCPT TO failed: ' . $rcptRes['resp']];
            }
            $dataRes = $sendCmd('DATA', 354);
            if (!$dataRes['ok']) {
                return ['ok' => false, 'detail' => 'DATA failed: ' . $dataRes['resp']];
            }

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $rawMessage = implode("\r\n", [
                'Date: ' . date('r'),
                "From: {$encodedFromName} <{$fromEmail}>",
                "To: <{$toEmail}>",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($htmlBody)),
                '.',
            ]);

            $bodyRes = $sendCmd($rawMessage, 250);
            if (!$bodyRes['ok']) {
                return ['ok' => false, 'detail' => 'Message rejected: ' . $bodyRes['resp']];
            }

            $sendCmd('QUIT', 221);
            return ['ok' => true];
        } catch (Throwable $e) {
            return ['ok' => false, 'detail' => $e->getMessage()];
        } finally {
            fclose($socket);
        }
    }
}
