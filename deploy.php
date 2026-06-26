<?php
declare(strict_types=1);

const REPO_DIR = 'C:\\xampp\\htdocs\\httpdocs\\rollingchamp';
const SECRET_FILE = 'C:\\xampp\\secure\\rollingcompetition-webhook.secret';
const GIT_BIN = 'C:\\Program Files\\Git\\cmd\\git.exe';

function respond(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, "Method not allowed\n");
}

$secret = is_file(SECRET_FILE) ? trim((string) file_get_contents(SECRET_FILE)) : '';
if ($secret === '') {
    respond(500, "Webhook secret is not configured\n");
}

$payload = (string) file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$expected = 'sha256=' . hash_hmac('sha256', $payload, $secret);

if (!hash_equals($expected, $signature)) {
    respond(403, "Invalid signature\n");
}

$event = $_SERVER['HTTP_X_GITHUB_EVENT'] ?? '';
if ($event === 'ping') {
    respond(200, "pong\n");
}

if ($event !== 'push') {
    respond(202, "Ignored event: {$event}\n");
}

$data = json_decode($payload, true);
if (!is_array($data) || ($data['ref'] ?? '') !== 'refs/heads/main') {
    respond(202, "Ignored non-main push\n");
}

$lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rollingcompetition-deploy.lock';
$lock = fopen($lockPath, 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    respond(409, "Deployment already running\n");
}

putenv('GIT_TERMINAL_PROMPT=0');

$command = '"' . GIT_BIN . '" -C "' . REPO_DIR . '" fetch origin main 2>&1'
    . ' && "' . GIT_BIN . '" -C "' . REPO_DIR . '" reset --hard origin/main 2>&1';
$output = [];
$exitCode = 0;
exec($command, $output, $exitCode);

flock($lock, LOCK_UN);
fclose($lock);

if ($exitCode !== 0) {
    respond(500, "Deploy failed\n" . implode("\n", $output) . "\n");
}

respond(200, "Deploy ok\n" . implode("\n", $output) . "\n");
