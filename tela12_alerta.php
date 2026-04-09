<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
redirectIfNotLogged();

$conn = getConnection();
$round_id = $_SESSION['round_id'] ?? 0;

if (!$round_id) {
    header('Location: tela3_setores.php');
    exit();
}

/**
 * Função para testar se a combinação paciente/atendimento existe no Oracle
 */
function testarConexaoOracle($paciente_id, $atendimento_id) {
    if (empty($paciente_id) || empty($atendimento_id)) {
        return false;
    }

    if (isOracleMockMode()) {
        return existePacienteMockOracle($paciente_id, $atendimento_id);
    }
    
    $sql = "
        SELECT COUNT(*) as TOTAL 
        FROM DBAMV.ATENDIME 
        WHERE CD_PACIENTE = :paciente_id 
        AND CD_ATENDIMENTO = :atendimento_id
    ";
    
    $params = [
        ':paciente_id' => $paciente_id,
        ':atendimento_id' => $atendimento_id
    ];
    
    $result = executarOracleQuery($sql, $params);
    
    if ($result && $row = oci_fetch_assoc($result['stid'])) {
        $total = $row['TOTAL'];
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
        return $total > 0;
    }
    
    return false;
}

// Buscar pacientes selecionados no round
$query = "SELECT rp.* 
          FROM round_pacientes rp 
          WHERE rp.round_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $round_id);
$stmt->execute();
$round_pacientes = $stmt->get_result();


$pacientes = [];

while($rp = $round_pacientes->fetch_assoc()) {
    $paciente_id = $rp['paciente_id'];
    $atendimento_id = $rp['atendimento_id'];
    
    error_log("Processando paciente - ID: $paciente_id, Atendimento: $atendimento_id");
    
    $existe_no_oracle = testarConexaoOracle($paciente_id, $atendimento_id);
    error_log("Combinação existe no Oracle? " . ($existe_no_oracle ? 'SIM' : 'NÃO'));
    
    if (!$existe_no_oracle) {
        error_log("AVISO: Paciente $paciente_id com atendimento $atendimento_id não encontrado no Oracle");
        continue;
    }
    
    $dados_oracle = obterDadosCompletosPacienteOracle($paciente_id, $atendimento_id);
    
    if ($dados_oracle) {
        $pacientes[] = [
            'round_paciente_id' => $rp['id'],
            'status' => $rp['status'] ?? 'nao_avaliado',
            'id' => $paciente_id,
            'atendimento_id' => $atendimento_id,
            'nome' => $dados_oracle['NM_PACIENTE'] ?? 'Nome não encontrado',
            'setor' => $dados_oracle['SETOR'] ?? 'N/I',
            'leito' => $dados_oracle['DS_LEITO'] ?? 'N/I',
            'idade' => $dados_oracle['IDADE'] ?? 0,
            'dias_internacao' => $dados_oracle['DIAS_INTERNACAO'] ?? 0,
            'diagnostico' => $dados_oracle['DIAGNOSTICO_PRINCIPAL'] ?? 'Não informado'
        ];
        error_log("✓ Dados do Oracle encontrados para paciente: " . ($dados_oracle['NM_PACIENTE'] ?? 'N/I'));
    } else {
        error_log("✗ Dados do Oracle NÃO encontrados para paciente_id: $paciente_id, atendimento: $atendimento_id");
    }
}

error_log("Total de pacientes com dados do Oracle: " . count($pacientes));
error_log("=== FIM DEBUG ===");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['primeiro_paciente_id'])) {
        $primeiro_paciente_id = $_POST['primeiro_paciente_id'];
        error_log("Redirecionando para tela13 com round_paciente_id: $primeiro_paciente_id");
        header("Location: tela13_anamnese.php?round_paciente_id=" . $primeiro_paciente_id);
        exit();
    }
}

$sem_pacientes = empty($pacientes);
if ($sem_pacientes) {
    error_log("ALERTA: Nenhum paciente encontrado para o round $round_id");
    
    $query_count = "SELECT COUNT(*) as total FROM round_pacientes WHERE round_id = ?";
    $stmt_count = $conn->prepare($query_count);
    $stmt_count->bind_param("i", $round_id);
    $stmt_count->execute();
    $count_result = $stmt_count->get_result();
    $count_row = $count_result->fetch_assoc();
    $total_no_round = $count_row['total'];
    
    error_log("Total de registros no round_pacientes: $total_no_round");
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>MultiCare - Resumo da Anamnese</title>
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: #f7fafc; 
            padding: 10px;
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .progress {
            background: #e2e8f0;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            color: #4a5568;
            font-weight: 500;
            font-size: 14px;
        }
        h1 { 
            color: #667eea; 
            margin-bottom: 20px; 
            text-align: center;
            font-size: 24px;
        }
        .info-oracle {
            background: #e3f2fd;
            color: #0d47a1;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            border: 1px solid #bbdefb;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .info-oracle strong {
            background: #0d47a1;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 13px;
            white-space: nowrap;
        }
        
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 25px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        
        .pacientes-table { 
            width: 100%; 
            border-collapse: collapse; 
            min-width: 700px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-radius: 8px;
        }
        .pacientes-table th { 
            background: #667eea; 
            color: white; 
            padding: 12px; 
            text-align: left;
            font-weight: 500;
            font-size: 14px;
            white-space: nowrap;
        }
        .pacientes-table td { 
            padding: 12px; 
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .pacientes-table tbody tr:hover { 
            background: #f7fafc; 
            transition: background 0.2s;
        }
        .status { 
            padding: 5px 12px; 
            border-radius: 20px; 
            font-weight: bold; 
            font-size: 13px;
            display: inline-block;
            white-space: nowrap;
        }
        .status-nao_avaliado { 
            background: #fed7d7; 
            color: #c53030; 
        }
        .status-avaliado { 
            background: #c6f6d5; 
            color: #276749; 
        }
        .btn-avaliar { 
            padding: 8px 16px; 
            background: #667eea; 
            color: white; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
            transition: all 0.3s;
            white-space: nowrap;
        }
        .btn-avaliar:hover { 
            background: #5a67d8; 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-avaliar:disabled { 
            background: #cbd5e0; 
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        .buttons { 
            display: flex; 
            gap: 10px; 
            justify-content: center; 
            margin-top: 25px;
            flex-wrap: wrap;
        }
        .btn { 
            padding: 12px 25px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            flex: 1 1 auto;
            min-width: 160px;
        }
        .btn-primary { 
            background: #667eea; 
            color: white; 
        }
        .btn-primary:hover { 
            background: #5a67d8; 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary { 
            background: #e2e8f0; 
            color: #4a5568; 
        }
        .btn-secondary:hover { 
            background: #cbd5e0; 
            transform: translateY(-2px);
        }
        .alert-box {
            margin: 20px 0;
            padding: 15px;
            background: #fffaf0;
            border-radius: 8px;
            border-left: 4px solid #d69e2e;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .alert-title {
            font-weight: bold;
            color: #d69e2e;
            margin-bottom: 8px;
            font-size: 15px;
        }
        .alert-box p {
            font-size: 14px;
            line-height: 1.5;
        }
        .historico-selecao {
            margin: 20px 0;
            padding: 12px 15px;
            background: #ebf8ff;
            border-radius: 8px;
            border-left: 4px solid #3182ce;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            font-size: 14px;
        }
        .badge-oracle {
            background: #0d47a1;
            color: white;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 10px;
            margin-left: 8px;
            font-weight: normal;
            display: inline-block;
            white-space: nowrap;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #718096;
            background: #f7fafc;
            border-radius: 8px;
            border: 2px dashed #e2e8f0;
        }
        .empty-state p {
            margin-bottom: 15px;
            font-size: 16px;
        }
        .empty-state .btn {
            margin-top: 15px;
        }
        .empty-state ul {
            list-style: none;
            margin: 20px 0;
            padding: 0;
        }
        .empty-state li {
            margin: 8px 0;
            color: #4a5568;
            font-size: 14px;
        }
        .debug-info {
            background: #2d3748;
            color: #cbd5e0;
            padding: 15px;
            border-radius: 8px;
            margin-top: 25px;
            font-family: monospace;
            font-size: 12px;
            white-space: pre-wrap;
            display: none;
            border: 1px solid #4a5568;
            overflow-x: auto;
        }
        .debug-toggle {
            margin-top: 15px;
            text-align: right;
        }
        .debug-toggle button {
            background: none;
            border: none;
            color: #718096;
            cursor: pointer;
            font-size: 12px;
            text-decoration: underline;
            padding: 8px 12px;
        }
        .debug-toggle button:hover {
            color: #4a5568;
        }
        .nome-paciente {
            font-weight: 600;
            color: #1a202c;
            font-size: 14px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px;
        }
        .info-idade {
            background: #48bb78;
            color: white;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 11px;
            display: inline-block;
            font-weight: 500;
            white-space: nowrap;
        }
        .leito-badge {
            background: #667eea;
            color: white;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            margin-right: 3px;
            display: inline-block;
            white-space: nowrap;
        }
        .setor-badge {
            background: #48bb78;
            color: white;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
            display: inline-block;
            white-space: nowrap;
        }
        .compact-data {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            margin-top: 5px;
        }
        .data-item {
            padding: 2px 6px;
            background: #e2e8f0;
            border-radius: 4px;
            font-size: 10px;
            color: #2d3748;
            white-space: nowrap;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .mobile-cards {
            display: none;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 5px;
            }
            
            .container {
                padding: 15px;
            }
            
            h1 {
                font-size: 20px;
                margin-bottom: 15px;
            }
            
            .progress {
                font-size: 13px;
                padding: 8px;
            }
            
            .info-oracle {
                padding: 10px;
                font-size: 13px;
            }
            
            .alert-box {
                padding: 12px;
            }
            
            .alert-title {
                font-size: 14px;
            }
            
            .alert-box p {
                font-size: 13px;
            }
            
            .historico-selecao {
                padding: 10px;
                font-size: 13px;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 14px;
                min-width: 140px;
            }
            
            .btn-avaliar {
                padding: 6px 12px;
                font-size: 12px;
            }
            
            .status {
                padding: 4px 10px;
                font-size: 12px;
            }
            
            .table-responsive {
                border-radius: 6px;
            }
            
            .pacientes-table th {
                padding: 10px;
                font-size: 13px;
            }
            
            .pacientes-table td {
                padding: 10px;
            }
            
            .nome-paciente {
                font-size: 13px;
            }
            
            .badge-oracle {
                font-size: 9px;
                padding: 2px 6px;
            }
            
            .info-idade {
                font-size: 10px;
                padding: 2px 6px;
            }
            
            .leito-badge, .setor-badge {
                font-size: 10px;
                padding: 2px 4px;
            }
            
            .compact-data {
                gap: 4px;
            }
            
            .data-item {
                font-size: 9px;
                padding: 2px 4px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 10px;
            }
            
            h1 {
                font-size: 18px;
            }
            
            .info-oracle {
                flex-direction: column;
                gap: 5px;
            }
            
            .info-oracle strong {
                width: 100%;
                text-align: center;
            }
            
            .btn {
                min-width: 120px;
                font-size: 13px;
                padding: 10px 15px;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }
            
            .action-buttons .btn,
            .action-buttons a {
                width: 100%;
            }
            
            .buttons {
                flex-direction: column;
            }
            
            .buttons .btn,
            .buttons a {
                width: 100%;
            }
            
            .empty-state {
                padding: 30px 15px;
            }
            
            .empty-state p {
                font-size: 14px;
            }
            
            .empty-state li {
                font-size: 12px;
            }
        }
        
        @media (max-width: 360px) {
            .table-responsive {
                display: none;
            }
            
            .mobile-cards {
                display: block;
            }
            
            .paciente-card {
                background: white;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 12px;
                margin-bottom: 12px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            }
            
            .card-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 10px;
                flex-wrap: wrap;
                gap: 8px;
            }
            
            .card-nome {
                font-weight: 600;
                color: #1a202c;
                font-size: 14px;
                display: flex;
                align-items: center;
                gap: 5px;
                flex-wrap: wrap;
            }
            
            .card-status {
                font-size: 11px;
                padding: 3px 8px;
            }
            
            .card-body {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            
            .card-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-size: 13px;
                padding: 5px 0;
                border-bottom: 1px dashed #e2e8f0;
            }
            
            .card-label {
                color: #718096;
                font-weight: 500;
            }
            
            .card-value {
                color: #2d3748;
                font-weight: 600;
            }
            
            .card-actions {
                margin-top: 12px;
                text-align: center;
            }
            
            .card-actions .btn-avaliar {
                width: 100%;
                padding: 10px;
            }
        }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>
    <div class="container">
        <div class="progress">Passo 10 de 10 - Resumo da Anamnese</div>
        <h1>📋 Resultados da Anamnese</h1>
        
        <div class="info-oracle">
            <span><?= count($pacientes) ?> paciente(s) no round</span>
        </div>
        


        <div class="historico-selecao">
            <strong>📅 Período selecionado:</strong> <?= $_SESSION['periodo_historico'] ?? 'Últimas 24 horas' ?>
            <?php 
            $topicos = $_SESSION['topicos_historico'] ?? [];
            if (!empty($topicos)) {
                echo '<br><small>📌 Tópicos selecionados: ';
                $nomes_topicos = [];
                foreach(array_keys($topicos) as $topico) {
                    switch($topico) {
                        case 'medicacao_suspensa': 
                            $nomes_topicos[] = '💊 Medicação Suspensa'; 
                            break;
                        case 'alteracao_laboratorial': 
                            $nomes_topicos[] = '🔬 Alteração Laboratorial'; 
                            break;
                        case 'nova_prescricao': 
                            $nomes_topicos[] = '📝 Nova Prescrição'; 
                            break;
                        case 'evolucao': 
                            $nomes_topicos[] = '📈 Evolução'; 
                            break;
                        case 'dispositivos': 
                            $nomes_topicos[] = '🩺 Dispositivos (Inserção/Remoção)'; 
                            break;
                    }
                }
                echo implode(' • ', $nomes_topicos) . '</small>';
                
                echo '<br><small style="color: #718096;">Total: ' . count($nomes_topicos) . ' tópico(s) selecionado(s)</small>';
            } else {
                echo '<br><small style="color: #e53e3e;">⚠️ Nenhum tópico selecionado!</small>';
            }
        
            ?>
        </div>



        <div class="alert-box">
            <div class="alert-title">⚠️ Alerta</div>
            <p>Inicie a avaliação farmacêutica dos pacientes selecionados. Clique em "Avaliar" para cada paciente ou use o botão "Iniciar Avaliação" para começar pelo primeiro não avaliado.</p>
        </div>
        
        <?php if ($sem_pacientes): ?>
            <div class="empty-state">
                <p>😕 Nenhum paciente encontrado para este round.</p>
                <p>Isso pode acontecer se:</p>
                <ul>
                    <li>• Os pacientes selecionados não existem mais no Oracle</li>
                    <li>• Houve um erro na conexão com o Oracle</li>
                    <li>• Os pacientes foram removidos da lista</li>
                    <li>• O atendimento ID está incorreto</li>
                </ul>
                <p style="margin-top: 30px;">
                    <a href="tela4_pacientes.php" class="btn btn-primary">Voltar e Selecionar Novamente</a>
                </p>
                <p style="margin-top: 20px;">
                    <a href="dashboard.php" class="btn btn-secondary">Ir para Dashboard</a>
                </p>
            </div>
        <?php else: ?>
            <!-- Versão Desktop/Tablet - Tabela com scroll horizontal -->
            <div class="table-responsive">
                <table class="pacientes-table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Paciente</th>
                            <th>Localização</th>
                            <th>Idade</th>
                            <th>Dias Internado</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pacientes as $paciente): ?>
                            <tr>
                                <td>
                                    <span class="status status-<?= $paciente['status'] ?>">
                                        <?= $paciente['status'] === 'avaliado' ? '✓ Avaliado' : '⏳ Não Avaliado' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="nome-paciente">
                                        <?= htmlspecialchars(substr($paciente['nome'], 0, 30)) ?><?= strlen($paciente['nome']) > 30 ? '...' : '' ?>
                                        <span class="badge-oracle">Oracle</span>
                                    </div>
                                    <div class="compact-data">
                                        <span class="data-item">ID: <?= $paciente['id'] ?></span>
                                        <span class="data-item">Atend: <?= $paciente['atendimento_id'] ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="leito-badge"><?= htmlspecialchars($paciente['leito']) ?></span>
                                    <span class="setor-badge"><?= htmlspecialchars($paciente['setor']) ?></span>
                                </td>
                                <td>
                                    <span class="info-idade"><?= $paciente['idade'] ?> anos</span>
                                </td>
                                <td><?= $paciente['dias_internacao'] ?> dias</td>
                                <td>
                                    <a href="tela13_anamnese.php?round_paciente_id=<?= $paciente['round_paciente_id'] ?>" 
                                       class="btn-avaliar">
                                        <?= $paciente['status'] === 'avaliado' ? 'Consultar' : 'Avaliar' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Versão Mobile - Cards (para telas muito pequenas) -->
            <div class="mobile-cards">
                <?php foreach($pacientes as $paciente): ?>
                    <div class="paciente-card">
                        <div class="card-header">
                            <div class="card-nome">
                                <?= htmlspecialchars(substr($paciente['nome'], 0, 20)) ?><?= strlen($paciente['nome']) > 20 ? '...' : '' ?>
                                <span class="badge-oracle">Oracle</span>
                            </div>
                            <span class="status status-<?= $paciente['status'] ?> card-status">
                                <?= $paciente['status'] === 'avaliado' ? '✓' : '⏳' ?>
                            </span>
                        </div>
                        
                        <div class="card-body">
                            <div class="card-row">
                                <span class="card-label">Localização:</span>
                                <span class="card-value">
                                    <span class="leito-badge"><?= htmlspecialchars($paciente['leito']) ?></span>
                                    <span class="setor-badge"><?= htmlspecialchars($paciente['setor']) ?></span>
                                </span>
                            </div>
                            
                            <div class="card-row">
                                <span class="card-label">Idade:</span>
                                <span class="card-value"><?= $paciente['idade'] ?> anos</span>
                            </div>
                            
                            <div class="card-row">
                                <span class="card-label">Dias Internado:</span>
                                <span class="card-value"><?= $paciente['dias_internacao'] ?> dias</span>
                            </div>
                            
                            <div class="card-row">
                                <span class="card-label">ID/Atend:</span>
                                <span class="card-value"><?= $paciente['id'] ?>/<?= $paciente['atendimento_id'] ?></span>
                            </div>
                        </div>
                        
                        <div class="card-actions">
                            <a href="tela13_anamnese.php?round_paciente_id=<?= $paciente['round_paciente_id'] ?>" 
                               class="btn-avaliar">
                                <?= $paciente['status'] === 'avaliado' ? 'Consultar' : 'Avaliar' ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <form method="POST">
                <div class="action-buttons">
                    <a href="tela11_historico.php" class="btn btn-secondary">← Voltar</a>
                    
                    <?php 
                    $primeiro_nao_avaliado = null;
                    foreach($pacientes as $paciente) {
                        if ($paciente['status'] === 'nao_avaliado') {
                            $primeiro_nao_avaliado = $paciente;
                            break;
                        }
                    }
                    
                    if ($primeiro_nao_avaliado): 
                    ?>
                        <input type="hidden" name="primeiro_paciente_id" value="<?= $primeiro_nao_avaliado['round_paciente_id'] ?>">
                        <button type="submit" class="btn btn-primary">
                            ▶ Iniciar Avaliação (<?= htmlspecialchars(substr($primeiro_nao_avaliado['nome'], 0, 20)) ?>...)
                        </button>
                    <?php else: ?>
                        <a href="ver_round.php?id=<?= $round_id ?>" class="btn btn-primary">
                            ✓ Ver Round Completo
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <script>

        // Bloquear clique
        document.addEventListener('contextmenu', (e) => e.preventDefault());
        
        // Bloquear F12, Ctrl+Shift+I, Ctrl+U
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && e.key === 'I') || (e.ctrlKey && e.key === 'U')) {
                e.preventDefault();
                alert("Inspeção desativada!");
            }
        });
        
        setInterval(() => {
            if (window.outerWidth - window.innerWidth > 150 || window.outerHeight - window.innerHeight > 150) {
                document.body.innerHTML = "DevTools detectado!";
                window.location.href = "/"; // Redireciona se tentarem inspecionar
            }
        }, 500);

    </script>
    
</body>
</html>
