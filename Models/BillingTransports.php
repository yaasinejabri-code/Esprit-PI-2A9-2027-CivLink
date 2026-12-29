<?php
declare(strict_types=1);

/**
 * Transports externes du module Billing Guardian.
 * Les secrets sont lus depuis l'environnement, jamais stockés dans le dépôt.
 */

final class BillingSmtpTransport
{
    /** @return array{status:string,detail:string} */
    public static function send(array $cfg, string $to, string $subject, string $body): array
    {
        $host = trim((string)($cfg['host'] ?? ''));
        $port = (int)($cfg['port'] ?? 587);
        $user = (string)($cfg['username'] ?? '');
        $pass = (string)($cfg['password'] ?? '');
        $from = (string)($cfg['from'] ?? '');
        $encryption = strtolower((string)($cfg['encryption'] ?? 'tls'));

        if ($host === '' || $user === '' || $pass === '' || $from === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'echec', 'detail' => 'Configuration SMTP incomplète ou adresse destinataire invalide.'];
        }
        if (!in_array($encryption, ['tls', 'ssl'], true) || $port < 1 || $port > 65535) {
            return ['status' => 'echec', 'detail' => 'Configuration SMTP invalide (port/chiffrement).'];
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'SNI_enabled' => true,
            'peer_name' => $host,
        ]]);
        $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) return ['status' => 'echec', 'detail' => 'Connexion SMTP impossible (' . $errno . ').'];
        stream_set_timeout($socket, 15);

        try {
            self::expect($socket, [220]);
            self::command($socket, 'EHLO civlink.local', [250]);
            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Négociation TLS impossible.');
                }
                self::command($socket, 'EHLO civlink.local', [250]);
            }
            self::command($socket, 'AUTH LOGIN', [334]);
            self::command($socket, base64_encode($user), [334]);
            self::command($socket, base64_encode($pass), [235]);
            self::command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);

            $safeSubject = str_replace(["\r", "\n"], '', $subject);
            $encodedSubject = '=?UTF-8?B?' . base64_encode($safeSubject) . '?=';
            $headers = [
                'Date: ' . date(DATE_RFC2822),
                'From: CivLink <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ];
            $payload = implode("\r\n", $headers) . "\r\n\r\n";
            $payload .= preg_replace('/(?m)^\./', '..', str_replace(["\r\n", "\r"], "\n", $body));
            $payload = str_replace("\n", "\r\n", $payload);
            fwrite($socket, $payload . "\r\n.\r\n");
            $reply = self::expect($socket, [250]);
            self::command($socket, 'QUIT', [221]);
            return ['status' => 'envoye', 'detail' => 'Accepté par le serveur SMTP; livraison finale non confirmée.'];
        } catch (Throwable $e) {
            return ['status' => 'echec', 'detail' => 'Échec SMTP : ' . substr($e->getMessage(), 0, 180)];
        } finally {
            fclose($socket);
        }
    }

    private static function command($socket, string $command, array $codes): string
    {
        if (fwrite($socket, $command . "\r\n") === false) throw new RuntimeException('Écriture SMTP impossible.');
        return self::expect($socket, $codes);
    }

    private static function expect($socket, array $codes): string
    {
        $response = '';
        do {
            $line = fgets($socket, 2048);
            if ($line === false) throw new RuntimeException('Réponse SMTP absente.');
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $codes, true)) throw new RuntimeException('Réponse SMTP inattendue (' . $code . ').');
        return $response;
    }
}

final class TwilioSmsTransport
{
    /** @return array{status:string,detail:string} */
    public static function send(array $cfg, string $phone, string $message): array
    {
        $sid = trim((string)($cfg['account_sid'] ?? ''));
        $token = (string)($cfg['auth_token'] ?? '');
        $from = trim((string)($cfg['from'] ?? ''));
        $service = trim((string)($cfg['messaging_service_sid'] ?? ''));
        $phone = preg_replace('/[\s().-]+/', '', trim($phone));
        // Normalisation des numéros tunisiens : 8 chiffres, 216XXXXXXXX ou 00216XXXXXXXX.
        if (preg_match('/^\d{8}$/D', $phone)) $phone = '+216' . $phone;
        elseif (preg_match('/^00216\d{8}$/D', $phone)) $phone = '+' . substr($phone, 2);
        elseif (preg_match('/^216\d{8}$/D', $phone)) $phone = '+' . $phone;

        if ($sid === '' || $token === '' || ($from === '' && $service === '')) {
            return ['status' => 'echec', 'detail' => 'Configuration Twilio incomplète (SID, token et expéditeur/service requis).'];
        }
        if (!preg_match('/^\+[1-9]\d{7,14}$/D', $phone)) {
            return ['status' => 'echec', 'detail' => 'Numéro destinataire au format international invalide.'];
        }
        if (!function_exists('file_get_contents')) {
            return ['status' => 'echec', 'detail' => 'Transport HTTPS indisponible sur ce serveur PHP.'];
        }

        $fields = ['To' => $phone, 'Body' => $message];
        if ($service !== '') $fields['MessagingServiceSid'] = $service;
        else $fields['From'] = $from;
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Authorization: Basic " . base64_encode($sid . ':' . $token) . "\r\nContent-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($fields),
            'timeout' => 20,
            'ignore_errors' => true,
        ]]);
        $response = @file_get_contents($url, false, $context);
        $statusLine = $http_response_header[0] ?? '';
        if ($response === false) return ['status' => 'echec', 'detail' => 'Aucune réponse de l’API Twilio.'];
        $data = json_decode($response, true);
        if (strpos($statusLine, ' 201 ') === false || !is_array($data) || empty($data['sid'])) {
            $messageError = is_array($data) ? (string)($data['message'] ?? 'Erreur API') : 'Réponse API illisible';
            return ['status' => 'echec', 'detail' => 'Twilio : ' . substr($messageError, 0, 180)];
        }
        return ['status' => 'envoye', 'detail' => 'Accepté par Twilio (SID ' . $data['sid'] . ', statut ' . ($data['status'] ?? 'inconnu') . '); livraison non confirmée.'];
    }
}
