<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';

redirectIfNotLogged();

$conn = getConnection();

function colunaExisteNaTabela($conn, $tabela, $coluna) {
    $tabela = preg_replace('/[^a-zA-Z0-9_]/', '', $tabela);
    $coluna = preg_replace('/[^a-zA-Z0-9_]/', '', $coluna);
    if ($tabela === '' || $coluna === '') {
        return false;
    }

    $sql = "SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ss", $tabela, $coluna);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result && $result->num_rows > 0;
}

function garantirColunasJsonAnamnese($conn, $tabela, array $colunas) {
    $tabela = preg_replace('/[^a-zA-Z0-9_]/', '', $tabela);
    if ($tabela === '') {
        return;
    }

    foreach ($colunas as $coluna) {
        $coluna = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $coluna);
        if ($coluna === '' || colunaExisteNaTabela($conn, $tabela, $coluna)) {
            continue;
        }

        $sql = "ALTER TABLE `{$tabela}` ADD COLUMN `{$coluna}` LONGTEXT NULL";
        if (!$conn->query($sql)) {
            error_log("Nao foi possivel criar a coluna {$coluna} em {$tabela}: " . $conn->error);
        }
    }
}

garantirColunasJsonAnamnese($conn, 'anamneses', ['gasometria_arterial', 'sinais_vitais']);

$tem_coluna_gasometria = colunaExisteNaTabela($conn, 'anamneses', 'gasometria_arterial');
$tem_coluna_sinais_vitais = colunaExisteNaTabela($conn, 'anamneses', 'sinais_vitais');
$round_paciente_id = $_GET['round_paciente_id'] ?? 0;
$is_edicao = isset($_GET['editar']) && $_GET['editar'] == 1;

$query = "SELECT rp.*, r.id as round_id, r.usuario_id, r.status as round_status
          FROM round_pacientes rp 
          JOIN rounds r ON rp.round_id = r.id 
          WHERE rp.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $round_paciente_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Paciente não encontrado no round.");
}

$dados = $result->fetch_assoc();
$paciente_id = $dados['paciente_id'];
$atendimento_id = $dados['atendimento_id'];
$round_status = $dados['round_status'];

// Verificar se o round está concluído - se for edição e round concluído, bloquear
if ($is_edicao && $round_status == 'concluido') {
    die("Não é possível editar anamneses de rounds concluídos.");
}

// Se não for edição, verificar se já existe anamnese
if (!$is_edicao) {
    $check_anamnese = "SELECT id FROM anamneses WHERE round_paciente_id = ?";
    $check_stmt = $conn->prepare($check_anamnese);
    $check_stmt->bind_param("i", $round_paciente_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Já existe anamnese, redirecionar para consulta com aviso
        header("Location: consultar_anamnese.php?round_paciente_id=$round_paciente_id&round_id=" . $dados['round_id'] . "&aviso=ja_existe");
        exit();
    }
}

// Pega o período do histórico da sessão
$periodo_historico = $_SESSION['periodo_historico'] ?? 'Últimas 24 horas';
$topicos_historico = $_SESSION['topicos_historico'] ?? [];

// Calcular data de início e fim do período para exibição (APENAS UMA VEZ)
$dias_periodo = obterDiasPorPeriodo($periodo_historico);
$data_fim_periodo = new DateTime();
$data_fim_periodo->setTime(23, 59, 59);
$data_inicio_periodo = clone $data_fim_periodo;
if ($dias_periodo < 9999) {
    $data_inicio_periodo->modify("-{$dias_periodo} days");
    $data_inicio_periodo->setTime(0, 0, 0);
} else {
    $data_inicio_periodo = new DateTime('1970-01-01');
}



$debug_dispositivos = false;
if ($debug_dispositivos && !empty($atendimento_id)) {
    diagnosticarDispositivosOraclePorPrescricao($atendimento_id);
    
    $eventos_teste = obterEventosDispositivosOraclePorPrescricao($atendimento_id, 'Últimos 7 dias');
    error_log("Eventos de dispositivos encontrados: " . print_r($eventos_teste, true));
}

// Buscar dados do Oracle com o período selecionado (APENAS UMA VEZ)
$dados_oracle = obterDadosCompletosPacienteOracle($paciente_id, $atendimento_id, $periodo_historico);
if (!$dados_oracle) {
    die("Erro ao buscar dados do paciente no Oracle. ID: $paciente_id, Atendimento: $atendimento_id");
}

// Verificar se o paciente é aniversariante
$is_aniversario = false;
if (!empty($dados_oracle['DT_NASCIMENTO'])) {
    $is_aniversario = verificarAniversario($dados_oracle['DT_NASCIMENTO']);
}

$timeline = [];

if (!empty($topicos_historico)) {
    foreach ($topicos_historico as $topico => $config) {
        if (isset($config['selecionado']) && $config['selecionado'] == '1') {
            switch ($topico) {
                case 'medicacao_suspensa':
                    $timeline['medicacoes_suspensas'] = obterMedicacoesSuspensasOracle($atendimento_id, $periodo_historico);
                    break;
                case 'alteracao_laboratorial':
                    $timeline['alteracoes_laboratoriais'] = obterAlteracoesLaboratoriaisOracle($atendimento_id, $periodo_historico);
                    break;
                case 'nova_prescricao':
                    $timeline['novas_prescricoes'] = obterNovasPrescricoesOracle($atendimento_id, $periodo_historico);
                    break;
                case 'evolucao':
                    $timeline['evolucoes'] = obterEvolucoesOracle($atendimento_id, $periodo_historico);
                    break;
                case 'dispositivos':
                    error_log("Processando tópico DISPOSITIVOS para atendimento: " . $atendimento_id);
                    $timeline['dispositivos'] = obterEventosDispositivosOraclePorPrescricao($atendimento_id, $periodo_historico);
                    error_log("Resultado dispositivos: " . (empty($timeline['dispositivos']) ? "VAZIO" : count($timeline['dispositivos']) . " datas"));
                    break;
                                
            }
        }
    }
}

$contagem_itens = [
    'medicacoes_suspensas' => 0,
    'alteracoes_laboratoriais' => 0,
    'novas_prescricoes' => 0,
    'evolucoes' => 0,
    'dispositivos' => 0
];

if (!empty($atendimento_id)) {
    error_log("\n=== TESTE DISPOSITIVOS ===");
    
    // Teste 1: Ver dispositivos atuais
    $dispositivos = obterDispositivosAtuaisOraclePorPrescricao($atendimento_id);
    error_log("Dispositivos retornados: " . count($dispositivos));
    foreach ($dispositivos as $nome => $info) {
        error_log("  - $nome: $info");
    }
    
    // Teste 2: Diagnóstico detalhado
    diagnosticarDispositivosAtuaisPorPrescricao($atendimento_id);
}

foreach ($timeline as $tipo => &$itens_por_tipo) {
    if (is_array($itens_por_tipo)) {
        foreach ($itens_por_tipo as $data => $itens) {
            $contagem_itens[$tipo] += count($itens);
        }
    }
}
unset($itens_por_tipo);

// Buscar dados COMPLETOS do Oracle
$medicamentos_completos = obterMedicamentosPacienteOracleAtualizado($atendimento_id);
$profilaxias_completas = obterProfilaxiasPacienteOracleAtualizado($atendimento_id);
$exames_bioquimicos_completos = obterExamesBioquimicosPacienteOracleAtualizado($atendimento_id, $periodo_historico, $data_inicio_periodo, $data_fim_periodo);
$exames_hematologicos_completos = obterExamesHematologicosPacienteOracleAtualizado($atendimento_id, $periodo_historico, $data_inicio_periodo, $data_fim_periodo);
$gasometria_arterial_oracle = obterGasometriaArterialPacienteOracle($atendimento_id, $periodo_historico, $data_inicio_periodo, $data_fim_periodo);
$sinais_vitais_oracle = obterSinaisVitaisPacienteOracle($atendimento_id, $periodo_historico, $data_inicio_periodo, $data_fim_periodo);
$dispositivos_completos = obterDispositivosPacienteOracle($atendimento_id);

// APLICAR FILTROS baseado nas escolhas do usuário
$coletar_medicamentos = $_SESSION['coletar_medicamentos'] ?? 'nao';
$medicamentos_oracle = filtrarMedicamentosPorEscolha($medicamentos_completos, $coletar_medicamentos);

$exames_bio_selecionados = $_SESSION['exames_bioquimicos_selecionados'] ?? [];
$exames_bioquimicos_oracle = filtrarExamesBioquimicosPorEscolha($exames_bioquimicos_completos, $exames_bio_selecionados);
if (isset($exames_bioquimicos_completos['Bilirrubinas Total e Frações'])) {
    $exames_bioquimicos_oracle['Bilirrubinas Total e Frações'] = $exames_bioquimicos_completos['Bilirrubinas Total e Frações'];
}

$exames_hemato_selecionados = $_SESSION['exames_hematologicos_selecionados'] ?? [];
$exames_hematologicos_oracle = filtrarExamesHematologicosPorEscolha($exames_hematologicos_completos, $exames_hemato_selecionados);
foreach ([
    'TAP - Tempo atividade protrombina (PLASMA)',
    'KPTT/TTPA - Tempo Tromboplastina Parcial Ativada (PLASMA)',
    'Concentrado de Hemácias',
    'Creatina Quinase - CK Total',
    'Ferritina',
    'Ferro Sérico',
    'VHS - Velocidade de Hemossedimentação'
] as $exame_extra) {
    if (isset($exames_hematologicos_completos[$exame_extra])) {
        $exames_hematologicos_oracle[$exame_extra] = $exames_hematologicos_completos[$exame_extra];
    }
}

$sinais_vitais_selecionados = $_SESSION['sinais_vitais_selecionados'] ?? [];
$sinais_vitais_oracle = filtrarPainelPorEscolha($sinais_vitais_oracle, $sinais_vitais_selecionados);

$gasometria_selecionada = $_SESSION['gasometria_arterial_selecionada'] ?? [];
$gasometria_arterial_oracle = filtrarPainelPorEscolha($gasometria_arterial_oracle, $gasometria_selecionada);

$profilaxias_selecionadas = $_SESSION['profilaxias_selecionadas'] ?? [];
$profilaxias_oracle = filtrarProfilaxiasPorEscolha($profilaxias_completas, $profilaxias_selecionadas);

$dispositivos_selecionados = $_SESSION['dispositivos_selecionados'] ?? [];
error_log("=== ANTES DO FILTRO DE DISPOSITIVOS ===");
error_log("dispositivos_completos: " . print_r($dispositivos_completos, true));
error_log("dispositivos_selecionados (SESSION): " . print_r($dispositivos_selecionados, true));

$dispositivos_oracle = filtrarDispositivosPorEscolha($dispositivos_completos, $dispositivos_selecionados);

error_log("=== APÓS FILTRO DE DISPOSITIVOS ===");
error_log("dispositivos_oracle (filtrado): " . print_r($dispositivos_oracle, true));


$registros_completos = [
    'Diagnóstico' => $dados_oracle['DIAGNOSTICO_PRINCIPAL'] ?? 'Não informado',
    'Comorbidade' => $dados_oracle['COMORBIDADES'] ?? 'Não informado',
    'Alergias' => $dados_oracle['ALERGIA'] ?? 'Não informado',
    'MUC' => '? '
];

$registros_selecionados = $_SESSION['registros_selecionados'] ?? [];
$registros_clinicos = filtrarRegistrosClinicosPorEscolha($registros_completos, $registros_selecionados);

// Buscar observações já salvas (se for edição)
$observacoes_salvas = [];
if ($is_edicao) {
    $observacoes_salvas = obterObservacoesAnamnese($round_paciente_id);
    
    // Se for edição, carregar os dados salvos para preencher o formulário
    $anamnese_query = "SELECT * FROM anamneses WHERE round_paciente_id = ?";
    $anamnese_stmt = $conn->prepare($anamnese_query);
    $anamnese_stmt->bind_param("i", $round_paciente_id);
    $anamnese_stmt->execute();
    $anamnese_result = $anamnese_stmt->get_result();
    
    if ($anamnese_result->num_rows > 0) {
        $anamnese_data = $anamnese_result->fetch_assoc();
        
        // Decodificar dados salvos para edição
        if (!empty($anamnese_data['registros_clinicos'])) {
            $registros_clinicos_salvos = json_decode($anamnese_data['registros_clinicos'], true);
            if (is_array($registros_clinicos_salvos)) {
                $registros_clinicos = array_merge($registros_clinicos, $registros_clinicos_salvos);
            }
        }
        
        if (!empty($anamnese_data['dispositivos'])) {
            $dispositivos_salvos = json_decode($anamnese_data['dispositivos'], true);
            if (is_array($dispositivos_salvos)) {
                $dispositivos_oracle = $dispositivos_salvos;
            }
        }
        
        if (!empty($anamnese_data['profilaxias'])) {
            $profilaxias_salvas = json_decode($anamnese_data['profilaxias'], true);
            if (is_array($profilaxias_salvas)) {
                $profilaxias_oracle = $profilaxias_salvas;
            }
        }
        
        if (!empty($anamnese_data['medicamentos_prescritos'])) {
            $medicamentos_salvos = json_decode($anamnese_data['medicamentos_prescritos'], true);
            if (is_array($medicamentos_salvos)) {
                $medicamentos_oracle = $medicamentos_salvos;
            }
        }
        
        if (!empty($anamnese_data['exames_bioquimicos'])) {
            $exames_bio_salvos = json_decode($anamnese_data['exames_bioquimicos'], true);
            if (is_array($exames_bio_salvos)) {
                $exames_bioquimicos_oracle = $exames_bio_salvos;
            }
        }
        
        if (!empty($anamnese_data['exames_hematologicos'])) {
            $exames_hemato_salvos = json_decode($anamnese_data['exames_hematologicos'], true);
            if (is_array($exames_hemato_salvos)) {
                $exames_hematologicos_oracle = $exames_hemato_salvos;
            }
        }

        if ($tem_coluna_gasometria && !empty($anamnese_data['gasometria_arterial'])) {
            $gasometria_salva = json_decode($anamnese_data['gasometria_arterial'], true);
            if (is_array($gasometria_salva)) {
                $gasometria_arterial_oracle = $gasometria_salva;
            }
        }

        if ($tem_coluna_sinais_vitais && !empty($anamnese_data['sinais_vitais'])) {
            $sinais_vitais_salvos = json_decode($anamnese_data['sinais_vitais'], true);
            if (is_array($sinais_vitais_salvos)) {
                $sinais_vitais_oracle = $sinais_vitais_salvos;
            }
        }
        
        if (!empty($anamnese_data['historico_clinico_estruturado'])) {
            $timeline_salva = json_decode($anamnese_data['historico_clinico_estruturado'], true);
            if (is_array($timeline_salva)) {
                $timeline = array_replace($timeline_salva, $timeline);
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $observacoes_post = [
        'alergias' => trim($_POST['observacoes']['alergias'] ?? ''),
        'dispositivos' => trim($_POST['observacoes']['dispositivos'] ?? ''),
        'profilaxias' => trim($_POST['observacoes']['profilaxias'] ?? ''),
        'medicamentos' => trim($_POST['observacoes']['medicamentos'] ?? ''),
        'exames_bioquimicos' => trim($_POST['observacoes']['exames_bioquimicos'] ?? ''),
        'exames_hematologicos' => trim($_POST['observacoes']['exames_hematologicos'] ?? ''),
        'gasometria_arterial' => trim($_POST['observacoes']['gasometria_arterial'] ?? ''),
        'sinais_vitais' => trim($_POST['observacoes']['sinais_vitais'] ?? ''),
        'gerais' => trim($_POST['observacoes']['gerais'] ?? '')
    ];
    
    $observacoes_post = array_filter($observacoes_post);
    
    $historico_estruturado_json = !empty($timeline) ? json_encode($timeline, JSON_UNESCAPED_UNICODE) : null;
    
    // Converter dados para JSON
    $registros_json = json_encode($registros_clinicos, JSON_UNESCAPED_UNICODE);
    $dispositivos_json = json_encode($dispositivos_oracle, JSON_UNESCAPED_UNICODE);
    $profilaxias_json = json_encode($profilaxias_oracle, JSON_UNESCAPED_UNICODE);
    $medicamentos_json = json_encode($medicamentos_oracle, JSON_UNESCAPED_UNICODE);
    $exames_bio_json = json_encode($exames_bioquimicos_oracle, JSON_UNESCAPED_UNICODE);
    $exames_hemato_json = json_encode($exames_hematologicos_oracle, JSON_UNESCAPED_UNICODE);
    $gasometria_json = !empty($gasometria_arterial_oracle) ? json_encode($gasometria_arterial_oracle, JSON_UNESCAPED_UNICODE) : null;
    $sinais_vitais_json = !empty($sinais_vitais_oracle) ? json_encode($sinais_vitais_oracle, JSON_UNESCAPED_UNICODE) : null;
    $observacoes_json = !empty($observacoes_post) ? json_encode($observacoes_post, JSON_UNESCAPED_UNICODE) : null;
    $historico = $periodo_historico; // Salva o período usado
    
    // Verificar se já existe anamnese
    $check_query = "SELECT id FROM anamneses WHERE round_paciente_id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("i", $round_paciente_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $row = $check_result->fetch_assoc();
        $anamnese_id = $row['id'];

        $campos_update = [
            'registros_clinicos = ?' => $registros_json,
            'dispositivos = ?' => $dispositivos_json,
            'profilaxias = ?' => $profilaxias_json,
            'medicamentos_prescritos = ?' => $medicamentos_json,
            'exames_bioquimicos = ?' => $exames_bio_json,
            'exames_hematologicos = ?' => $exames_hemato_json
        ];

        if ($tem_coluna_gasometria) {
            $campos_update['gasometria_arterial = ?'] = $gasometria_json;
        }

        if ($tem_coluna_sinais_vitais) {
            $campos_update['sinais_vitais = ?'] = $sinais_vitais_json;
        }

        $campos_update['historico_clinico = ?'] = $historico;
        $campos_update['historico_clinico_estruturado = ?'] = $historico_estruturado_json;
        $campos_update['observacoes = ?'] = $observacoes_json;

        $sql_update = "UPDATE anamneses SET " . implode(", ", array_keys($campos_update)) . ", atualizado_em = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql_update);

        $valores_update = array_values($campos_update);
        $tipos_update = str_repeat('s', count($valores_update)) . 'i';
        $valores_update[] = $anamnese_id;
        $stmt->bind_param($tipos_update, ...$valores_update);
    } else {
        $colunas_insert = [
            'round_paciente_id' => $round_paciente_id,
            'registros_clinicos' => $registros_json,
            'dispositivos' => $dispositivos_json,
            'profilaxias' => $profilaxias_json,
            'medicamentos_prescritos' => $medicamentos_json,
            'exames_bioquimicos' => $exames_bio_json,
            'exames_hematologicos' => $exames_hemato_json
        ];

        if ($tem_coluna_gasometria) {
            $colunas_insert['gasometria_arterial'] = $gasometria_json;
        }

        if ($tem_coluna_sinais_vitais) {
            $colunas_insert['sinais_vitais'] = $sinais_vitais_json;
        }

        $colunas_insert['historico_clinico'] = $historico;
        $colunas_insert['historico_clinico_estruturado'] = $historico_estruturado_json;
        $colunas_insert['observacoes'] = $observacoes_json;

        $nomes_colunas = implode(', ', array_keys($colunas_insert));
        $placeholders = implode(', ', array_fill(0, count($colunas_insert), '?'));
        $stmt = $conn->prepare("
            INSERT INTO anamneses 
            ({$nomes_colunas}, data_anamnese) 
            VALUES ({$placeholders}, NOW())
        ");

        $valores_insert = array_values($colunas_insert);
        $tipos_insert = 'i' . str_repeat('s', count($valores_insert) - 1);
        $stmt->bind_param($tipos_insert, ...$valores_insert);
    }
    
    if ($stmt->execute()) {
        $anamnese_id = $conn->insert_id ?? $anamnese_id;
        
        $update_status = $conn->prepare("
            UPDATE round_pacientes 
            SET status = 'avaliado', data_avaliacao = NOW() 
            WHERE id = ?
        ");
        $update_status->bind_param("i", $round_paciente_id);
        $update_status->execute();
        
        logSistema($_SESSION['usuario_id'], 'REALIZAR_ANAMNESE', "Anamnese realizada para paciente #$paciente_id", 'anamneses', $anamnese_id);
        
        header("Location: ver_round.php?id=" . $dados['round_id']);
        exit();
    } else {
        $error = "Erro ao salvar anamnese: " . $conn->error;
    }
}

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
function renderizarPainelResultadosTabela($titulo, $painel, $observacao_key, $observacoes_salvas, $mensagem_vazia, $descricao = '') {
    $quantidade_campos = count($painel['campos'] ?? []);
    $tem_dados = !empty($painel['datas']) && !empty($painel['campos']) && !empty($painel['resultados']);

    if ($quantidade_campos <= 1 || !$tem_dados) {
        return;
    }

    ?>
    <div class="section" data-painel-key="<?= htmlspecialchars($observacao_key) ?>">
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
        <div class="observacao">
            <label><strong>Observações sobre <?= htmlspecialchars($titulo) ?>:</strong></label>
            <textarea name="observacoes[<?= htmlspecialchars($observacao_key) ?>]" rows="3"
                    placeholder="Digite suas observações sobre <?= htmlspecialchars($titulo) ?>..."><?= htmlspecialchars($observacoes_salvas[$observacao_key] ?? '') ?></textarea>
        </div>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Anamnese Individual</title>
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
        }
        .header h1 { color: #667eea; text-align: center; }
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
            max-height: 2000px;
            transition: max-height 0.5s ease-in;
        }
        
        .timeline-items-wrapper {
            padding: 15px;
        }
        
        .timeline-item {
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid;
            border-radius: 0 8px 8px 0;
            background: #f7fafc;
            position: relative;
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

        .dispositivo-insercao {
            border-left-color: #3182ce;
            background: #ebf8ff;
        }

        
        .dispositivo-icon {
            font-size: 20px;
            margin-right: 8px;
        }
        .dispositivo-inserido {
            color: #2b6cb0;
            font-weight: bold;
        }
        .dispositivo-removido {
            color: #c53030;
            font-weight: bold;
        }

        .dispositivo-ativo {
            border-left-color: #48bb78;
            background: #f0fff4;
        }
        .dispositivo-ativo .dispositivo-ativo-badge {
            color: #276749;
            font-weight: bold;
            background: #c6f6d5;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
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

        .fonte-evolucao {
            font-size: 11px;
            color: #718096;
            font-style: italic;
            margin-top: 5px;
            padding: 5px;
            background: #f7fafc;
            border-radius: 3px;
        }

        .evolucao-texto {
            margin: 10px 0;
            line-height: 1.6;
            font-size: 14px;
        }

        .evolucao-resumo {
            color: #2d3748;
        }

        .evolucao-completo {
            color: #2d3748;
            background: #faf5ff;
            padding: 15px;
            border-radius: 5px;
            border-left: 3px solid #9f7aea;
            margin-top: 10px;
            white-space: pre-line;
            max-height: 300px;
            overflow-y: auto;
            font-size: 13px;
        }

        .btn-ver-mais {
            background: none;
            border: 1px solid #9f7aea;
            color: #6b46c1;
            padding: 1px 6px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            margin: 10px 0;
            transition: all 0.3s;
            display: inline-block;
            align-items: center;
            gap: 5px;
        }

        .btn-ver-mais:hover {
            background: #9f7aea;
            color: white;
        }

        .btn-ver-mais.ativo {
            background: #9f7aea;
            color: white;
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
        
        /* Badge de aniversário */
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
        .valor-anormal { 
            color: #c53030; 
            font-weight: bold;
            background: #fff5f5;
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
        .med-list { 
            padding: 10px; 
            background: #f7fafc; 
            border-radius: 5px; 
            margin: 5px 0;
            border-left: 3px solid #667eea;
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

        .timeline-date-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
            background: white;
        }

        .timeline-date-content.show {
            overflow-y: auto;
            transition: max-height 0.5s ease-in;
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

        .timeline-items-wrapper {
            padding: 15px;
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


        .med-list {
            padding: 12px 15px;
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
        <h1>Anamnese Farmacêutica</h1>
    </div>
    
    <div class="container">
        <?php if (isset($error)): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="periodo-info">
            📅 Período do histórico clínico selecionado: <strong><?= htmlspecialchars($periodo_historico) ?></strong>
            <span class="periodo-datas">
                <?= $data_inicio_periodo->format('d/m/Y H:i') ?> - <?= $data_fim_periodo->format('d/m/Y H:i') ?>
            </span>
        </div>
  
        
        <form method="POST" id="formAnamnese">
            <div class="paciente-info">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; margin-bottom: 15px;">
                    <h2 style="margin: 0; display: flex; align-items: center;">
                        <?= htmlspecialchars($dados_oracle['NM_PACIENTE'] ?? 'Paciente não encontrado') ?> 
                        (<?= $dados_oracle['IDADE'] ?? '?' ?> anos)
                        
                        <?php if ($is_aniversario): ?>
                            <span class="badge-aniversario" title="Paciente aniversariante do dia!">
                                <span class="aniversario-icon">🎂</span> Aniversariante
                            </span>
                        <?php endif; ?>
                    </h2>
                    
                    <?php if ($is_aniversario): ?>
                        <div style="background: #fef3c7; color: #92400e; padding: 8px 15px; border-radius: 30px; font-size: 14px; border: 1px solid #fbbf24;">
                            <strong>🎉 Hoje é aniversário deste paciente!</strong>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <strong>Atendimento:</strong> <?= htmlspecialchars($atendimento_id) ?>
                    </div>
                    <div class="info-item">
                        <strong>Setor:</strong> <?= htmlspecialchars($dados_oracle['SETOR'] ?? 'N/I') ?>
                    </div>
                    <div class="info-item">
                        <strong>Leito:</strong> <?= htmlspecialchars($dados_oracle['DS_LEITO'] ?? 'N/I') ?>
                    </div>
                    <div class="info-item">
                        <strong>Médico:</strong> <?= htmlspecialchars($dados_oracle['MEDICO'] ?? 'N/I') ?>
                    </div>
                    <div class="info-item">
                        <strong>Internação:</strong> <?= $dados_oracle['DIAS_INTERNACAO'] ?? '0' ?> dias
                    </div>
                    <div class="info-item">
                        <strong>Especialidade:</strong> <?= htmlspecialchars($dados_oracle['ESPECIALIDADE'] ?? 'N/I') ?>
                    </div>
                </div>
            </div>

            
            <!-- Registros Clínicos -->
            <div class="section">
                <h2>Registros Clínicos</h2>
                
                <?php
                // Extrair informações das evoluções se não tiver nos registros salvos
                if (empty($registros_clinicos) || 
                    (isset($registros_clinicos['Diagnóstico']) && $registros_clinicos['Diagnóstico'] == 'Não informado') ||
                    (isset($registros_clinicos['MUC']) && $registros_clinicos['MUC'] == '? ')) {
                    
                    $info_evolucoes = extrairInformacoesEvolucoes($atendimento_id, 'Completo');
                    $info_formatadas = formatarInformacoesEvolucoes($info_evolucoes);
                    
                    // Mesclar com os registros existentes
                    $registros_clinicos['Diagnóstico'] = $info_formatadas['Diagnóstico'] ?? ($registros_clinicos['Diagnóstico'] ?? 'Não informado');
                    $registros_clinicos['Comorbidade'] = $info_formatadas['Comorbidade'] ?? ($registros_clinicos['Comorbidade'] ?? 'Não informado');
                    $registros_clinicos['Alergias'] = $info_formatadas['Alergias'] ?? ($registros_clinicos['Alergias'] ?? 'Não informado');
                    $registros_clinicos['MUC'] = $info_formatadas['MUC'] ?? ($registros_clinicos['MUC'] ?? 'Não informado');
                }
                ?>
                
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #667eea;">
                        <strong style="color: #4a5568; font-size: 14px;">📋 Diagnóstico:</strong>
                        <div style="margin-top: 8px; color: #2d3748;">
                            <?= nl2br(htmlspecialchars($registros_clinicos['Diagnóstico'] ?? 'Não informado')) ?>
                        </div>
                    </div>
                    
                    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #48bb78;">
                        <strong style="color: #4a5568; font-size: 14px;">🏥 Comorbidades:</strong>
                        <div style="margin-top: 8px; color: #2d3748;">
                            <?= nl2br(htmlspecialchars($registros_clinicos['Comorbidade'] ?? 'Não informado')) ?>
                        </div>
                    </div>
                    
                    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #f56565;">
                        <strong style="color: #4a5568; font-size: 14px;">⚠️ Alergias:</strong>
                        <div style="margin-top: 8px; color: #2d3748;">
                            <?= nl2br(htmlspecialchars($registros_clinicos['Alergias'] ?? 'Não informado')) ?>
                        </div>
                    </div>
                    
                    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #9f7aea;">
                        <strong style="color: #4a5568; font-size: 14px;">💊 MUC (Medicamentos de Uso Contínuo):</strong>
                        <div style="margin-top: 8px; color: #2d3748;">
                            <?= nl2br(htmlspecialchars($registros_clinicos['MUC'] ?? 'Não informado')) ?>
                        </div>
                    </div>
                </div>
                
                <div class="observacao">
                    <label><strong>Observações:</strong></label>
                    <textarea name="observacoes[alergias]" rows="3" 
                            placeholder="Digite suas observações..."><?= htmlspecialchars($observacoes_salvas['alergias'] ?? '') ?></textarea>
                </div>
            </div>

            <?php
            renderizarPainelResultadosTabela(
                'Sinais Vitais',
                $sinais_vitais_oracle,
                'sinais_vitais',
                $observacoes_salvas,
                'Nenhum sinal vital encontrado para o atendimento.',
                'Janela baseada na visão dos últimos sinais vitais e glicemia prescrita.'
            );
            ?>
             
            <!-- Dispositivos -->
            <div class="section">
                <h2>Dispositivos</h2>
                <?php 
                error_log("=== EXIBINDO DISPOSITIVOS NA TELA13 ===");
                error_log("dispositivos_oracle: " . print_r($dispositivos_oracle, true));
                error_log("dispositivos_selecionados (SESSION): " . print_r($_SESSION['dispositivos_selecionados'] ?? [], true));
                
                if (!empty($dispositivos_oracle) && is_array($dispositivos_oracle)): 
                ?>
                    <?php foreach($dispositivos_oracle as $dispositivo => $dias): ?>
                        <div class="med-list">
                            <strong><?= htmlspecialchars($dispositivo) ?>:</strong> 
                            <?= htmlspecialchars($dias) ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="sem-dados">Nenhum dispositivo ativo encontrado.</p>
                <?php endif; ?>
                
                <div class="observacao">
                    <label><strong>Observações sobre Dispositivos:</strong></label>
                    <textarea name="observacoes[dispositivos]" rows="3" 
                            placeholder="Digite suas observações sobre dispositivos..."><?= htmlspecialchars($observacoes_salvas['dispositivos'] ?? '') ?></textarea>
                </div>
            </div>
            
            <!-- Profilaxias -->
            <div class="section">
                <h2>Profilaxias</h2>
                <?php if (!empty($profilaxias_oracle)): ?>
                    <?php 
                    $ordem_profilaxias = [
                        'Úlcera de Estresse (IBP)',
                        'TEV (Anticoagulante)',
                        'Lesão de Córnea',
                        'Antibióticos',
                        'Analgesia',
                        'Diuréticos'
                    ];
                    ?>
                    
                    <?php foreach ($ordem_profilaxias as $tipo): ?>
                        <?php if (isset($profilaxias_oracle[$tipo]) && !empty($profilaxias_oracle[$tipo])): ?>
                            <div style="margin-bottom: 20px;">
                                <strong style="display: block; margin-bottom: 10px; color: #4a5568; font-size: 16px;">
                                    <?= htmlspecialchars($tipo) ?>:
                                </strong>
                                
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <?php foreach ($profilaxias_oracle[$tipo] as $medicamento): ?>
                                        <?php if (is_array($medicamento)): ?>
                                            <?php if ($medicamento['descricao'] === 'Não prescrita'): ?>
                                                <div class="med-list" style="background: #f0f0f0; color: #718096;">
                                                    <em>Não prescrita</em>
                                                </div>
                                            <?php else: ?>
                                                <div class="med-list" style="display: flex; align-items: center; gap: 10px;">
                                                    <span style="color: #667eea; font-size: 16px;">•</span>
                                                    <span style="flex: 1;"><?= htmlspecialchars($medicamento['descricao']) ?></span>
                                                    <?php if (!empty($medicamento['data_inicio'])): ?>
                                                        <span style="font-size: 11px; color: #718096; background: #e2e8f0; padding: 2px 8px; border-radius: 12px;">
                                                            Início: <?= $medicamento['data_inicio'] ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="med-list" style="display: flex; align-items: center; gap: 10px;">
                                                <span style="color: #667eea; font-size: 16px;">•</span>
                                                <span><?= htmlspecialchars($medicamento) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="sem-dados">Nenhuma profilaxia encontrada.</p>
                <?php endif; ?>
                
                <div class="observacao">
                    <label><strong>Observações sobre Profilaxias:</strong></label>
                    <textarea name="observacoes[profilaxias]" rows="3" 
                            placeholder="Digite suas observações sobre profilaxias..."><?= htmlspecialchars($observacoes_salvas['profilaxias'] ?? '') ?></textarea>
                </div>
            </div>
            
            <!-- Medicamentos -->
            <div class="section">
                <h2>Prescrição Médica</h2>
                <?php if (!empty($medicamentos_oracle)): ?>
                    <?php 
                    $ordem = ['Medidas DM', 'Nutrição', 'Outros'];
                    uksort($medicamentos_oracle, function($a, $b) use ($ordem) {
                        $pos_a = array_search($a, $ordem) !== false ? array_search($a, $ordem) : 999;
                        $pos_b = array_search($b, $ordem) !== false ? array_search($b, $ordem) : 999;
                        return $pos_a - $pos_b;
                    });
                    ?>
                    
                    <?php foreach($medicamentos_oracle as $classe => $meds): ?>
                        <?php if (!empty($meds)): ?>
                            <div style="margin-bottom: 20px;">
                                <strong style="display: block; margin-bottom: 10px; color: #4a5568; font-size: 16px;">
                                    <?= htmlspecialchars($classe) ?>:
                                </strong>
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <?php foreach($meds as $med): 
                                        if (is_string($med) && strlen(trim($med)) > 1 && !preg_match('/^[.\s]+$/', $med)):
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
                    <p class="sem-dados">Nenhum medicamento (não profilaxia) encontrado.</p>
                <?php endif; ?>
                
                <div class="observacao">
                    <label><strong>Observações sobre Medicamentos:</strong></label>
                    <textarea name="observacoes[medicamentos]" rows="3" 
                            placeholder="Digite suas observações sobre medicamentos..."><?= htmlspecialchars($observacoes_salvas['medicamentos'] ?? '') ?></textarea>
                </div>
            </div>
            
            <!-- Exames Bioquímicos -->
            <div class="section">
                <h2>Exames Bioquímicos</h2>
                <?php if (!empty($exames_bioquimicos_oracle)): ?>
                    <?php foreach($exames_bioquimicos_oracle as $exame => $dados_exame): 
                        if (($dados_exame['tipo'] ?? '') === 'painel'):
                    ?>
                        <div style="margin-bottom: 18px;">
                            <strong style="display: block; margin-bottom: 10px; color: #4a5568; font-size: 16px;"><?= htmlspecialchars($exame) ?></strong>
                            <div class="painel-tabela-wrapper">
                                <table class="painel-tabela">
                                    <thead>
                                        <tr>
                                            <th>Parâmetro</th>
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
                                                            <div class="<?= $classe_cor ?>"><?= htmlspecialchars($valor !== '' ? $valor : '—') ?><?php if ($unidade !== ''): ?> <span class="painel-unidade"><?= htmlspecialchars($unidade) ?></span><?php endif; ?></div>
                                                            <?php if ($referencia !== ''): ?><small class="painel-ref">VR: <?= htmlspecialchars($referencia) ?></small><?php endif; ?>
                                                            <?php if (!empty($celula['data_coleta']) && $celula['data_coleta'] !== 'N/I'): ?><small class="painel-ref">Coleta: <?= htmlspecialchars($celula['data_coleta']) ?></small><?php endif; ?>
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
                        </div>
                    <?php else:
                        $tem_valor = isset($dados_exame['valor']) && trim((string) $dados_exame['valor']) !== '';
                        $valor_exibir = $tem_valor ? $dados_exame['valor'] : 'Não realizado';
                        $ref_exibir = !empty($dados_exame['ref']) ? $dados_exame['ref'] : 'N/A';
                        $unidade_exibir = !empty($dados_exame['unidade']) ? $dados_exame['unidade'] : '';
                        
                        $is_normal = true;
                        $classe_cor = '';
                        
                        if ($tem_valor && !empty($dados_exame['ref']) && 
                            $dados_exame['valor'] !== 'Não realizado' && 
                            $dados_exame['ref'] !== 'N/A') {
                            $is_normal = verificarExameNormal($dados_exame['valor'], $dados_exame['ref']);
                            $classe_cor = $is_normal ? 'valor-normal' : 'valor-anormal';
                        }
                    ?>
                        <div class="exame-result">
                            <span>
                                <?= htmlspecialchars($exame) ?>
                                <?php if (!empty($dados_exame['data_liberacao'])): ?>
                                    <span class="data-coleta">
                                        Liberado: <?= $dados_exame['data_liberacao'] ?>
                                        <?php if (!empty($dados_exame['data_coleta']) && $dados_exame['data_coleta'] != 'N/I'): ?>
                                            <br><small style="color: #718096;">Coleta: <?= $dados_exame['data_coleta'] ?></small>
                                        <?php endif; ?>
                                    </span>
                                <?php elseif (!empty($dados_exame['data_coleta'])): ?>
                                    <span class="data-coleta">
                                        Coleta: <?= $dados_exame['data_coleta'] ?>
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
                                    <summary style="cursor: pointer; color: #667eea;">Ver histórico de valores</summary>
                                    <div style="margin-top: 5px; padding: 5px; background: #f7fafc;">
                                        <?php foreach($dados_exame['historico'] as $hist): ?>
                                            <div style="font-size: 11px; padding: 2px 0; border-bottom: 1px dashed #e2e8f0;">
                                                <span style="font-weight: bold;"><?= $hist['data_liberacao'] ?? $hist['data_coleta'] ?? 'Data desconhecida' ?>:</span>
                                                <span class="<?= $hist['status'] == 'anormal' ? 'valor-anormal' : 'valor-normal' ?>">
                                                    <?= $hist['valor'] ?> <?= $unidade_exibir ?>
                                                </span>
                                                <?php if (!empty($hist['ref'])): ?>
                                                    <small>(VR: <?= $hist['ref'] ?>)</small>
                                                <?php endif; ?>
                                                <?php if (!empty($hist['data_coleta']) && $hist['data_coleta'] != 'N/I' && isset($hist['data_liberacao'])): ?>
                                                    <br><small style="color: #718096;">Coleta: <?= $hist['data_coleta'] ?></small>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="sem-dados">Nenhum exame bioquímico encontrado no período selecionado.</p>
                <?php endif; ?>
                
                <div class="observacao">
                    <label><strong>Observações sobre Exames Bioquímicos:</strong></label>
                    <textarea name="observacoes[exames_bioquimicos]" rows="3" 
                            placeholder="Digite suas observações sobre os exames bioquímicos..."><?= htmlspecialchars($observacoes_salvas['exames_bioquimicos'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Exames Hematológicos -->
            <div class="section">
                <h2>Exames Hematológicos</h2>
                <?php if (!empty($exames_hematologicos_oracle)): ?>
                    <?php foreach($exames_hematologicos_oracle as $exame => $dados_exame): 
                        if (($dados_exame['tipo'] ?? '') === 'painel'):
                    ?>
                        <div style="margin-bottom: 18px;">
                            <strong style="display: block; margin-bottom: 10px; color: #4a5568; font-size: 16px;"><?= htmlspecialchars($exame) ?></strong>
                            <div class="painel-tabela-wrapper">
                                <table class="painel-tabela">
                                    <thead>
                                        <tr>
                                            <th>Parâmetro</th>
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
                                                            <div class="<?= $classe_cor ?>"><?= htmlspecialchars($valor !== '' ? $valor : '—') ?><?php if ($unidade !== ''): ?> <span class="painel-unidade"><?= htmlspecialchars($unidade) ?></span><?php endif; ?></div>
                                                            <?php if ($referencia !== ''): ?><small class="painel-ref">VR: <?= htmlspecialchars($referencia) ?></small><?php endif; ?>
                                                            <?php if (!empty($celula['data_coleta']) && $celula['data_coleta'] !== 'N/I'): ?><small class="painel-ref">Coleta: <?= htmlspecialchars($celula['data_coleta']) ?></small><?php endif; ?>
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
                        </div>
                    <?php else:
                        $tem_valor = isset($dados_exame['valor']) && trim((string) $dados_exame['valor']) !== '';
                        $valor_exibir = $tem_valor ? $dados_exame['valor'] : 'Não realizado';
                        $ref_exibir = !empty($dados_exame['ref']) ? $dados_exame['ref'] : 'N/A';
                        $unidade_exibir = !empty($dados_exame['unidade']) ? $dados_exame['unidade'] : '';
                        
                        $is_normal = true;
                        $classe_cor = '';
                        
                        if ($tem_valor && !empty($dados_exame['ref']) && 
                            $dados_exame['valor'] !== 'Não realizado' && 
                            $dados_exame['ref'] !== 'N/A') {
                            $is_normal = verificarExameNormal($dados_exame['valor'], $dados_exame['ref']);
                            $classe_cor = $is_normal ? 'valor-normal' : 'valor-anormal';
                        }
                    ?>
                        <div class="exame-result">
                            <span>
                                <?= htmlspecialchars($exame) ?>
                                <?php if (!empty($dados_exame['data_liberacao'])): ?>
                                    <span class="data-coleta">
                                        Liberado: <?= $dados_exame['data_liberacao'] ?>
                                        <?php if (!empty($dados_exame['data_coleta']) && $dados_exame['data_coleta'] != 'N/I'): ?>
                                            <br><small style="color: #718096;">Coleta: <?= $dados_exame['data_coleta'] ?></small>
                                        <?php endif; ?>
                                    </span>
                                <?php elseif (!empty($dados_exame['data_coleta'])): ?>
                                    <span class="data-coleta">
                                        Coleta: <?= $dados_exame['data_coleta'] ?>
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
                                    <summary style="cursor: pointer; color: #667eea;">Ver histórico de valores</summary>
                                    <div style="margin-top: 5px; padding: 5px; background: #f7fafc;">
                                        <?php foreach($dados_exame['historico'] as $hist): ?>
                                            <div style="font-size: 11px; padding: 2px 0; border-bottom: 1px dashed #e2e8f0;">
                                                <span style="font-weight: bold;"><?= $hist['data_liberacao'] ?? $hist['data_coleta'] ?? 'Data desconhecida' ?>:</span>
                                                <span class="<?= $hist['status'] == 'anormal' ? 'valor-anormal' : 'valor-normal' ?>">
                                                    <?= $hist['valor'] ?> <?= $unidade_exibir ?>
                                                </span>
                                                <?php if (!empty($hist['ref'])): ?>
                                                    <small>(VR: <?= $hist['ref'] ?>)</small>
                                                <?php endif; ?>
                                                <?php if (!empty($hist['data_coleta']) && $hist['data_coleta'] != 'N/I' && isset($hist['data_liberacao'])): ?>
                                                    <br><small style="color: #718096;">Coleta: <?= $hist['data_coleta'] ?></small>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            </div>
                        <?php endif; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="sem-dados">Nenhum exame hematológico encontrado no período selecionado.</p>
                <?php endif; ?>
                
                <div class="observacao">
                    <label><strong>Observações sobre Exames Hematológicos:</strong></label>
                    <textarea name="observacoes[exames_hematologicos]" rows="3" 
                            placeholder="Digite suas observações sobre os exames hematológicos..."><?= htmlspecialchars($observacoes_salvas['exames_hematologicos'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- HISTÓRICO CLÍNICO - TIMELINE EM ACORDEÃO -->
            <div class="section">
                <h2>📋 Timeline de Alterações Clínicas</h2>
                
                <?php 
                $tem_itens = false;
                foreach ($timeline as $tipo => $itens) {
                    if (is_array($itens) && !empty($itens)) {
                        $tem_itens = true;
                        break;
                    }
                }
                
                if (!$tem_itens): 
                ?>
                    <div class="sem-dados">
                        <p>😕 Nenhum dado encontrado para o período selecionado.</p>
                        <p style="font-size: 13px; margin-top: 10px;">Tente selecionar um período maior ou verificar se há registros no sistema.</p>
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
                    
                    $total_itens_exibidos = array_sum($contagem_itens);
                    ?>
                    
                    <div class="contador-info">
                        Total de registros encontrados: <strong><?= $total_itens_exibidos ?></strong>
                    </div>
                    
                    <div class="timeline-container" id="timelineAccordion">
                        <?php foreach ($todas_datas as $index => $data): ?>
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

                            // Dispositivos
                            if (!empty($timeline['dispositivos'][$data])) {
                                error_log(">>> Data $data: encontrados " . count($timeline['dispositivos'][$data]) . " dispositivos");
                                foreach ($timeline['dispositivos'][$data] as $item) {
                                    $item['tipo'] = 'dispositivo';
                                    $item['timestamp'] = $item['timestamp'] ?? 0;
                                    $itens_data[] = $item;
                                    error_log("    Adicionado: " . $item['dispositivo'] . " - " . $item['tipo_evento']);
                                }
                                $total_itens_data += count($timeline['dispositivos'][$data]);
                            }                            
                            
                            // Ordenar itens por timestamp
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
                                        <span class="badge-periodo"><?= $periodo_historico ?></span>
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
                                                        $texto_exibicao = $item['texto'];
                                                        
                                                        if (!empty($item['texto_completo'])) {
                                                            $texto_exibicao = $item['texto_completo'];
                                                        }
                                                        
                                                        $texto_exibicao = preg_replace("/\n\s*\n\s*\n/", "\n\n", $texto_exibicao);
                                                        $texto_exibicao = preg_replace("/\n\s*\n/", "\n\n", $texto_exibicao);
                                                        
                                                        $resumo = strlen($texto_exibicao) > 300 ? substr($texto_exibicao, 0, 300) . '...' : $texto_exibicao;
                                                        $texto_completo = $texto_exibicao;
                                                        ?>
                                                        
                                                        <div class="evolucao-texto" id="evolucao-<?= $item['cd_pre_med'] ?? uniqid() ?>">
                                                            <div class="evolucao-resumo">
                                                                <?= nl2br(htmlspecialchars($resumo)) ?>
                                                            </div>
                                                            <div class="evolucao-completo" style="display: none;">
                                                                <?= nl2br(htmlspecialchars($texto_completo)) ?>
                                                            </div>
                                                        </div>
                                                        
                                                        <?php if (strlen($texto_completo) > 300): ?>
                                                            <button type="button" class="btn-ver-mais" onclick="toggleEvolucao(this, '<?= $item['cd_pre_med'] ?? uniqid() ?>')">
                                                                🔽 Ver mais
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <div class="medico">
                                                            👨‍⚕️ <?= htmlspecialchars($item['usuario'] ?? 'Não informado') ?>
                                                            <?php if (!empty($item['tipo'])): ?>
                                                                - <?= $item['tipo'] ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                           

                                            <?php elseif ($item['tipo'] == 'dispositivo'): ?>
                                                <?php $tipo_evento_dispositivo = strtoupper(removerAcentos($item['tipo_evento'] ?? '')); ?>
                                                <?php if ($tipo_evento_dispositivo == 'ATIVO'): ?>
                                                    <!-- Dispositivo Ativo (status atual) -->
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
                                                <?php elseif (strpos($tipo_evento_dispositivo, 'INSERC') === 0): ?>
                                                    <!-- Inserção -->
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
                                                    <!-- Remoção -->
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
            <div class="section">
                <h2>Observações Gerais</h2>
            <?php
            renderizarPainelResultadosTabela(
                'Gasometria Arterial',
                $gasometria_arterial_oracle,
                'gasometria_arterial',
                $observacoes_salvas,
                'Nenhum resultado de gasometria arterial encontrado no período selecionado.'
            );
            ?>

                <textarea name="observacoes[gerais]" rows="5" 
                          placeholder="Digite observações gerais sobre o paciente..."><?= htmlspecialchars($observacoes_salvas['gerais'] ?? '') ?></textarea>
            </div>
            
            <div class="buttons">
                <a href="ver_round.php?id=<?= $dados['round_id'] ?>" class="btn btn-secondary">Voltar</a>
                <button type="submit" class="btn btn-primary">Finalizar Anamnese</button>
            </div>
        </form>
    </div>
    
    <script>
        // Função para toggle do acordeão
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
                    var totalHeight = wrapperHeight + 30;
                    
                    if (totalHeight > 600) {
                        content.style.maxHeight = '600px';
                    } else {
                        content.style.maxHeight = totalHeight + 'px';
                    }
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const painelGasometria = document.querySelector('[data-painel-key="gasometria_arterial"]');
            const secoes = Array.from(document.querySelectorAll('.section'));
            const secaoHematologica = secoes.find((secao) => {
                const titulo = secao.querySelector('h2');
                return titulo && titulo.textContent.trim() === 'Exames Hematológicos';
            });

            if (painelGasometria && secaoHematologica && painelGasometria !== secaoHematologica.nextElementSibling) {
                secaoHematologica.insertAdjacentElement('afterend', painelGasometria);
            }
        });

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
        
        // Auto-resize textareas
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        });
        
        // Auto resize ao carregar
        window.addEventListener('load', function() {
            montarTabelaExamesHistoricos();

            document.querySelectorAll('textarea').forEach(textarea => {
                textarea.style.height = 'auto';
                textarea.style.height = (textarea.scrollHeight) + 'px';
            });
            
            const firstHeader = document.querySelector('.timeline-date-header');
            if (firstHeader) {
                setTimeout(() => {
                    firstHeader.classList.add('active');
                    var content = firstHeader.nextElementSibling;
                    content.classList.add('show');
                    
                    var wrapper = content.querySelector('.timeline-items-wrapper');
                    if (wrapper) {
                        var wrapperHeight = wrapper.scrollHeight;
                        var totalHeight = wrapperHeight + 30;
                        if (totalHeight > 600) {
                            content.style.maxHeight = '600px';
                        } else {
                            content.style.maxHeight = totalHeight + 'px';
                        }
                    }
                }, 100);
            }
        });
        
        // Destacar exames alterados
        document.querySelectorAll('.valor-anormal').forEach(el => {
            el.style.cursor = 'pointer';
            el.setAttribute('title', 'Valor fora do intervalo de referência');
        });

        function toggleEvolucao(button, id) {
            if (window.event) {
                window.event.preventDefault();
            }
            
            const container = document.getElementById('evolucao-' + id);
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

        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('btn-ver-mais')) {
                event.preventDefault();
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

