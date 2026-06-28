<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée.',
    ]);
    exit;
}

$configPath = dirname(__DIR__) . '/config/mail.php';
if (!is_readable($configPath)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Configuration e-mail introuvable.',
    ]);
    exit;
}

$config = require $configPath;

$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = (bool) preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host);
if ($isLocal && $config['debug'] === false) {
    $config['debug'] = true;
}

// Honeypot anti-spam (champ caché, doit rester vide)
if (!empty(trim($_POST['website'] ?? ''))) {
    echo json_encode([
        'success' => true,
        'message' => 'Merci pour votre message ! L\'équipe Izicasa vous contactera bientôt.',
    ]);
    exit;
}

$nom       = trim($_POST['nom'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$email     = trim($_POST['email'] ?? '');
$service   = trim($_POST['service'] ?? '');
$message   = trim($_POST['message'] ?? '');

$errors = [];

if ($nom === '') {
    $errors[] = 'Le nom est obligatoire.';
} elseif (mb_strlen($nom) > 100) {
    $errors[] = 'Le nom est trop long.';
}

if ($telephone === '') {
    $errors[] = 'Le téléphone est obligatoire.';
} elseif (mb_strlen($telephone) > 30) {
    $errors[] = 'Le numéro de téléphone est invalide.';
}

if ($email === '') {
    $errors[] = 'L\'e-mail est obligatoire.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'L\'adresse e-mail est invalide.';
} elseif (mb_strlen($email) > 150) {
    $errors[] = 'L\'adresse e-mail est trop longue.';
}

if (mb_strlen($service) > 100) {
    $errors[] = 'Le service sélectionné est invalide.';
}

if (mb_strlen($message) > 3000) {
    $errors[] = 'Le message est trop long (3000 caractères max).';
}

if ($errors !== []) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => implode(' ', $errors),
    ]);
    exit;
}

$nomSafe       = sanitizeHeader($nom);
$telephoneSafe = sanitizeHeader($telephone);
$emailSafe     = filter_var($email, FILTER_SANITIZE_EMAIL);
$serviceSafe   = $service !== '' ? $service : 'Non précisé';
$messageSafe   = $message !== '' ? $message : '(Aucun message)';

$subject = $config['subject_prefix'] . ' ' . $nomSafe;
$body    = buildEmailBody($nomSafe, $telephoneSafe, $emailSafe, $serviceSafe, $messageSafe);

if (!empty($config['debug'])) {
    $logged = logDebugMessage($body);
    if (!$logged) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Impossible d\'enregistrer le message (mode debug).',
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Message enregistré (mode debug). Consultez logs/contact.log.',
    ]);
    exit;
}

$headers = [
    'From: ' . formatAddress($config['from_email'], $config['from_name']),
    'Reply-To: ' . formatAddress($emailSafe, $nomSafe),
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'X-Mailer: PHP/' . phpversion(),
];

$sent = @mail(
    $config['recipient'],
    encodeSubject($subject),
    $body,
    implode("\r\n", $headers)
);

if (!$sent) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'L\'envoi a échoué. Réessayez ou contactez-nous par téléphone.',
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Merci pour votre message ! L\'équipe Izicasa vous contactera bientôt.',
]);

function sanitizeHeader(string $value): string
{
    return str_replace(["\r", "\n"], '', $value);
}

function formatAddress(string $email, string $name): string
{
    $name = sanitizeHeader($name);
    $encodedName = '=?UTF-8?B?' . base64_encode($name) . '?=';

    return $encodedName . ' <' . $email . '>';
}

function encodeSubject(string $subject): string
{
    return '=?UTF-8?B?' . base64_encode($subject) . '?=';
}

function buildEmailBody(
    string $nom,
    string $telephone,
    string $email,
    string $service,
    string $message
): string {
    $date = date('d/m/Y H:i');
    $ip   = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

    return <<<TEXT
Nouveau message depuis le site Izicasa
=====================================

Date        : {$date}
Nom         : {$nom}
Téléphone   : {$telephone}
E-mail      : {$email}
Intérêt     : {$service}

Message :
{$message}

---
Envoyé depuis : {$ip}
TEXT;
}

function logDebugMessage(string $body): bool
{
    $logDir  = dirname(__DIR__) . '/logs';
    $logFile = $logDir . '/contact.log';

    if (!is_dir($logDir) && !mkdir($logDir, 0777, true) && !is_dir($logDir)) {
        return false;
    }

    if (!is_writable($logDir)) {
        @chmod($logDir, 0777);
    }

    if (file_exists($logFile) && !is_writable($logFile)) {
        @chmod($logFile, 0666);
    }

    $entry = str_repeat('-', 60) . PHP_EOL . $body . PHP_EOL . PHP_EOL;
    $written = file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);

    if ($written === false && !file_exists($logFile)) {
        $written = file_put_contents($logFile, $entry, LOCK_EX);
        if ($written !== false) {
            @chmod($logFile, 0666);
        }
    }

    return $written !== false;
}
