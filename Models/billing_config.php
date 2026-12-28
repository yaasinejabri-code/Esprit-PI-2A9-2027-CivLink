<?php
/**
 * Configuration Billing Guardian.
 * Les identifiants sont fournis par variables d'environnement, jamais dans Git.
 */
return [
    'sms' => [
        'provider' => 'TwilioBillingSmsProvider',
        'account_sid' => getenv('CIVLINK_TWILIO_ACCOUNT_SID') ?: '',
        'auth_token' => getenv('CIVLINK_TWILIO_AUTH_TOKEN') ?: '',
        'from' => getenv('CIVLINK_TWILIO_FROM') ?: '',
        'messaging_service_sid' => getenv('CIVLINK_TWILIO_MESSAGING_SERVICE_SID') ?: '',
    ],
    'appel' => ['provider' => 'SimulatedCallProvider'],
    'email' => [
        'enabled' => (bool)(getenv('CIVLINK_SMTP_HOST') && getenv('CIVLINK_SMTP_USERNAME') && getenv('CIVLINK_SMTP_PASSWORD') && getenv('CIVLINK_SMTP_FROM')),
        'host' => getenv('CIVLINK_SMTP_HOST') ?: '',
        'port' => (int)(getenv('CIVLINK_SMTP_PORT') ?: 587),
        'encryption' => getenv('CIVLINK_SMTP_ENCRYPTION') ?: 'tls',
        'username' => getenv('CIVLINK_SMTP_USERNAME') ?: '',
        'password' => getenv('CIVLINK_SMTP_PASSWORD') ?: '',
        'from' => getenv('CIVLINK_SMTP_FROM') ?: '',
    ],
    'plan' => [
        'options' => [2, 3],
        // Taux appliqué une seule fois au montant initial de la facture.
        'interestRates' => [2 => 5, 3 => 7],
        'montantMinFacture' => '20.000',
        'montantMinEcheance' => '10.000',
    ],
];
