<?php

declare(strict_types=1);

class NotificationService
{
    public static function queue(PDO $dbh, int $tenantId, string $channel, string $recipient, string $subject, string $body): void
    {
        if ($channel === 'sms' && !PlanLimits::canSendSms($dbh, $tenantId)) {
            return;
        }

        $dbh->prepare(
            'INSERT INTO notification_queue (tenant_id, channel, recipient, subject, body) VALUES (:tid, :ch, :r, :s, :b)'
        )->execute([
            ':tid' => $tenantId,
            ':ch' => $channel,
            ':r' => $recipient,
            ':s' => $subject,
            ':b' => $body,
        ]);
    }

    public static function processPending(PDO $dbh, int $limit = 20): int
    {
        $stmt = $dbh->prepare(
            'SELECT * FROM notification_queue WHERE status = :st ORDER BY id ASC LIMIT ' . (int) $limit
        );
        $stmt->execute([':st' => 'pending']);
        $sent = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tenantId = (int) $row['tenant_id'];
            if ($row['channel'] === 'sms' && !PlanLimits::canSendSms($dbh, $tenantId)) {
                $dbh->prepare('UPDATE notification_queue SET status = :st WHERE id = :id')
                    ->execute([':st' => 'failed', ':id' => $row['id']]);
                continue;
            }

            $ok = false;
            if ($row['channel'] === 'email') {
                $ok = @mail(
                    $row['recipient'],
                    $row['subject'] ?? 'AtlasEDU',
                    $row['body'],
                    'From: ' . (env('MAIL_FROM_NAME', 'AtlasEDU') . ' <' . env('MAIL_FROM', 'noreply@localhost') . '>')
                );
            } elseif ($row['channel'] === 'sms' && env('TWILIO_SID')) {
                $ok = self::sendTwilio($row['recipient'], $row['body']);
            }
            $dbh->prepare('UPDATE notification_queue SET status = :st, sent_at = NOW() WHERE id = :id')
                ->execute([':st' => $ok ? 'sent' : 'failed', ':id' => $row['id']]);
            if ($ok) {
                $sent++;
            }
        }
        return $sent;
    }

    private static function sendTwilio(string $to, string $body): bool
    {
        $sid = env('TWILIO_SID');
        $token = env('TWILIO_TOKEN');
        $from = env('TWILIO_FROM');
        if (!$sid || !$token || !$from) {
            return false;
        }
        $url = "https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => "$sid:$token",
            CURLOPT_POSTFIELDS => http_build_query(['From' => $from, 'To' => $to, 'Body' => $body]),
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        return $res !== false;
    }
}
