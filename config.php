<?php
session_start();

function multicareReadPhpConfigFile($fileName) {
    $filePath = __DIR__ . DIRECTORY_SEPARATOR . $fileName;
    if (!is_file($filePath)) {
        return [];
    }

    $config = require $filePath;
    return is_array($config) ? $config : [];
}

function multicareEnv($key, $default = null) {
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }

    $value = trim((string) $value);
    return $value === '' ? $default : $value;
}

$multicareLocalConfig = multicareReadPhpConfigFile('config.local.php');

define('DB_HOST', multicareEnv('MULTICARE_DB_HOST', $multicareLocalConfig['db_host'] ?? '127.0.0.1'));
define('DB_USER', multicareEnv('MULTICARE_DB_USER', $multicareLocalConfig['db_user'] ?? 'root'));
define('DB_PASS', multicareEnv('MULTICARE_DB_PASS', $multicareLocalConfig['db_pass'] ?? ''));
define('DB_NAME', multicareEnv('MULTICARE_DB_NAME', $multicareLocalConfig['db_name'] ?? 'multicare'));

/*
 * Para restricao de rede.
 * Deixar vazio para permitir acesso de qualquer cliente que alcance o servidor.
 * Para restringir, informe CIDRs separados por virgula em MULTICARE_ALLOWED_NETWORKS
 * Ex.: 172.16.0.0/16,192.168.0.0/24
 */
define(
    'MULTICARE_ALLOWED_NETWORKS',
    multicareEnv('MULTICARE_ALLOWED_NETWORKS', $multicareLocalConfig['allowed_networks'] ?? '')
);

function getConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('Falha na conexao: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8');
        return $conn;
    } catch (Exception $e) {
        die('Erro: ' . $e->getMessage());
    }
}

function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}

function redirectIfNotLogged() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

function normalizeCpf($cpf) {
    return preg_replace('/\D+/', '', (string) $cpf);
}

function formatCpf($cpf) {
    $cpf = normalizeCpf($cpf);
    if (strlen($cpf) !== 11) {
        return $cpf;
    }

    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

function getClientIpAddress() {
    $candidates = [];

    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $forwardedIps = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        foreach ($forwardedIps as $forwardedIp) {
            $candidates[] = trim($forwardedIp);
        }
    }

    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $candidates[] = trim($_SERVER['HTTP_CLIENT_IP']);
    }

    if (!empty($_SERVER['REMOTE_ADDR'])) {
        $candidates[] = trim($_SERVER['REMOTE_ADDR']);
    }

    $ip = '';

    foreach ($candidates as $candidate) {
        if (filter_var($candidate, FILTER_VALIDATE_IP)) {
            $ip = $candidate;
            break;
        }
    }

    if (strpos($ip, '::ffff:') === 0) {
        $ip = substr($ip, 7);
    }

    return $ip;
}

function isLocalRequest($ip) {
    return in_array($ip, ['127.0.0.1', '::1', 'localhost'], true);
}

function ipInCidr($ip, $network, $prefixLength) {
    if (
        !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ||
        !filter_var($network, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
    ) {
        return false;
    }

    $ipLong = ip2long($ip);
    $networkLong = ip2long($network);

    if ($ipLong === false || $networkLong === false) {
        return false;
    }

    $mask = -1 << (32 - (int) $prefixLength);
    $mask = $mask & 0xFFFFFFFF;

    return (($ipLong & $mask) === ($networkLong & $mask));
}

function getAllowedNetworks() {
    $configuredNetworks = getenv('MULTICARE_ALLOWED_NETWORKS');
    if ($configuredNetworks === false || trim($configuredNetworks) === '') {
        $configuredNetworks = MULTICARE_ALLOWED_NETWORKS;
    }

    if (trim((string) $configuredNetworks) === '') {
        return [];
    }

    $allowedNetworks = [];
    foreach (explode(',', $configuredNetworks) as $network) {
        $network = trim($network);
        if ($network !== '') {
            $allowedNetworks[] = $network;
        }
    }

    return $allowedNetworks;
}

function renderNetworkAccessDenied(array $allowedNetworks, $clientIp) {
    http_response_code(403);

    $clientIp = $clientIp ?: 'desconhecido';
    $allowedNetworksText = empty($allowedNetworks) ? 'nao configuradas' : implode(', ', $allowedNetworks);

    echo '<!DOCTYPE html>';
    echo '<html lang="pt-BR">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>Acesso restrito</title>';
    echo '<style>';
    echo 'body{margin:0;font-family:"TeX Gyre Heros","Montserrat",Arial,sans-serif;background:linear-gradient(180deg,#f3f0ea 0%,#E8E5DE 100%);display:flex;min-height:100vh;align-items:center;justify-content:center;padding:24px;color:#3f3128;}';
    echo '.card{max-width:540px;background:rgba(255,255,255,.88);border:1px solid rgba(91,30,11,.14);border-radius:18px;box-shadow:0 18px 40px rgba(91,30,11,.12);padding:32px;}';
    echo 'h1{margin:0 0 12px;color:#5B1E0B;font-size:28px;font-family:"Montserrat","TeX Gyre Heros",Arial,sans-serif;}';
    echo 'p{color:#6f635b;line-height:1.6;margin:0 0 12px;}';
    echo '.info{margin-top:20px;background:rgba(219,212,203,.35);border:1px solid rgba(91,30,11,.12);border-radius:12px;padding:16px;color:#5B1E0B;}';
    echo '</style>';
    echo '</head>';
    echo '<body><div class="card">';
    echo '<h1>Acesso restrito</h1>';
    echo '<p>Este sistema esta configurado para aceitar apenas clientes dentro das faixas de rede permitidas.</p>';
    echo '<div class="info">';
    echo '<strong>Faixas permitidas:</strong> ' . htmlspecialchars($allowedNetworksText, ENT_QUOTES, 'UTF-8') . '<br>';
    echo '<strong>IP detectado:</strong> ' . htmlspecialchars($clientIp, ENT_QUOTES, 'UTF-8');
    echo '</div>';
    echo '</div></body></html>';
    exit();
}

function enforceNetworkAccessRestriction() {
    if (PHP_SAPI === 'cli') {
        return;
    }

    $clientIp = getClientIpAddress();

    if (isLocalRequest($clientIp)) {
        return;
    }

    $allowedNetworks = getAllowedNetworks();
    if (empty($allowedNetworks)) {
        return;
    }

    foreach ($allowedNetworks as $allowedNetwork) {
        if (strpos($allowedNetwork, '/') === false) {
            if ($clientIp === $allowedNetwork) {
                return;
            }
            continue;
        }

        [$network, $prefixLength] = explode('/', $allowedNetwork, 2);
        if (ipInCidr($clientIp, trim($network), (int) $prefixLength)) {
            return;
        }
    }

    renderNetworkAccessDenied($allowedNetworks, $clientIp);
}

enforceNetworkAccessRestriction();
?>
