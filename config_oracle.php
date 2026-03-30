<?php
function getOracleConnection() {
    $host = '152.67.48.209';
    $port = '1521';
    $sid = 'prd3285.db3285.mv3285vcn.oraclevcn.com';
    $username = 'dbamv';
    $password = 'Cam@0013';
    
    $conn = @oci_connect($username, $password, "//$host:$port/$sid", 'AL32UTF8');
    
    if (!$conn) {
        $e = oci_error();
        error_log("Erro na conexão Oracle: " . ($e['message'] ?? 'Erro desconhecido'));
        
        if ($_SERVER['SERVER_NAME'] == 'localhost' || $_SERVER['SERVER_NAME'] == '127.0.0.1') {
            error_log("Modo desenvolvimento: Continuando sem conexão Oracle");
            return false;
        }
        
        die("Erro de conexão com o banco Oracle. Contate o administrador.");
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
            error_log("Erro ao preparar query Oracle: " . ($e['message'] ?? 'Erro desconhecido'));
            oci_close($conn);
            return false;
        }
        
        foreach ($params as $key => $value) {
            oci_bind_by_name($stid, $key, $params[$key]);
        }
        
        $result = @oci_execute($stid);
        if (!$result) {
            $e = oci_error($stid);
            error_log("Erro ao executar query Oracle: " . ($e['message'] ?? 'Erro desconhecido'));
            error_log("SQL: " . $sql);
            oci_free_statement($stid);
            oci_close($conn);
            return false;
        }
        
        return [
            'conn' => $conn,
            'stid' => $stid
        ];
        
    } catch (Exception $e) {
        error_log("Exceção Oracle: " . $e->getMessage());
        if (isset($stid)) oci_free_statement($stid);
        if (isset($conn)) oci_close($conn);
        return false;
    }
}


?>