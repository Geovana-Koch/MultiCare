<?php
require_once __DIR__ . '/config.php';

function getOracleConfig() {
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $localConfig = multicareReadPhpConfigFile('config_oracle.local.php');

    $config = [
        'enabled' => strtolower((string) multicareEnv('MULTICARE_ORACLE_ENABLED', $localConfig['enabled'] ?? '0')) === '1',
        'mock_mode' => strtolower((string) multicareEnv('MULTICARE_ORACLE_MOCK', $localConfig['mock_mode'] ?? '1')) !== '0',
        'host' => multicareEnv('MULTICARE_ORACLE_HOST', $localConfig['host'] ?? ''),
        'port' => multicareEnv('MULTICARE_ORACLE_PORT', $localConfig['port'] ?? '1521'),
        'service_name' => multicareEnv('MULTICARE_ORACLE_SERVICE_NAME', $localConfig['service_name'] ?? ''),
        'username' => multicareEnv('MULTICARE_ORACLE_USER', $localConfig['username'] ?? ''),
        'password' => multicareEnv('MULTICARE_ORACLE_PASS', $localConfig['password'] ?? ''),
        'charset' => multicareEnv('MULTICARE_ORACLE_CHARSET', $localConfig['charset'] ?? 'AL32UTF8'),
    ];

    return $config;
}

function isOracleMockMode() {
    $config = getOracleConfig();
    return !empty($config['mock_mode']);
}

function isOracleIntegrationEnabled() {
    $config = getOracleConfig();
    return !empty($config['enabled']);
}

function getOracleConnection() {
    $config = getOracleConfig();

    if (!extension_loaded('oci8')) {
        error_log('Extensao OCI8 nao carregada.');
        return false;
    }

    if (
        !$config['enabled'] ||
        $config['host'] === '' ||
        $config['service_name'] === '' ||
        $config['username'] === ''
    ) {
        error_log('Oracle desabilitado ou sem configuracao local. Seguindo em modo local/mock.');
        return false;
    }

    $dsn = sprintf('//%s:%s/%s', $config['host'], $config['port'], $config['service_name']);
    $conn = @oci_connect($config['username'], $config['password'], $dsn, $config['charset']);

    if (!$conn) {
        $e = oci_error();
        error_log('Erro na conexao Oracle: ' . ($e['message'] ?? 'Erro desconhecido'));

        if (PHP_SAPI === 'cli' || isOracleMockMode()) {
            error_log('Modo local/mock: continuando sem conexao Oracle real.');
            return false;
        }

        die('Erro de conexao com o banco Oracle. Contate o administrador.');
    }

    return $conn;
}

function executarOracleQuery($sql, $params = []) {
    $conn = getOracleConnection();
    if (!$conn) {
        return false;
    }

    try {
        $stid = oci_parse($conn, $sql);
        if (!$stid) {
            $e = oci_error($conn);
            error_log('Erro ao preparar query Oracle: ' . ($e['message'] ?? 'Erro desconhecido'));
            oci_close($conn);
            return false;
        }

        foreach ($params as $key => $value) {
            oci_bind_by_name($stid, $key, $params[$key]);
        }

        $result = @oci_execute($stid);
        if (!$result) {
            $e = oci_error($stid);
            error_log('Erro ao executar query Oracle: ' . ($e['message'] ?? 'Erro desconhecido'));
            error_log('SQL: ' . $sql);
            oci_free_statement($stid);
            oci_close($conn);
            return false;
        }

        return [
            'conn' => $conn,
            'stid' => $stid
        ];

    } catch (Exception $e) {
        error_log('Excecao Oracle: ' . $e->getMessage());
        if (isset($stid)) {
            oci_free_statement($stid);
        }
        if (isset($conn)) {
            oci_close($conn);
        }
        return false;
    }
}
?>
