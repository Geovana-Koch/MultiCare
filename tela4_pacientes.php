<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
redirectIfNotLogged();

if (!isset($_SESSION['setores_selecionados'])) {
    header('Location: tela3_setores.php');
    exit();
}

$conn = getConnection();
$setores_ids = $_SESSION['setores_selecionados'];
$round_id = $_SESSION['round_id'] ?? 0;

$pacientes_oracle = obterPacientesInternadosOracle($setores_ids);

$pacientes = [];
foreach ($pacientes_oracle as $pac) {
    $idade = $pac['IDADE'] ?? 0;
    
    $data_nascimento = $pac['DT_NASCIMENTO'] ?? '';
    $data_nasc_formatada = 'N/I';
    $data_nasc_exibicao = 'N/I'; 
    $is_aniversario = false;
    
    if (!empty($data_nascimento)) {
        try {
            if (is_string($data_nascimento)) {
                $data_nascimento = trim($data_nascimento);
                
                if (preg_match('/^(\d{2})\/(\d{2})\/(\d{2,4})$/', $data_nascimento, $matches)) {
                    $dia = $matches[1];
                    $mes = $matches[2];
                    $ano = $matches[3];
                    
                    if (strlen($ano) == 2) {
                        $ano_num = intval($ano);
                        $ano_atual = intval(date('y'));
                        $idade_atual = $idade;
                        
                        if ($idade_atual > $ano_atual || $ano_num > $ano_atual) {
                            $ano_completo = '19' . $ano;
                        } else {
                            $ano_completo = '20' . $ano;
                        }
                        $data_nasc_exibicao = "$dia/$mes/$ano_completo";
                        $data_nasc_formatada = "$dia/$mes/$ano_completo";
                    } else {
                        $data_nasc_exibicao = "$dia/$mes/$ano";
                        $data_nasc_formatada = "$dia/$mes/$ano";
                    }
                    
                    $data_obj = DateTime::createFromFormat('d/m/Y', $data_nasc_exibicao);
                    if ($data_obj) {
                        $is_aniversario = verificarAniversario($data_obj->format('Y-m-d'));
                    }
                }
                elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data_nascimento, $matches)) {
                    $ano = $matches[1];
                    $mes = $matches[2];
                    $dia = $matches[3];
                    $data_nasc_exibicao = "$dia/$mes/$ano";
                    $data_nasc_formatada = "$dia/$mes/$ano";
                    
                    $data_obj = new DateTime($data_nascimento);
                    $is_aniversario = verificarAniversario($data_nascimento);
                }
            }
        } catch (Exception $e) {
            error_log("Erro ao processar data: " . $e->getMessage());
            $data_nasc_exibicao = $data_nascimento;
        }
    }
    
    if ($data_nasc_exibicao == 'N/I' && !empty($data_nascimento)) {
        $data_nasc_exibicao = $data_nascimento;
    }
    
    $idade_texto = $idade > 0 ? $idade . ' anos' : 'Não informada';
    
    $nome_completo = $pac['NM_PACIENTE'] ?? 'Nome não disponível';
    
    $pacientes[] = [
        'id' => $pac['CD_PACIENTE'],
        'atendimento_id' => $pac['CD_ATENDIMENTO'],
        'nome' => $nome_completo,
        'nome_completo' => $nome_completo,
        'data_nascimento' => $data_nascimento,
        'data_nascimento_formatada' => $data_nasc_formatada,
        'data_nascimento_exibicao' => $data_nasc_exibicao,
        'nome_mae' => $pac['NM_MAE'] ?? 'Não informado',
        'idade' => $idade,
        'idade_texto' => $idade_texto,
        'dias_internacao' => $pac['DIAS_INTERNACAO'] ?? 0,
        'data_internacao' => $pac['DATA_INTERNACAO'],
        'setor_id' => $pac['SETOR_ID'],
        'setor_nome' => $pac['SETOR'] ?? 'Setor não informado',
        'setor_sigla' => substr($pac['SETOR'] ?? '', 0, 3),
        'leito' => $pac['DS_LEITO'] ?? 'Leito não informado',
        'medico' => $pac['MEDICO'] ?? 'Não informado',
        'medico_resumido' => substr($pac['MEDICO'] ?? 'Não informado', 0, 15),
        'especialidade' => $pac['ESPECIALIDADE'] ?? 'Não informada',
        'is_aniversario' => $is_aniversario
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pacientes_selecionados = $_POST['pacientes'] ?? [];
    $atendimentos_ids = $_POST['atendimentos'] ?? [];
    
    if (!empty($pacientes_selecionados)) {
        error_log("=== NOVO ROUND ===");
        error_log("Pacientes selecionados: " . json_encode($pacientes_selecionados));
        error_log("Atendimentos recebidos: " . json_encode($atendimentos_ids));
        
        if (count($pacientes_selecionados) !== count($atendimentos_ids)) {
            error_log("ERRO: Número de pacientes (" . count($pacientes_selecionados) . 
                     ") diferente de atendimentos (" . count($atendimentos_ids) . ")");
            
            $erro = "Erro interno: inconsistência nos dados. Por favor, tente novamente.";
        } else {
            $check_stmt = $conn->prepare("SELECT COUNT(*) as total FROM round_pacientes WHERE round_id = ?");
            $check_stmt->bind_param("i", $round_id);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            $row = $result->fetch_assoc();
            
            if ($row['total'] > 0) {
                $delete_stmt = $conn->prepare("DELETE FROM round_pacientes WHERE round_id = ?");
                $delete_stmt->bind_param("i", $round_id);
                $delete_stmt->execute();
                error_log("Registros antigos removidos para o round $round_id: " . $delete_stmt->affected_rows);
            }
            
            $inseridos = 0;
            $duplicados = 0;
            $erros = 0;
            
            foreach ($pacientes_selecionados as $index => $paciente_id) {
                $atendimento_id = $atendimentos_ids[$index] ?? null;
                $ordem_avaliacao = $index + 1;
                
                if ($atendimento_id) {
                    $dup_check = $conn->prepare("SELECT id FROM round_pacientes WHERE round_id = ? AND paciente_id = ?");
                    $dup_check->bind_param("ii", $round_id, $paciente_id);
                    $dup_check->execute();
                    $dup_result = $dup_check->get_result();
                    
                    if ($dup_result->num_rows == 0) {
                        $stmt = $conn->prepare("
                            INSERT INTO round_pacientes 
                            (round_id, paciente_id, atendimento_id, fonte_dados, ordem_avaliacao) 
                            VALUES (?, ?, ?, 'oracle', ?)
                        ");
                        $stmt->bind_param("iiii", $round_id, $paciente_id, $atendimento_id, $ordem_avaliacao);
                        
                        if ($stmt->execute()) {
                            $inseridos++;
                            error_log("✓ Inserido: Paciente $paciente_id com atendimento $atendimento_id");
                        } else {
                            
                            if ($stmt->errno == 1062) {
                                $duplicados++;
                                error_log("⚠ Duplicado (ignorado): Paciente $paciente_id");
                            } else {
                                $erros++;
                                error_log("✗ Erro ao inserir paciente $paciente_id: " . $stmt->error);
                            }
                        }
                    } else {
                        $duplicados++;
                        error_log("⚠ Duplicado (já existia): Paciente $paciente_id");
                    }
                }
            }
            
            error_log("Resumo: Inseridos: $inseridos, Duplicados: $duplicados, Erros: $erros");
            
            if ($inseridos > 0) {
                $_SESSION['pacientes_selecionados'] = $pacientes_selecionados;
                $_SESSION['atendimentos_ids'] = $atendimentos_ids;
                
                if ($duplicados > 0) {
                    $_SESSION['aviso'] = "$duplicados paciente(s) já estavam no round e foram ignorados.";
                }
                
                header("Location: tela5_registros.php");
                exit();
            } else {
                $erro = "Nenhum paciente foi inserido. ";
                if ($duplicados > 0) {
                    $erro .= "$duplicados paciente(s) já estavam no round atual.";
                } else {
                    $erro .= "Erro ao salvar os dados.";
                }
            }
        }
    } else {
        $erro = "Selecione pelo menos um paciente para continuar.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>MultiCare - Selecionar Pacientes</title>
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }

        .header { 
            background: white; 
            padding: 20px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
        }

        .header h1 { color: #667eea;}

        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: #f7fafc; 
        }
        .container { 
            max-width: 100%; 
            margin: 0 auto;
            margin-top: 20px; 
            background: white; 
            padding: 15px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
        }
        .erro-mensagem {
            background: #fed7d7;
            color: #c53030;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #fc8181;
            font-size: 14px;
        }
        .aviso-mensagem {
            background: #fef3c7;
            color: #92400e;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #fbbf24;
            font-size: 14px;
        }
        
        .pacientes-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .paciente-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }
        
        .paciente-card.selected {
            background: #ebf4ff;
            border-left: 4px solid #667eea;
        }
        
        .paciente-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .card-header {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 12px;
        }
        
        .card-checkbox {
            margin-top: 3px;
        }
        
        .checkbox { 
            width: 22px; 
            height: 22px; 
            cursor: pointer;
            accent-color: #667eea;
        }
        
        .card-title {
            flex: 1;
        }
        
        .nome-paciente {
            font-weight: 600;
            color: #1a202c;
            font-size: 16px;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px;
        }
        
        .badge-container {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 5px;
        }
        
        .leito-badge {
            background: #667eea;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        
        .setor-badge {
            background: #48bb78;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        
        .badge-oracle {
            background: #0d47a1;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: normal;
            display: inline-block;
        }
        
        .info-idade {
            background: #48bb78;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
            font-weight: 500;
        }
        
        .info-idade-sem-data {
            background: #a0aec0;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        
        .aniversario { 
            color: #e53e3e; 
            font-size: 20px; 
            display: inline-block;
            animation: pulse 2s infinite;
            margin-left: 5px;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .info-section {
            margin-top: 12px;
            border-top: 1px solid #e2e8f0;
            padding-top: 12px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .info-label {
            width: 90px;
            color: #718096;
            font-weight: 500;
        }
        
        .info-value {
            flex: 1;
            color: #2d3748;
        }
        
        .info-value.full-name {
            font-weight: 500;
        }
        
        .tags-container {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 10px;
        }
        
        .tag {
            background: #edf2f7;
            color: #4a5568;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .tag i {
            font-style: normal;
            color: #718096;
        }
        
        .stats-bar {
            background: #f7fafc;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            gap: 20px;
            border: 1px solid #e2e8f0;
            flex-wrap: wrap;
        }
        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }
        .stat-label {
            color: #718096;
            font-size: 13px;
        }
        .stat-value {
            font-weight: 600;
            color: #2d3748;
            font-size: 16px;
            background: white;
            padding: 2px 10px;
            border-radius: 20px;
            border: 1px solid #cbd5e0;
        }
        .sem-dados {
            text-align: center;
            padding: 40px 20px;
            color: #718096;
            font-style: italic;
            background: #f7fafc;
            border-radius: 8px;
            border: 2px dashed #e2e8f0;
        }
        .sem-dados p {
            margin: 10px 0;
            font-size: 14px;
        }
        .form-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .buttons { 
            display: flex; 
            gap: 10px; 
            justify-content: center; 
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .buttons.buttons-inline {
            justify-content: flex-end;
            margin-top: 0;
            margin-left: auto;
        }
        #formPacientes > .buttons:not(.buttons-inline),
        #formPacientes .pacientes-table + #atendimentos-container + .buttons:not(.buttons-inline) {
            display: none;
        }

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

        .btn-secondary:hover { background: #cbd5e0; }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        .back-btn { 
            margin-bottom: 20px; 
            display: inline-block;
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
        .select-all { 
            margin-bottom: 0; 
            padding: 12px 15px; 
            background: #edf2f7; 
            border-radius: 8px;
            display: flex;
            align-items: center;
            border: 1px solid #cbd5e0;
        }
        .select-all label { 
            margin-left: 15px; 
            font-weight: 600; 
            cursor: pointer;
            color: #2d3748;
            font-size: 15px;
        }
        .debug-link {
            margin-top: 15px;
            text-align: right;
            font-size: 11px;
        }
        .debug-link a {
            color: #718096;
            text-decoration: none;
            padding: 5px 8px;
            background: #edf2f7;
            border-radius: 4px;
            display: inline-block;
        }
        .debug-link a:hover {
            background: #e2e8f0;
            text-decoration: underline;
        }
        .tooltip {
            position: relative;
            display: inline-block;
            cursor: help;
        }
        .tooltip .tooltiptext {
            visibility: hidden;
            width: 180px;
            background-color: #2d3748;
            color: #fff;
            text-align: center;
            border-radius: 5px;
            padding: 5px;
            position: absolute;
            z-index: 100;
            bottom: 125%;
            left: 50%;
            margin-left: -90px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 11px;
            pointer-events: none;
        }
        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }

        /* Esconder tabela em mobile, mostrar cards */
        .table-responsive {
            display: none;
            
        }
        
        /* Media query para desktop - mostrar tabela */
        @media (min-width: 1024px) {
            .pacientes-list {
                display: none;
            }
            .table-responsive {
                display: block;
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                margin-bottom: 20px;
                border-radius: 8px;
            }
            .pacientes-table { 
                width: 100%; 
                border-collapse: collapse; 
                min-width: 600px;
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
                cursor: pointer;
                vertical-align: middle;
            }
            .pacientes-table tbody tr:hover { 
                background: #f7fafc; 
                transition: background 0.2s;
            }
            .pacientes-table tbody tr.selected { 
                background: #ebf4ff; 
                border-left: 1px solid #667eea;
            }
            .compact-data {
                display: flex;
                gap: 6px;
                flex-wrap: wrap;
            }
            .data-item {
                padding: 4px 8px;
                background: #e2e8f0;
                border-radius: 20px;
                font-size: 11px;
                color: #2d3748;
                white-space: nowrap;
                display: inline-flex;
                align-items: center;
                gap: 3px;
            }
        }

        /* Ajustes para telas muito pequenas */
        @media (max-width: 480px) {
            .container {
                padding: 10px;
            }
            
            h1 {
                font-size: 20px;
            }
            
            .nome-paciente {
                font-size: 15px;
            }
            
            .info-row {
                font-size: 13px;
                flex-direction: column;
                margin-bottom: 10px;
            }
            
            .info-label {
                width: 100%;
                margin-bottom: 2px;
                font-size: 12px;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 14px;
                min-width: 120px;
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
                padding: 16px;
            }

            .header h1 {
                font-size: 22px;
                line-height: 1.2;
            }

            .container {
                margin-top: 12px;
            }

            .back-btn {
                width: 100%;
                text-align: center;
                margin-bottom: 15px;
            }

            .form-toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .buttons {
                flex-direction: column;
            }

            .buttons .btn,
            .buttons button {
                width: 100%;
            }
        }

        @media (max-width: 360px) {
            .info-oracle {
                flex-direction: column;
                gap: 5px;
            }
            
            .buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .stats-bar {
                flex-direction: column;
                gap: 8px;
            }
            
            .stat-item {
                justify-content: space-between;
            }
            
            .card-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .card-checkbox {
                align-self: flex-start;
            }
        }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>

    <div class="header">
        <h1>MultiCare - Histórico Multi</h1>
        <div class="user-info">
            <?= $_SESSION['usuario_nome'] ?> | 
            <a href="logout.php" class="logout">Sair</a>
        </div>
    </div>

    <div class="container">
        <h1>👥 Selecione os Pacientes</h1>
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>
        
     
        
        <?php if (isset($erro)): ?>
            <div class="erro-mensagem">
                <?= $erro ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['aviso'])): ?>
            <div class="aviso-mensagem">
                <?= $_SESSION['aviso'] ?>
                <?php unset($_SESSION['aviso']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($pacientes)): ?>
        <div class="stats-bar">
            <div class="stat-item">
                <span class="stat-label">Total:</span>
                <span class="stat-value"><?= count($pacientes) ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Aniversariantes:</span>
                <span class="stat-value"><?= count(array_filter($pacientes, fn($p) => $p['is_aniversario'])) ?></span>
            </div>
        </div>
        <?php endif; ?>
        
        <form method="POST" id="formPacientes">
            <div class="form-toolbar">
                <div class="select-all">
                    <input type="checkbox" id="selectAll" class="checkbox">
                    <label for="selectAll"><strong>Selecionar Todos os Pacientes</strong></label>
                </div>
                <div class="buttons buttons-inline">
                    <a href="tela3_setores.php" class="btn btn-secondary">Voltar</a>
                    <button type="submit" class="btn btn-primary" onclick="return validarSelecao()" <?= empty($pacientes) ? 'disabled' : '' ?>>Confirmar</button>
                </div>
            </div>
            
            <?php if (empty($pacientes)): ?>
                <div class="sem-dados">
                    <p>😕 Nenhum paciente encontrado nos setores selecionados.</p>
                    <p style="font-size: 14px;">Verifique se os setores têm pacientes internados ou tente selecionar outros setores.</p>
                    <p style="margin-top: 20px;">
                        <a href="tela3_setores.php" class="btn btn-secondary">← Voltar para Seleção de Setores</a>
                    </p>
                </div>
            <?php else: ?>
                <!-- VERSÃO MOBILE: Cards com informações verticais -->
                <div class="pacientes-list">
                    <?php foreach($pacientes as $index => $paciente): ?>
                        <div class="paciente-card" onclick="toggleCard(this)" data-index="<?= $index ?>">
                            <div class="card-header">
                                <div class="card-checkbox" onclick="event.stopPropagation();">
                                    <input type="checkbox" 
                                        name="pacientes[]" 
                                        value="<?= $paciente['id'] ?>" 
                                        class="checkbox paciente-checkbox" 
                                        id="paciente<?= $paciente['id'] ?>"
                                        data-atendimento="<?= $paciente['atendimento_id'] ?>"
                                        data-index="<?= $index ?>"
                                        <?= $index < 5 ? 'checked' : '' ?>>
                                </div>
                                <div class="card-title">
                                    <div class="nome-paciente">
                                        <?= htmlspecialchars($paciente['nome_completo']) ?>
                                        <?php if($paciente['is_aniversario']): ?>
                                            <span class="aniversario" title="Aniversariante do dia! 🎉">🎂</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="badge-container">
                                        <span class="leito-badge"><?= htmlspecialchars($paciente['leito']) ?></span>
                                        <span class="setor-badge"><?= htmlspecialchars($paciente['setor_nome']) ?></span>
                                        <span class="badge-oracle">Oracle</span>
                                        
                                        <?php if($paciente['idade'] > 0): ?>
                                            <span class="info-idade tooltip">
                                                <?= $paciente['idade_texto'] ?>
                                                <span class="tooltiptext">
                                                    Data de nascimento: <?= $paciente['data_nascimento_exibicao'] ?>
                                                </span>
                                            </span>
                                        <?php else: ?>
                                            <span class="info-idade-sem-data tooltip">
                                                Idade N/I
                                                <span class="tooltiptext">
                                                    Data original: <?= $paciente['data_nascimento'] ?>
                                                </span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="info-section">
                                <div class="info-row">
                                    <span class="info-label">ID:</span>
                                    <span class="info-value"><?= $paciente['id'] ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">Atendimento:</span>
                                    <span class="info-value"><?= $paciente['atendimento_id'] ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">Nascimento:</span>
                                    <span class="info-value">
                                        <?= $paciente['data_nascimento_exibicao'] ?>
                                        <?php if($paciente['data_nascimento'] != $paciente['data_nascimento_exibicao']): ?>
                                            <span style="color: #718096; font-size: 11px; margin-left: 5px;">
                                                (original: <?= $paciente['data_nascimento'] ?>)
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">Mãe:</span>
                                    <span class="info-value"><?= htmlspecialchars($paciente['nome_mae']) ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">Médico:</span>
                                    <span class="info-value"><?= htmlspecialchars($paciente['medico']) ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">Internação:</span>
                                    <span class="info-value"><?= $paciente['dias_internacao'] ?> dias</span>
                                </div>
                                
                                <?php if (!empty($paciente['especialidade']) && $paciente['especialidade'] != 'Não informada'): ?>
                                <div class="info-row">
                                    <span class="info-label">Especialidade:</span>
                                    <span class="info-value"><?= htmlspecialchars($paciente['especialidade']) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="tags-container">
                                <span class="tag"><i>📋</i> ID: <?= $paciente['id'] ?></span>
                                <span class="tag"><i>📅</i> Internação: <?= $paciente['dias_internacao'] ?>d</span>
                                <span class="tag"><i>🎂</i> Nasc: <?= $paciente['data_nascimento_exibicao'] ?></span>
                                <?php if (!empty($paciente['especialidade']) && $paciente['especialidade'] != 'Não informada'): ?>
                                <span class="tag"><i>🔬</i> <?= htmlspecialchars(substr($paciente['especialidade'], 0, 15)) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- VERSÃO DESKTOP: Tabela original (escondida em mobile) -->
                <div class="table-responsive">
                    <table class="pacientes-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;"></th>
                                <th style="min-width: 200px;">Paciente</th>
                                <th style="min-width: 250px;">Informações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pacientes as $index => $paciente): ?>
                                <tr onclick="toggleRow(this)" data-index="<?= $index ?>">
                                    <td onclick="event.stopPropagation();">
                                        <input type="checkbox" 
                                            name="pacientes[]" 
                                            value="<?= $paciente['id'] ?>" 
                                            class="checkbox paciente-checkbox" 
                                            id="paciente<?= $paciente['id'] ?>"
                                            data-atendimento="<?= $paciente['atendimento_id'] ?>"
                                            data-index="<?= $index ?>"
                                            <?= $index < 5 ? 'checked' : '' ?>>
                                    </td>
                                    <td>
                                        <div class="nome-paciente">
                                            <?= htmlspecialchars(substr($paciente['nome_completo'], 0, 25)) ?><?= strlen($paciente['nome_completo']) > 25 ? '...' : '' ?>
                                            <?php if($paciente['is_aniversario']): ?>
                                                <span class="aniversario" title="Aniversariante do dia! 🎉">🎂</span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size: 11px; color: #718096; margin-top: 3px; display: flex; flex-wrap: wrap; gap: 3px;">
                                            <span class="leito-badge"><?= htmlspecialchars($paciente['leito']) ?></span>
                                            <span class="setor-badge"><?= htmlspecialchars($paciente['setor_sigla']) ?></span>
                                            <span class="badge-oracle">Oracle</span>
                                        </div>
                                        <div style="margin-top: 5px; display: flex; flex-wrap: wrap; gap: 3px;">
                                            <?php if($paciente['idade'] > 0): ?>
                                                <span class="info-idade tooltip">
                                                    <?= $paciente['idade_texto'] ?>
                                                    <span class="tooltiptext">
                                                        Data de nascimento: <?= $paciente['data_nascimento_exibicao'] ?>
                                                    </span>
                                                </span>
                                            <?php else: ?>
                                                <span class="info-idade-sem-data tooltip">
                                                    Idade N/I
                                                    <span class="tooltiptext">
                                                        Data original: <?= $paciente['data_nascimento'] ?>
                                                    </span>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="compact-data">
                                            <span class="data-item tooltip">
                                                <i>📋</i> ID: <?= $paciente['id'] ?>
                                                <span class="tooltiptext">Código do paciente no Oracle</span>
                                            </span>
                                            <span class="data-item">
                                                <i>📅</i> <?= $paciente['dias_internacao'] ?>d
                                            </span>
                                            <span class="data-item tooltip">
                                                <i>🎂</i> <?= $paciente['data_nascimento_exibicao'] ?>
                                                <span class="tooltiptext">
                                                    Data original: <?= $paciente['data_nascimento'] ?>
                                                </span>
                                            </span>
                                            <span class="data-item tooltip">
                                                <i>👩</i> <?= htmlspecialchars(substr($paciente['nome_mae'], 0, 15)) ?><?= strlen($paciente['nome_mae']) > 15 ? '...' : '' ?>
                                                <span class="tooltiptext"><?= htmlspecialchars($paciente['nome_mae']) ?></span>
                                            </span>
                                            <span class="data-item tooltip">
                                                <i>👨‍⚕️</i> <?= htmlspecialchars($paciente['medico_resumido']) ?>
                                                <span class="tooltiptext"><?= htmlspecialchars($paciente['medico']) ?></span>
                                            </span>
                                            <?php if (!empty($paciente['especialidade']) && $paciente['especialidade'] != 'Não informada'): ?>
                                            <span class="data-item">
                                                <i>🔬</i> <?= htmlspecialchars(substr($paciente['especialidade'], 0, 10)) ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div id="atendimentos-container" style="display: none;"></div>
                
                <div class="buttons">
                    <a href="tela3_setores.php" class="btn btn-secondary">← Voltar</a>
                    <button type="submit" class="btn btn-primary" onclick="return validarSelecao()">✓ Confirmar</button>
                </div>

            <?php endif; ?>
        </form>
    </div>

    <script>
        function validarSelecao() {
            const checkboxes = document.querySelectorAll('.paciente-checkbox:checked');
            if (checkboxes.length === 0) {
                alert('Por favor, selecione pelo menos um paciente para continuar.');
                return false;
            }
            return true;
        }

        document.querySelectorAll('.checkbox').forEach(checkbox => {
            checkbox.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });

        function toggleCard(card) {
            const checkbox = card.querySelector('.paciente-checkbox');
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
                card.classList.toggle('selected', checkbox.checked);
            }
        }

        function toggleRow(row) {
            const checkbox = row.querySelector('.paciente-checkbox');
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
                row.classList.toggle('selected', checkbox.checked);
            }
        }

        document.getElementById('formPacientes').addEventListener('submit', function(e) {
            const container = document.getElementById('atendimentos-container');
            container.innerHTML = '';
            
            const checkboxes = document.querySelectorAll('.paciente-checkbox:checked');
            
            checkboxes.forEach(function(checkbox) {
                const atendimentoId = checkbox.getAttribute('data-atendimento');
                const index = checkbox.getAttribute('data-index');
                
                if (atendimentoId) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'atendimentos[]';
                    input.value = atendimentoId;
                    container.appendChild(input);
                    
                    console.log('Adicionando atendimento:', atendimentoId, 'para paciente na posição', index);
                }
            });
            
            if (checkboxes.length === 0) {
                e.preventDefault();
                alert('Por favor, selecione pelo menos um paciente.');
                return false;
            }
            
            console.log('Total de pacientes selecionados:', checkboxes.length);
            console.log('Total de atendimentos:', container.children.length);
            return true;
        });

        document.getElementById('selectAll').addEventListener('change', function(e) {
            // Para cards (mobile)
            const cards = document.querySelectorAll('.paciente-card');
            const cardCheckboxes = document.querySelectorAll('.paciente-card .paciente-checkbox');
            
            cardCheckboxes.forEach((checkbox, index) => {
                checkbox.checked = e.target.checked;
                if (cards[index]) {
                    cards[index].classList.toggle('selected', e.target.checked);
                }
            });
            
            // Para linhas da tabela (desktop)
            const rows = document.querySelectorAll('.pacientes-table tbody tr');
            const rowCheckboxes = document.querySelectorAll('.pacientes-table .paciente-checkbox');
            
            rowCheckboxes.forEach((checkbox, index) => {
                checkbox.checked = e.target.checked;
                if (rows[index]) {
                    rows[index].classList.toggle('selected', e.target.checked);
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Selecionar primeiros 5 por padrão
            const checkboxes = document.querySelectorAll('.paciente-checkbox');
            const cards = document.querySelectorAll('.paciente-card');
            const rows = document.querySelectorAll('.pacientes-table tbody tr');
            
            for(let i = 0; i < Math.min(5, checkboxes.length); i++) {
                checkboxes[i].checked = true;
                if(cards[i]) cards[i].classList.add('selected');
                if(rows[i]) rows[i].classList.add('selected');
            }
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
