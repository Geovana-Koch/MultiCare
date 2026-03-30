<?php
require_once 'config.php';
require_once 'config_oracle.php';
require_once 'funcoes_uteis.php';

$paciente_id = $_GET['paciente_id'] ?? 41994;
$atendimento_id = $_GET['atendimento_id'] ?? 660422;

echo "<!DOCTYPE html>
<html>
<head>
    <title>Diagnóstico Oracle</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f7fafc; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #667eea; }
        .success { background: #c6f6d5; color: #276749; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { background: #fed7d7; color: #c53030; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { background: #e2e8f0; padding: 10px; border-radius: 5px; margin: 10px 0; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #cbd5e0; padding: 8px; text-align: left; }
        th { background: #667eea; color: white; }
        pre { background: #2d3748; color: #cbd5e0; padding: 15px; border-radius: 5px; overflow-x: auto; }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>
    <div class='container'>
        <h1>🔍 Diagnóstico do Paciente Oracle</h1>
        
        <div class='info'>
            <strong>Paciente ID:</strong> $paciente_id<br>
            <strong>Atendimento ID:</strong> $atendimento_id
        </div>";

// 1. Testar conexão
echo "<h2>1. Teste de Conexão</h2>";
$conn = getOracleConnection();
if ($conn) {
    echo "<div class='success'>✅ Conexão OK</div>";
} else {
    echo "<div class='error'>❌ Falha na conexão</div>";
    exit();
}

// 2. Verificar se o paciente existe
echo "<h2>2. Verificar Paciente</h2>";
$sql = "SELECT CD_PACIENTE, NM_PACIENTE FROM DBAMV.PACIENTE WHERE CD_PACIENTE = :id";
$stmt = oci_parse($conn, $sql);
oci_bind_by_name($stmt, ':id', $paciente_id);
oci_execute($stmt);
$paciente = oci_fetch_assoc($stmt);

if ($paciente) {
    echo "<div class='success'>✅ Paciente encontrado: " . $paciente['NM_PACIENTE'] . "</div>";
} else {
    echo "<div class='error'>❌ Paciente não encontrado</div>";
}
oci_free_statement($stmt);

// 3. Verificar atendimento
echo "<h2>3. Verificar Atendimento</h2>";
$sql = "SELECT CD_ATENDIMENTO, CD_PACIENTE, DT_ATENDIMENTO, DT_ALTA 
        FROM DBAMV.ATENDIME 
        WHERE CD_ATENDIMENTO = :atendimento";
$stmt = oci_parse($conn, $sql);
oci_bind_by_name($stmt, ':atendimento', $atendimento_id);
oci_execute($stmt);
$atendimento = oci_fetch_assoc($stmt);

if ($atendimento) {
    echo "<div class='success'>✅ Atendimento encontrado</div>";
    echo "<pre>";
    print_r($atendimento);
    echo "</pre>";
    
    // Verificar se o atendimento pertence ao paciente
    if ($atendimento['CD_PACIENTE'] == $paciente_id) {
        echo "<div class='success'>✅ Atendimento pertence ao paciente</div>";
    } else {
        echo "<div class='error'>❌ Atendimento pertence a outro paciente (CD_PACIENTE: " . $atendimento['CD_PACIENTE'] . ")</div>";
    }
} else {
    echo "<div class='error'>❌ Atendimento não encontrado</div>";
}
oci_free_statement($stmt);

// 4. Testar a query completa
echo "<h2>4. Testar Query Completa (com tratamento CLOB)</h2>";

$sql_completa = "
    SELECT 
        PACIENTE.CD_PACIENTE,
        PACIENTE.NM_PACIENTE,
        TO_CHAR(PACIENTE.DT_NASCIMENTO, 'DD/MM/YYYY') AS DT_NASCIMENTO,
        TRUNC(MONTHS_BETWEEN(SYSDATE, PACIENTE.DT_NASCIMENTO)/12) AS IDADE,
        ATENDIME.CD_ATENDIMENTO,
        TO_CHAR(ATENDIME.DT_ATENDIMENTO, 'DD/MM/YYYY') AS DATA_INTERNACAO,
        TRUNC(SYSDATE) - TRUNC(ATENDIME.DT_ATENDIMENTO) AS DIAS_INTERNACAO,
        -- Tratar CLOBs
        DBMS_LOB.SUBSTR(
            (SELECT MIN(CID.CD_CID || ' - ' || CID.DS_CID)
             FROM DBAMV.DIAGNOSTICO_ATENDIME DA
             LEFT JOIN DBAMV.CID ON DA.CD_CID = CID.CD_CID
             WHERE DA.CD_ATENDIMENTO = ATENDIME.CD_ATENDIMENTO
               AND ROWNUM = 1), 4000, 1) AS DIAGNOSTICO_PRINCIPAL,
        DBMS_LOB.SUBSTR(
            (SELECT MIN(S.DS_SUBSTANCIA)
             FROM DBAMV.HIST_SUBS_PAC HSP
             LEFT JOIN DBAMV.SUBSTANCIA S ON HSP.CD_SUBSTANCIA = S.CD_SUBSTANCIA
             WHERE HSP.CD_PACIENTE = PACIENTE.CD_PACIENTE
               AND HSP.DH_CANCELAMENTO IS NULL
               AND ROWNUM = 1), 4000, 1) AS ALERGIA
    FROM DBAMV.ATENDIME
    INNER JOIN DBAMV.PACIENTE ON ATENDIME.CD_PACIENTE = PACIENTE.CD_PACIENTE
    WHERE PACIENTE.CD_PACIENTE = :paciente_id
      AND ATENDIME.CD_ATENDIMENTO = :atendimento_id
";

$stmt = oci_parse($conn, $sql_completa);
oci_bind_by_name($stmt, ':paciente_id', $paciente_id);
oci_bind_by_name($stmt, ':atendimento_id', $atendimento_id);

if (oci_execute($stmt)) {
    $row = oci_fetch_assoc($stmt);
    if ($row) {
        echo "<div class='success'>✅ Query executada com sucesso!</div>";
        echo "<pre>";
        print_r($row);
        echo "</pre>";
    } else {
        echo "<div class='error'>❌ Query executada mas não retornou dados</div>";
    }
} else {
    $e = oci_error($stmt);
    echo "<div class='error'>❌ Erro na execução: " . $e['message'] . "</div>";
}
oci_free_statement($stmt);

// 5. Testar a função original
echo "<h2>5. Testar função obterDadosCompletosPacienteOracle()</h2>";
$dados = obterDadosCompletosPacienteOracle($paciente_id, $atendimento_id);

if ($dados) {
    echo "<div class='success'>✅ Função retornou dados</div>";
    echo "<pre>";
    print_r($dados);
    echo "</pre>";
} else {
    echo "<div class='error'>❌ Função não retornou dados</div>";
}

oci_close($conn);

echo "</div></body></html>";
?>
