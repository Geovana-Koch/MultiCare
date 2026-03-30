<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
redirectIfNotLogged();

$debug_mode = false;
$conn = getConnection();
$round_id = $_GET['id'] ?? 0;

error_log("DEBUG - ver_round.php - ID do round: " . $round_id);

$query = "SELECT r.*, u.nome as usuario_nome 
          FROM rounds r 
          JOIN usuarios u ON r.usuario_id = u.id 
          WHERE r.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $round_id);
$stmt->execute();
$round = $stmt->get_result()->fetch_assoc();

if (!$round) {
    die("Round não encontrado.");
}

$query = "SELECT rp.id as round_paciente_id, rp.paciente_id, rp.atendimento_id, 
                 rp.status, rp.fonte_dados, rp.ordem_avaliacao, rp.data_avaliacao,
                 a.id as anamnese_id, a.observacoes, a.registros_clinicos,
                 a.dispositivos, a.profilaxias, a.medicamentos_prescritos,
                 a.exames_bioquimicos, a.exames_hematologicos, a.historico_clinico
          FROM round_pacientes rp 
          LEFT JOIN anamneses a ON rp.id = a.round_paciente_id
          WHERE rp.round_id = ?
          ORDER BY 
                 CASE WHEN rp.status = 'avaliado' THEN 1 ELSE 0 END ASC,
                 CASE 
                     WHEN rp.status = 'avaliado' THEN COALESCE(rp.data_avaliacao, '9999-12-31 23:59:59')
                     ELSE NULL
                 END ASC,
                 COALESCE(rp.ordem_avaliacao, rp.id) ASC,
                 rp.id ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $round_id);
$stmt->execute();
$result = $stmt->get_result();

$pacientes_array = [];
$total_pacientes = 0;
$avaliados = 0;

while($row = $result->fetch_assoc()) {
    if (!empty($row['atendimento_id'])) {
        $dados_oracle = obterDadosCompletosPacienteOracle($row['paciente_id'], $row['atendimento_id']);
        if ($dados_oracle) {
            $row['nome'] = $dados_oracle['NM_PACIENTE'] ?? 'Nome não encontrado';
            $row['idade'] = $dados_oracle['IDADE'] ?? '?';
            $row['setor_nome'] = $dados_oracle['SETOR'] ?? 'N/I';
            $row['leito'] = $dados_oracle['DS_LEITO'] ?? 'N/I';
            $row['medico'] = $dados_oracle['MEDICO'] ?? 'N/I';
            $row['data_nascimento'] = $dados_oracle['DT_NASCIMENTO'] ?? null;
            $row['nome_mae'] = $dados_oracle['NM_MAE'] ?? null;
            $row['diagnostico'] = $dados_oracle['DIAGNOSTICO_PRINCIPAL'] ?? 'Não informado';
            $row['dias_internacao'] = $dados_oracle['DIAS_INTERNACAO'] ?? 0;
        } else {
            $row['nome'] = 'Erro ao buscar dados do paciente (ID: ' . $row['paciente_id'] . ')';
            $row['idade'] = '?';
            $row['setor_nome'] = 'N/I';
            $row['leito'] = 'N/I';
            $row['medico'] = 'N/I';
        }
    } else {
        $row['nome'] = 'Paciente sem atendimento ID';
        $row['idade'] = '?';
        $row['setor_nome'] = 'N/I';
        $row['leito'] = 'N/I';
        $row['medico'] = 'N/I';
    }
    
    $pacientes_array[] = $row;
    $total_pacientes++;
    if ($row['status'] == 'avaliado') {
        $avaliados++;
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Visualizar Round #<?= $round['id'] ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            background: #f7fafc; 
        }
        .header { 
            background: white; 
            padding: 20px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            margin-bottom: 30px;
        }
        .header h1 { color: #667eea; text-align: center; }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 20px;
        }
        .round-info { 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .round-status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .status-em_andamento {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fbbf24;
        }
        .status-concluido {
            background: #c6f6d5;
            color: #276749;
            border: 1px solid #48bb78;
        }
        .pacientes-list { 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .paciente-item { 
            padding: 15px; 
            border: 1px solid #e2e8f0; 
            border-radius: 5px; 
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .paciente-item:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .paciente-header {
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .paciente-details {
            background: #f8fafc;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .observacoes-resumo {
            background: #f0fff4;
            border-left: 4px solid #38a169;
            padding: 10px 15px;
            margin-top: 10px;
            border-radius: 4px;
        }
        .observacoes-resumo h5 {
            color: #276749;
            margin-bottom: 5px;
        }
        .observacoes-resumo p {
            color: #2d3748;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }
        .badge-sucesso {
            background: #c6f6d5;
            color: #276749;
        }
    
        .badge-info {
            background: #e6f7ff;
            color: #0050b3;
            border: 1px solid #91d5ff;
        }
        .badge-round-concluido {
            background: #718096;
            color: white;
            font-size: 11px;
        }
        .btn-ver-mais {
            color: #3182ce;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
            margin-top: 5px;
        }
        .btn-ver-mais:hover {
            text-decoration: underline;
        }
        .status { 
            padding: 5px 15px; 
            border-radius: 20px; 
            font-weight: bold;
        }
        .status-nao_avaliado { background: #fed7d7; color: #c53030; }
        .status-avaliado { background: #c6f6d5; color: #276749; }
        .btn { 
            padding: 8px 20px; 
            background: #667eea; 
            color: white; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn:hover { background: #5a67d8; }
        .btn-secondary { 
            background: #e2e8f0; 
            color: #4a5568; 
        }
        .btn-secondary:hover { background: #cbd5e0; }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        .btn-disabled {
            background: #cbd5e0;
            color: #718096;
            cursor: not-allowed;
            pointer-events: none;
            opacity: 0.6;
        }
        .back-btn { 
            margin-bottom: 20px; 
            display: inline-block;
        }
        .stats {
            display: flex;
            gap: 20px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        .stat-item {
            background: #edf2f7;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            min-width: 100px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            font-size: 12px;
            color: #718096;
        }
        .info-box {
            background: #e6fffa;
            border-left: 4px solid #319795;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .warning-box {
            background: #fffaf0;
            border-left: 4px solid #d69e2e;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .periodo-badge {
            font-size: 13px;
            color: #234e52;
            background: #c6f6d5;
            padding: 3px 8px;
            border-radius: 3px;
            margin-left: 10px;
        }
        .error-box {
            background: #fed7d7;
            border-left: 4px solid #c53030;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            color: #c53030;
        }

        .id-destaque {
            background: #ffff99;
            padding: 2px 5px;
            border-radius: 3px;
            font-weight: bold;
        }
        
        .action-group {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .tooltip {
            position: relative;
            display: inline-block;
        }
        
        .tooltip .tooltiptext {
            visibility: hidden;
            width: 200px;
            background-color: #2d3748;
            color: #fff;
            text-align: center;
            border-radius: 5px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -100px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 12px;
        }
        
        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>
    <div class="header">
        <h1>MultiCare - Round #<?= $round['id'] ?></h1>
    </div>
    
    <div class="container">
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>
        
        <div class="round-info">
            <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px;">
                <h3 style="margin: 0;">Informações do Round</h3>
                <span class="round-status-badge status-<?= $round['status'] ?>">
                    <?= ucfirst(str_replace('_', ' ', $round['status'])) ?>
                </span>
            </div>
            <p><strong>Criado por:</strong> <?= htmlspecialchars($round['usuario_nome']) ?></p>
            <p><strong>Data:</strong> <?= date('d/m/Y H:i', strtotime($round['data_round'])) ?></p>
            
            <div class="stats">
                <div class="stat-item">
                    <div class="stat-value"><?= $total_pacientes ?></div>
                    <div class="stat-label">Total de Pacientes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $avaliados ?></div>
                    <div class="stat-label">Avaliados</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $total_pacientes - $avaliados ?></div>
                    <div class="stat-label">Pendentes</div>
                </div>
            </div>
            
            <?php if ($round['status'] == 'concluido'): ?>
            <div class="warning-box">
                <strong>⚠️ Round Concluído</strong>
                <p style="margin-top: 8px;">Este round está concluído. As anamneses estão disponíveis apenas para consulta, não sendo possível editá-las.</p>
            </div>
            <?php endif; ?>
            
            <?php if ($avaliados > 0 && $round['status'] == 'em_andamento'): ?>
            <div class="info-box">
                <strong>✅ Resumo das anamneses:</strong> 
                <?= $avaliados ?> paciente(s) já avaliado(s). Você pode <strong>editar</strong> as anamneses clicando em "Editar".
            </div>
            <?php endif; ?>
        </div>
        
        <div class="pacientes-list">
            <h3>Pacientes do Round</h3>
            
            <?php if (empty($pacientes_array)): ?>
                <p style="text-align: center; padding: 20px; color: #718096;">
                    Nenhum paciente adicionado a este round.
                </p>
            <?php else: ?>
                <?php foreach($pacientes_array as $paciente): ?>
                    <div class="paciente-item">
                        <div class="paciente-header">
                            <div>
                                <strong>
                                    <?= htmlspecialchars($paciente['atendimento_id'] ?? $paciente['paciente_id']) ?>
                                </strong> - 
                                <?= htmlspecialchars($paciente['nome']) ?>
                                
                                
                                <?php if ($paciente['status'] == 'avaliado'): ?>
                                    <span class="badge badge-sucesso">✓ Anamnese realizada</span>
                                    <span class="badge badge-info">ID: <?= $paciente['round_paciente_id'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="action-group">
                                <span class="status status-<?= $paciente['status'] ?>">
                                    <?= str_replace('_', ' ', ucfirst($paciente['status'])) ?>
                                </span>
                                
                                <?php if ($paciente['status'] == 'nao_avaliado'): ?>
                                    <?php if ($round['status'] == 'em_andamento'): ?>
                                        <a href="tela13_anamnese.php?round_paciente_id=<?= $paciente['round_paciente_id'] ?>" 
                                           class="btn btn-sm">Avaliar</a>
                                    <?php else: ?>
                                        <span class="btn btn-sm btn-disabled tooltip">
                                            ⏸ Round Concluído
                                            <span class="tooltiptext">Não é possível avaliar novos pacientes em rounds concluídos</span>
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <!-- Paciente já avaliado - opções de consultar e editar (se round em andamento) -->
                                    <div style="display: flex; gap: 5px;">
                                        <a href="consultar_anamnese.php?round_paciente_id=<?= $paciente['round_paciente_id'] ?>&round_id=<?= $round_id ?>" 
                                           class="btn btn-sm btn-secondary">
                                            👁️ Consultar
                                        </a>
                                        
                                        <?php if ($round['status'] == 'em_andamento'): ?>
                                            <a href="tela13_anamnese.php?round_paciente_id=<?= $paciente['round_paciente_id'] ?>&editar=1" 
                                               class="btn btn-sm btn-primary">
                                                ✏️ Editar
                                            </a>
                                        <?php else: ?>
                                            <span class="btn btn-sm btn-disabled tooltip">
                                                ✏️ Editar
                                                <span class="tooltiptext">Não é possível editar anamneses de rounds concluídos</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="paciente-details">
                            <span><strong>Setor:</strong> <?= htmlspecialchars($paciente['setor_nome'] ?? 'N/I') ?></span> | 
                            <span><strong>Leito:</strong> <?= htmlspecialchars($paciente['leito'] ?? 'N/I') ?></span> | 
                            <span><strong>Idade:</strong> <?= $paciente['idade'] ?? '?' ?> anos</span> |
                            <span><strong>Médico:</strong> <?= htmlspecialchars($paciente['medico'] ?? 'N/I') ?></span> |
                            <span><strong>Internação:</strong> <?= $paciente['dias_internacao'] ?? '0' ?> dias</span>
                        </div>
                        
                        <?php if (!empty($paciente['diagnostico']) && $paciente['diagnostico'] != 'Não informado'): ?>
                        <div style="margin-top: 8px; font-size: 13px; color: #4a5568;">
                            <strong>Diagnóstico:</strong> <?= htmlspecialchars($paciente['diagnostico']) ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php 
                        // Exibir observações se o paciente foi avaliado e tem anamnese
                        if ($paciente['status'] == 'avaliado'): 
                            if (!empty($paciente['observacoes'])) {
                                $observacoes = json_decode($paciente['observacoes'], true);
                                
                                if (is_array($observacoes) && !empty($observacoes)): 
                        ?>
                                    <div class="observacoes-resumo">
                                        <h5>Observações da Anamnese:</h5>
                                        <?php 
                                        $primeira_obs = '';
                                        $campos_prioridade = ['gerais', 'medicamentos', 'alergias', 'dispositivos'];
                                        
                                        foreach($campos_prioridade as $campo) {
                                            if (!empty($observacoes[$campo])) {
                                                $primeira_obs = $observacoes[$campo];
                                                break;
                                            }
                                        }
                                        
                                        if (empty($primeira_obs)) {
                                            foreach($observacoes as $obs) {
                                                if (!empty($obs) && is_string($obs)) {
                                                    $primeira_obs = $obs;
                                                    break;
                                                }
                                            }
                                        }
                                        
                                        if (!empty($primeira_obs)):
                                            $resumo = strip_tags($primeira_obs);
                                            if (strlen($resumo) > 150) {
                                                $resumo = substr($resumo, 0, 150) . '...';
                                            }
                                        ?>
                                            <p><?= nl2br(htmlspecialchars($resumo)) ?></p>
                                            <a href="consultar_anamnese.php?round_paciente_id=<?= $paciente['round_paciente_id'] ?>&round_id=<?= $round_id ?>" 
                                               class="btn-ver-mais">Ver anamnese completa →</a>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($paciente['historico_clinico'])): ?>
                                            <div style="margin-top: 8px; font-size: 13px;">
                                                <span class="periodo-badge">
                                                    Período: <?= htmlspecialchars($paciente['historico_clinico']) ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                        <?php 
                                endif;
                            } else { 
                        ?>
                                <div class="observacoes-resumo">
                                    <p><em>Anamnese realizada sem observações registradas.</em></p>
                                    <a href="consultar_anamnese.php?round_paciente_id=<?= $paciente['round_paciente_id'] ?>&round_id=<?= $round_id ?>" 
                                       class="btn-ver-mais">Ver dados completos →</a>
                                </div>
                        <?php 
                            }
                        endif; 
                        ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if ($round['status'] == 'em_andamento'): ?>
        <div style="margin-top: 20px; text-align: center;">
            <a href="concluir_round.php?round_id=<?= $round_id ?>" 
               class="btn" 
               onclick="return confirm('Tem certeza que deseja concluir este round? Após concluído, as anamneses não poderão mais ser editadas.')">
                Concluir Round
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Round ID: <?= $round_id ?>');
            console.log('Round Status: <?= $round['status'] ?>');
            console.log('Total pacientes: <?= $total_pacientes ?>');
            console.log('Pacientes avaliados: <?= $avaliados ?>');
            
            <?php foreach($pacientes_array as $p): ?>
                <?php if ($p['status'] == 'avaliado'): ?>
                    console.log('Link consultar (ID <?= $p['round_paciente_id'] ?>): consultar_anamnese.php?round_paciente_id=<?= $p['round_paciente_id'] ?>&round_id=<?= $round_id ?>');
                <?php endif; ?>
            <?php endforeach; ?>
        });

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
