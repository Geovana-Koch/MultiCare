<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
redirectIfNotLogged();

$round_paciente_id = $_GET['round_paciente_id'] ?? 0;
$round_id = $_GET['round_id'] ?? 0;

$conn = getConnection();
if (!$conn && $modo_debug) {
    echo "<p style='color: red;'>❌ Erro na conexão com MySQL</p>";
}

$query = "SELECT rp.*, r.id as round_id_real
          FROM round_pacientes rp
          JOIN rounds r ON rp.round_id = r.id
          WHERE rp.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $round_paciente_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $paciente = $result->fetch_assoc();
} else {
    die("Round paciente não encontrado.");
}

$anamnese_query = "SELECT a.*, rp.paciente_id, rp.round_id 
                   FROM anamneses a
                   JOIN round_pacientes rp ON a.round_paciente_id = rp.id
                   WHERE a.round_paciente_id = ?";
$anamnese_stmt = $conn->prepare($anamnese_query);
$anamnese_stmt->bind_param("i", $round_paciente_id);
$anamnese_stmt->execute();
$anamnese_result = $anamnese_stmt->get_result();

if ($anamnese_result->num_rows > 0) {
    $anamnese = $anamnese_result->fetch_assoc();
} else {
    die("Anamnese não encontrada.");
}

$campos_json = [
    'registros_clinicos',
    'dispositivos', 
    'profilaxias',
    'medicamentos_prescritos',
    'exames_bioquimicos',
    'exames_hematologicos',
    'gasometria_arterial',
    'sinais_vitais',
    'observacoes',
    'historico_clinico_estruturado'
];

foreach ($campos_json as $campo) {
    if (!empty($anamnese[$campo])) {
        $decodificado = json_decode($anamnese[$campo], true);
        $anamnese[$campo] = (json_last_error() === JSON_ERROR_NONE) ? $decodificado : [];
    } else {
        $anamnese[$campo] = [];
    }
}

// >>>>>>>>>>>> PEGAR O PERÍODO DA ANAMNESE <<<<<<<<<<<<
$periodo_anamnese = $anamnese['historico_clinico'] ?? 'Últimas 24 horas';

$dias_periodo = obterDiasPorPeriodo($periodo_anamnese);
$data_fim_periodo = new DateTime();
$data_fim_periodo->setTime(23, 59, 59);
$data_inicio_periodo = clone $data_fim_periodo;

if ($dias_periodo < 9999) {
    $data_inicio_periodo->modify("-{$dias_periodo} days");
    $data_inicio_periodo->setTime(0, 0, 0);
} else {
    $data_inicio_periodo = new DateTime('1970-01-01');
}


// Buscar dados do paciente no Oracle com o MESMO período da anamnese
if (!empty($paciente['atendimento_id'])) {
    $dados_oracle = obterDadosCompletosPacienteOracle(
        $paciente['paciente_id'], 
        $paciente['atendimento_id'],
        $periodo_anamnese
    );
    
    if ($dados_oracle) {
        $anamnese['paciente_nome'] = $dados_oracle['NM_PACIENTE'] ?? 'Nome não encontrado';
        $anamnese['leito'] = $dados_oracle['DS_LEITO'] ?? $anamnese['leito'] ?? 'N/I';
        $anamnese['paciente_status'] = $paciente['status'];
        $anamnese['data_criacao'] = $anamnese['data_anamnese'];
        $anamnese['data_atualizacao'] = $anamnese['atualizado_em'];
        
        $anamnese['medico'] = $dados_oracle['MEDICO'] ?? 'N/I';
        $anamnese['dias_internacao'] = $dados_oracle['DIAS_INTERNACAO'] ?? 0;
        $anamnese['diagnostico_principal'] = $dados_oracle['DIAGNOSTICO_PRINCIPAL'] ?? 'Não informado';
    }
    
    // >>>>>>>>>>>> ATUALIZAR DADOS COM O PERÍODO CORRETO <<<<<<<<<<<<
    
    if (empty($anamnese['dispositivos'])) {
        $anamnese['dispositivos'] = obterDispositivosPacienteOracle($paciente['atendimento_id']);
    }
    
    if (empty($anamnese['profilaxias'])) {
        $anamnese['profilaxias'] = obterProfilaxiasPacienteOracleAtualizado($paciente['atendimento_id']);
    }
    
    if (empty($anamnese['medicamentos_prescritos'])) {
        $anamnese['medicamentos_prescritos'] = obterMedicamentosPacienteOracleAtualizado($paciente['atendimento_id']);
    }
    
    if (empty($anamnese['exames_bioquimicos'])) {
        $anamnese['exames_bioquimicos'] = obterExamesBioquimicosPacienteOracle(
            $paciente['atendimento_id'], 
            $periodo_anamnese,
            $data_inicio_periodo,
            $data_fim_periodo
        );
    }
    
    if (empty($anamnese['exames_hematologicos'])) {
        $anamnese['exames_hematologicos'] = obterExamesHematologicosPacienteOracle(
            $paciente['atendimento_id'], 
            $periodo_anamnese,
            $data_inicio_periodo,
            $data_fim_periodo
        );
    }

    if (empty($anamnese['gasometria_arterial'])) {
        $anamnese['gasometria_arterial'] = obterGasometriaArterialPacienteOracle(
            $paciente['atendimento_id'],
            $periodo_anamnese,
            $data_inicio_periodo,
            $data_fim_periodo
        );
    }

    if (empty($anamnese['sinais_vitais'])) {
        $anamnese['sinais_vitais'] = obterSinaisVitaisPacienteOracle(
            $paciente['atendimento_id'],
            $periodo_anamnese,
            $data_inicio_periodo,
            $data_fim_periodo
        );
    }
    
    $registros_clinicos = $anamnese['registros_clinicos'] ?? [];
    $precisa_complementar = empty($registros_clinicos) || 
        (isset($registros_clinicos['Diagnóstico']) && $registros_clinicos['Diagnóstico'] == 'Não informado') ||
        (isset($registros_clinicos['MUC']) && $registros_clinicos['MUC'] == '? ') ||
        (isset($registros_clinicos['MUC']) && $registros_clinicos['MUC'] == 'Não informado');
    
    if ($precisa_complementar) {
        $info_evolucoes = extrairInformacoesEvolucoes($paciente['atendimento_id'], $periodo_anamnese);
        $info_formatadas = formatarInformacoesEvolucoes($info_evolucoes);
        
        $registros_clinicos['Diagnóstico'] = $info_formatadas['Diagnóstico'] ?? ($registros_clinicos['Diagnóstico'] ?? 'Não informado');
        $registros_clinicos['Comorbidade'] = $info_formatadas['Comorbidade'] ?? ($registros_clinicos['Comorbidade'] ?? 'Não informado');
        $registros_clinicos['Alergias'] = $info_formatadas['Alergias'] ?? ($registros_clinicos['Alergias'] ?? 'Não informado');
        $registros_clinicos['MUC'] = $info_formatadas['MUC'] ?? ($registros_clinicos['MUC'] ?? 'Não informado');
        
        $anamnese['registros_clinicos'] = $registros_clinicos;
    }
}

// Buscar dados do paciente no Oracle
if (!empty($paciente['atendimento_id'])) {
    $dados_oracle = obterDadosCompletosPacienteOracle(
        $paciente['paciente_id'], 
        $paciente['atendimento_id'],
        $anamnese['historico_clinico'] ?? 'Últimas 24 horas'
    );
    
    if ($dados_oracle) {
        $anamnese['paciente_nome'] = $dados_oracle['NM_PACIENTE'] ?? 'Nome não encontrado';
        $anamnese['leito'] = $dados_oracle['DS_LEITO'] ?? $anamnese['leito'] ?? 'N/I';
        $anamnese['paciente_status'] = $paciente['status'];
        $anamnese['data_criacao'] = $anamnese['data_anamnese'];
        $anamnese['data_atualizacao'] = $anamnese['atualizado_em'];
        
        $anamnese['medico'] = $dados_oracle['MEDICO'] ?? 'N/I';
        $anamnese['dias_internacao'] = $dados_oracle['DIAS_INTERNACAO'] ?? 0;
        $anamnese['diagnostico_principal'] = $dados_oracle['DIAGNOSTICO_PRINCIPAL'] ?? 'Não informado';
    } else {
        $anamnese['paciente_nome'] = 'Erro ao buscar dados do Oracle (ID: ' . $paciente['paciente_id'] . ')';
        $anamnese['leito'] = 'N/I';
        $anamnese['paciente_status'] = $paciente['status'];
    }
} else {
    $anamnese['paciente_nome'] = 'Paciente ID: ' . $paciente['paciente_id'];
    $anamnese['leito'] = 'N/I';
    $anamnese['paciente_status'] = $paciente['status'];
}

$timeline = $anamnese['historico_clinico_estruturado'] ?? [];

function calcularVariacaoExame($valor_atual, $valor_anterior) {
    if (!is_numeric(str_replace(',', '.', $valor_atual)) || !is_numeric(str_replace(',', '.', $valor_anterior))) {
        return ['seta' => '→', 'classe' => 'estavel', 'percentual' => ''];
    }
    
    $atual = floatval(str_replace(',', '.', $valor_atual));
    $anterior = floatval(str_replace(',', '.', $valor_anterior));
    
    if ($anterior == 0) return ['seta' => '→', 'classe' => 'estavel', 'percentual' => ''];
    
    $perc = (($atual - $anterior) / $anterior) * 100;
    
    if ($atual > $anterior) {
        return [
            'seta' => '↑', 
            'classe' => 'subir',
            'percentual' => sprintf(' (%.1f%%)', abs($perc))
        ];
    } elseif ($atual < $anterior) {
        return [
            'seta' => '↓', 
            'classe' => 'descer',
            'percentual' => sprintf(' (%.1f%%)', abs($perc))
        ];
    }
    
    return ['seta' => '→', 'classe' => 'estavel', 'percentual' => ''];
}

function renderizarPainelResultadosConsulta($titulo, $painel, $observacao = '', $mensagem_vazia = '', $descricao = '') {
    $quantidade_campos = count($painel['campos'] ?? []);
    $tem_dados = !empty($painel['datas']) && !empty($painel['campos']) && !empty($painel['resultados']);

    if ($quantidade_campos <= 1 || !$tem_dados) {
        return;
    }

    ?>
    <div class="section">
        <h2><?= htmlspecialchars($titulo) ?></h2>
        <?php if ($descricao !== ''): ?>
            <p class="painel-descricao"><?= htmlspecialchars($descricao) ?></p>
        <?php endif; ?>

        <?php if ($tem_dados): ?>
            <div class="painel-tabela-wrapper">
                <table class="painel-tabela">
                    <thead>
                        <tr>
                            <th>Parâmetro</th>
                            <?php foreach ($painel['datas'] as $data_coluna): ?>
                                <th><?= htmlspecialchars($data_coluna) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($painel['campos'] as $campo): ?>
                            <tr>
                                <td class="painel-parametro"><?= htmlspecialchars($campo) ?></td>
                                <?php foreach ($painel['datas'] as $data_coluna): ?>
                                    <?php
                                    $celula = $painel['resultados'][$campo][$data_coluna] ?? null;
                                    $valor = trim((string) ($celula['valor'] ?? ''));
                                    $unidade = trim((string) ($celula['unidade'] ?? ''));
                                    $referencia = trim((string) ($celula['ref'] ?? ''));
                                    $classe_cor = '';

                                    if ($valor !== '' && $valor !== 'Não informado' && $valor !== 'NÃO PRESCRITO' && $referencia !== '') {
                                        $classe_cor = verificarExameNormal($valor, $referencia) ? 'valor-normal' : 'valor-anormal';
                                    }
                                    ?>
                                    <td>
                                        <?php if ($celula): ?>
                                            <div class="<?= $classe_cor ?>">
                                                <?= htmlspecialchars($valor !== '' ? $valor : '—') ?>
                                                <?php if ($unidade !== ''): ?>
                                                    <span class="painel-unidade"><?= htmlspecialchars($unidade) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($referencia !== ''): ?>
                                                <small class="painel-ref">VR: <?= htmlspecialchars($referencia) ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($celula['data_coleta']) && $celula['data_coleta'] !== 'N/I'): ?>
                                                <small class="painel-ref">Coleta: <?= htmlspecialchars($celula['data_coleta']) ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="painel-vazio">—</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($observacao !== ''): ?>
            <div class="observacao-item">
                <h4>Observações sobre <?= htmlspecialchars($titulo) ?>:</h4>
                <?= nl2br(htmlspecialchars($observacao)) ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function renderizarExameConsulta($exame, $dados_exame) {
    if (!is_array($dados_exame)) {
        return;
    }

    if (($dados_exame['tipo'] ?? '') === 'painel') {
        ?>
        <div style="margin-bottom: 18px;">
            <strong style="display: block; margin-bottom: 10px; color: #4a5568; font-size: 16px;"><?= htmlspecialchars($exame) ?></strong>
            <div class="painel-tabela-wrapper">
                <table class="painel-tabela">
                    <thead>
                        <tr>
                            <th>ParÃ¢metro</th>
                            <?php foreach (($dados_exame['datas'] ?? []) as $data_coluna): ?>
                                <th><?= htmlspecialchars($data_coluna) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($dados_exame['campos'] ?? []) as $campo): ?>
                            <tr>
                                <td class="painel-parametro"><?= htmlspecialchars($campo) ?></td>
                                <?php foreach (($dados_exame['datas'] ?? []) as $data_coluna): ?>
                                    <?php
                                    $celula = $dados_exame['resultados'][$campo][$data_coluna] ?? null;
                                    $valor = trim((string) ($celula['valor'] ?? ''));
                                    $unidade = trim((string) ($celula['unidade'] ?? ''));
                                    $referencia = trim((string) ($celula['ref'] ?? ''));
                                    $classe_cor = '';

                                    if ($valor !== '' && $referencia !== '') {
                                        $classe_cor = verificarExameNormal($valor, $referencia) ? 'valor-normal' : 'valor-anormal';
                                    }
                                    ?>
                                    <td>
                                        <?php if ($celula): ?>
                                            <div class="<?= $classe_cor ?>">
                                                <?= htmlspecialchars($valor !== '' ? $valor : 'â€”') ?>
                                                <?php if ($unidade !== ''): ?>
                                                    <span class="painel-unidade"><?= htmlspecialchars($unidade) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($referencia !== ''): ?>
                                                <small class="painel-ref">VR: <?= htmlspecialchars($referencia) ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($celula['data_coleta']) && $celula['data_coleta'] !== 'N/I'): ?>
                                                <small class="painel-ref">Coleta: <?= htmlspecialchars($celula['data_coleta']) ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="painel-vazio">â€”</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        return;
    }

    if (!isset($dados_exame['valor'])) {
        return;
    }

    $tem_valor = trim((string) $dados_exame['valor']) !== '';
    $valor_exibir = $tem_valor ? $dados_exame['valor'] : 'NÃ£o realizado';
    $unidade_exibir = !empty($dados_exame['unidade']) ? $dados_exame['unidade'] : '';
    $classe_cor = '';

    if ($tem_valor && !empty($dados_exame['ref']) &&
        $dados_exame['valor'] !== 'NÃ£o realizado' &&
        $dados_exame['ref'] !== 'N/A') {
        $classe_cor = verificarExameNormal($dados_exame['valor'], $dados_exame['ref']) ? 'valor-normal' : 'valor-anormal';
    }
    ?>
    <div class="exame-result">
        <span>
            <?= htmlspecialchars($exame) ?>
            <?php if (!empty($dados_exame['data_liberacao'])): ?>
                <span class="data-coleta">
                    Liberado: <?= htmlspecialchars($dados_exame['data_liberacao']) ?>
                    <?php if (!empty($dados_exame['data_coleta']) && $dados_exame['data_coleta'] != 'N/I'): ?>
                        <br><small style="color: #718096;">Coleta: <?= htmlspecialchars($dados_exame['data_coleta']) ?></small>
                    <?php endif; ?>
                </span>
            <?php elseif (!empty($dados_exame['data_coleta'])): ?>
                <span class="data-coleta">
                    Coleta: <?= htmlspecialchars($dados_exame['data_coleta']) ?>
                </span>
            <?php elseif (!empty($dados_exame['data'])): ?>
                <span class="data-coleta">
                    (<?= date('d/m/Y', strtotime($dados_exame['data'])) ?>)
                </span>
            <?php endif; ?>
        </span>
        <span class="<?= $classe_cor ?>">
            <?= htmlspecialchars($valor_exibir) ?> <?= htmlspecialchars($unidade_exibir) ?>
            <?php if (!empty($dados_exame['ref'])): ?>
                <small>(VR: <?= htmlspecialchars($dados_exame['ref']) ?>)</small>
            <?php endif; ?>
        </span>
    </div>
    <?php if (!empty($dados_exame['historico']) && is_array($dados_exame['historico'])): ?>
        <div class="historico-comparativo">
            <details>
                <summary style="cursor: pointer; color: #667eea;">Ver histÃ³rico de valores</summary>
                <div style="margin-top: 5px; padding: 5px; background: #f7fafc;">
                    <?php foreach($dados_exame['historico'] as $hist): ?>
                        <div style="font-size: 11px; padding: 2px 0; border-bottom: 1px dashed #e2e8f0;">
                            <span style="font-weight: bold;"><?= htmlspecialchars($hist['data_liberacao'] ?? $hist['data_coleta'] ?? 'Data desconhecida') ?>:</span>
                            <span class="<?= ($hist['status'] ?? '') == 'anormal' ? 'valor-anormal' : 'valor-normal' ?>">
                                <?= htmlspecialchars($hist['valor'] ?? '') ?> <?= htmlspecialchars($unidade_exibir) ?>
                            </span>
                            <?php if (!empty($hist['ref'])): ?>
                                <small>(VR: <?= htmlspecialchars($hist['ref']) ?>)</small>
                            <?php endif; ?>
                            <?php if (!empty($hist['data_coleta']) && $hist['data_coleta'] != 'N/I' && isset($hist['data_liberacao'])): ?>
                                <br><small style="color: #718096;">Coleta: <?= htmlspecialchars($hist['data_coleta']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>
    <?php endif; ?>
    <?php
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Consultar Anamnese</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: #f7fafc; 
        }
        .header { 
            background: white; 
            padding: 20px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            position: sticky; 
            top: 0; 
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { 
            color: #667eea; 
            margin: 0;
        }
        .user-info { 
            color: #718096;
            font-size: 14px;
        }
        .user-info a {
            color: #667eea;
            text-decoration: none;
            margin-left: 10px;
        }
        .user-info a:hover {
            text-decoration: underline;
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 30px;
        }
        .paciente-info { 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .info-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 15px; 
            margin-top: 15px;
        }
        .info-item { 
            padding: 10px; 
            background: #edf2f7; 
            border-radius: 5px;
        }
        .info-oracle {
            background: #e3f2fd;
            color: #0d47a1;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }
        .periodo-info {
            background: #e6fffa;
            color: #234e52;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid #319795;
            font-weight: bold;
            font-size: 16px;
        }
        .periodo-datas {
            display: block;
            font-size: 14px;
            margin-top: 8px;
            color: #2c7a7b;
            font-weight: normal;
            background: #f0fff4;
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #c6f6d5;
        }
        .section { 
            background: white; 
            padding: 25px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .section h2 { 
            color: #667eea; 
            margin-bottom: 20px; 
            border-bottom: 2px solid #e2e8f0; 
            padding-bottom: 10px;
        }

        /* =============== TIMELINE EM ACORDEÃO =============== */
        .timeline-container {
            margin-top: 20px;
        }

        .timeline-date-item {
            background: #edf2f7;
            border-radius: 8px;
            margin-bottom: 10px;
            border: 1px solid #cbd5e0;
            overflow: hidden;
            transition: all 0.2s;
        }

        .timeline-date-header {
            padding: 15px 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: bold;
            color: #2d3748;
            background: #e2e8f0;
            transition: background 0.2s;
        }

        .timeline-date-header:hover {
            background: #cbd5e0;
        }

        .timeline-date-header .date-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .timeline-date-header .date {
            font-size: 16px;
            color: #1a202c;
        }

        .timeline-date-header .badge-count {
            background: #667eea;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .timeline-date-header .arrow {
            font-size: 20px;
            color: #4a5568;
            transition: transform 0.3s;
        }

        .timeline-date-header.active .arrow {
            transform: rotate(180deg);
        }

        .timeline-date-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
            background: white;
        }

        .timeline-date-content.show {
            max-height: 600px;
            overflow-y: auto;
            transition: max-height 0.5s ease-in;
        }

        .timeline-items-wrapper {
            padding: 15px;
            max-height: 100%;
        }

        .timeline-item {
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid;
            border-radius: 0 8px 8px 0;
            background: #f7fafc;
            position: relative;
            break-inside: avoid;
        }

        .timeline-date-content.show::-webkit-scrollbar {
            width: 8px;
        }

        .timeline-date-content.show::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .timeline-date-content.show::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 4px;
        }

        .timeline-date-content.show::-webkit-scrollbar-thumb:hover {
            background: #5a67d8;
        }

        .timeline-date-content.show {
            scrollbar-width: thin;
            scrollbar-color: #667eea #f1f1f1;
        }

        .timeline-item:last-child {
            margin-bottom: 0;
        }

        .timeline-time {
            font-size: 12px;
            color: #718096;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .timeline-content {
            color: #2d3748;
        }

        .medicacao-suspensa {
            border-left-color: #fc8181;
            background: #fff5f5;
        }
        .medicacao-suspensa .medicamento {
            text-decoration: line-through;
            color: #c53030;
            font-weight: bold;
        }

        .alteracao-laboratorial {
            border-left-color: #ecc94b;
            background: #fefcbf;
        }
        .alteracao-laboratorial .valor-alterado {
            color: #c05621;
            font-weight: bold;
        }

        .nova-prescricao {
            border-left-color: #38b2ac;
            background: #e6fffa;
        }
        .nova-prescricao .medicamento-novo {
            color: #2c7a7b;
            font-weight: bold;
        }

        .dispositivo-ativo {
            border-left-color: #48bb78;
            background: #f0fff4;
        }
        .dispositivo-ativo .dispositivo-ativo-badge {
            color: #276749;
            font-weight: bold;
            margin-right: 10px;
        }
        .dispositivo-insercao {
            border-left-color: #3182ce;
            background: #ebf8ff;
        }
        .dispositivo-insercao .dispositivo-inserido {
            color: #2b6cb0;
            font-weight: bold;
            margin-right: 10px;
        }
        .dispositivo-remocao {
            border-left-color: #e53e3e;
            background: #fff5f5;
        }
        .dispositivo-remocao .dispositivo-removido {
            color: #c53030;
            font-weight: bold;
            margin-right: 10px;
        }

        .evolucao {
            border-left-color: #9f7aea;
            background: #e9d8fd;
            margin-bottom: 15px;
            padding: 15px;
            border-radius: 0 8px 8px 0;
            font-size: 14px;
            line-height: 1.5;
        }

        .evolucao .timeline-time {
            font-size: 12px;
            color: #6b46c1;
            margin-bottom: 8px;
            font-weight: bold;
            background: #d6bcfa;
            display: inline-block;
            padding: 3px 10px;
            border-radius: 15px;
        }

        .btn-ver-mais {
            background: none;
            border: 1px solid #9f7aea;
            color: #6b46c1;
            padding: 5px 12px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            margin: 10px 0;
            transition: all 0.3s;
            display: inline-block;
            font-weight: 500;
        }

        .btn-ver-mais:hover {
            background: #9f7aea;
            color: white;
        }

        .btn-ver-mais.ativo {
            background: #9f7aea;
            color: white;
        }

        .evolucao-completo {
            color: #2d3748;
            background: #faf5ff;
            padding: 15px;
            border-radius: 5px;
            border-left: 3px solid #9f7aea;
            margin-top: 10px;
            margin-bottom: 10px;
            white-space: pre-line;
            max-height: 400px;
            overflow-y: auto;
            font-size: 13px;
            line-height: 1.6;
        }

        .evolucao-resumo {
            color: #2d3748;
            margin-bottom: 10px;
            white-space: pre-line;
        }

        .evolucao p {
            margin: 8px 0;
            line-height: 1.5;
        }

        .evolucao .medico {
            font-size: 12px;
            color: #6b46c1;
            margin-top: 15px;
            font-style: italic;
            border-top: 1px dashed #b794f4;
            padding-top: 10px;
        }

        .evolucao .timeline-content {
            white-space: normal;
        }

        .evolucao-completo::-webkit-scrollbar {
            width: 6px;
        }

        .evolucao-completo::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .evolucao-completo::-webkit-scrollbar-thumb {
            background: #9f7aea;
            border-radius: 3px;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 10px;
        }
        .badge-recente {
            background: #c6f6d5;
            color: #276749;
        }
        .badge-suspenso {
            background: #fed7d7;
            color: #c53030;
        }
        .badge-info {
            background: #e6f7ff;
            color: #0050b3;
            border: 1px solid #91d5ff;
        }
        .badge-anterior {
            background: #fed7d7;
            color: #c53030;
        }
        .badge-periodo {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            background: #e2e8f0;
            color: #4a5568;
            margin-left: 10px;
        }

        .badge-aniversario {
            display: inline-block;
            background: #fbbf24;
            color: #92400e;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: bold;
            margin-left: 15px;
            animation: pulse 2s infinite;
            box-shadow: 0 2px 10px rgba(251, 191, 36, 0.3);
        }

        .aniversario-icon {
            display: inline-block;
            font-size: 24px;
            margin-right: 8px;
            animation: bounce 1s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .valor-anterior-comparacao {
            background: #f7fafc;
            padding: 8px;
            border-radius: 5px;
            margin-top: 5px;
            font-size: 12px;
            border-left: 2px solid #cbd5e0;
        }

        .subir { color: #e53e3e; }
        .descer { color: #38a169; }
        .estavel { color: #718096; }

        .tooltip {
            position: relative;
            display: inline-block;
            cursor: help;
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

        .observacao { 
            margin-top: 20px; 
            padding-top: 20px; 
            border-top: 1px solid #e2e8f0;
        }
        .observacao-item { 
            background: #f0fff4;
            border-left: 4px solid #38a169;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }
        .observacao-item h4 {
            color: #276749;
            margin-bottom: 10px;
        }
        textarea { 
            width: 100%; 
            padding: 15px; 
            border: 2px solid #e2e8f0; 
            border-radius: 5px; 
            margin-top: 10px; 
            font-family: Arial, sans-serif;
            resize: vertical;
            font-size: 14px;
        }
        textarea:focus {
            border-color: #667eea;
            outline: none;
        }
        .painel-descricao {
            color: #4a5568;
            margin-top: -10px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .painel-tabela-wrapper {
            overflow-x: auto;
            margin-bottom: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        .painel-tabela {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
            background: white;
        }
        .painel-tabela th,
        .painel-tabela td {
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #edf2f7;
            padding: 10px 12px;
            text-align: left;
            vertical-align: top;
            font-size: 13px;
        }
        .painel-tabela th {
            background: #f8fafc;
            color: #2d3748;
            font-weight: 700;
        }
        .painel-parametro {
            background: #f8fafc;
            font-weight: 600;
            min-width: 180px;
        }
        .painel-unidade {
            color: #718096;
            font-size: 12px;
        }
        .painel-ref {
            display: block;
            color: #718096;
            margin-top: 4px;
            font-size: 11px;
        }
        .painel-vazio {
            color: #a0aec0;
        }
        .exame-result { 
            padding: 16px 0; 
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.3s;
        }
        .exame-result:hover {
            background: #f7fafc;
        }
        .exame-result:last-child {
            border-bottom: none;
        }
        .exame-tabela {
            display: grid;
            grid-template-columns: minmax(230px, 1.1fr) minmax(0, 2fr);
            gap: 18px;
            align-items: start;
            padding: 0 12px;
        }
        .exame-identificacao {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }
        .exame-nome {
            font-size: 16px;
            font-weight: bold;
            color: #2d3748;
        }
        .exame-meta {
            font-size: 12px;
            color: #718096;
            line-height: 1.5;
        }
        .exame-colunas {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: minmax(160px, 1fr);
            gap: 12px;
            overflow-x: auto;
            padding-bottom: 4px;
        }
        .exame-coluna {
            min-width: 0;
        }
        .exame-coluna-data {
            text-align: center;
            color: #3182ce;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 8px;
        }
        .exame-coluna-valor {
            display: block;
            text-align: center;
            min-height: 74px;
            padding: 12px 10px;
            border-radius: 6px;
            line-height: 1.35;
        }
        .exame-coluna-valor small {
            display: block;
            margin-top: 4px;
            font-size: 12px;
        }
        .valor-normal { 
            color: #276749; 
            font-weight: bold; 
            background: #f0fff4;
            padding: 2px 8px;
            border-radius: 3px;
        }
        .valor-neutro {
            color: #4a5568;
            font-weight: bold;
            background: #edf2f7;
            padding: 2px 8px;
            border-radius: 3px;
        }
        .valor-anormal { 
            color: #c53030; 
            font-weight: bold;
            background: #fff5f5;
            padding: 2px 8px;
            border-radius: 3px;
        }
        .med-list { 
            padding: 10px; 
            background: #f7fafc; 
            border-radius: 5px; 
            margin: 5px 0;
            border-left: 3px solid #667eea;
            transition: all 0.2s;
        }
        .med-list:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }
        .med-list .medicamento-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .med-list .medicamento-nome {
            font-weight: 500;
            color: #2d3748;
        }
        .med-list .medicamento-data {
            font-size: 11px;
            color: #718096;
            background: #e2e8f0;
            padding: 2px 8px;
            border-radius: 12px;
        }
        .buttons { 
            display: flex; 
            gap: 10px; 
            justify-content: center; 
            margin-top: 30px; 
            position: sticky; 
            bottom: 20px; 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            z-index: 90;
        }
        .btn { 
            padding: 12px 30px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 16px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { 
            background: #667eea; 
            color: white; 
        }
        .btn-primary:hover { background: #5a67d8; }
        .btn-secondary { 
            background: #e2e8f0; 
            color: #4a5568; 
        }
        .btn-secondary:hover { background: #cbd5e0; }
        .error { 
            background: #fed7d7; 
            color: #c53030; 
            padding: 15px; 
            border-radius: 5px; 
            margin-bottom: 20px;
        }
        .data-coleta {
            font-size: 12px;
            color: #718096;
            margin-left: 10px;
        }
        .sem-dados {
            padding: 30px;
            text-align: center;
            color: #718096;
            font-style: italic;
            background: #f7fafc;
            border-radius: 5px;
            border: 2px dashed #e2e8f0;
        }
        .contador-info {
            font-size: 12px;
            color: #718096;
            margin-top: 10px;
            text-align: right;
        }
        .historico-comparativo {
            font-size: 11px;
            color: #718096;
            margin-top: 5px;
            padding: 3px 0;
        }
        @media (max-width: 900px) {
            .exame-tabela {
                grid-template-columns: 1fr;
            }
        }
        .historico-exames {
            margin-top: 10px;
            padding: 10px;
            background: #f7fafc;
            border-radius: 5px;
        }
        .historico-exames details {
            cursor: pointer;
        }
        .historico-exames summary {
            color: #667eea;
            font-size: 12px;
            font-weight: bold;
        }
        .historico-exames-item {
            font-size: 11px;
            padding: 3px 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        .metadata {
            font-size: 12px;
            color: #718096;
            margin-top: 10px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
        .badge-oracle {
            background: #0d47a1;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            display: inline-block;
            margin-left: 10px;
        }
        .diagnostico-box {
            margin-top: 15px;
            padding: 15px;
            background: #e6f7ff;
            border-left: 4px solid #1890ff;
            border-radius: 5px;
        }

        .profilaxias-container {
            max-height: 300px;
            overflow-y: auto;
            padding-right: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            background: #f8fafc;
        }

        .profilaxias-container::-webkit-scrollbar {
            width: 8px;
        }

        .profilaxias-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .profilaxias-container::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 4px;
        }

        .profilaxias-container::-webkit-scrollbar-thumb:hover {
            background: #5a67d8;
        }

        .profilaxias-container {
            scrollbar-width: thin;
            scrollbar-color: #667eea #f1f1f1;
        }

        .profilaxia-categoria {
            margin-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 15px;
        }

        .profilaxia-categoria:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .profilaxia-categoria h3 {
            color: #4a5568;
            font-size: 16px;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 2px solid #667eea;
            position: sticky;
            top: 0;
            background: #f8fafc;
            z-index: 10;
            padding: 10px 0;
        }

        .profilaxia-count {
            background: #667eea;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            margin-left: 10px;
        }

        .timeline-items-wrapper::-webkit-scrollbar {
            width: 6px;
        }

        .timeline-items-wrapper::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .timeline-items-wrapper::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 3px;
        }

        .timeline-items-wrapper::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }

        .categoria-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 10px;
        }

        .categoria-ibp { background: #c6f6d5; color: #22543d; }
        .categoria-tev { background: #fed7d7; color: #742a2a; }
        .categoria-cornea { background: #feebc8; color: #744210; }
        .categoria-antibiotico { background: #bee3f8; color: #2c5282; }
        .categoria-analgesia { background: #fbb6ce; color: #702459; }
        .categoria-diuretico { background: #faf089; color: #744210; }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>
    <div class="header">
        <h1>Consulta de Anamnese</h1>
        <div class="user-info">
            <?= $_SESSION['usuario_nome'] ?> | 
            <a href="logout.php" class="logout">Sair</a>
        </div>
    </div>

    <div class="container">
        <div class="paciente-info">
            <h2>
                <?= htmlspecialchars($anamnese['paciente_nome'] ?? 'Paciente') ?>
                <span class="badge-oracle">Dados Oracle</span>
            </h2>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Leito:</strong> <?= htmlspecialchars($anamnese['leito'] ?? 'Não informado') ?>
                </div>
                <div class="info-item">
                    <strong>Status:</strong> <?= htmlspecialchars($anamnese['paciente_status'] ?? 'Não informado') ?>
                </div>
                <div class="info-item">
                    <strong>Criada em:</strong> <?= formatarData($anamnese['data_criacao'] ?? '') ?>
                </div>
                <?php if (!empty($anamnese['data_atualizacao'])): ?>
                <div class="info-item">
                    <strong>Atualizada em:</strong> <?= formatarData($anamnese['data_atualizacao']) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($anamnese['medico'])): ?>
                <div class="info-item">
                    <strong>Médico:</strong> <?= htmlspecialchars($anamnese['medico']) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($anamnese['dias_internacao'])): ?>
                <div class="info-item">
                    <strong>Internação:</strong> <?= $anamnese['dias_internacao'] ?> dias
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($anamnese['diagnostico_principal']) && $anamnese['diagnostico_principal'] != 'Não informado'): ?>
            <div class="diagnostico-box">
                <strong>Diagnóstico Principal:</strong> <?= htmlspecialchars($anamnese['diagnostico_principal']) ?>
            </div>
            <?php endif; ?>
        </div>
        

        <!-- Registros Clínicos -->
        <?php if (!empty($anamnese['registros_clinicos'])): ?>
        <div class="section">
            <h2>Registros Clínicos</h2>
            
            <?php
            $registros = $anamnese['registros_clinicos'];
            if (!is_array($registros)) {
                $registros = [];
            }
            ?>
            
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #667eea;">
                    <strong style="color: #4a5568; font-size: 14px;">📋 Diagnóstico:</strong>
                    <div style="margin-top: 8px; color: #2d3748;">
                        <?= nl2br(htmlspecialchars($registros['Diagnóstico'] ?? 'Não informado')) ?>
                    </div>
                </div>
                
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #48bb78;">
                    <strong style="color: #4a5568; font-size: 14px;">🏥 Comorbidades:</strong>
                    <div style="margin-top: 8px; color: #2d3748;">
                        <?= nl2br(htmlspecialchars($registros['Comorbidade'] ?? 'Não informado')) ?>
                    </div>
                </div>
                
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #f56565;">
                    <strong style="color: #4a5568; font-size: 14px;">⚠️ Alergias:</strong>
                    <div style="margin-top: 8px; color: #2d3748;">
                        <?= nl2br(htmlspecialchars($registros['Alergias'] ?? 'Não informado')) ?>
                    </div>
                </div>
                
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #9f7aea;">
                    <strong style="color: #4a5568; font-size: 14px;">💊 MUC (Medicamentos de Uso Contínuo):</strong>
                    <div style="margin-top: 8px; color: #2d3748;">
                        <?= nl2br(htmlspecialchars($registros['MUC'] ?? 'Não informado')) ?>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($anamnese['observacoes']['alergias'])): ?>
            <div class="observacao-item">
                <h4>Observações sobre Alergias:</h4>
                <?= nl2br(htmlspecialchars($anamnese['observacoes']['alergias'])) ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php
        renderizarPainelResultadosConsulta(
            'Sinais Vitais',
            $anamnese['sinais_vitais'] ?? [],
            $anamnese['observacoes']['sinais_vitais'] ?? '',
            'Nenhum sinal vital encontrado para o atendimento.',
            'Janela baseada na visão dos últimos sinais vitais e glicemia prescrita.'
        );
        ?>

        <!-- Dispositivos -->
        <?php if (!empty($anamnese['dispositivos'])): ?>
        <div class="section">
            <h2>Dispositivos</h2>
            <?php foreach($anamnese['dispositivos'] as $dispositivo => $dias): ?>
                <div class="med-list">
                    <strong><?= htmlspecialchars($dispositivo) ?>:</strong> 
                    <?= htmlspecialchars($dias) ?>
                </div>
            <?php endforeach; ?>
            
            <?php if (!empty($anamnese['observacoes']['dispositivos'])): ?>
            <div class="observacao-item">
                <h4>Observações sobre Dispositivos:</h4>
                <?= nl2br(htmlspecialchars($anamnese['observacoes']['dispositivos'])) ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Profilaxias -->
        <div class="section">
            <h2>Profilaxias</h2>
            <?php if (!empty($anamnese['profilaxias'])): ?>
                <?php 
                $ordem_profilaxias = [
                    'Úlcera de Estresse (IBP)',
                    'TEV (Anticoagulante)',
                    'Lesão de Córnea',
                    'Antibióticos',
                    'Analgesia',
                    'Diuréticos'
                ];
                
                $profilaxias = is_array($anamnese['profilaxias']) ? $anamnese['profilaxias'] : [];
                ?>
                
                <?php foreach ($ordem_profilaxias as $tipo): ?>
                    <?php if (isset($profilaxias[$tipo]) && !empty($profilaxias[$tipo])): ?>
                        <div style="margin-bottom: 20px;">
                            <strong style="display: block; margin-bottom: 10px; color: #4a5568; font-size: 16px;">
                                <?= htmlspecialchars($tipo) ?>:
                            </strong>
                            
                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                <?php 
                                $medicamentos = $profilaxias[$tipo];
                                
                                if (is_array($medicamentos)): 
                                    foreach ($medicamentos as $medicamento): 
                                        if (is_array($medicamento) && isset($medicamento['descricao'])): 
                                            if ($medicamento['descricao'] === 'Não prescrita'): ?>
                                                <div class="med-list" style="background: #f0f0f0; color: #718096;">
                                                    <em>Não prescrita</em>
                                                </div>
                                            <?php else: ?>
                                                <div class="med-list" style="display: flex; align-items: center; gap: 10px;">
                                                    <span style="color: #667eea; font-size: 16px;">•</span>
                                                    <span style="flex: 1;"><?= htmlspecialchars($medicamento['descricao']) ?></span>
                                                    <?php if (!empty($medicamento['data_inicio'])): ?>
                                                        <span style="font-size: 11px; color: #718096; background: #e2e8f0; padding: 2px 8px; border-radius: 12px;">
                                                            Início: <?= htmlspecialchars($medicamento['data_inicio']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; 
                                        elseif (is_string($medicamento)): 
                                            if ($medicamento === 'Não prescrita'): ?>
                                                <div class="med-list" style="background: #f0f0f0; color: #718096;">
                                                    <em>Não prescrita</em>
                                                </div>
                                            <?php else: ?>
                                                <div class="med-list" style="display: flex; align-items: center; gap: 10px;">
                                                    <span style="color: #667eea; font-size: 16px;">•</span>
                                                    <span><?= htmlspecialchars($medicamento) ?></span>
                                                </div>
                                            <?php endif; 
                                        endif; 
                                    endforeach; 
                                elseif (is_string($medicamentos)): 
                                    if ($medicamentos === 'Não prescrita'): ?>
                                        <div class="med-list" style="background: #f0f0f0; color: #718096;">
                                            <em>Não prescrita</em>
                                        </div>
                                    <?php else: ?>
                                        <div class="med-list" style="display: flex; align-items: center; gap: 10px;">
                                            <span style="color: #667eea; font-size: 16px;">•</span>
                                            <span><?= htmlspecialchars($medicamentos) ?></span>
                                        </div>
                                    <?php endif; 
                                endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="sem-dados">Nenhuma profilaxia registrada.</p>
            <?php endif; ?>
            
            <?php if (!empty($anamnese['observacoes']['profilaxias'])): ?>
            <div class="observacao-item">
                <h4>Observações sobre Profilaxias:</h4>
                <?= nl2br(htmlspecialchars($anamnese['observacoes']['profilaxias'])) ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Medicamentos -->
        <div class="section">
            <h2>Medicamentos Prescritos</h2>
            <?php if (!empty($anamnese['medicamentos_prescritos'])): ?>
                <?php 
                $medicamentos = is_array($anamnese['medicamentos_prescritos']) ? $anamnese['medicamentos_prescritos'] : [];
                $ordem = ['Medidas DM', 'Nutrição', 'Outros'];
                ?>
                
                <?php foreach ($ordem as $classe): ?>
                    <?php if (isset($medicamentos[$classe]) && !empty($medicamentos[$classe])): ?>
                        <div style="margin-bottom: 20px;">
                            <strong style="display: block; margin-bottom: 10px; color: #4a5568; font-size: 16px;">
                                <?= htmlspecialchars($classe) ?>:
                            </strong>
                            
                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                <?php 
                                $lista_meds = $medicamentos[$classe];
                                if (!is_array($lista_meds)) {
                                    $lista_meds = [$lista_meds];
                                }
                                
                                foreach ($lista_meds as $med): 
                                    if (is_string($med) && strlen(trim($med)) > 1): 
                                ?>
                                    <div class="med-list" style="display: flex; align-items: center; gap: 10px;">
                                        <span style="color: #667eea; font-size: 16px;">•</span>
                                        <span><?= htmlspecialchars($med) ?></span>
                                    </div>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="sem-dados">Nenhum medicamento registrado.</p>
            <?php endif; ?>
            
            <?php if (!empty($anamnese['observacoes']['medicamentos'])): ?>
            <div class="observacao-item">
                <h4>Observações sobre Medicamentos:</h4>
                <?= nl2br(htmlspecialchars($anamnese['observacoes']['medicamentos'])) ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Exames Bioquímicos -->
        <?php if (!empty($anamnese['exames_bioquimicos'])): ?>
        <div class="section">
            <h2>Exames Bioquímicos</h2>
            <?php foreach($anamnese['exames_bioquimicos'] as $exame => $dados_exame): 
                renderizarExameConsulta($exame, $dados_exame);
                if (false && is_array($dados_exame) && isset($dados_exame['valor'])) {
                    $is_normal = verificarExameNormal($dados_exame['valor'], $dados_exame['ref'] ?? '');
                    
                    $data_exibicao = '';
                    if (!empty($dados_exame['data_coleta'])) {
                        $data_exibicao = $dados_exame['data_coleta'];
                    } elseif (!empty($dados_exame['data'])) {
                        $data_exibicao = date('d/m/Y', strtotime($dados_exame['data']));
                    }
            ?>
                <div class="exame-result">
                    <span>
                        <?= htmlspecialchars($exame) ?>
                        <?php if (!empty($data_exibicao)): ?>
                            <small style="color: #718096;">(Coleta: <?= $data_exibicao ?>)</small>
                        <?php endif; ?>
                    </span>
                    <span class="<?= $is_normal ? 'valor-normal' : 'valor-anormal' ?>">
                        <?= htmlspecialchars($dados_exame['valor']) ?> <?= htmlspecialchars($dados_exame['unidade'] ?? '') ?>
                        <small>(VR: <?= htmlspecialchars($dados_exame['ref'] ?? '') ?>)</small>
                    </span>
                </div>
                
                <?php if (!empty($dados_exame['historico']) && is_array($dados_exame['historico'])): ?>
                    <div class="historico-exames">
                        <details>
                            <summary>Ver histórico de valores (<?= count($dados_exame['historico']) ?> registros)</summary>
                            <div style="margin-top: 10px;">
                                <?php foreach($dados_exame['historico'] as $hist): 
                                    $hist_normal = verificarExameNormal($hist['valor'], $hist['ref'] ?? '');
                                ?>
                                    <div class="historico-exames-item">
                                        <?= $hist['data_coleta'] ?? 'Data desconhecida' ?>: 
                                        <span class="<?= $hist_normal ? 'valor-normal' : 'valor-anormal' ?>">
                                            <?= htmlspecialchars($hist['valor']) ?> <?= htmlspecialchars($dados_exame['unidade'] ?? '') ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    </div>
                <?php endif; ?>
                
            <?php } endforeach; ?>
            
            <?php if (!empty($anamnese['observacoes']['exames_bioquimicos'])): ?>
            <div class="observacao-item">
                <h4>Observações sobre Exames Bioquímicos:</h4>
                <?= nl2br(htmlspecialchars($anamnese['observacoes']['exames_bioquimicos'])) ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Exames Hematológicos -->
        <?php if (!empty($anamnese['exames_hematologicos'])): ?>
        <div class="section">
            <h2>Exames Hematológicos</h2>
            <?php foreach($anamnese['exames_hematologicos'] as $exame => $dados_exame): 
                renderizarExameConsulta($exame, $dados_exame);
                if (false && is_array($dados_exame) && isset($dados_exame['valor'])) {
                    $is_normal = verificarExameNormal($dados_exame['valor'], $dados_exame['ref'] ?? '');
                    
                    $data_exibicao = '';
                    if (!empty($dados_exame['data_coleta'])) {
                        $data_exibicao = $dados_exame['data_coleta'];
                    } elseif (!empty($dados_exame['data'])) {
                        $data_exibicao = date('d/m/Y', strtotime($dados_exame['data']));
                    }
            ?>
                <div class="exame-result">
                    <span>
                        <?= htmlspecialchars($exame) ?>
                        <?php if (!empty($data_exibicao)): ?>
                            <small style="color: #718096;">(Coleta: <?= $data_exibicao ?>)</small>
                        <?php endif; ?>
                    </span>
                    <span class="<?= $is_normal ? 'valor-normal' : 'valor-anormal' ?>">
                        <?= htmlspecialchars($dados_exame['valor']) ?> <?= htmlspecialchars($dados_exame['unidade'] ?? '') ?>
                        <small>(VR: <?= htmlspecialchars($dados_exame['ref'] ?? '') ?>)</small>
                    </span>
                </div>
                
                <?php if (!empty($dados_exame['historico']) && is_array($dados_exame['historico'])): ?>
                    <div class="historico-exames">
                        <details>
                            <summary>Ver histórico de valores (<?= count($dados_exame['historico']) ?> registros)</summary>
                            <div style="margin-top: 10px;">
                                <?php foreach($dados_exame['historico'] as $hist): 
                                    $hist_normal = verificarExameNormal($hist['valor'], $hist['ref'] ?? '');
                                ?>
                                    <div class="historico-exames-item">
                                        <?= $hist['data_coleta'] ?? 'Data desconhecida' ?>: 
                                        <span class="<?= $hist_normal ? 'valor-normal' : 'valor-anormal' ?>">
                                            <?= htmlspecialchars($hist['valor']) ?> <?= htmlspecialchars($dados_exame['unidade'] ?? '') ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    </div>
                <?php endif; ?>
                
            <?php } endforeach; ?>
            
            <?php if (!empty($anamnese['observacoes']['exames_hematologicos'])): ?>
            <div class="observacao-item">
                <h4>Observações sobre Exames Hematológicos:</h4>
                <?= nl2br(htmlspecialchars($anamnese['observacoes']['exames_hematologicos'])) ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php
        renderizarPainelResultadosConsulta(
            'Gasometria Arterial',
            $anamnese['gasometria_arterial'] ?? [],
            $anamnese['observacoes']['gasometria_arterial'] ?? '',
            'Nenhum resultado de gasometria arterial encontrado no período selecionado.'
        );
        ?>

        <!-- Histórico Clínico (Período) -->
        <?php if (!empty($anamnese['historico_clinico'])): ?>
        <div class="section">
            <h2>Período do Histórico</h2>
            <div style="margin-bottom: 20px; padding: 10px; background: #e6fffa; border-radius: 5px;">
                <strong>Período selecionado:</strong> <?= htmlspecialchars($anamnese['historico_clinico']) ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- HISTÓRICO CLÍNICO - TIMELINE EM ACORDEÃO -->
        <div class="section">
            <h2>📋 Timeline de Alterações Clínicas</h2>
            
            <?php if (empty($timeline)): ?>
                <div class="sem-dados">
                    <p>😕 Nenhum registro de alteração encontrado para este período.</p>
                </div>
            <?php else: ?>
                
                <?php 
                $todas_datas = [];
                foreach ($timeline as $tipo => $itens) {
                    if (is_array($itens)) {
                        $todas_datas = array_merge($todas_datas, array_keys($itens));
                    }
                }
                $todas_datas = array_unique($todas_datas);
                
                usort($todas_datas, function($a, $b) {
                    return obterTimestampDataOracleFormatada($b) - obterTimestampDataOracleFormatada($a);
                });
                ?>
                
                <div class="timeline-container" id="timelineAccordion">
                    <?php foreach ($todas_datas as $data): ?>
                        <?php 
                        $data_timestamp = obterTimestampDataOracleFormatada($data);
                        $data_formatada = date('d/m/Y', $data_timestamp);
                        
                        $itens_data = [];
                        $total_itens_data = 0;
                        
                        // Medicações Suspensas
                        if (!empty($timeline['medicacoes_suspensas'][$data])) {
                            foreach ($timeline['medicacoes_suspensas'][$data] as $item) {
                                $item['tipo'] = 'medicacao_suspensa';
                                $item['timestamp'] = isset($item['data_coleta_timestamp']) ? $item['data_coleta_timestamp'] : 
                                                     (isset($item['data_hora']) ? obterTimestampDataOracleFormatada($item['data_hora']) : 0);
                                $itens_data[] = $item;
                            }
                            $total_itens_data += count($timeline['medicacoes_suspensas'][$data]);
                        }
                        
                        // Alterações Laboratoriais
                        if (!empty($timeline['alteracoes_laboratoriais'][$data])) {
                            foreach ($timeline['alteracoes_laboratoriais'][$data] as $item) {
                                $item['tipo'] = 'alteracao_laboratorial';
                                $item['timestamp'] = isset($item['data_coleta_timestamp']) ? $item['data_coleta_timestamp'] : 
                                                     (isset($item['data_hora']) ? obterTimestampDataOracleFormatada($item['data_hora']) : 0);
                                $itens_data[] = $item;
                            }
                            $total_itens_data += count($timeline['alteracoes_laboratoriais'][$data]);
                        }
                        
                        // Novas Prescrições
                        if (!empty($timeline['novas_prescricoes'][$data])) {
                            foreach ($timeline['novas_prescricoes'][$data] as $item) {
                                $item['tipo'] = 'nova_prescricao';
                                $item['timestamp'] = isset($item['data_inicio_timestamp']) ? $item['data_inicio_timestamp'] : 
                                                     (isset($item['data_hora']) ? obterTimestampDataOracleFormatada($item['data_hora']) : 0);
                                $itens_data[] = $item;
                            }
                            $total_itens_data += count($timeline['novas_prescricoes'][$data]);
                        }
                        
                        // Evoluções
                        if (!empty($timeline['evolucoes'][$data])) {
                            foreach ($timeline['evolucoes'][$data] as $item) {
                                $item['tipo'] = 'evolucao';
                                $item['timestamp'] = isset($item['data_evolucao_timestamp']) ? $item['data_evolucao_timestamp'] : 
                                                     (isset($item['data_hora']) ? obterTimestampDataOracleFormatada($item['data_hora']) : 0);
                                $itens_data[] = $item;
                            }
                            $total_itens_data += count($timeline['evolucoes'][$data]);
                        }

                        if (!empty($timeline['dispositivos'][$data])) {
                            foreach ($timeline['dispositivos'][$data] as $item) {
                                $item['tipo'] = 'dispositivo';
                                $item['timestamp'] = $item['timestamp'] ?? 0;
                                $itens_data[] = $item;
                            }
                            $total_itens_data += count($timeline['dispositivos'][$data]);
                        }
                        
                        // Ordenar itens por timestamp (mais recente primeiro)
                        usort($itens_data, function($a, $b) {
                            return $b['timestamp'] - $a['timestamp'];
                        });
                        ?>
                        
                        <!-- Item do acordeão para cada data -->
                        <div class="timeline-date-item">
                            <div class="timeline-date-header" onclick="toggleAccordion(this)">
                                <div class="date-info">
                                    <span class="date">📅 <?= $data_formatada ?></span>
                                    <span class="badge-count"><?= $total_itens_data ?> registro(s)</span>
                                    <span class="badge-periodo"><?= $anamnese['historico_clinico'] ?? 'Histórico' ?></span>
                                </div>
                                <span class="arrow">▼</span>
                            </div>
                            
                            <div class="timeline-date-content">
                                <div class="timeline-items-wrapper">
                                    <?php foreach ($itens_data as $item): ?>
                                        <?php if ($item['tipo'] == 'medicacao_suspensa'): ?>
                                            <!-- Medicação Suspensa -->
                                            <div class="timeline-item medicacao-suspensa">
                                                <div class="timeline-time">
                                                    ⏰ <?= isset($item['data_coleta']) ? $item['data_coleta'] : $item['data_hora'] ?>
                                                </div>
                                                <div class="timeline-content">
                                                    <span class="medicamento">❌ <?= htmlspecialchars($item['medicamento']) ?></span>
                                                    <?php if (isset($item['tipo_suspensao']) && strpos($item['tipo_suspensao'], 'se necessário') !== false): ?>
                                                        <span class="badge badge-info">Alterado para "se necessário"</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-suspenso">Suspenso</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php elseif ($item['tipo'] == 'alteracao_laboratorial'): ?>
                                            <!-- Alteração Laboratorial -->
                                            <div class="timeline-item alteracao-laboratorial">
                                                <div class="timeline-time">
                                                    ⏰ <?= isset($item['data_coleta']) ? $item['data_coleta'] : $item['data_hora'] ?>
                                                </div>
                                                <div class="timeline-content">
                                                    <span class="valor-alterado">🔬 <?= htmlspecialchars($item['exame']) ?>: <?= htmlspecialchars($item['valor']) ?> <?= $item['unidade'] ?></span>
                                                    <span class="badge badge-anterior">Fora do VR</span>
                                                    <br><small>VR: <?= $item['ref'] ?></small>
                                                    
                                                    <?php if (isset($item['valor_anterior']) && isset($item['data_anterior'])): 
                                                        $variacao = calcularVariacaoExame($item['valor'], $item['valor_anterior']);
                                                    ?>
                                                        <div class="valor-anterior-comparacao">
                                                            <span class="tooltip">
                                                                <strong>Histórico:</strong> 
                                                                <span class="<?= $variacao['classe'] ?>">
                                                                    <?= $variacao['seta'] ?> <?= $item['valor_anterior'] ?> <?= $item['unidade'] ?>
                                                                </span>
                                                                <?= $variacao['percentual'] ?>
                                                                <span class="tooltiptext">
                                                                    Exame anterior: <?= $item['data_anterior'] ?>
                                                                </span>
                                                            </span>
                                                            <span style="float: right; font-size: 11px;">
                                                                <?= $item['data_anterior'] ?>
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php elseif ($item['tipo'] == 'nova_prescricao'): ?>
                                            <!-- Nova Prescrição -->
                                            <div class="timeline-item nova-prescricao">
                                                <div class="timeline-time">
                                                    ⏰ <?= isset($item['data_inicio']) ? $item['data_inicio'] : $item['data_hora'] ?>
                                                </div>
                                                <div class="timeline-content">
                                                    <span class="medicamento-novo">➕ <?= htmlspecialchars($item['medicamento']) ?></span>
                                                    <span class="badge badge-recente">Novo</span>
                                                    <?php if (isset($item['data_validade']) && !empty($item['data_validade'])): ?>
                                                        <div style="font-size: 11px; margin-top: 3px; color: #718096;">
                                                            Válido até: <?= $item['data_validade'] ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php elseif ($item['tipo'] == 'evolucao'): ?>
                                            <!-- Evolução -->
                                            <div class="timeline-item evolucao">
                                                <div class="timeline-time">
                                                    ⏰ <?= $item['data_hora'] ?>
                                                </div>
                                                <div class="timeline-content">
                                                    <?php 
                                                    $tem_texto_completo = !empty($item['texto_completo']) && strlen($item['texto_completo']) > 300;
                                                    $texto_exibicao = $tem_texto_completo ? $item['texto'] : ($item['texto_completo'] ?? $item['texto']);
                                                    $id_unico = 'evolucao_' . ($item['cd_pre_med'] ?? uniqid());
                                                    ?>
                                                    
                                                    <div class="evolucao-texto" id="<?= $id_unico ?>">
                                                        <div class="evolucao-resumo">
                                                            <?= nl2br(htmlspecialchars($texto_exibicao)) ?>
                                                        </div>
                                                        <?php if ($tem_texto_completo): ?>
                                                            <div class="evolucao-completo" style="display: none;">
                                                                <?= nl2br(htmlspecialchars($item['texto_completo'])) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if ($tem_texto_completo): ?>
                                                        <button type="button" class="btn-ver-mais" onclick="toggleEvolucao(this, '<?= $id_unico ?>')">
                                                            🔽 Ver mais
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <div class="medico">
                                                        👨‍⚕️ <?= htmlspecialchars($item['medico'] ?? $item['usuario'] ?? 'Não informado') ?>
                                                        <?php if (!empty($item['tipo'])): ?>
                                                            - <?= $item['tipo'] ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php elseif ($item['tipo'] == 'dispositivo'): ?>
                                            <?php $tipo_evento_dispositivo = strtoupper(removerAcentos($item['tipo_evento'] ?? '')); ?>
                                            <?php if ($tipo_evento_dispositivo == 'ATIVO'): ?>
                                                <div class="timeline-item dispositivo-ativo">
                                                    <div class="timeline-time">
                                                        ⏰ <?= $item['data_hora'] ?>
                                                    </div>
                                                    <div class="timeline-content">
                                                        <span class="dispositivo-ativo-badge">✅ ATIVO</span>
                                                        <span style="font-weight: bold;"><?= htmlspecialchars($item['dispositivo']) ?></span>
                                                        <?php if (!empty($item['dias_uso'])): ?>
                                                            <span class="badge badge-info"><?= $item['dias_uso'] ?> dias de uso</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php elseif (($item['tipo_evento'] ?? '') == 'INSERÃ‡ÃƒO' || ($item['tipo_evento'] ?? '') == 'INSERÇÃO'): ?>
                                                <div class="timeline-item dispositivo-insercao">
                                                    <div class="timeline-time">
                                                        ⏰ <?= $item['data_hora'] ?>
                                                    </div>
                                                    <div class="timeline-content">
                                                        <span class="dispositivo-inserido">➕ INSERIDO</span>
                                                        <span style="font-weight: bold;"><?= htmlspecialchars($item['dispositivo']) ?></span>
                                                        <?php if (!empty($item['dias_uso'])): ?>
                                                            <span class="badge badge-info"><?= $item['dias_uso'] ?> dias de uso</span>
                                                        <?php endif; ?>
                                                        <?php if (!empty($item['documento'])): ?>
                                                            <span class="badge badge-periodo">Doc: <?= $item['documento'] ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="timeline-item dispositivo-remocao">
                                                    <div class="timeline-time">
                                                        ⏰ <?= $item['data_hora'] ?>
                                                    </div>
                                                    <div class="timeline-content">
                                                        <span class="dispositivo-removido">❌ REMOVIDO</span>
                                                        <span style="font-weight: bold;"><?= htmlspecialchars($item['dispositivo']) ?></span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>        
        
        <!-- Observações Gerais -->
        <?php if (!empty($anamnese['observacoes']['gerais'])): ?>
        <div class="section">
            <h2>Observações Gerais</h2>
            <div class="observacao-item">
                <?= nl2br(htmlspecialchars($anamnese['observacoes']['gerais'])) ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Metadata -->
        <div class="metadata">
            <p><strong>ID da Anamnese:</strong> <?= $anamnese['id'] ?></p>
            <p><strong>ID do Paciente no Round:</strong> <?= $anamnese['round_paciente_id'] ?></p>
            <p><strong>ID do Paciente (Oracle):</strong> <?= $paciente['paciente_id'] ?></p>
            <p><strong>ID do Atendimento:</strong> <?= $paciente['atendimento_id'] ?? 'N/I' ?></p>
        </div>
        
        <div class="buttons">
            <?php if ($round_id): ?>
                <a href="ver_round.php?id=<?= $round_id ?>" class="btn btn-secondary">Voltar para o Round</a>
            <?php endif; ?>
            
            <?php
            // Verificar se o round está em andamento para permitir edição
            $round_status_query = "SELECT status FROM rounds WHERE id = ?";
            $round_status_stmt = $conn->prepare($round_status_query);
            $round_status_stmt->bind_param("i", $round_id);
            $round_status_stmt->execute();
            $round_status_result = $round_status_stmt->get_result();
            $round_status = $round_status_result->fetch_assoc();
            $pode_editar = ($round_status && $round_status['status'] == 'em_andamento');
            ?>
            
            <?php if ($pode_editar): ?>
                <a href="tela13_anamnese.php?round_paciente_id=<?= $round_paciente_id ?>&editar=1" class="btn btn-primary">Editar Anamnese</a>
            <?php else: ?>
                <span class="btn btn-primary" style="opacity: 0.6; cursor: not-allowed; background: #cbd5e0;" 
                    onclick="alert('Não é possível editar anamneses de rounds concluídos.')">
                    Round Concluído
                </span>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleAccordion(header) {
            header.classList.toggle('active');
            var content = header.nextElementSibling;
            
            if (content.classList.contains('show')) {
                content.classList.remove('show');
                content.style.maxHeight = '';
            } else {
                content.classList.add('show');
                
                var wrapper = content.querySelector('.timeline-items-wrapper');
                if (wrapper) {
                    var wrapperHeight = wrapper.scrollHeight;
                    
                    if (wrapperHeight > 600) {
                        content.style.maxHeight = '600px';
                    } else {
                        content.style.maxHeight = wrapperHeight + 30 + 'px';
                    }
                }
            }
        }

        function escaparHtml(valor) {
            return String(valor ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function obterDataColunaDaLinha(texto) {
            const textoLimpo = String(texto || '').replace(/\s+/g, ' ').trim();
            const matchCompleto = textoLimpo.match(/(\d{2}\/\d{2}\/\d{4}(?:\s+\d{2}:\d{2})?)/);
            if (matchCompleto) {
                return {
                    rotulo: matchCompleto[1].slice(0, 5),
                    titulo: matchCompleto[1]
                };
            }

            const matchCurto = textoLimpo.match(/(\d{2}\/\d{2})/);
            if (matchCurto) {
                return {
                    rotulo: matchCurto[1],
                    titulo: textoLimpo
                };
            }

            return {
                rotulo: 'Sem data',
                titulo: textoLimpo || 'Sem data'
            };
        }

        function extrairTextoDireto(elemento) {
            return Array.from(elemento.childNodes)
                .filter(node => node.nodeType === Node.TEXT_NODE)
                .map(node => node.textContent)
                .join(' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function montarTabelaExamesHistoricos() {
            document.querySelectorAll('.section').forEach(section => {
                const titulo = section.querySelector('h2');
                if (!titulo) {
                    return;
                }

                const textoTitulo = titulo.textContent || '';
                if (!textoTitulo.includes('Exames Bio') && !textoTitulo.includes('Exames Hema')) {
                    return;
                }

                section.querySelectorAll('.exame-result').forEach(resultEl => {
                    if (resultEl.querySelector('.exame-tabela')) {
                        return;
                    }

                    const spansDiretos = Array.from(resultEl.children).filter(child => child.tagName === 'SPAN');
                    if (spansDiretos.length < 2) {
                        return;
                    }

                    const infoSpan = spansDiretos[0];
                    const valorSpan = spansDiretos[1];
                    const dataColetaSpan = infoSpan.querySelector('.data-coleta');
                    const linhasMeta = dataColetaSpan
                        ? dataColetaSpan.innerText.split('\n').map(item => item.trim()).filter(Boolean)
                        : [];

                    const colunaAtualData = obterDataColunaDaLinha(linhasMeta[0] || linhasMeta[1] || '');
                    const vrAtual = valorSpan.querySelector('small')
                        ? valorSpan.querySelector('small').textContent.replace(/[()]/g, '').replace(/^VR:\s*/i, '').trim()
                        : '';

                    const colunas = [{
                        rotulo: colunaAtualData.rotulo,
                        titulo: colunaAtualData.titulo,
                        valor: extrairTextoDireto(valorSpan),
                        vr: vrAtual,
                        classe: valorSpan.classList.contains('valor-anormal') ? 'valor-anormal' :
                            (valorSpan.classList.contains('valor-normal') ? 'valor-normal' : 'valor-neutro')
                    }];

                    let proximo = resultEl.nextElementSibling;
                    while (proximo && (proximo.classList.contains('historico-comparativo') || proximo.classList.contains('historico-exames'))) {
                        proximo.querySelectorAll('details > div > div, .historico-exames-item').forEach(item => {
                            const spans = item.querySelectorAll('span');
                            const dataTexto = spans.length ? spans[0].textContent.replace(/:\s*$/, '').trim() : item.textContent.trim();
                            const valorHistorico = Array.from(spans).find(span =>
                                span.classList.contains('valor-normal') || span.classList.contains('valor-anormal')
                            );
                            const vrHistorico = item.querySelector('small')
                                ? item.querySelector('small').textContent.replace(/[()]/g, '').replace(/^VR:\s*/i, '').trim()
                                : '';
                            const colunaData = obterDataColunaDaLinha(dataTexto);

                            colunas.push({
                                rotulo: colunaData.rotulo,
                                titulo: colunaData.titulo,
                                valor: valorHistorico ? valorHistorico.textContent.trim() : '',
                                vr: vrHistorico,
                                classe: valorHistorico && valorHistorico.classList.contains('valor-anormal') ? 'valor-anormal' : 'valor-normal'
                            });
                        });

                        const remover = proximo;
                        proximo = proximo.nextElementSibling;
                        remover.remove();
                    }

                    const nomeExame = extrairTextoDireto(infoSpan);
                    const metaHtml = linhasMeta.map(linha => `<div>${escaparHtml(linha)}</div>`).join('');
                    const colunasHtml = colunas.map(coluna => `
                        <div class="exame-coluna">
                            <div class="exame-coluna-data" title="${escaparHtml(coluna.titulo)}">${escaparHtml(coluna.rotulo)}</div>
                            <span class="exame-coluna-valor ${coluna.classe}">
                                ${escaparHtml(coluna.valor)}
                                ${coluna.vr ? `<small>VR: ${escaparHtml(coluna.vr)}</small>` : ''}
                            </span>
                        </div>
                    `).join('');

                    resultEl.innerHTML = `
                        <div class="exame-tabela">
                            <div class="exame-identificacao">
                                <div class="exame-nome">${escaparHtml(nomeExame)}</div>
                                <div class="exame-meta">${metaHtml}</div>
                            </div>
                            <div class="exame-colunas">${colunasHtml}</div>
                        </div>
                    `;
                });
            });
        }

        window.addEventListener('load', function() {
            montarTabelaExamesHistoricos();

            const firstHeader = document.querySelector('.timeline-date-header');
            if (firstHeader) {
                setTimeout(() => {
                    firstHeader.classList.add('active');
                    var content = firstHeader.nextElementSibling;
                    content.classList.add('show');
                    
                    var wrapper = content.querySelector('.timeline-items-wrapper');
                    if (wrapper) {
                        var wrapperHeight = wrapper.scrollHeight;
                        if (wrapperHeight > 500) {
                            content.style.maxHeight = '500px';
                        } else {
                            content.style.maxHeight = wrapperHeight + 30 + 'px';
                        }
                    }
                }, 100);
            }
        });

        function toggleEvolucao(button, id) {
            if (window.event) {
                window.event.preventDefault();
            }
            
            const container = document.getElementById(id);
            if (!container) return;
            
            const resumo = container.querySelector('.evolucao-resumo');
            const completo = container.querySelector('.evolucao-completo');
            
            if (!resumo || !completo) return;
            
            if (completo.style.display === 'none' || completo.style.display === '') {
                resumo.style.display = 'none';
                completo.style.display = 'block';
                button.innerHTML = '🔼 Ver menos';
                button.classList.add('ativo');
            } else {
                resumo.style.display = 'block';
                completo.style.display = 'none';
                button.innerHTML = '🔽 Ver mais';
                button.classList.remove('ativo');
            }
            
            return false;
        }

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
