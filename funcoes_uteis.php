<?php
require_once 'config.php';
require_once 'config_oracle.php';

function obterMockOracleData() {
    static $mockData = null;

    if ($mockData !== null) {
        return $mockData;
    }

    $filePath = __DIR__ . DIRECTORY_SEPARATOR . 'mock_oracle_data.php';
    if (!is_file($filePath)) {
        $mockData = [];
        return $mockData;
    }

    $mockData = require $filePath;
    if (!is_array($mockData)) {
        $mockData = [];
    }

    return $mockData;
}

function obterPacienteMockOraclePorAtendimento($atendimento_id) {
    foreach (obterMockOracleData()['pacientes'] ?? [] as $paciente) {
        if ((int) ($paciente['CD_ATENDIMENTO'] ?? 0) === (int) $atendimento_id) {
            return $paciente;
        }
    }

    return null;
}

function obterPacienteMockOracle($paciente_id, $atendimento_id = null) {
    foreach (obterMockOracleData()['pacientes'] ?? [] as $paciente) {
        $mesmoPaciente = (int) ($paciente['CD_PACIENTE'] ?? 0) === (int) $paciente_id;
        $mesmoAtendimento = $atendimento_id === null ||
            (int) ($paciente['CD_ATENDIMENTO'] ?? 0) === (int) $atendimento_id;

        if ($mesmoPaciente && $mesmoAtendimento) {
            return $paciente;
        }
    }

    return null;
}

function existePacienteMockOracle($paciente_id, $atendimento_id) {
    return obterPacienteMockOracle($paciente_id, $atendimento_id) !== null;
}

function obterColecaoMockOraclePorAtendimento($chave, $atendimento_id, $padrao = []) {
    $dados = obterMockOracleData();
    return $dados[$chave][$atendimento_id] ?? $padrao;
}

function normalizarTextoParaUtf8($valor) {
    if (!is_string($valor) || $valor === '') {
        return $valor;
    }

    if (mb_detect_encoding($valor, 'UTF-8', true) === 'UTF-8') {
        return $valor;
    }

    return mb_convert_encoding($valor, 'UTF-8', 'ISO-8859-1, Windows-1252, UTF-8');
}

/**
 * Funções utilitárias para o sistema MultiCare
 */
function formatarData($data, $formato = 'd/m/Y') {
    if (empty($data)) return '';
    $date = new DateTime($data);
    return $date->format($formato);
}

function mapearTpSituacaoMedicamento($tp_situacao) {
    $tp_situacao = strtolower(trim((string) $tp_situacao));

    $mapa = [
        's' => 'Se necessario',
        'a' => 'A criterio medico',
        'n' => 'Urgente'
    ];

    return $mapa[$tp_situacao] ?? '';
}

function montarDescricaoMedicamentoOracle($medicamento, $descricao = '', $frequencia = '', $tp_situacao = '') {
    $partes = [];

    $medicamento = trim((string) $medicamento);
    $descricao = trim((string) $descricao);
    $frequencia = trim((string) $frequencia);
    $situacao = mapearTpSituacaoMedicamento($tp_situacao);

    if ($medicamento !== '') {
        $partes[] = $medicamento;
    }

    if ($descricao !== '') {
        $partes[] = $descricao;
    }

    $descricao_final = preg_replace('/\s+/', ' ', trim(implode(' ', $partes)));

    if ($frequencia !== '') {
        $descricao_final .= ' - ' . $frequencia;
    }

    if ($situacao !== '') {
        $descricao_final .= ' ' . $situacao;
    }

    return preg_replace('/\s+/', ' ', trim($descricao_final));
}

function isItemMedidasDMOracle($cd_tip_presc, $descricao_tip_presc = '', $medicamento = '') {
    $itens_medidas_dm = [18254, 22533, 22515, 14337, 14338, 22623];
    if (in_array((int) $cd_tip_presc, $itens_medidas_dm, true)) {
        return true;
    }

    $texto = strtoupper(removerAcentos(trim((string) ($descricao_tip_presc ?: $medicamento))));
    if ($texto === '') {
        return false;
    }

    return (
        strpos($texto, 'GLICEMIA CAPILAR') !== false ||
        strpos($texto, 'ESQUEMA INSULINA REGULAR') !== false ||
        strpos($texto, 'ESQUEMA DE INSULINA REGULAR') !== false ||
        strpos($texto, 'KIT HIPOGLICEMIA') !== false
    );
}

function montarDescricaoComponentesItemOracle($componentes) {
    $componentes = trim((string) $componentes);
    if ($componentes === '') {
        return '';
    }

    return 'Componentes: ' . $componentes;
}

function obterNomeItemPrescricaoOracle($nome_produto = '', $nome_tip_presc = '') {
    $nome_produto = trim((string) $nome_produto);
    if ($nome_produto !== '') {
        return $nome_produto;
    }

    return trim((string) $nome_tip_presc);
}

function formatarQuantidadeItemOracle($quantidade) {
    if ($quantidade === null || $quantidade === '') {
        return '';
    }

    $quantidade = trim((string) $quantidade);
    if ($quantidade === '') {
        return '';
    }

    $quantidade_normalizada = str_replace(',', '.', $quantidade);
    if (is_numeric($quantidade_normalizada)) {
        $valor = (float) $quantidade_normalizada;
        if (abs($valor - round($valor)) < 0.00001) {
            return (string) (int) round($valor);
        }

        return rtrim(rtrim(number_format($valor, 2, '.', ''), '0'), '.');
    }

    return $quantidade;
}

function montarDescricaoAdministracaoOracle($quantidade = '', $unidade = '', $via = '') {
    $partes = [];

    $quantidade = formatarQuantidadeItemOracle($quantidade);
    $unidade = trim((string) $unidade);
    $via = trim((string) $via);

    if ($quantidade !== '') {
        $partes[] = $quantidade;
    }

    if ($unidade !== '') {
        $partes[] = $unidade;
    }

    if ($via !== '') {
        $partes[] = $via;
    }

    return trim(implode(' ', $partes));
}

function obterTimestampDataOracleFormatada($valor) {
    $valor = trim((string) $valor);
    if ($valor === '') {
        return 0;
    }

    $formatos = ['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y'];
    foreach ($formatos as $formato) {
        $data = DateTime::createFromFormat($formato, $valor);
        if ($data instanceof DateTime) {
            return $data->getTimestamp();
        }
    }

    $timestamp = strtotime($valor);
    return $timestamp !== false ? $timestamp : 0;
}

function verificarAniversario($data_nascimento) {
    if (empty($data_nascimento)) return false;
    
    // Array de formatos possíveis para tentar
    $formatos = [
        'Y-m-d H:i:s', // 1990-05-15 14:30:00
        'Y-m-d',       // 1990-05-15
        'd/m/Y',       // 15/05/1990
        'd/m/Y H:i:s', // 15/05/1990 14:30:00
        'Ymd',         // 19900515
        'd-m-Y',       // 15-05-1990
        'Y/m/d',       // 1990/05/15
    ];
    
    $data_valida = null;
    
    foreach ($formatos as $formato) {
        $data = DateTime::createFromFormat($formato, $data_nascimento);
        if ($data !== false) {
            $data_valida = $data;
            break;
        }
    }
    
    if (!$data_valida) {
        $timestamp = strtotime($data_nascimento);
        if ($timestamp !== false && $timestamp > 0) {
            $data_valida = new DateTime();
            $data_valida->setTimestamp($timestamp);
        }
    }
    
    if (!$data_valida) {
        return false;
    }
    
    $hoje = new DateTime();
    return ($data_valida->format('m-d') == $hoje->format('m-d'));
}

/**
 * VERIFICA SE EXAME ESTÁ DENTRO DO VALOR DE REFERÊNCIA - DEFINIDA ANTES DE SER USADA
 */
function verificarExameNormal($valor, $valor_referencia) {
    if (empty($valor) || $valor === 'null' || $valor === 'NULL' || $valor === '') {
        return true;
    }
    $valor_num = normalizarNumeroLaboratorial($valor);
    if ($valor_num === null) {
        return true;
    }
    $ref = normalizarTextoParaUtf8(trim((string) $valor_referencia));
    $ref = str_replace([chr(226) . chr(137) . chr(164), chr(226) . chr(137) . chr(165)], ['<=', '>='], $ref);
    if (strpos($ref, '-') !== false) {
        $partes = preg_split('/\s*-\s*/', $ref);
        if (count($partes) === 2) {
            $min = normalizarNumeroLaboratorial($partes[0]);
            $max = normalizarNumeroLaboratorial($partes[1]);
            if ($min === null || $max === null) {
                return true;
            }
            return ($valor_num >= $min && $valor_num <= $max);
        }
    } elseif (strpos($ref, '<=') === 0) {
        $max = normalizarNumeroLaboratorial(substr($ref, 2));
        return $max === null ? true : ($valor_num <= $max);
    } elseif (strpos($ref, '>=') === 0) {
        $min = normalizarNumeroLaboratorial(substr($ref, 2));
        return $min === null ? true : ($valor_num >= $min);
    } elseif (strpos($ref, '<') === 0) {
        $max = normalizarNumeroLaboratorial(substr($ref, 1));
        return $max === null ? true : ($valor_num < $max);
    } elseif (strpos($ref, '>') === 0) {
        $min = normalizarNumeroLaboratorial(substr($ref, 1));
        return $min === null ? true : ($valor_num > $min);
    }
    return true;
}

function normalizarNumeroLaboratorial($valor) {
    if ($valor === null) {
        return null;
    }
    $valor = trim(normalizarTextoParaUtf8((string) $valor));
    if ($valor === '' || strtoupper($valor) === 'NULL') {
        return null;
    }
    $valor = preg_replace('/[^0-9,\.\-]/', '', $valor);
    if ($valor === '' || $valor === '-' || $valor === ',' || $valor === '.') {
        return null;
    }
    if ($valor[0] === '.' || $valor[0] === ',') {
        $valor = '0' . $valor;
    } elseif (strpos($valor, '-.') === 0 || strpos($valor, '-,') === 0) {
        $valor = '-0' . substr($valor, 1);
    }
    $tem_virgula = strpos($valor, ',') !== false;
    $tem_ponto = strpos($valor, '.') !== false;
    if ($tem_virgula && $tem_ponto) {
        $ultima_virgula = strrpos($valor, ',');
        $ultimo_ponto = strrpos($valor, '.');
        if ($ultimo_ponto > $ultima_virgula) {
            $valor = str_replace(',', '', $valor);
        } else {
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        }
    } elseif ($tem_virgula) {
        if (substr_count($valor, ',') > 1) {
            $partes = explode(',', $valor);
            $decimal = array_pop($partes);
            $valor = implode('', $partes) . '.' . $decimal;
        } else {
            $valor = str_replace(',', '.', $valor);
        }
    } elseif ($tem_ponto) {
        if (substr_count($valor, '.') > 1) {
            $partes = explode('.', $valor);
            $decimal = array_pop($partes);
            $valor = implode('', $partes) . '.' . $decimal;
        } elseif (preg_match('/^\-?\d+\.\d{3}$/', $valor)) {
            $valor = str_replace('.', '', $valor);
        }
    }
    return is_numeric($valor) ? (float) $valor : null;
}

function normalizarValorReferenciaOracle($valor) {
    if ($valor === null) {
        return null;
    }
    $valor = trim(normalizarTextoParaUtf8((string) $valor));
    if ($valor === '' || strtoupper($valor) === 'NULL') {
        return null;
    }
    if ($valor[0] === '.' || $valor[0] === ',') {
        $valor = '0' . $valor;
    }
    if (normalizarNumeroLaboratorial($valor) !== null) {
        $valor = str_replace('.', ',', $valor);
    }
    return $valor;
}

function montarReferenciaExameOracle($inicio_normal, $fim_normal, $limite_inicio, $limite_fim, $fallback = '') {
    $inicio_normal = normalizarValorReferenciaOracle($inicio_normal);
    $fim_normal = normalizarValorReferenciaOracle($fim_normal);
    $limite_inicio = normalizarValorReferenciaOracle($limite_inicio);
    $limite_fim = normalizarValorReferenciaOracle($limite_fim);

    if ($inicio_normal !== null && $fim_normal !== null) {
        return $inicio_normal . '-' . $fim_normal;
    }

    if ($inicio_normal !== null) {
        return '>=' . $inicio_normal;
    }

    if ($fim_normal !== null) {
        return '<=' . $fim_normal;
    }

    if ($limite_inicio !== null && $limite_fim !== null) {
        return $limite_inicio . '-' . $limite_fim;
    }

    if ($limite_inicio !== null) {
        return '>=' . $limite_inicio;
    }

    if ($limite_fim !== null) {
        return '<=' . $limite_fim;
    }

    return trim((string) $fallback);
}

function obterReferenciaExameDoRowOracle($row, $fallback = '') {
    if (!is_array($row)) {
        return trim((string) $fallback);
    }

    return montarReferenciaExameOracle(
        $row['VL_NORMAL_ABSO_REF_INICIO'] ?? null,
        $row['VL_NORMAL_ABSO_REF_FIM'] ?? null,
        $row['VL_LIMITE_ABSO_REF_INICIO'] ?? null,
        $row['VL_LIMITE_ABSO_REF_FIM'] ?? null,
        $fallback
    );
}

function obterUnidadeExameDoRowOracle($row, $fallback = '') {
    if (!is_array($row)) {
        return trim((string) $fallback);
    }

    $unidade = trim((string) ($row['UNIDADE'] ?? ''));
    return $unidade !== '' ? $unidade : trim((string) $fallback);
}

function obterResultadosOracleComFallback($sql_principal, $sql_fallback, $params, $contexto_log) {
    $result = executarOracleQuery($sql_principal, $params);

    if ($result) {
        return $result;
    }

    error_log("Fallback Oracle acionado para {$contexto_log}");
    return executarOracleQuery($sql_fallback, $params);
}

function normalizarDescricaoMedicacaoTimeline($descricao) {
    $descricao = strtoupper(removerAcentos(trim((string) $descricao)));
    $descricao = preg_replace('/\s+SUSPENSO$/', '', $descricao);
    return preg_replace('/\s+/', ' ', $descricao);
}

function deduplicarMedicacoesTimelineMesmoHorario(array $itens) {
    $deduplicados = [];

    foreach ($itens as $item) {
        $descricao = trim((string) ($item['medicamento'] ?? ''));
        $dataHora = trim((string) ($item['data_hora'] ?? ''));
        if ($descricao === '' || $dataHora === '') {
            $deduplicados[] = $item;
            continue;
        }

        $descricaoNormalizada = normalizarDescricaoMedicacaoTimeline($descricao);
        $substituiu = false;

        foreach ($deduplicados as $indice => $existente) {
            $descricaoExistente = trim((string) ($existente['medicamento'] ?? ''));
            $dataHoraExistente = trim((string) ($existente['data_hora'] ?? ''));

            if ($dataHoraExistente !== $dataHora) {
                continue;
            }

            $existenteNormalizada = normalizarDescricaoMedicacaoTimeline($descricaoExistente);
            $mesmoMedicamento = (
                $descricaoNormalizada === $existenteNormalizada ||
                str_contains($descricaoNormalizada, $existenteNormalizada) ||
                str_contains($existenteNormalizada, $descricaoNormalizada)
            );

            if (!$mesmoMedicamento) {
                continue;
            }

            if (mb_strlen($descricao) > mb_strlen($descricaoExistente)) {
                $deduplicados[$indice] = $item;
            }

            $substituiu = true;
            break;
        }

        if (!$substituiu) {
            $deduplicados[] = $item;
        }
    }

    return array_values($deduplicados);
}

function logSistema($usuario_id, $acao, $descricao, $tabela = null, $registro_id = null) {
    $conn = getConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $conn->prepare("
        INSERT INTO logs_sistema 
        (usuario_id, acao, descricao, tabela_afetada, registro_id, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->bind_param("isssiss", $usuario_id, $acao, $descricao, $tabela, $registro_id, $ip, $user_agent);
    return $stmt->execute();
}

function excluirRoundComLog($round_id, $usuario_id) {
    $conn = getConnection();
    $round_id = (int) $round_id;
    $usuario_id = (int) $usuario_id;

    $query = "SELECT id, status, data_round FROM rounds WHERE id = ? AND usuario_id = ?";
    $stmt = $conn->prepare($query);

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ii", $round_id, $usuario_id);
    $stmt->execute();
    $round = $stmt->get_result()->fetch_assoc();

    if (!$round) {
        return false;
    }

    $conn->begin_transaction();

    try {
        $query = "DELETE FROM round_pacientes WHERE round_id = ?";
        $stmt = $conn->prepare($query);

        if (!$stmt) {
            throw new Exception($conn->error);
        }

        $stmt->bind_param("i", $round_id);
        $stmt->execute();

        $query = "DELETE FROM rounds WHERE id = ? AND usuario_id = ?";
        $stmt = $conn->prepare($query);

        if (!$stmt) {
            throw new Exception($conn->error);
        }

        $stmt->bind_param("ii", $round_id, $usuario_id);
        $stmt->execute();

        if ($stmt->affected_rows <= 0) {
            throw new Exception('Round nao encontrado para exclusao.');
        }

        $descricao = sprintf(
            "Round #%d excluido. Status anterior: %s. Data do round: %s.",
            $round_id,
            $round['status'] ?? 'desconhecido',
            $round['data_round'] ?? 'nao informada'
        );

        if (!logSistema($usuario_id, 'DELETE', $descricao, 'rounds', $round_id)) {
            throw new Exception('Falha ao registrar log da exclusao do round.');
        }

        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('Erro ao excluir round com log: ' . $e->getMessage());
        return false;
    }
}

function obterObservacoesAnamnese($round_paciente_id) {
    $conn = getConnection();
    
    $query = "SELECT observacoes FROM anamneses WHERE round_paciente_id = ?";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        error_log("Erro ao preparar query: " . $conn->error);
        return [];
    }
    
    $stmt->bind_param("i", $round_paciente_id);
    
    if (!$stmt->execute()) {
        error_log("Erro ao executar query: " . $stmt->error);
        return [];
    }
    
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (!empty($row['observacoes'])) {
            $observacoes = json_decode($row['observacoes'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $observacoes;
            } else {
                error_log("Erro ao decodificar JSON: " . json_last_error_msg());
            }
        }
    }
    
    return [];
}

function obterSetoresOracle() {
    if (isOracleMockMode()) {
        return obterMockOracleData()['setores'] ?? [];
    }

    $sql = "
        SELECT DISTINCT 
            UNID_INT.CD_UNID_INT,
            UNID_INT.DS_UNID_INT,
            MULTI_EMPRESAS.DS_MULTI_EMPRESA
        FROM 
            DBAMV.UNID_INT
            INNER JOIN DBAMV.SETOR ON UNID_INT.CD_SETOR = SETOR.CD_SETOR
            INNER JOIN DBAMV.MULTI_EMPRESAS ON SETOR.CD_MULTI_EMPRESA = MULTI_EMPRESAS.CD_MULTI_EMPRESA
        WHERE 
            UPPER(UNID_INT.DS_UNID_INT) LIKE '%UTI%'
            OR UPPER(UNID_INT.DS_UNID_INT) LIKE '%ALA SÃO JOSE%'
            OR cd_unid_int = 19
            OR UPPER(UNID_INT.DS_UNID_INT) LIKE '%ALA SAO BENTO%'
        ORDER BY 
            UNID_INT.DS_UNID_INT
    ";
    
    $result = executarOracleQuery($sql);
    $setores = [];
    
    if ($result) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $setores[] = [
                'id' => $row['CD_UNID_INT'],
                'nome' => $row['DS_UNID_INT'],
                'sigla' => 'HOSP'
            ];
        }
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }
    
    return $setores;
}

/**
 * Obtém todos os pacientes internados nos setores selecionados
 */
function obterPacientesInternadosOracle($setores_ids) {
    if (empty($setores_ids)) {
        return [];
    }

    if (isOracleMockMode()) {
        $setores_ids = array_map('intval', $setores_ids);
        $pacientes = [];

        foreach (obterMockOracleData()['pacientes'] ?? [] as $paciente) {
            if (in_array((int) ($paciente['SETOR_ID'] ?? 0), $setores_ids, true)) {
                $pacientes[] = $paciente;
            }
        }

        return $pacientes;
    }
    
    $setores_list = implode(',', array_map('intval', $setores_ids));
    
    $sql = "
        SELECT DISTINCT
            PACIENTE.CD_PACIENTE,
            ATENDIME.CD_ATENDIMENTO,
            PACIENTE.NM_PACIENTE,
            PACIENTE.DT_NASCIMENTO,
            PACIENTE.NM_MAE,
            UNID_INT.DS_UNID_INT AS SETOR,
            UNID_INT.CD_UNID_INT AS SETOR_ID,
            LEITO.DS_LEITO,
            PRESTADOR.NM_PRESTADOR AS MEDICO,
            TIP_PRESTA.NM_TIP_PRESTA AS ESPECIALIDADE,
            TRUNC(SYSDATE) - TRUNC(ATENDIME.DT_ATENDIMENTO) AS DIAS_INTERNACAO,
            ATENDIME.DT_ATENDIMENTO AS DATA_INTERNACAO,
            FLOOR(MONTHS_BETWEEN(SYSDATE, PACIENTE.DT_NASCIMENTO) / 12) AS IDADE
        FROM DBAMV.UNID_INT
        INNER JOIN DBAMV.LEITO ON UNID_INT.CD_UNID_INT = LEITO.CD_UNID_INT
        INNER JOIN DBAMV.ATENDIME ON LEITO.CD_LEITO = ATENDIME.CD_LEITO
            AND ATENDIME.TP_ATENDIMENTO = 'I'
            AND ATENDIME.DT_ALTA IS NULL  -- IMPORTANTE: Só pacientes internados
        INNER JOIN DBAMV.PACIENTE ON ATENDIME.CD_PACIENTE = PACIENTE.CD_PACIENTE
        LEFT JOIN DBAMV.PRESTADOR ON ATENDIME.CD_PRESTADOR = PRESTADOR.CD_PRESTADOR
        LEFT JOIN DBAMV.TIP_PRESTA ON PRESTADOR.CD_TIP_PRESTA = TIP_PRESTA.CD_TIP_PRESTA
        WHERE UNID_INT.CD_UNID_INT IN ($setores_list)
          AND LEITO.TP_SITUACAO = 'A'
        ORDER BY UNID_INT.DS_UNID_INT, LEITO.DS_LEITO
    ";
    
    $result = executarOracleQuery($sql);
    $pacientes = [];
    
    if ($result) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            array_walk_recursive($row, function(&$item) {
                if (is_string($item)) {
                    $item = normalizarTextoParaUtf8($item);
                }
            });
            
            $pacientes[] = $row;
        }
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }
    
    return $pacientes;
}

function obterDadosCompletosPacienteOracle($paciente_id, $atendimento_id, $periodo = 'Últimas 24 horas') {
    if (isOracleMockMode()) {
        return obterPacienteMockOracle($paciente_id, $atendimento_id);
    }

    $dias = obterDiasPorPeriodo($periodo);
    
    $sql = "
        SELECT DISTINCT
            PACIENTE.CD_PACIENTE,
            PACIENTE.NM_PACIENTE,
            PACIENTE.DT_NASCIMENTO,
            PACIENTE.NM_MAE,
            TRUNC(MONTHS_BETWEEN(SYSDATE, PACIENTE.DT_NASCIMENTO)/12) AS IDADE,
            ATENDIME.CD_ATENDIMENTO,
            ATENDIME.DT_ATENDIMENTO AS DATA_INTERNACAO,
            UNID_INT.DS_UNID_INT AS SETOR,
            LEITO.DS_LEITO,
            PRESTADOR.NM_PRESTADOR AS MEDICO,
            TIP_PRESTA.NM_TIP_PRESTA AS ESPECIALIDADE,
            TRUNC(SYSDATE) - TRUNC(ATENDIME.DT_ATENDIMENTO) AS DIAS_INTERNACAO,
            
            (SELECT MIN(CID.CD_CID || ' - ' || CID.DS_CID)
             FROM DBAMV.DIAGNOSTICO_ATENDIME DA
             LEFT JOIN DBAMV.CID ON DA.CD_CID = CID.CD_CID
             WHERE DA.CD_ATENDIMENTO = ATENDIME.CD_ATENDIMENTO
               AND ROWNUM = 1) AS DIAGNOSTICO_PRINCIPAL,
            
            (SELECT MIN(S.DS_SUBSTANCIA)
             FROM DBAMV.HIST_SUBS_PAC HSP
             LEFT JOIN DBAMV.SUBSTANCIA S ON HSP.CD_SUBSTANCIA = S.CD_SUBSTANCIA
             WHERE HSP.CD_PACIENTE = PACIENTE.CD_PACIENTE
               AND HSP.DH_CANCELAMENTO IS NULL
               AND NVL(HSP.SN_ATIVO, 'N') = 'S'
               AND NVL(HSP.TP_ALERGIA, 'N') NOT IN ('N', 'D')
               AND ROWNUM = 1) AS ALERGIA
            
        FROM DBAMV.ATENDIME
        INNER JOIN DBAMV.PACIENTE ON ATENDIME.CD_PACIENTE = PACIENTE.CD_PACIENTE
        LEFT JOIN DBAMV.LEITO ON ATENDIME.CD_LEITO = LEITO.CD_LEITO
        LEFT JOIN DBAMV.UNID_INT ON LEITO.CD_UNID_INT = UNID_INT.CD_UNID_INT
        LEFT JOIN DBAMV.PRESTADOR ON ATENDIME.CD_PRESTADOR = PRESTADOR.CD_PRESTADOR
        LEFT JOIN DBAMV.TIP_PRESTA ON PRESTADOR.CD_TIP_PRESTA = TIP_PRESTA.CD_TIP_PRESTA
        WHERE PACIENTE.CD_PACIENTE = :paciente_id
          AND ATENDIME.CD_ATENDIMENTO = :atendimento_id
    ";
    
    $params = [
        ':paciente_id' => $paciente_id,
        ':atendimento_id' => $atendimento_id
    ];
    
    $result = executarOracleQuery($sql, $params);
    
    if ($result && $row = oci_fetch_assoc($result['stid'])) {
        $comorbidades = obterComorbidadesPacienteOracle($atendimento_id, $periodo);
        $row['COMORBIDADES'] = $comorbidades;
        
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
        return $row;
    }
    
    return null;
}

/**
 * Obtém comorbidades do paciente com base no período
 */
function obterComorbidadesPacienteOracle($atendimento_id, $periodo = 'Últimas 24 horas') {
    if (isOracleMockMode()) {
        $paciente = obterPacienteMockOraclePorAtendimento($atendimento_id);
        return $paciente['COMORBIDADES'] ?? 'Nao informado';
    }

    $dias = obterDiasPorPeriodo($periodo);
    
    $sql = "
        SELECT CID.DS_CID
        FROM DBAMV.HIST_DOENCAS_ATU HD
        LEFT JOIN DBAMV.CID ON HD.CD_CID = CID.CD_CID
        WHERE HD.CD_ATENDIMENTO = :atendimento_id
          AND HD.DT_REGISTRO >= SYSDATE - $dias
        AND ROWNUM <= 5
    ";
    
    $params = [':atendimento_id' => $atendimento_id];
    $result = executarOracleQuery($sql, $params);
    
    $comorbidades = [];
    if ($result) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            if (!empty($row['DS_CID'])) {
                $comorbidades[] = $row['DS_CID'];
            }
        }
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }
    
    return !empty($comorbidades) ? implode('; ', $comorbidades) : 'Não informado';
}

/**
 * Converte período para número de dias
 */
function obterDiasPorPeriodo($periodo) {
    switch ($periodo) {
        case 'Últimas 24 horas':
            return 1;
        case 'Últimos 3 dias':
            return 3;
        case 'Últimos 7 dias':
            return 7;
        case 'Completo':
            return 9999;
        default:
            return 7;
    }
}

function obterExamesBioquimicosPacienteOracle($atendimento_id, $periodo = 'Últimas 24 horas', $data_inicio = null, $data_fim = null) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('exames_bioquimicos', $atendimento_id, []);
    }

    $exames = [
        'Potássio' => ['ref' => '3.5-5.0', 'unidade' => 'mEq/L', 'like' => '%POTASSIO%'],
        'Sódio' => ['ref' => '135-145', 'unidade' => 'mEq/L', 'like' => '%SODIO%'],
        'Ureia' => ['ref' => '10-50', 'unidade' => 'mg/dL', 'like' => '%UREIA%'],
        'Creatinina' => ['ref' => '0.6-1.2', 'unidade' => 'mg/dL', 'like' => '%CREATININA%'],
        'TGO' => ['ref' => '<40', 'unidade' => 'U/L', 'like' => '%TGO%'],
        'TGP' => ['ref' => '<41', 'unidade' => 'U/L', 'like' => '%TGP%'],
        'Magnésio' => ['ref' => '1.7-2.2', 'unidade' => 'mg/dL', 'like' => '%MAGNESIO%'],
        'Cálcio' => ['ref' => '8.5-10.5', 'unidade' => 'mg/dL', 'like' => '%CALCIO IONICO%'],
        'Fósforo' => ['ref' => '2.5-4.5', 'unidade' => 'mg/dL', 'like' => '%FOSFORO%'],
        'Albumina' => ['ref' => '3.5-5.0', 'unidade' => 'g/dL', 'like' => '%ALBUMINA%'],
        'Lactato' => ['ref' => '4.5-19.8', 'unidade' => 'mmol/L', 'like' => '%LACTATO%'],
        'PCR' => ['ref' => '0-6', 'unidade' => 'mg/dL', 'like' => '%PROTEINA C REA%']
    ];
    
    if (!$data_inicio) {
        $dias = obterDiasPorPeriodo($periodo);
        $data_inicio = new DateTime();
        $data_inicio->modify("-{$dias} days");
        $data_inicio->setTime(0, 0, 0);
    }
    
    if (!$data_fim) {
        $data_fim = new DateTime();
        $data_fim->setTime(23, 59, 59);
    }
    
    $resultados = [];
    
    foreach ($exames as $exame_nome => $config) {
        // Buscar TODOS os resultados deste exame usando a data de liberação (dt_assinado)
        $sql = "
            SELECT 
                RE.DS_RESULTADO AS VALOR,
                RE.DS_UNIDADE AS UNIDADE,
                RE.VL_NORMAL_ABSO_REF_INICIO AS VL_NORMAL_ABSO_REF_INICIO,
                RE.VL_NORMAL_ABSO_REF_FIM AS VL_NORMAL_ABSO_REF_FIM,
                RE.VL_LIMITE_ABSO_REF_INICIO AS VL_LIMITE_ABSO_REF_INICIO,
                RE.VL_LIMITE_ABSO_REF_FIM AS VL_LIMITE_ABSO_REF_FIM,
                TO_CHAR(ITPED_LAB.DT_ASSINADO, 'DD/MM/YYYY HH24:MI') AS DATA_LIBERACAO,
                ITPED_LAB.DT_ASSINADO AS DATA_ORDENACAO,
                PL.DT_COLETA AS DATA_COLETA_ORIGINAL
            FROM DBAMV.PED_LAB PL
            INNER JOIN DBAMV.ITPED_LAB ON PL.CD_PED_LAB = ITPED_LAB.CD_PED_LAB
            INNER JOIN DBAMV.RES_EXA RE ON ITPED_LAB.CD_ITPED_LAB = RE.CD_ITPED_LAB
            INNER JOIN DBAMV.EXA_LAB EXA ON RE.CD_EXA_LAB = EXA.CD_EXA_LAB
            WHERE PL.CD_ATENDIMENTO = :atendimento_id
              AND RE.DS_RESULTADO IS NOT NULL
              AND UPPER(EXA.NM_EXA_LAB) LIKE '{$config['like']}'
              AND ITPED_LAB.DT_ASSINADO BETWEEN TO_DATE(:data_inicio, 'YYYY-MM-DD HH24:MI:SS') 
                                           AND TO_DATE(:data_fim, 'YYYY-MM-DD HH24:MI:SS')
              AND ITPED_LAB.SN_ASSINADO = 'S'
            ORDER BY ITPED_LAB.DT_ASSINADO DESC
        ";

        $sql_fallback = "
            SELECT 
                RE.DS_RESULTADO AS VALOR,
                RE.DS_UNIDADE AS UNIDADE,
                TO_CHAR(ITPED_LAB.DT_ASSINADO, 'DD/MM/YYYY HH24:MI') AS DATA_LIBERACAO,
                ITPED_LAB.DT_ASSINADO AS DATA_ORDENACAO,
                PL.DT_COLETA AS DATA_COLETA_ORIGINAL
            FROM DBAMV.PED_LAB PL
            INNER JOIN DBAMV.ITPED_LAB ON PL.CD_PED_LAB = ITPED_LAB.CD_PED_LAB
            INNER JOIN DBAMV.RES_EXA RE ON ITPED_LAB.CD_ITPED_LAB = RE.CD_ITPED_LAB
            INNER JOIN DBAMV.EXA_LAB EXA ON RE.CD_EXA_LAB = EXA.CD_EXA_LAB
            WHERE PL.CD_ATENDIMENTO = :atendimento_id
              AND RE.DS_RESULTADO IS NOT NULL
              AND UPPER(EXA.NM_EXA_LAB) LIKE '{$config['like']}'
              AND ITPED_LAB.DT_ASSINADO BETWEEN TO_DATE(:data_inicio, 'YYYY-MM-DD HH24:MI:SS') 
                                           AND TO_DATE(:data_fim, 'YYYY-MM-DD HH24:MI:SS')
              AND ITPED_LAB.SN_ASSINADO = 'S'
            ORDER BY ITPED_LAB.DT_ASSINADO DESC
        ";
        
        $params = [
            ':atendimento_id' => $atendimento_id,
            ':data_inicio' => $data_inicio->format('Y-m-d H:i:s'),
            ':data_fim' => $data_fim->format('Y-m-d H:i:s')
        ];
        
        $result = obterResultadosOracleComFallback($sql, $sql_fallback, $params, "exames bioquimicos {$exame_nome}");
        $exames_encontrados = [];
        
        if ($result) {
            while ($row = oci_fetch_assoc($result['stid'])) {
                $referencia = obterReferenciaExameDoRowOracle($row, $config['ref']);
                $unidade = obterUnidadeExameDoRowOracle($row, $config['unidade']);

                $exames_encontrados[] = [
                    'valor' => $row['VALOR'],
                    'ref' => $referencia,
                    'unidade' => $unidade,
                    'data_liberacao' => $row['DATA_LIBERACAO'],
                    'data_coleta_original' => $row['DATA_COLETA_ORIGINAL'],
                    'data_ordenacao' => $row['DATA_ORDENACAO']
                ];
            }
            oci_free_statement($result['stid']);
            oci_close($result['conn']);
        }
        
        if (!empty($exames_encontrados)) {
            $mais_recente = $exames_encontrados[0];
            
            $resultados[$exame_nome] = [
                'valor' => $mais_recente['valor'],
                'ref' => $mais_recente['ref'],
                'unidade' => $mais_recente['unidade'],
                'data_liberacao' => $mais_recente['data_liberacao'],
                'data_coleta' => !empty($mais_recente['data_coleta_original']) ? 
                                 date('d/m/Y', strtotime($mais_recente['data_coleta_original'])) : 'N/I',
                'historico' => []
            ];
            
            for ($i = 1; $i < count($exames_encontrados); $i++) {
                $resultados[$exame_nome]['historico'][] = [
                    'valor' => $exames_encontrados[$i]['valor'],
                    'data_liberacao' => $exames_encontrados[$i]['data_liberacao'],
                    'data_coleta' => !empty($exames_encontrados[$i]['data_coleta_original']) ? 
                                     date('d/m/Y', strtotime($exames_encontrados[$i]['data_coleta_original'])) : 'N/I',
                    'ref' => $exames_encontrados[$i]['ref'],
                    'unidade' => $exames_encontrados[$i]['unidade'],
                    'status' => verificarExameNormal($exames_encontrados[$i]['valor'], $exames_encontrados[$i]['ref']) ? 'normal' : 'anormal'
                ];
            }
        }
    }
    
    return $resultados;
}

function obterExamesHematologicosPacienteOracle($atendimento_id, $periodo = 'Últimas 24 horas', $data_inicio = null, $data_fim = null) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('exames_hematologicos', $atendimento_id, []);
    }

    $exames = [
        'Hemácias' => ['ref' => '4.5-5.5', 'unidade' => 'milhões/mm³', 'campo' => 'HEMACIAS'],
        'Hemoglobina' => ['ref' => '13-17', 'unidade' => 'g/dL', 'campo' => 'HEMOGLOBINA'],
        'Hematócrito' => ['ref' => '40-45', 'unidade' => '%', 'campo' => 'HEMATOCRITO'],
        'Leucócitos' => ['ref' => '4000-10000', 'unidade' => 'mm³', 'campo' => 'LEUCOCITOS'],
        'Bastonetes' => ['ref' => '0-5', 'unidade' => '%', 'campo' => 'BASTONETES'],
        'Plaquetas' => ['ref' => '150.000-400.000', 'unidade' => 'mm³', 'campo' => 'PLAQUETAS']
    ];
    
    if (!$data_inicio) {
        $dias = obterDiasPorPeriodo($periodo);
        $data_inicio = new DateTime();
        $data_inicio->modify("-{$dias} days");
        $data_inicio->setTime(0, 0, 0);
    }
    
    if (!$data_fim) {
        $data_fim = new DateTime();
        $data_fim->setTime(23, 59, 59);
    }
    
    $resultados = [];
    
    foreach ($exames as $exame_nome => $config) {
        $sql = "
            SELECT 
                RE.DS_RESULTADO AS VALOR,
                RE.DS_UNIDADE AS UNIDADE,
                RE.VL_NORMAL_ABSO_REF_INICIO AS VL_NORMAL_ABSO_REF_INICIO,
                RE.VL_NORMAL_ABSO_REF_FIM AS VL_NORMAL_ABSO_REF_FIM,
                RE.VL_LIMITE_ABSO_REF_INICIO AS VL_LIMITE_ABSO_REF_INICIO,
                RE.VL_LIMITE_ABSO_REF_FIM AS VL_LIMITE_ABSO_REF_FIM,
                TO_CHAR(ITPED_LAB.DT_ASSINADO, 'DD/MM/YYYY HH24:MI') AS DATA_LIBERACAO,
                ITPED_LAB.DT_ASSINADO AS DATA_ORDENACAO,
                PL.DT_COLETA AS DATA_COLETA_ORIGINAL
            FROM DBAMV.PED_LAB PL
            INNER JOIN DBAMV.ITPED_LAB ON PL.CD_PED_LAB = ITPED_LAB.CD_PED_LAB
            INNER JOIN DBAMV.RES_EXA RE ON ITPED_LAB.CD_ITPED_LAB = RE.CD_ITPED_LAB
            INNER JOIN DBAMV.EXA_LAB EXA ON RE.CD_EXA_LAB = EXA.CD_EXA_LAB
            WHERE PL.CD_ATENDIMENTO = :atendimento_id
              AND RE.DS_RESULTADO IS NOT NULL
              AND UPPER(EXA.NM_EXA_LAB) = 'HEMOGRAMA COMPLETO'
              AND UPPER(RE.NM_CAMPO) = '{$config['campo']}'
              AND ITPED_LAB.DT_ASSINADO BETWEEN TO_DATE(:data_inicio, 'YYYY-MM-DD HH24:MI:SS') 
                                           AND TO_DATE(:data_fim, 'YYYY-MM-DD HH24:MI:SS')
              AND ITPED_LAB.SN_ASSINADO = 'S'
            ORDER BY ITPED_LAB.DT_ASSINADO DESC
        ";

        $sql_fallback = "
            SELECT 
                RE.DS_RESULTADO AS VALOR,
                RE.DS_UNIDADE AS UNIDADE,
                TO_CHAR(ITPED_LAB.DT_ASSINADO, 'DD/MM/YYYY HH24:MI') AS DATA_LIBERACAO,
                ITPED_LAB.DT_ASSINADO AS DATA_ORDENACAO,
                PL.DT_COLETA AS DATA_COLETA_ORIGINAL
            FROM DBAMV.PED_LAB PL
            INNER JOIN DBAMV.ITPED_LAB ON PL.CD_PED_LAB = ITPED_LAB.CD_PED_LAB
            INNER JOIN DBAMV.RES_EXA RE ON ITPED_LAB.CD_ITPED_LAB = RE.CD_ITPED_LAB
            INNER JOIN DBAMV.EXA_LAB EXA ON RE.CD_EXA_LAB = EXA.CD_EXA_LAB
            WHERE PL.CD_ATENDIMENTO = :atendimento_id
              AND RE.DS_RESULTADO IS NOT NULL
              AND UPPER(EXA.NM_EXA_LAB) = 'HEMOGRAMA COMPLETO'
              AND UPPER(RE.NM_CAMPO) = '{$config['campo']}'
              AND ITPED_LAB.DT_ASSINADO BETWEEN TO_DATE(:data_inicio, 'YYYY-MM-DD HH24:MI:SS') 
                                           AND TO_DATE(:data_fim, 'YYYY-MM-DD HH24:MI:SS')
              AND ITPED_LAB.SN_ASSINADO = 'S'
            ORDER BY ITPED_LAB.DT_ASSINADO DESC
        ";
        
        $params = [
            ':atendimento_id' => $atendimento_id,
            ':data_inicio' => $data_inicio->format('Y-m-d H:i:s'),
            ':data_fim' => $data_fim->format('Y-m-d H:i:s')
        ];
        
        $result = obterResultadosOracleComFallback($sql, $sql_fallback, $params, "exames hematologicos {$exame_nome}");
        $exames_encontrados = [];
        
        if ($result) {
            while ($row = oci_fetch_assoc($result['stid'])) {
                $referencia = obterReferenciaExameDoRowOracle($row, $config['ref']);
                $unidade = obterUnidadeExameDoRowOracle($row, $config['unidade']);

                $exames_encontrados[] = [
                    'valor' => $row['VALOR'],
                    'ref' => $referencia,
                    'unidade' => $unidade,
                    'data_liberacao' => $row['DATA_LIBERACAO'],
                    'data_coleta_original' => $row['DATA_COLETA_ORIGINAL'],
                    'data_ordenacao' => $row['DATA_ORDENACAO']
                ];
            }
            oci_free_statement($result['stid']);
            oci_close($result['conn']);
        }
        
        if (!empty($exames_encontrados)) {
            $mais_recente = $exames_encontrados[0];
            
            $resultados[$exame_nome] = [
                'valor' => $mais_recente['valor'],
                'ref' => $mais_recente['ref'],
                'unidade' => $mais_recente['unidade'],
                'data_liberacao' => $mais_recente['data_liberacao'],
                'data_coleta' => !empty($mais_recente['data_coleta_original']) ? 
                                 date('d/m/Y', strtotime($mais_recente['data_coleta_original'])) : 'N/I',
                'historico' => []
            ];
            
            for ($i = 1; $i < count($exames_encontrados); $i++) {
                $resultados[$exame_nome]['historico'][] = [
                    'valor' => $exames_encontrados[$i]['valor'],
                    'data_liberacao' => $exames_encontrados[$i]['data_liberacao'],
                    'data_coleta' => !empty($exames_encontrados[$i]['data_coleta_original']) ? 
                                     date('d/m/Y', strtotime($exames_encontrados[$i]['data_coleta_original'])) : 'N/I',
                    'ref' => $exames_encontrados[$i]['ref'],
                    'unidade' => $exames_encontrados[$i]['unidade'],
                    'status' => verificarExameNormal($exames_encontrados[$i]['valor'], $exames_encontrados[$i]['ref']) ? 'normal' : 'anormal'
                ];
            }
        }
    }
    
    return $resultados;
}

function obterDispositivosPacienteOracle($atendimento_id) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('dispositivos', $atendimento_id, []);
    }

    return obterDispositivosAtuaisOraclePorPrescricao($atendimento_id);
}

function obterMedicacoesSuspensasOracle($atendimento_id, $periodo = 'Últimas 24 horas') {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('medicacoes_suspensas', $atendimento_id, []);
    }

    $dias = obterDiasPorPeriodo($periodo);
    
    $sql = "
        SELECT 
            TO_CHAR(PM.HR_PRE_MED, 'DD/MM/YYYY HH24:MI') AS DATA_SUSPENSAO,
            PM.HR_PRE_MED AS DATA_ORDENACAO,
            PRODUTO.DS_PRODUTO AS MEDICAMENTO,
            TP.DS_TIP_PRESC,
            IPM.QT_ITPRE_MED,
            COALESCE(UP.DS_UNIDADE_PRESC, U.DS_UNIDADE) AS UNIDADE_ITEM,
            IPM.CD_FOR_APL AS VIA_ADMINISTRACAO,
            IPM.TP_SITUACAO
        FROM DBAMV.PRE_MED PM
        INNER JOIN DBAMV.ITPRE_MED IPM ON PM.CD_PRE_MED = IPM.CD_PRE_MED
        LEFT JOIN DBAMV.PRODUTO ON IPM.CD_PRODUTO = PRODUTO.CD_PRODUTO
        LEFT JOIN DBAMV.TIP_PRESC TP ON IPM.CD_TIP_PRESC = TP.CD_TIP_PRESC
        LEFT JOIN DBAMV.UNI_PRO UP ON IPM.CD_UNI_PRO = UP.CD_UNI_PRO
        LEFT JOIN DBAMV.UNIDADE U ON UP.CD_UNIDADE = U.CD_UNIDADE
        WHERE PM.CD_ATENDIMENTO = :atendimento_id
          AND NVL(IPM.SN_CANCELADO, 'N') = 'S'
          AND PM.HR_PRE_MED >= SYSDATE - $dias
        ORDER BY PM.HR_PRE_MED DESC
    ";
    
    $params = [':atendimento_id' => $atendimento_id];
    $result = executarOracleQuery($sql, $params);
    
    $medicacoes = [];
    
    if ($result) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $data_simples = substr($row['DATA_SUSPENSAO'], 0, 10);
            
            if (!isset($medicacoes[$data_simples])) {
                $medicacoes[$data_simples] = [];
            }
            
            $nome_item = obterNomeItemPrescricaoOracle(
                $row['MEDICAMENTO'] ?? '',
                $row['DS_TIP_PRESC'] ?? ''
            );

            if ($nome_item === '') {
                continue;
            }

            $descricao_administracao = montarDescricaoAdministracaoOracle(
                $row['QT_ITPRE_MED'] ?? '',
                $row['UNIDADE_ITEM'] ?? '',
                $row['VIA_ADMINISTRACAO'] ?? ''
            );

            $descricao = montarDescricaoMedicamentoOracle(
                $nome_item,
                $descricao_administracao,
                '',
                $row['TP_SITUACAO'] ?? ''
            );
            
            if (!empty($descricao)) {
                $medicacoes[$data_simples][] = [
                    'medicamento' => $descricao,
                    'data_hora' => $row['DATA_SUSPENSAO'],
                    'data_coleta' => $row['DATA_SUSPENSAO'],
                    'data_coleta_timestamp' => obterTimestampDataOracleFormatada($row['DATA_SUSPENSAO']),
                    'tipo_suspensao' => 'Suspenso'
                ];
            }
        }
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }
    
    foreach ($medicacoes as $data => &$itens) {
        $itens = deduplicarMedicacoesTimelineMesmoHorario($itens);
        usort($itens, function($a, $b) {
            return $b['data_coleta_timestamp'] - $a['data_coleta_timestamp'];
        });
    }
    
    return $medicacoes;
}

/**
 * Obtém histórico de alterações laboratoriais
 */
function obterAlteracoesLaboratoriaisOracle($atendimento_id, $periodo = 'Últimas 24 horas') {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('alteracoes_laboratoriais', $atendimento_id, []);
    }

    $dias = obterDiasPorPeriodo($periodo);
    
    // Buscar exames do período
    $sql = "
        SELECT 
            TO_CHAR(PL.DT_COLETA, 'DD/MM/YYYY HH24:MI') AS DATA_COLETA,
            PL.DT_COLETA AS DATA_ORDENACAO,
            EXA.CD_EXA_LAB AS COD_EXAME,
            EXA.NM_EXA_LAB AS NOME_EXAME,
            RE.NM_CAMPO,
            RE.DS_RESULTADO AS VALOR,
            RE.DS_UNIDADE AS UNIDADE,
            RE.VL_NORMAL_ABSO_REF_INICIO AS VL_NORMAL_ABSO_REF_INICIO,
            RE.VL_NORMAL_ABSO_REF_FIM AS VL_NORMAL_ABSO_REF_FIM,
            RE.VL_LIMITE_ABSO_REF_INICIO AS VL_LIMITE_ABSO_REF_INICIO,
            RE.VL_LIMITE_ABSO_REF_FIM AS VL_LIMITE_ABSO_REF_FIM
        FROM DBAMV.PED_LAB PL
        INNER JOIN DBAMV.RES_EXA RE ON PL.CD_PED_LAB = RE.CD_PED_LAB
        INNER JOIN DBAMV.EXA_LAB EXA ON RE.CD_EXA_LAB = EXA.CD_EXA_LAB
        WHERE PL.CD_ATENDIMENTO = :atendimento_id
          AND RE.DS_RESULTADO IS NOT NULL
          AND PL.DT_COLETA >= SYSDATE - $dias
        ORDER BY PL.DT_COLETA DESC
    ";

    $sql_fallback = "
        SELECT 
            TO_CHAR(PL.DT_COLETA, 'DD/MM/YYYY HH24:MI') AS DATA_COLETA,
            PL.DT_COLETA AS DATA_ORDENACAO,
            EXA.CD_EXA_LAB AS COD_EXAME,
            EXA.NM_EXA_LAB AS NOME_EXAME,
            RE.NM_CAMPO,
            RE.DS_RESULTADO AS VALOR,
            RE.DS_UNIDADE AS UNIDADE
        FROM DBAMV.PED_LAB PL
        INNER JOIN DBAMV.RES_EXA RE ON PL.CD_PED_LAB = RE.CD_PED_LAB
        INNER JOIN DBAMV.EXA_LAB EXA ON RE.CD_EXA_LAB = EXA.CD_EXA_LAB
        WHERE PL.CD_ATENDIMENTO = :atendimento_id
          AND RE.DS_RESULTADO IS NOT NULL
          AND PL.DT_COLETA >= SYSDATE - $dias
        ORDER BY PL.DT_COLETA DESC
    ";
    
    $params = [':atendimento_id' => $atendimento_id];
    $result = obterResultadosOracleComFallback($sql, $sql_fallback, $params, "alteracoes laboratoriais");
    
    // Mapeamento de exames
    $exames_map = [
        'POTASSIO' => ['nome' => 'Potássio', 'ref' => '3.5-5.0', 'unidade' => 'mEq/L'],
        'SODIO' => ['nome' => 'Sódio', 'ref' => '135-145', 'unidade' => 'mEq/L'],
        'UREIA' => ['nome' => 'Ureia', 'ref' => '10-50', 'unidade' => 'mg/dL'],
        'CREATININA' => ['nome' => 'Creatinina', 'ref' => '0.6-1.2', 'unidade' => 'mg/dL'],
        'TGO' => ['nome' => 'TGO', 'ref' => '<40', 'unidade' => 'U/L'],
        'TGP' => ['nome' => 'TGP', 'ref' => '<41', 'unidade' => 'U/L'],
        'HEMOGLOBINA' => ['nome' => 'Hemoglobina', 'ref' => '13.5-17.5', 'unidade' => 'g/dL'],
        'HEMATOCRITO' => ['nome' => 'Hematócrito', 'ref' => '41-53', 'unidade' => '%'],
        'LEUCOCITOS' => ['nome' => 'Leucócitos', 'ref' => '4000-11000', 'unidade' => 'mm³'],
        'PLAQUETAS' => ['nome' => 'Plaquetas', 'ref' => '150000-450000', 'unidade' => 'mm³']
    ];

    $exames_map += [
        'TAP_TEMPO_SEG' => ['nome' => 'TAP - Tempo Seg.', 'ref' => '', 'unidade' => '', 'codigo' => 46, 'campo' => 'TEMPO SEG.'],
        'TAP_PORCENTAGEM' => ['nome' => 'TAP - Porcentagem', 'ref' => '', 'unidade' => '%', 'codigo' => 46, 'campo' => 'PORCENTAGEM %'],
        'TAP_RNI' => ['nome' => 'TAP - RNI', 'ref' => '', 'unidade' => '', 'codigo' => 46, 'campo' => 'RNI'],
        'KPTT' => ['nome' => 'KPTT/TTPA - KPTT', 'ref' => '', 'unidade' => '', 'codigo' => 25, 'campo' => 'KPTT'],
        'CK_TOTAL' => ['nome' => 'Creatina Quinase - CK Total', 'ref' => '', 'unidade' => '', 'codigo' => 165],
        'FERRITINA' => ['nome' => 'Ferritina', 'ref' => '', 'unidade' => '', 'codigo' => 200],
        'FERRO_SERICO' => ['nome' => 'Ferro SÃ©rico', 'ref' => '', 'unidade' => '', 'codigo' => 203],
        'VHS' => ['nome' => 'VHS - Velocidade de HemossedimentaÃ§Ã£o', 'ref' => '', 'unidade' => '', 'codigo' => 52],
        'GASO_PH' => ['nome' => 'Gasometria Arterial - pH', 'ref' => '', 'unidade' => '', 'codigo' => 209, 'campo' => 'PH'],
        'GASO_PCO2' => ['nome' => 'Gasometria Arterial - PCO2', 'ref' => '', 'unidade' => '', 'codigo' => 209, 'campo' => 'PCO2'],
        'GASO_PO2' => ['nome' => 'Gasometria Arterial - PO2', 'ref' => '', 'unidade' => '', 'codigo' => 209, 'campo' => 'PO2'],
        'GASO_HCO3' => ['nome' => 'Gasometria Arterial - HCO3', 'ref' => '', 'unidade' => '', 'codigo' => 209, 'campo' => 'HCO3'],
        'GASO_BE' => ['nome' => 'Gasometria Arterial - BE', 'ref' => '', 'unidade' => '', 'codigo' => 209, 'campo' => 'BE'],
        'GASO_SATURACAO' => ['nome' => 'Gasometria Arterial - SaturaÃ§Ã£o', 'ref' => '', 'unidade' => '%', 'codigo' => 209, 'campo' => 'SATURACAO'],
        'GASO_LACTATO' => ['nome' => 'Gasometria Arterial - Lactato', 'ref' => '', 'unidade' => '', 'codigo' => 209, 'campo' => 'LACTATO']
    ];
    
    // Agrupar exames por tipo
    $exames_por_tipo = [];
    
    if ($result) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $texto_busca = strtoupper($row['NOME_EXAME'] . ' ' . ($row['NM_CAMPO'] ?? ''));
            $codigo_exame = (int) ($row['COD_EXAME'] ?? 0);
            $campo_exame = strtoupper(trim((string) ($row['NM_CAMPO'] ?? '')));

            foreach ($exames_map as $chave => $info) {
                $match_texto = strpos($texto_busca, $chave) !== false;
                $match_codigo = isset($info['codigo']) && (int) $info['codigo'] === $codigo_exame;
                $match_campo = !isset($info['campo']) || strtoupper((string) $info['campo']) === $campo_exame;

                if (($match_codigo && $match_campo) || $match_texto) {
                    $data_coleta = $row['DATA_COLETA'];
                    $data_simples = substr($data_coleta, 0, 10);
                    $timestamp = obterTimestampDataOracleFormatada($data_coleta);
                    
                    if (!isset($exames_por_tipo[$chave])) {
                        $exames_por_tipo[$chave] = [];
                    }
                    
                    $exames_por_tipo[$chave][] = [
                        'valor' => $row['VALOR'],
                        'data_coleta' => $data_coleta,
                        'data_simples' => $data_simples,
                        'timestamp' => $timestamp,
                        'ref' => obterReferenciaExameDoRowOracle($row, $info['ref']),
                        'unidade' => obterUnidadeExameDoRowOracle($row, $info['unidade']),
                        'nome' => $info['nome']
                    ];
                    break;
                }
            }
        }
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }
    
    // Ordenar exames por data (mais recente primeiro)
    foreach ($exames_por_tipo as $tipo => &$exames) {
        usort($exames, function($a, $b) {
            return $b['timestamp'] - $a['timestamp'];
        });
    }
    
    // Encontrar alterações (valores fora da referência)
    $alteracoes = [];
    
    foreach ($exames_por_tipo as $tipo => $exames) {
        for ($i = 0; $i < count($exames); $i++) {
            $exame = $exames[$i];
            $ref = trim((string) ($exame['ref'] ?? ''));
            $exame_forcado_timeline = str_starts_with($tipo, 'TAP_') ||
                                      $tipo === 'KPTT' ||
                                      $tipo === 'CK_TOTAL' ||
                                      $tipo === 'FERRITINA' ||
                                      $tipo === 'FERRO_SERICO' ||
                                      $tipo === 'VHS' ||
                                      str_starts_with($tipo, 'GASO_');
            $is_alterado = $ref !== ''
                ? !verificarExameNormal($exame['valor'], $ref)
                : ($exame_forcado_timeline && trim((string) $exame['valor']) !== '');
            
            if ($is_alterado) {
                $data_simples = $exame['data_simples'];
                
                if (!isset($alteracoes[$data_simples])) {
                    $alteracoes[$data_simples] = [];
                }
                
                $item = [
                    'exame' => $exame['nome'],
                    'valor' => $exame['valor'],
                    'ref' => $exame['ref'],
                    'unidade' => $exame['unidade'],
                    'data_coleta' => $exame['data_coleta'],
                    'data_coleta_timestamp' => $exame['timestamp']
                ];
                
                if ($i < count($exames) - 1) {
                    $item['valor_anterior'] = $exames[$i + 1]['valor'];
                    $item['data_anterior'] = $exames[$i + 1]['data_coleta'];
                }
                
                $alteracoes[$data_simples][] = $item;
            }
        }
    }
    
    foreach ($alteracoes as $data => &$itens) {
        usort($itens, function($a, $b) {
            return $b['data_coleta_timestamp'] - $a['data_coleta_timestamp'];
        });
    }
    
    return $alteracoes;
}

/**
 * Obtém novas prescrições (medicamentos novos)
 */
function obterNovasPrescricoesOracle($atendimento_id, $periodo = 'Últimas 24 horas') {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('novas_prescricoes', $atendimento_id, []);
    }

    $dias = obterDiasPorPeriodo($periodo);
    
    $sql = "
        SELECT 
            TO_CHAR(NVL(IPM.DH_INICIAL, PM.HR_PRE_MED), 'DD/MM/YYYY HH24:MI') AS DATA_INICIO,
            NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) AS DATA_ORDENACAO,
            TO_CHAR(PM.DT_VALIDADE, 'DD/MM/YYYY HH24:MI') AS DATA_VALIDADE,
            PRODUTO.DS_PRODUTO AS MEDICAMENTO,
            TP.DS_TIP_PRESC,
            IPM.QT_ITPRE_MED,
            COALESCE(UP.DS_UNIDADE_PRESC, U.DS_UNIDADE) AS UNIDADE_ITEM,
            IPM.CD_FOR_APL AS VIA_ADMINISTRACAO,
            TF.DS_TIP_FRE AS FREQUENCIA,
            IPM.TP_SITUACAO
        FROM DBAMV.PRE_MED PM
        INNER JOIN DBAMV.ITPRE_MED IPM ON PM.CD_PRE_MED = IPM.CD_PRE_MED
        LEFT JOIN DBAMV.PRODUTO ON IPM.CD_PRODUTO = PRODUTO.CD_PRODUTO
        LEFT JOIN DBAMV.TIP_PRESC TP ON IPM.CD_TIP_PRESC = TP.CD_TIP_PRESC
        LEFT JOIN DBAMV.UNI_PRO UP ON IPM.CD_UNI_PRO = UP.CD_UNI_PRO
        LEFT JOIN DBAMV.UNIDADE U ON UP.CD_UNIDADE = U.CD_UNIDADE
        LEFT JOIN DBAMV.TIP_FRE TF ON IPM.CD_TIP_FRE = TF.CD_TIP_FRE
        WHERE PM.CD_ATENDIMENTO = :atendimento_id
          AND NVL(IPM.SN_CANCELADO, 'N') = 'N'
          AND (
              PRODUTO.DS_PRODUTO IS NOT NULL
              OR IPM.CD_TIP_PRESC IN (18254, 22533, 22515)
              OR UPPER(TP.DS_TIP_PRESC) LIKE '%GLICEMIA CAPILAR%'
              OR UPPER(TP.DS_TIP_PRESC) LIKE '%ESQUEMA%INSULINA%REGULAR%'
              OR UPPER(TP.DS_TIP_PRESC) LIKE '%KIT HIPOGLICEMIA%'
          )
          AND NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) >= SYSDATE - $dias
        ORDER BY NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) DESC
    ";
    
    $params = [':atendimento_id' => $atendimento_id];
    $result = executarOracleQuery($sql, $params);
    
    $prescricoes = [];
    
    if ($result) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $data_inicio = $row['DATA_INICIO'];
            $data_simples = substr($data_inicio, 0, 10);
            
            if (!isset($prescricoes[$data_simples])) {
                $prescricoes[$data_simples] = [];
            }
            
            $nome_item = obterNomeItemPrescricaoOracle(
                $row['MEDICAMENTO'] ?? '',
                $row['DS_TIP_PRESC'] ?? ''
            );

            if ($nome_item === '') {
                continue;
            }

            $descricao_administracao = montarDescricaoAdministracaoOracle(
                $row['QT_ITPRE_MED'] ?? '',
                $row['UNIDADE_ITEM'] ?? '',
                $row['VIA_ADMINISTRACAO'] ?? ''
            );

            $descricao = montarDescricaoMedicamentoOracle(
                $nome_item,
                $descricao_administracao,
                $row['FREQUENCIA'] ?? '',
                $row['TP_SITUACAO'] ?? ''
            );
            
            if (!empty($descricao)) {
                $prescricoes[$data_simples][] = [
                    'medicamento' => $descricao,
                    'data_hora' => $data_inicio,
                    'data_inicio' => $data_inicio,
                    'data_inicio_timestamp' => obterTimestampDataOracleFormatada($data_inicio),
                    'data_validade' => $row['DATA_VALIDADE'] ?? ''
                ];
            }
        }
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }
    
    // Ordenar itens dentro de cada data
    foreach ($prescricoes as $data => &$itens) {
        usort($itens, function($a, $b) {
            return $b['data_inicio_timestamp'] - $a['data_inicio_timestamp'];
        });
    }
    
    // Ordenar datas
    uksort($prescricoes, function($a, $b) {
        return obterTimestampDataOracleFormatada($b) - obterTimestampDataOracleFormatada($a);
    });
    
    return $prescricoes;
}


/**
 * Filtra medicamentos baseado na escolha do usuário
 */
function filtrarMedicamentosPorEscolha($medicamentos_oracle, $coletar_medicamentos) {
    if ($coletar_medicamentos !== 'sim') {
        return [];
    }
    return $medicamentos_oracle;
}

/**
 * Filtra exames bioquímicos baseado na seleção do usuário
 */
function prepararPeriodoConsultaOraclePainel($periodo, $data_inicio = null, $data_fim = null) {
    if (!$data_inicio) {
        $dias = obterDiasPorPeriodo($periodo);
        $data_inicio = new DateTime();
        $data_inicio->modify("-{$dias} days");
        $data_inicio->setTime(0, 0, 0);
    }

    if (!$data_fim) {
        $data_fim = new DateTime();
        $data_fim->setTime(23, 59, 59);
    }

    return [$data_inicio, $data_fim];
}

function obterPainelExameLaboratorialOracle($atendimento_id, $codigo_exame, $periodo = 'Últimas 24 horas', $data_inicio = null, $data_fim = null, $campos_preferenciais = [], $rotulo_padrao = null) {
    list($data_inicio, $data_fim) = prepararPeriodoConsultaOraclePainel($periodo, $data_inicio, $data_fim);

    $sql = "
        SELECT
            EXA.CD_EXA_LAB AS COD,
            EXA.NM_EXA_LAB AS NOME,
            TRIM(RE.NM_CAMPO) AS CAMPO,
            RE.DS_RESULTADO AS VALOR,
            RE.DS_UNIDADE AS UNIDADE,
            RE.VL_NORMAL_ABSO_REF_INICIO AS VL_NORMAL_ABSO_REF_INICIO,
            RE.VL_NORMAL_ABSO_REF_FIM AS VL_NORMAL_ABSO_REF_FIM,
            RE.VL_LIMITE_ABSO_REF_INICIO AS VL_LIMITE_ABSO_REF_INICIO,
            RE.VL_LIMITE_ABSO_REF_FIM AS VL_LIMITE_ABSO_REF_FIM,
            TO_CHAR(ITPED_LAB.DT_ASSINADO, 'DD/MM/YYYY HH24:MI') AS DATA_LIBERACAO,
            ITPED_LAB.DT_ASSINADO AS DATA_ORDENACAO,
            PL.DT_COLETA AS DATA_COLETA_ORIGINAL
        FROM DBAMV.PED_LAB PL
        INNER JOIN DBAMV.ITPED_LAB ON PL.CD_PED_LAB = ITPED_LAB.CD_PED_LAB
        INNER JOIN DBAMV.RES_EXA RE ON ITPED_LAB.CD_ITPED_LAB = RE.CD_ITPED_LAB
        INNER JOIN DBAMV.EXA_LAB EXA ON RE.CD_EXA_LAB = EXA.CD_EXA_LAB
        WHERE PL.CD_ATENDIMENTO = :atendimento_id
          AND EXA.CD_EXA_LAB = :codigo_exame
          AND RE.DS_RESULTADO IS NOT NULL
          AND ITPED_LAB.DT_ASSINADO BETWEEN TO_DATE(:data_inicio, 'YYYY-MM-DD HH24:MI:SS')
                                       AND TO_DATE(:data_fim, 'YYYY-MM-DD HH24:MI:SS')
          AND ITPED_LAB.SN_ASSINADO = 'S'
        ORDER BY ITPED_LAB.DT_ASSINADO DESC, TRIM(RE.NM_CAMPO)
    ";

    $sql_fallback = "
        SELECT
            EXA.CD_EXA_LAB AS COD,
            EXA.NM_EXA_LAB AS NOME,
            TRIM(RE.NM_CAMPO) AS CAMPO,
            RE.DS_RESULTADO AS VALOR,
            RE.DS_UNIDADE AS UNIDADE,
            TO_CHAR(ITPED_LAB.DT_ASSINADO, 'DD/MM/YYYY HH24:MI') AS DATA_LIBERACAO,
            ITPED_LAB.DT_ASSINADO AS DATA_ORDENACAO,
            PL.DT_COLETA AS DATA_COLETA_ORIGINAL
        FROM DBAMV.PED_LAB PL
        INNER JOIN DBAMV.ITPED_LAB ON PL.CD_PED_LAB = ITPED_LAB.CD_PED_LAB
        INNER JOIN DBAMV.RES_EXA RE ON ITPED_LAB.CD_ITPED_LAB = RE.CD_ITPED_LAB
        INNER JOIN DBAMV.EXA_LAB EXA ON RE.CD_EXA_LAB = EXA.CD_EXA_LAB
        WHERE PL.CD_ATENDIMENTO = :atendimento_id
          AND EXA.CD_EXA_LAB = :codigo_exame
          AND RE.DS_RESULTADO IS NOT NULL
          AND ITPED_LAB.DT_ASSINADO BETWEEN TO_DATE(:data_inicio, 'YYYY-MM-DD HH24:MI:SS')
                                       AND TO_DATE(:data_fim, 'YYYY-MM-DD HH24:MI:SS')
          AND ITPED_LAB.SN_ASSINADO = 'S'
        ORDER BY ITPED_LAB.DT_ASSINADO DESC, TRIM(RE.NM_CAMPO)
    ";

    $params = [
        ':atendimento_id' => $atendimento_id,
        ':codigo_exame' => $codigo_exame,
        ':data_inicio' => $data_inicio->format('Y-m-d H:i:s'),
        ':data_fim' => $data_fim->format('Y-m-d H:i:s')
    ];

    $result = obterResultadosOracleComFallback($sql, $sql_fallback, $params, "painel laboratorial {$codigo_exame}");
    if (!$result) {
        return [];
    }

    $datas = [];
    $resultados = [];
    $campos_encontrados = [];

    while ($row = oci_fetch_assoc($result['stid'])) {
        $data_liberacao = trim((string) ($row['DATA_LIBERACAO'] ?? ''));
        if ($data_liberacao === '') {
            continue;
        }

        if (!in_array($data_liberacao, $datas, true)) {
            $datas[] = $data_liberacao;
        }

        $campo = trim((string) ($row['CAMPO'] ?? ''));
        if ($campo === '') {
            $campo = trim((string) ($rotulo_padrao ?: ($row['NOME'] ?? 'Resultado')));
        }

        if (!in_array($campo, $campos_encontrados, true)) {
            $campos_encontrados[] = $campo;
        }

        if (!isset($resultados[$campo])) {
            $resultados[$campo] = [];
        }

        if (!isset($resultados[$campo][$data_liberacao])) {
            $resultados[$campo][$data_liberacao] = [
                'valor' => $row['VALOR'] ?? '',
                'unidade' => obterUnidadeExameDoRowOracle($row, ''),
                'ref' => obterReferenciaExameDoRowOracle($row, ''),
                'data_coleta' => !empty($row['DATA_COLETA_ORIGINAL']) ? date('d/m/Y', strtotime($row['DATA_COLETA_ORIGINAL'])) : 'N/I'
            ];
        }
    }

    oci_free_statement($result['stid']);
    oci_close($result['conn']);

    if (empty($datas) || empty($resultados)) {
        return [];
    }

    $ordem_campos = [];
    foreach ($campos_preferenciais as $campo_preferencial) {
        foreach ($campos_encontrados as $campo_encontrado) {
            if (strcasecmp(trim($campo_preferencial), trim($campo_encontrado)) === 0) {
                $ordem_campos[] = $campo_encontrado;
            }
        }
    }

    foreach ($campos_encontrados as $campo_encontrado) {
        if (!in_array($campo_encontrado, $ordem_campos, true)) {
            $ordem_campos[] = $campo_encontrado;
        }
    }

    return [
        'tipo' => 'painel',
        'codigo' => $codigo_exame,
        'datas' => $datas,
        'campos' => $ordem_campos,
        'resultados' => $resultados
    ];
}

function obterExamesBioquimicosPacienteOracleAtualizado($atendimento_id, $periodo = 'Últimas 24 horas', $data_inicio = null, $data_fim = null) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('exames_bioquimicos', $atendimento_id, []);
    }

    $resultados = obterExamesBioquimicosPacienteOracle($atendimento_id, $periodo, $data_inicio, $data_fim);
    $bilirrubinas = obterPainelExameLaboratorialOracle($atendimento_id, 96, $periodo, $data_inicio, $data_fim, ['BIL. INDIRETA', 'BIL. DIRETA', 'BIL. TOTAL'], 'Bilirrubinas');

    if (!empty($bilirrubinas)) {
        $resultados['Bilirrubinas Total e Frações'] = $bilirrubinas;
    }

    return $resultados;
}

function obterExamesHematologicosPacienteOracleAtualizado($atendimento_id, $periodo = 'Últimas 24 horas', $data_inicio = null, $data_fim = null) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('exames_hematologicos', $atendimento_id, []);
    }

    $resultados = obterExamesHematologicosPacienteOracle($atendimento_id, $periodo, $data_inicio, $data_fim);

    $paineis_adicionais = [
        'TAP - Tempo atividade protrombina (PLASMA)' => ['codigo' => 46, 'campos' => ['TEMPO SEG.', 'PORCENTAGEM %', 'RNI'], 'rotulo' => 'TAP'],
        'KPTT/TTPA - Tempo Tromboplastina Parcial Ativada (PLASMA)' => ['codigo' => 25, 'campos' => ['KPTT', 'OBSERVACAO'], 'rotulo' => 'KPTT/TTPA'],
        'Concentrado de Hemácias' => ['codigo' => 1349, 'campos' => ['TIPAGEM PACIENTE', 'D FRACO', 'TESTE HEMOLISE', 'P.A.I.', 'RETIPAGEM BOLSA', 'TESTE HEMOLISE C.H.', 'NUMERO BOLSA', 'NUMERO MACARRAO', 'COMPATIBILIDADE'], 'rotulo' => 'Concentrado de Hemácias'],
        'Creatina Quinase - CK Total' => ['codigo' => 165, 'campos' => [], 'rotulo' => 'CK Total'],
        'Ferritina' => ['codigo' => 200, 'campos' => [], 'rotulo' => 'Ferritina'],
        'Ferro Sérico' => ['codigo' => 203, 'campos' => [], 'rotulo' => 'Ferro Sérico'],
        'VHS - Velocidade de Hemossedimentação' => ['codigo' => 52, 'campos' => [], 'rotulo' => 'VHS']
    ];

    foreach ($paineis_adicionais as $nome_exame => $config) {
        $painel = obterPainelExameLaboratorialOracle($atendimento_id, $config['codigo'], $periodo, $data_inicio, $data_fim, $config['campos'], $config['rotulo']);
        if (!empty($painel)) {
            $resultados[$nome_exame] = $painel;
        }
    }

    return $resultados;
}

function obterGasometriaArterialPacienteOracle($atendimento_id, $periodo = 'Últimas 24 horas', $data_inicio = null, $data_fim = null) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('gasometria', $atendimento_id, []);
    }

    return obterPainelExameLaboratorialOracle(
        $atendimento_id,
        209,
        $periodo,
        $data_inicio,
        $data_fim,
        ['PH', 'PCO2', 'PO2', 'HCO3', 'BE', 'SATURACAO', 'LACTATO', 'MATERIAL'],
        'Gasometria Arterial'
    );
}

function obterSinaisVitaisPacienteOracle($atendimento_id, $periodo = 'Ãšltimas 24 horas', $data_inicio = null, $data_fim = null) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('sinais_vitais', $atendimento_id, []);
    }

    $sql = "
        SELECT
            TO_CHAR(SYSDATE, 'DD/MM/YYYY HH24:MI') AS DATA_REFERENCIA,
            VS.TEMP AS TEMPERATURA,
            VS.PAS AS PAS,
            VS.PAD AS PAD,
            VS.SPO2 AS SPO2,
            CASE
                WHEN EXISTS (
                    SELECT 1
                    FROM DBAMV.ITPRE_MED PS
                    JOIN DBAMV.PRE_MED PM ON PS.CD_PRE_MED = PM.CD_PRE_MED
                    WHERE PM.CD_ATENDIMENTO = VS.CD_ATENDIMENTO
                      AND PS.CD_TIP_PRESC = '18254'
                      AND PM.DT_VALIDADE > SYSDATE
                ) THEN (
                    SELECT *
                    FROM (
                        SELECT
                            CASE
                                WHEN V.STATUS_GLICEMIA = 'OK' THEN TO_CHAR(V.VALOR_GLICEMIA)
                                WHEN V.STATUS_GLICEMIA = 'ATRASADO' THEN 'ATRASADO'
                                ELSE 'INDEFINIDO'
                            END AS GLICEMIA
                        FROM DBAMV.VW_STATUS_GLICEMIA V
                        WHERE V.CD_ATENDIMENTO = VS.CD_ATENDIMENTO
                          AND V.VALOR_GLICEMIA IS NOT NULL
                        ORDER BY V.DT_ULTIMA_COLETA DESC
                    )
                    WHERE ROWNUM = 1
                )
                ELSE 'NÃO PRESCRITO'
            END AS GLICEMIA
        FROM DBAMV.VW_ULTIMOS_SINAIS_VITAIS_6H VS
        WHERE VS.CD_ATENDIMENTO = :atendimento_id
          AND ROWNUM = 1
    ";

    $result = executarOracleQuery($sql, [':atendimento_id' => $atendimento_id]);
    if (!$result) {
        return [];
    }

    $row = oci_fetch_assoc($result['stid']);
    oci_free_statement($result['stid']);
    oci_close($result['conn']);

    if (!$row) {
        return [];
    }

    $coluna = trim((string) ($row['DATA_REFERENCIA'] ?? 'Últimas 6h'));
    $campos = [
        'Glicemia' => ['valor' => $row['GLICEMIA'] ?? '', 'unidade' => 'mg/dL'],
        'Temperatura' => ['valor' => $row['TEMPERATURA'] ?? '', 'unidade' => '°C'],
        'Pressão Art Sistólica (m2br)' => ['valor' => $row['PAS'] ?? '', 'unidade' => 'mmHg'],
        'Pressão Art Diastólica (m2br)' => ['valor' => $row['PAD'] ?? '', 'unidade' => 'mmHg'],
        'Saturação de O2 (m2br)' => ['valor' => $row['SPO2'] ?? '', 'unidade' => '%']
    ];

    $resultados = [];
    foreach ($campos as $nome => $dados) {
        $valor = trim((string) ($dados['valor'] ?? ''));
        if ($valor === '') {
            $valor = 'Não informado';
        }

        $resultados[$nome][$coluna] = [
            'valor' => $valor,
            'unidade' => $dados['unidade'],
            'ref' => ''
        ];
    }

    return [
        'tipo' => 'painel',
        'datas' => [$coluna],
        'campos' => array_keys($campos),
        'resultados' => $resultados
    ];
}

function filtrarPainelPorEscolha($painel, $campos_selecionados) {
    if (empty($campos_selecionados) || empty($painel['campos']) || empty($painel['resultados'])) {
        return [];
    }

    $campos_filtrados = [];
    $resultados_filtrados = [];

    foreach ($campos_selecionados as $campo_selecionado) {
        $campo_selecionado_normalizado = strtoupper(removerAcentos(trim((string) $campo_selecionado)));

        foreach ($painel['campos'] as $campo_painel) {
            $campo_painel_normalizado = strtoupper(removerAcentos(trim((string) $campo_painel)));

            if (
                $campo_painel_normalizado !== $campo_selecionado_normalizado &&
                strpos($campo_painel_normalizado, $campo_selecionado_normalizado) === false &&
                strpos($campo_selecionado_normalizado, $campo_painel_normalizado) === false
            ) {
                continue;
            }

            $campos_filtrados[] = $campo_painel;
            if (isset($painel['resultados'][$campo_painel])) {
                $resultados_filtrados[$campo_painel] = $painel['resultados'][$campo_painel];
            }
            break;
        }
    }

    if (empty($campos_filtrados) || empty($resultados_filtrados)) {
        return [];
    }

    return [
        'tipo' => $painel['tipo'] ?? 'painel',
        'datas' => $painel['datas'] ?? [],
        'campos' => $campos_filtrados,
        'resultados' => $resultados_filtrados
    ];
}

function filtrarExamesBioquimicosPorEscolha($exames_oracle, $exames_selecionados) {
    if (empty($exames_selecionados)) {
        return [];
    }
    
    $exames_filtrados = [];
    foreach ($exames_selecionados as $exame_selecionado) {
        $chave_busca = $exame_selecionado;
        
        $chave_busca = str_replace([' (AST)', ' (ALT)', ' (GGT)'], '', $chave_busca);
        $chave_busca = str_replace('Gama GT', 'Gama GT', $chave_busca);
        $chave_busca = str_replace('FA (Fosfatase Alcalina)', 'Fosfatase Alcalina', $chave_busca);
        
        foreach ($exames_oracle as $nome_oracle => $dados) {
            if (stripos($nome_oracle, $chave_busca) !== false || 
                stripos($chave_busca, $nome_oracle) !== false) {
                $exames_filtrados[$nome_oracle] = $dados;
                break;
            }
        }
    }
    
    return $exames_filtrados;
}

/**
 * Filtra exames hematológicos baseado na seleção do usuário
 */
function filtrarExamesHematologicosPorEscolha($exames_oracle, $exames_selecionados) {
    if (empty($exames_selecionados)) {
        return [];
    }
    
    $exames_filtrados = [];
    foreach ($exames_selecionados as $exame_selecionado) {
        if (isset($exames_oracle[$exame_selecionado])) {
            $exames_filtrados[$exame_selecionado] = $exames_oracle[$exame_selecionado];
        }
    }
    
    return $exames_filtrados;
}

/**
 * Filtra profilaxias baseado na seleção do usuário
 */
function filtrarProfilaxiasPorEscolha($profilaxias_oracle, $profilaxias_selecionadas) {
    if (empty($profilaxias_selecionadas)) {
        return [];
    }
    
    $profilaxias_filtradas = [];
    foreach ($profilaxias_selecionadas as $profilaxia_selecionada) {
        foreach ($profilaxias_oracle as $nome_oracle => $valor) {
            if (stripos(trim($nome_oracle), trim($profilaxia_selecionada)) !== false ||
                stripos(trim($profilaxia_selecionada), trim($nome_oracle)) !== false) {
                $profilaxias_filtradas[$nome_oracle] = $valor;
                break;
            }
        }
    }
    
    return $profilaxias_filtradas;
}

/**
 * Filtra dispositivos baseado na seleção do usuário
 */
/**
 * @param array $dispositivos_oracle - Dispositivos REAIS do paciente (vindos do Oracle)
 * @param array $dispositivos_selecionados - O que o usuário marcou na tela6
 * @return array - Dispositivos filtrados para exibição
 */
function filtrarDispositivosPorEscolha($dispositivos_oracle, $dispositivos_selecionados) {
    error_log("=== FILTRAR DISPOSITIVOS (VERSÃO FINAL) ===");
    error_log("Dispositivos REAIS do Oracle: " . print_r($dispositivos_oracle, true));
    error_log("Seleção do usuário: " . print_r($dispositivos_selecionados, true));
    
    if (empty($dispositivos_selecionados)) {
        error_log("Usuário não selecionou nenhum dispositivo - retornando vazio");
        return [];
    }
    
    $dispositivos_filtrados = [];
    
    // Criar versões normalizadas dos dispositivos do Oracle
    $dispositivos_oracle_normalizados = [];
    foreach ($dispositivos_oracle as $nome_oracle => $valor) {
        $nome_normalizado = removerAcentos($nome_oracle);
        $dispositivos_oracle_normalizados[] = [
            'original' => $nome_oracle,
            'normalizado' => $nome_normalizado,
            'valor' => $valor,
            'palavras' => explode(' ', $nome_normalizado)
        ];
    }
    
    error_log("Dispositivos Oracle normalizados: " . print_r(array_column($dispositivos_oracle_normalizados, 'normalizado'), true));
    
    foreach ($dispositivos_selecionados as $dispositivo_selecionado) {
        $selecionado_normalizado = removerAcentos($dispositivo_selecionado);
        $palavras_selecionado = explode(' ', $selecionado_normalizado);
        
        error_log("Verificando: '$dispositivo_selecionado' (normalizado: '$selecionado_normalizado')");
        
        $melhor_match = null;
        $melhor_pontuacao = 0;
        
        foreach ($dispositivos_oracle_normalizados as $item) {
            $pontuacao = 0;
            
            // 1. Match exato (melhor)
            if ($item['normalizado'] === $selecionado_normalizado) {
                $pontuacao = 100;
                error_log("  Match EXATO encontrado: {$item['original']}");
                $melhor_match = $item;
                $melhor_pontuacao = 100;
                break;
            }
            
            // 2. Um contém o outro
            if (strpos($item['normalizado'], $selecionado_normalizado) !== false) {
                $pontuacao = 80;
            } elseif (strpos($selecionado_normalizado, $item['normalizado']) !== false) {
                $pontuacao = 80;
            }
            
            // 3. Contagem de palavras em comum
            $palavras_comuns = array_intersect($palavras_selecionado, $item['palavras']);
            if (count($palavras_comuns) > 0) {
                $pontuacao += count($palavras_comuns) * 10;
            }
            
            // 4. Palavras-chave específicas
            if (strpos($selecionado_normalizado, 'vesical') !== false && 
                strpos($item['normalizado'], 'vesical') !== false) {
                $pontuacao += 20;
            }
            if (strpos($selecionado_normalizado, 'venoso') !== false && 
                strpos($item['normalizado'], 'venoso') !== false) {
                $pontuacao += 20;
            }
            if (strpos($selecionado_normalizado, 'central') !== false && 
                strpos($item['normalizado'], 'central') !== false) {
                $pontuacao += 20;
            }
            if (strpos($selecionado_normalizado, 'permanência') !== false && 
                strpos($item['normalizado'], 'permanencia') !== false) {
                $pontuacao += 20;
            }
            
            if ($pontuacao > $melhor_pontuacao) {
                $melhor_pontuacao = $pontuacao;
                $melhor_match = $item;
                error_log("  Novo melhor match: {$item['original']} (pontuação: $pontuacao)");
            }
        }
        
        if ($melhor_match && $melhor_pontuacao >= 50) {
            error_log("  ✓ SELECIONADO: {$melhor_match['original']} (pontuação: $melhor_pontuacao)");
            $dispositivos_filtrados[$melhor_match['original']] = $melhor_match['valor'];
        } else {
            error_log("  ✗ NENHUM match encontrado para: $dispositivo_selecionado");
        }
    }
    
    if (empty($dispositivos_filtrados)) {
        error_log("Tentando match por palavra-chave simples...");
        foreach ($dispositivos_selecionados as $selecionado) {
            $selecionado_lower = strtolower(removerAcentos($selecionado));
            
            foreach ($dispositivos_oracle as $nome_oracle => $valor) {
                $nome_lower = strtolower(removerAcentos($nome_oracle));
                
                if (strpos($nome_lower, 'vesical') !== false && strpos($selecionado_lower, 'vesical') !== false) {
                    error_log("  Match por 'vesical': $nome_oracle");
                    $dispositivos_filtrados[$nome_oracle] = $valor;
                    break;
                }
                if (strpos($nome_lower, 'venoso') !== false && strpos($selecionado_lower, 'venoso') !== false) {
                    error_log("  Match por 'venoso': $nome_oracle");
                    $dispositivos_filtrados[$nome_oracle] = $valor;
                    break;
                }
            }
        }
    }
    
    error_log("Resultado final: " . print_r($dispositivos_filtrados, true));
    error_log("=== FIM FILTRAR DISPOSITIVOS ===");
    
    return $dispositivos_filtrados;
}

/**
 * Função auxiliar para remover acentos
 */
function removerAcentos($string) {
    if (!is_string($string)) {
        return '';
    }
    
    if (mb_detect_encoding($string, 'UTF-8, ISO-8859-1, Windows-1252', true) != 'UTF-8') {
        $string = normalizarTextoParaUtf8($string);
    }
    
    // Tabela completa de substituição
    $acentos = array(
        'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a', 'ª' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o', 'º' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c',
        'ñ' => 'n',
        'ý' => 'y', 'ÿ' => 'y',
        
        'Á' => 'a', 'À' => 'a', 'Ã' => 'a', 'Â' => 'a', 'Ä' => 'a',
        'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
        'Ó' => 'o', 'Ò' => 'o', 'Õ' => 'o', 'Ô' => 'o', 'Ö' => 'o',
        'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
        'Ç' => 'c',
        'Ñ' => 'n',
        
        '&' => 'e',
        '@' => 'a',
        '®' => '',
        '©' => '',
        '™' => '',
        '°' => '',
        
        'Ã¡' => 'a',
        'Ã£' => 'a',
        'Ã¢' => 'a',
        'Ã©' => 'e',
        'Ãª' => 'e',
        'Ã­' => 'i',
        'Ã³' => 'o',
        'Ãµ' => 'o',
        'Ã´' => 'o',
        'Ãº' => 'u',
        'Ã§' => 'c',
        'Ã‘' => 'n',
        'Ã±' => 'n',
        'Ã€' => 'a',
        'Ã�' => 'a',
        'Ã�' => 'a',
        'Ã�' => 'a',
        'Ã‰' => 'e',
        'ÃŠ' => 'e',
        'Ã�' => 'i',
        'Ã�' => 'i',
        'Ã“' => 'o',
        'Ã”' => 'o',
        'Ã•' => 'o',
        'Ã–' => 'o',
        'Ãš' => 'u',
        'Ã›' => 'u',
        'Ã�' => 'c',
    );
    
    // Aplicar substituições
    $string = strtr($string, $acentos);
    
    $string = preg_replace('/[^\p{L}\p{N}\s]/u', '', $string);
    
    $string = strtolower($string);
    
    $string = preg_replace('/\s+/', ' ', $string);
    
    return trim($string);
}

/**
 * Filtra registros clínicos baseado na seleção do usuário
 */
function filtrarRegistrosClinicosPorEscolha($registros_completos, $registros_selecionados) {
    if (empty($registros_selecionados)) {
        return [];
    }
    
    $registros_filtrados = [];
    foreach ($registros_selecionados as $registro) {
        if (isset($registros_completos[$registro])) {
            $registros_filtrados[$registro] = $registros_completos[$registro];
        }
    }
    
    return $registros_filtrados;
}

function obterEvolucoesOracle($atendimento_id, $periodo = 'Últimas 24 horas') {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('evolucoes', $atendimento_id, []);
    }

    $dias = obterDiasPorPeriodo($periodo);
    
    $sql = "
        SELECT 
            TO_CHAR(PM.HR_PRE_MED, 'DD/MM/YYYY HH24:MI') AS DATA_EVOLUCAO,
            PM.HR_PRE_MED AS DATA_ORDENACAO,
            PM.NM_USUARIO AS USUARIO,
            PM.DS_EVOLUCAO AS TEXTO_EVOLUCAO,
            PM.CD_PRE_MED,
            PM.TP_PRE_MED
        FROM DBAMV.PRE_MED PM
        WHERE PM.CD_ATENDIMENTO = :atendimento_id
          AND PM.DS_EVOLUCAO IS NOT NULL
          AND PM.TP_PRE_MED = 'M'  -- FILTRO: Apenas evoluções médicas
          AND PM.HR_PRE_MED >= SYSDATE - $dias
        ORDER BY PM.HR_PRE_MED DESC
    ";
    
    error_log("SQL Evoluções (apenas médicas): " . $sql);
    error_log("Atendimento ID: " . $atendimento_id);
    
    $params = [':atendimento_id' => $atendimento_id];
    $result = executarOracleQuery($sql, $params);
    
    $evolucoes = [];
    
    if ($result && isset($result['stid']) && $result['stid']) {
        $contador = 0;
        while ($row = oci_fetch_assoc($result['stid'])) {
            $texto = isset($row['TEXTO_EVOLUCAO']) ? trim($row['TEXTO_EVOLUCAO']) : '';
            
            // Filtrar textos vazios ou muito curtos APÓS recuperar do banco
            if (!empty($texto) && strlen($texto) > 10) {
                $contador++;
                $data_evolucao = $row['DATA_EVOLUCAO'];
                $data_simples = substr($data_evolucao, 0, 10);
                
                if (!isset($evolucoes[$data_simples])) {
                    $evolucoes[$data_simples] = [];
                }
                
                $resumo = strlen($texto) > 300 ? substr($texto, 0, 300) . '...' : $texto;
                
                // Determinar o tipo de profissional baseado no TP_PRE_MED
                $tipo_profissional = 'Evolução Médica';
                if ($row['TP_PRE_MED'] == 'M') {
                    $tipo_profissional = 'Evolução Médica';
                }
                
                $evolucoes[$data_simples][] = [
                    'texto' => $resumo,
                    'texto_completo' => $texto,
                    'data_hora' => $data_evolucao,
                    'data_evolucao_timestamp' => obterTimestampDataOracleFormatada($data_evolucao),
                    'usuario' => $row['USUARIO'] ?? 'Não informado',
                    'tipo' => $tipo_profissional,
                    'cd_pre_med' => $row['CD_PRE_MED'],
                    'tp_pre_med' => $row['TP_PRE_MED']
                ];
            }
        }
        error_log("Total de evoluções médicas encontradas: " . $contador);
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    } else {
        error_log("Falha ao executar consulta de evoluções médicas ou nenhum resultado");
    }
    
    error_log("Evoluções médicas agrupadas: " . count($evolucoes) . " datas com registros");
    
    // Ordenar itens dentro de cada data
    foreach ($evolucoes as $data => &$itens) {
        usort($itens, function($a, $b) {
            return $b['data_evolucao_timestamp'] - $a['data_evolucao_timestamp'];
        });
    }
    
    // Ordenar datas
    uksort($evolucoes, function($a, $b) {
        return obterTimestampDataOracleFormatada($b) - obterTimestampDataOracleFormatada($a);
    });
    
    return $evolucoes;
}

function extrairInformacoesEvolucoes($atendimento_id, $periodo = 'Completo') {
    $dias = obterDiasPorPeriodo($periodo);
    
    $sql = "
        SELECT 
            TO_CHAR(PM.HR_PRE_MED, 'DD/MM/YYYY HH24:MI') AS DATA_EVOLUCAO,
            PM.HR_PRE_MED AS DATA_ORDENACAO,
            PM.DS_EVOLUCAO AS TEXTO_EVOLUCAO,
            PM.CD_PRE_MED
        FROM DBAMV.PRE_MED PM
        WHERE PM.CD_ATENDIMENTO = :atendimento_id
          AND PM.DS_EVOLUCAO IS NOT NULL
          AND PM.TP_PRE_MED = 'M'
          AND PM.HR_PRE_MED >= SYSDATE - $dias
        ORDER BY PM.HR_PRE_MED DESC
    ";
    
    $params = [':atendimento_id' => $atendimento_id];
    $result = executarOracleQuery($sql, $params);
    
    $informacoes = [
        'hmp' => null,        // Último HMP/HPP encontrado
        'muc' => [],          // Últimos MUC encontrados
        'comorbidades' => [], // Últimas comorbidades encontradas
        'alergias' => null    // Últimas alergias encontradas
    ];
    
    // Expressões para identificar as seções
    $padroes = [
        'hmp' => [
            '/#HMP[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is',
            '/#HPP[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is',
            '/HMP[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is',
            '/HPP[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is'
        ],
        'muc' => [
            '/#MUC[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is',
            '/MUC[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is',
            '/Medicamentos? de Uso Cont[ií]nuo[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is'
        ],
        'alergias' => [
            '/#Alergias?[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is',
            '/Alergias?[:\s]*(.*?)(?=\n#|\n\s*\n|$)/is'
        ]
    ];
    
    // Lista de comorbidades/doenças comuns para identificar no texto
    $lista_comorbidades = [
        'HAS', 'Hipertensão', 'Hipertenso',
        'DM', 'Diabetes', 'Diabético', 'DM2', 'DM1',
        'DPOC',
        'Asma',
        'ICC', 'Insuficiência Cardíaca', 'IC',
        'FA', 'Fibrilação Atrial',
        'Flutter', 'Flutter Atrial',
        'Cardiopatia', 'Cardiopata',
        'AVC', 'Acidente Vascular Cerebral', 'Isquemia Cerebral',
        'IAM', 'Infarto', 'Infarto Agudo do Miocárdio',
        'IRC', 'DRC', 'Insuficiência Renal', 'Nefropatia',
        'Hepatopatia', 'Cirrose',
        'Dislipidemia', 'Colesterol Alto',
        'Hipotireoidismo', 'Hipotiroidismo',
        'Hipertireoidismo', 'Hipertiroidismo',
        'Obesidade', 'Obeso',
        'Tabagismo', 'Tabagista',
        'Etilismo', 'Etilista',
        'Arritmia', 'Arritmia Cardíaca',
        'TVP', 'Trombose Venosa Profunda',
        'TEP', 'Embolia Pulmonar',
        'DP', 'Doença de Parkinson',
        'Alzheimer',
        'DEM', 'Demência',
        'AVE', 'Acidente Vascular Encefálico',
        'AIT', 'Ataque Isquêmico Transitório',
        'DAC', 'Doença Arterial Coronariana',
        'IC', 'Insuficiência Cardíaca',
        'IR', 'Insuficiência Renal'
    ];
    
    if ($result) {
        // Arrays temporários para armazenar TODAS as ocorrências encontradas
        $todas_ocorrencias = [
            'hmp' => [],
            'muc' => [],
            'alergias' => [],
            'comorbidades' => []
        ];
        
        while ($row = oci_fetch_assoc($result['stid'])) {
            $texto = $row['TEXTO_EVOLUCAO'] ?? '';
            if (empty($texto)) continue;
            
            $texto = trim($texto);
            $data_evolucao = $row['DATA_EVOLUCAO'];
            $timestamp = strtotime($row['DATA_ORDENACAO']);
            
            // Extrair HMP/HPP (usado para diagnóstico)
            foreach ($padroes['hmp'] as $padrao) {
                if (preg_match($padrao, $texto, $matches)) {
                    $hmp = trim($matches[1]);
                    $hmp = preg_replace('/\s+/', ' ', $hmp);
                    $hmp = trim($hmp);
                    
                    if (!empty($hmp) && strlen($hmp) > 10) {
                        $todas_ocorrencias['hmp'][] = [
                            'texto' => $hmp,
                            'data' => $data_evolucao,
                            'timestamp' => $timestamp
                        ];
                        
                        $linhas_hmp = explode("\n", $hmp);
                        foreach ($linhas_hmp as $linha) {
                            foreach ($lista_comorbidades as $comorbidade) {
                                if (stripos($linha, $comorbidade) !== false) {
                                    $contexto = trim($linha);
                                    $todas_ocorrencias['comorbidades'][] = [
                                        'texto' => $comorbidade,
                                        'contexto' => $contexto,
                                        'data' => $data_evolucao,
                                        'timestamp' => $timestamp
                                    ];
                                }
                            }
                        }
                    }
                    break;
                }
            }
            
            // Extrair Alergias
            foreach ($padroes['alergias'] as $padrao) {
                if (preg_match($padrao, $texto, $matches)) {
                    $alergia = trim($matches[1]);
                    $alergia = preg_replace('/\s+/', ' ', $alergia);
                    $alergia = trim($alergia);
                    
                    if (!empty($alergia) && strlen($alergia) > 2) {
                        $todas_ocorrencias['alergias'][] = [
                            'texto' => $alergia,
                            'data' => $data_evolucao,
                            'timestamp' => $timestamp
                        ];
                    }
                    break;
                }
            }
            
            // Extrair MUC (medicamentos)
            foreach ($padroes['muc'] as $padrao) {
                if (preg_match($padrao, $texto, $matches)) {
                    $muc_texto = trim($matches[1]);
                    $muc_texto = preg_replace('/\s+/', ' ', $muc_texto);
                    
                    // Dividir medicamentos
                    $medicamentos = preg_split('/[\/\/]+|\\/|,|\||;/', $muc_texto);
                    foreach ($medicamentos as $med) {
                        $med = trim($med);
                        if (!empty($med) && strlen($med) > 5) {
                            $todas_ocorrencias['muc'][] = [
                                'texto' => $med,
                                'data' => $data_evolucao,
                                'timestamp' => $timestamp
                            ];
                        }
                    }
                    break;
                }
            }
            
            foreach ($lista_comorbidades as $comorbidade) {
                if (stripos($texto, $comorbidade) !== false) {
                    $contexto = substr($texto, max(0, stripos($texto, $comorbidade) - 50), 150);
                    
                    if (!preg_match('/\b(PA|FC|FR|SpO2|Temperatura|Glasgow|Pressão)\b/i', $contexto)) {
                        $todas_ocorrencias['comorbidades'][] = [
                            'texto' => $comorbidade,
                            'contexto' => $contexto,
                            'data' => $data_evolucao,
                            'timestamp' => $timestamp
                        ];
                    }
                }
            }
        }
        oci_free_statement($result['stid']);
        oci_close($result['conn']);
        
        // Para HMP/HPP - pegar a ocorrência mais recente
        if (!empty($todas_ocorrencias['hmp'])) {
            usort($todas_ocorrencias['hmp'], function($a, $b) {
                return $b['timestamp'] - $a['timestamp'];
            });
            $informacoes['hmp'] = $todas_ocorrencias['hmp'][0]['texto'];
        }
        
        // Para Alergias - pegar a ocorrência mais recente
        if (!empty($todas_ocorrencias['alergias'])) {
            usort($todas_ocorrencias['alergias'], function($a, $b) {
                return $b['timestamp'] - $a['timestamp'];
            });
            $informacoes['alergias'] = $todas_ocorrencias['alergias'][0]['texto'];
        }
        
        if (!empty($todas_ocorrencias['muc'])) {
            // Ordenar por timestamp (mais recente primeiro)
            usort($todas_ocorrencias['muc'], function($a, $b) {
                return $b['timestamp'] - $a['timestamp'];
            });
            
            // Pegar o timestamp da ocorrência mais recente
            $timestamp_recente = $todas_ocorrencias['muc'][0]['timestamp'];
            
            foreach ($todas_ocorrencias['muc'] as $muc) {
                if (abs($muc['timestamp'] - $timestamp_recente) < 60) {
                    if (!in_array($muc['texto'], $informacoes['muc'])) {
                        $informacoes['muc'][] = $muc['texto'];
                    }
                }
            }
        }
        
        // Para Comorbidades - pegar as comorbidades da evolução mais recente
        if (!empty($todas_ocorrencias['comorbidades'])) {
            // Ordenar por timestamp (mais recente primeiro)
            usort($todas_ocorrencias['comorbidades'], function($a, $b) {
                return $b['timestamp'] - $a['timestamp'];
            });
            
            // Pegar o timestamp da ocorrência mais recente
            $timestamp_recente = $todas_ocorrencias['comorbidades'][0]['timestamp'];
            
            $comorbidades_vistas = [];
            foreach ($todas_ocorrencias['comorbidades'] as $comorb) {
                if (abs($comorb['timestamp'] - $timestamp_recente) < 300) {
                    $texto = $comorb['texto'];
                    if (!in_array($texto, $comorbidades_vistas)) {
                        $comorbidades_vistas[] = $texto;
                        $informacoes['comorbidades'][] = $texto;
                    }
                }
            }
        }
    }
    
    return $informacoes;
}

/**
 * Formata as informações extraídas para exibição
 */
function formatarInformacoesEvolucoes($informacoes) {
    $resultado = [];
    
    // HMP (Diagnóstico de Base) - última ocorrência
    if (!empty($informacoes['hmp'])) {
        $hmp = $informacoes['hmp'];
        $hmp = preg_replace('/\s+/', ' ', $hmp);
        $hmp = trim($hmp);
        $resultado['Diagnóstico (HMP)'] = $hmp;
    } else {
        $resultado['Diagnóstico (HMP)'] = 'Não informado';
    }
    
    // Comorbidades - última ocorrência
    if (!empty($informacoes['comorbidades'])) {
        $comorbidades = array_unique($informacoes['comorbidades']);
        sort($comorbidades);
        $resultado['Comorbidade'] = implode('; ', $comorbidades);
    } else {
        $resultado['Comorbidade'] = 'Não informado';
    }
    
    // Alergias - última ocorrência
    if (!empty($informacoes['alergias'])) {
        $alergias = $informacoes['alergias'];
        $alergias = preg_replace('/\s+/', ' ', $alergias);
        $alergias = trim($alergias);
        $resultado['Alergias'] = $alergias;
    } else {
        $resultado['Alergias'] = 'Não informado';
    }
    
    // MUC - última ocorrência
    if (!empty($informacoes['muc'])) {
        $muc = array_unique($informacoes['muc']);
        $muc_limpos = [];
        foreach ($muc as $med) {
            $med = trim($med);
            $med = preg_replace('/\s+/', ' ', $med);
            if (strlen($med) > 5) {
                $muc_limpos[] = $med;
            }
        }
        sort($muc_limpos);
        $resultado['MUC'] = implode(' | ', $muc_limpos);
    } else {
        $resultado['MUC'] = 'Não informado';
    }
    
    return $resultado;
}

function obterDispositivoPorTipoPrescricaoRemocao($cd_tip_presc) {
    $mapa = [
        17930 => 'Cateter Vesical de Permanência',
        29034 => 'Cateter Venoso Central'
    ];

    return $mapa[(int) $cd_tip_presc] ?? null;
}

function obterDocumentoPorTipoPrescricaoRemocao($cd_tip_presc) {
    $mapa = [
        17930 => 510,
        29034 => 511
    ];

    return $mapa[(int) $cd_tip_presc] ?? null;
}

function obterRemocoesDispositivosPrescricaoOracle($atendimento_id, $periodo = null) {
    $filtro_periodo = '';
    if ($periodo !== null) {
        $dias = obterDiasPorPeriodo($periodo);
        $filtro_periodo = " AND NVL(ipm.DH_INICIAL, pm.HR_PRE_MED) >= SYSDATE - {$dias}";
    }

    $sql = "
        SELECT
            ipm.CD_TIP_PRESC,
            tp.DS_TIP_PRESC,
            TO_CHAR(NVL(ipm.DH_INICIAL, pm.HR_PRE_MED), 'DD/MM/YYYY HH24:MI') AS DATA_EVENTO,
            NVL(ipm.DH_INICIAL, pm.HR_PRE_MED) AS DATA_ORDENACAO,
            pm.CD_PRE_MED,
            pm.NM_USUARIO
        FROM DBAMV.PRE_MED pm
        INNER JOIN DBAMV.ITPRE_MED ipm
            ON pm.CD_PRE_MED = ipm.CD_PRE_MED
        INNER JOIN DBAMV.TIP_PRESC tp
            ON ipm.CD_TIP_PRESC = tp.CD_TIP_PRESC
        WHERE pm.CD_ATENDIMENTO = :atendimento_id
          AND tp.CD_TIP_ESQ = 'RDI'
          AND ipm.CD_TIP_PRESC IN (17930, 29034)
          AND NVL(ipm.SN_CANCELADO, 'N') = 'N'
          {$filtro_periodo}
        ORDER BY NVL(ipm.DH_INICIAL, pm.HR_PRE_MED) DESC
    ";

    $result = executarOracleQuery($sql, [':atendimento_id' => $atendimento_id]);
    $remocoes = [];

    if ($result && isset($result['stid'])) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $cd_tip_presc = (int) ($row['CD_TIP_PRESC'] ?? 0);
            $dispositivo = obterDispositivoPorTipoPrescricaoRemocao($cd_tip_presc);
            $documento = obterDocumentoPorTipoPrescricaoRemocao($cd_tip_presc);

            if (!$dispositivo || !$documento) {
                continue;
            }

            $remocoes[] = [
                'dispositivo' => $dispositivo,
                'documento' => $documento,
                'tipo_prescricao' => $cd_tip_presc,
                'descricao_prescricao' => $row['DS_TIP_PRESC'] ?? '',
                'data_evento' => $row['DATA_EVENTO'] ?? '',
                'data_ordenacao' => $row['DATA_ORDENACAO'] ?? null,
                'cd_pre_med' => $row['CD_PRE_MED'] ?? null,
                'usuario' => $row['NM_USUARIO'] ?? 'Não informado'
            ];
        }

        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }

    return $remocoes;
}

function obterDispositivosAtuaisOraclePorPrescricao($atendimento_id) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('dispositivos', $atendimento_id, []);
    }

    error_log("=== INICIO obterDispositivosAtuaisOraclePorPrescricao ===");
    $sql = "
        SELECT
            pc.CD_DOCUMENTO,
            CASE
                WHEN pc.CD_DOCUMENTO = 510 THEN 'Cateter Vesical de Permanência'
                WHEN pc.CD_DOCUMENTO = 511 THEN 'Cateter Venoso Central'
            END AS DISPOSITIVO,
            dc.DH_CRIACAO AS DATA_INSERCAO,
            TO_CHAR(dc.DH_CRIACAO, 'DD/MM/YYYY HH24:MI') AS DATA_INSERCAO_FORMATADA,
            TRUNC(SYSDATE - TRUNC(dc.DH_CRIACAO)) AS DIAS_USO
        FROM DBAMV.PW_DOCUMENTO_CLINICO dc
        INNER JOIN DBAMV.PW_EDITOR_CLINICO pc
            ON dc.CD_DOCUMENTO_CLINICO = pc.CD_DOCUMENTO_CLINICO
        WHERE dc.CD_ATENDIMENTO = :atendimento_id
          AND pc.CD_DOCUMENTO IN (510, 511)
          AND dc.TP_STATUS = 'FECHADO'
        ORDER BY pc.CD_DOCUMENTO, dc.DH_CRIACAO DESC
    ";

    $result = executarOracleQuery($sql, [':atendimento_id' => $atendimento_id]);
    $ultimas_insercoes = [];

    if ($result && isset($result['stid'])) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $documento = (int) ($row['CD_DOCUMENTO'] ?? 0);
            if (!isset($ultimas_insercoes[$documento])) {
                $ultimas_insercoes[$documento] = $row;
            }
        }

        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }

    $ultima_remocao_por_documento = [];
    foreach (obterRemocoesDispositivosPrescricaoOracle($atendimento_id) as $remocao) {
        $documento = $remocao['documento'];
        $data_remocao = obterTimestampDataOracleFormatada($remocao['data_evento'] ?? '');

        if (!isset($ultima_remocao_por_documento[$documento]) || $data_remocao > $ultima_remocao_por_documento[$documento]) {
            $ultima_remocao_por_documento[$documento] = $data_remocao;
        }
    }

    $dispositivos = [];
    foreach ($ultimas_insercoes as $documento => $insercao) {
        $data_insercao = obterTimestampDataOracleFormatada($insercao['DATA_INSERCAO_FORMATADA'] ?? '');
        $data_remocao = $ultima_remocao_por_documento[$documento] ?? null;

        if ($data_remocao !== null && $data_insercao !== false && $data_remocao > $data_insercao) {
            continue;
        }

        $dispositivos[$insercao['DISPOSITIVO']] = ($insercao['DIAS_USO'] ?? 0) . ' dias de uso';
    }

    error_log("=== FIM obterDispositivosAtuaisOraclePorPrescricao ===");
    return $dispositivos;
}

function obterEventosDispositivosOraclePorPrescricao($atendimento_id, $periodo = 'Últimas 24 horas') {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('eventos_dispositivos', $atendimento_id, []);
    }

    $dispositivos = [];
    $dispositivos_atuais = obterDispositivosAtuaisOraclePorPrescricao($atendimento_id);

    if (!empty($dispositivos_atuais)) {
        $hoje = date('d/m/Y');
        $dispositivos[$hoje] = $dispositivos[$hoje] ?? [];

        foreach ($dispositivos_atuais as $dispositivo_nome => $info) {
            preg_match('/(\d+)/', $info, $matches);
            $dias_uso = (int) ($matches[1] ?? 0);

            $dispositivos[$hoje][] = [
                'dispositivo' => $dispositivo_nome,
                'tipo_evento' => 'ATIVO',
                'tipo' => 'dispositivo',
                'data_hora' => date('d/m/Y H:i') . ' (atual)',
                'timestamp' => time(),
                'dias_uso' => $dias_uso,
                'documento' => '',
                'documento_clinico' => '',
                'fonte' => 'status_atual'
            ];
        }
    }

    $sql_insercao = "
        SELECT
            CASE
                WHEN pc.CD_DOCUMENTO = 510 THEN 'Cateter Vesical de Permanência'
                WHEN pc.CD_DOCUMENTO = 511 THEN 'Cateter Venoso Central'
            END AS DISPOSITIVO,
            'INSERÇÃO' AS TIPO_EVENTO,
            TO_CHAR(dc.DH_CRIACAO, 'DD/MM/YYYY HH24:MI') AS DATA_EVENTO,
            dc.DH_CRIACAO AS DATA_ORDENACAO,
            TRUNC(SYSDATE - TRUNC(dc.DH_CRIACAO)) AS DIAS_USO,
            pc.CD_DOCUMENTO,
            dc.CD_DOCUMENTO_CLINICO
        FROM DBAMV.PW_DOCUMENTO_CLINICO dc
        INNER JOIN DBAMV.PW_EDITOR_CLINICO pc
            ON dc.CD_DOCUMENTO_CLINICO = pc.CD_DOCUMENTO_CLINICO
        WHERE dc.CD_ATENDIMENTO = :atendimento_id
          AND pc.CD_DOCUMENTO IN (510, 511)
          AND dc.TP_STATUS = 'FECHADO'
          AND dc.DH_CRIACAO >= SYSDATE - " . obterDiasPorPeriodo($periodo) . "
    ";

    $result_insercao = executarOracleQuery($sql_insercao, [':atendimento_id' => $atendimento_id]);
    if ($result_insercao && isset($result_insercao['stid'])) {
        while ($row = oci_fetch_assoc($result_insercao['stid'])) {
            $data_evento = $row['DATA_EVENTO'];
            $data_simples = substr($data_evento, 0, 10);
            $dispositivos[$data_simples] = $dispositivos[$data_simples] ?? [];

            $dispositivos[$data_simples][] = [
                'dispositivo' => $row['DISPOSITIVO'],
                'tipo_evento' => $row['TIPO_EVENTO'],
                'tipo' => 'dispositivo',
                'data_hora' => $data_evento,
                'timestamp' => obterTimestampDataOracleFormatada($data_evento),
                'dias_uso' => $row['DIAS_USO'],
                'documento' => $row['CD_DOCUMENTO'],
                'documento_clinico' => $row['CD_DOCUMENTO_CLINICO']
            ];
        }

        oci_free_statement($result_insercao['stid']);
        oci_close($result_insercao['conn']);
    }

    foreach (obterRemocoesDispositivosPrescricaoOracle($atendimento_id, $periodo) as $remocao) {
        $data_evento = $remocao['data_evento'];
        $data_simples = substr($data_evento, 0, 10);
        $dispositivos[$data_simples] = $dispositivos[$data_simples] ?? [];

        $dispositivos[$data_simples][] = [
            'dispositivo' => $remocao['dispositivo'],
            'tipo_evento' => 'REMOÇÃO',
            'tipo' => 'dispositivo',
            'data_hora' => $data_evento,
            'timestamp' => obterTimestampDataOracleFormatada($data_evento),
            'dias_uso' => null,
            'documento' => $remocao['tipo_prescricao'],
            'documento_clinico' => '',
            'fonte' => 'prescricao_rdi',
            'texto' => $remocao['descricao_prescricao'],
            'usuario' => $remocao['usuario'],
            'cd_pre_med' => $remocao['cd_pre_med']
        ];
    }

    krsort($dispositivos);
    foreach ($dispositivos as &$eventos_data) {
        usort($eventos_data, function ($a, $b) {
            return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
        });
    }
    unset($eventos_data);

    return $dispositivos;
}

function diagnosticarDispositivosAtuaisPorPrescricao($atendimento_id) {
    error_log("\n=== DIAGNOSTICO DE DISPOSITIVOS ATUAIS (RDI) ===");
    $dispositivos = obterDispositivosAtuaisOraclePorPrescricao($atendimento_id);

    if (empty($dispositivos)) {
        error_log("Nenhum dispositivo ativo encontrado pela regra RDI.");
        return;
    }

    foreach ($dispositivos as $nome => $info) {
        error_log("  $nome: $info");
    }
}

function diagnosticarDispositivosOraclePorPrescricao($atendimento_id) {
    error_log("=== DIAGNOSTICO DE DISPOSITIVOS (RDI) ===");
    error_log("Atendimento ID: " . $atendimento_id);

    $remocoes = obterRemocoesDispositivosPrescricaoOracle($atendimento_id, 'Últimos 7 dias');
    error_log("Remocoes RDI encontradas: " . count($remocoes));

    foreach (array_slice($remocoes, 0, 10) as $remocao) {
        error_log(
            "  - {$remocao['dispositivo']} em {$remocao['data_evento']} " .
            "(tipo {$remocao['tipo_prescricao']}, pre_med {$remocao['cd_pre_med']})"
        );
    }
}

function obterTiposDietaPacienteOracle($atendimento_id) {
    $sql = "
        SELECT
            TP.DS_TIP_PRESC AS TIPO_DIETA,
            TF.DS_TIP_FRE AS FREQUENCIA,
            IPM.TP_SITUACAO
        FROM DBAMV.PRE_MED PM
        INNER JOIN DBAMV.ITPRE_MED IPM ON PM.CD_PRE_MED = IPM.CD_PRE_MED
        INNER JOIN DBAMV.TIP_PRESC TP ON IPM.CD_TIP_PRESC = TP.CD_TIP_PRESC
        LEFT JOIN DBAMV.TIP_FRE TF ON IPM.CD_TIP_FRE = TF.CD_TIP_FRE
        WHERE PM.CD_ATENDIMENTO = :atendimento_id
          AND TP.CD_TIP_ESQ = 'DIE'
          AND SYSDATE BETWEEN NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) AND NVL(PM.DT_VALIDADE, SYSDATE + 1)
          AND NVL(IPM.SN_CANCELADO, 'N') = 'N'
          AND TP.DS_TIP_PRESC IS NOT NULL
        ORDER BY NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) DESC, TP.DS_TIP_PRESC
    ";

    $result = executarOracleQuery($sql, [':atendimento_id' => $atendimento_id]);
    $dietas_indexadas = [];

    if ($result && isset($result['stid'])) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $descricao = montarDescricaoMedicamentoOracle(
                $row['TIPO_DIETA'] ?? '',
                '',
                $row['FREQUENCIA'] ?? '',
                $row['TP_SITUACAO'] ?? ''
            );

            if ($descricao === '') {
                continue;
            }

            $chave = md5('Nutrição|' . strtoupper(removerAcentos($descricao)));
            $dietas_indexadas[$chave] = $descricao;
        }

        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }

    return array_values($dietas_indexadas);
}

function obterMedicamentosPacienteOracleAtualizado($atendimento_id) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('medicamentos', $atendimento_id, []);
    }

    $cds_tip_presc_outros = [
        7983 => true,
        7984 => true,
        8346 => true,
    ];
    $cds_produto_outros = [
        7983 => true,
        7984 => true,
        8346 => true,
    ];

    // Primeiro, vamos definir quais combinações de classe/subclasse 
    // devem ser consideradas como profilaxias (serão tratadas em outra função)
    $profilaxias_classes = [
        '66-51' => true,  // Úlcera de Estresse (IBP)
        '65-21' => true,  // TEV (Anticoagulante)
        '65-202' => true, // TEV (Anticoagulante)
        '65-113' => true, // TEV (Anticoagulante)
        '53-35' => true,  // Lesão de Córnea
        '8' => true,      // Antibióticos (classe 8, qualquer subclasse)
        '4' => true,      // Analgesia (classe 4)
        '7-152' => true,  // Analgesia (ex.: Cetorolaco)
        '88-1' => true,   // Analgesia
        '65-87' => true,   // Diuréticos (classe 65, subclasse 87) - CORRIGIDO
    ];
    
    // EXCEÇÕES: medicamentos que mesmo com classe de profilaxia, 
    // devem ficar em "Outros medicamentos"
    $excecoes_profilaxias = [
        '8-34' => true,   // Antibiótico classe 8, subclasse 34 -> vai para Outros
        '7-94' => true,   // Classe 7, subclasse 94 (Hidrocortisona) -> vai para Outros
        '70-29' => true,  // Fenitoina -> vai para Outros

    ];
    
    $sql = "
        SELECT
            IPM.CD_ITPRE_MED,
            IPM.CD_TIP_PRESC,
            TP.DS_TIP_PRESC,
            PRODUTO.CD_PRODUTO,
            PRODUTO.DS_PRODUTO AS MEDICAMENTO_PRODUTO,
            TP.DS_TIP_PRESC AS MEDICAMENTO_TIPO,
            COALESCE(PRODUTO.DS_PRODUTO, TP.DS_TIP_PRESC) AS MEDICAMENTO,
            PRODUTO.CD_CLASSE,
            PRODUTO.CD_SUB_CLA,
            IPM.QT_ITPRE_MED,
            COALESCE(UP.DS_UNIDADE_PRESC, U.DS_UNIDADE) AS UNIDADE_ITEM,
            IPM.CD_FOR_APL AS VIA_ADMINISTRACAO,
            TF.DS_TIP_FRE AS FREQUENCIA,
            IPM.TP_SITUACAO,
            NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) AS DATA_ORDENACAO,
            TO_CHAR(NVL(IPM.DH_INICIAL, PM.HR_PRE_MED), 'DD/MM/YYYY HH24:MI') AS DATA_INICIO,
            (
                SELECT LISTAGG(
                    COALESCE(PROD_COMP.DS_PRODUTO, 'Componente ' || CIT.CD_PRODUTO) ||
                    CASE
                        WHEN CIT.QT_COMPONENTE IS NOT NULL THEN ' x' || TRIM(TO_CHAR(CIT.QT_COMPONENTE))
                        ELSE ''
                    END,
                    ', '
                ) WITHIN GROUP (ORDER BY CIT.CD_PRODUTO)
                FROM DBAMV.CITPRE_MED CIT
                LEFT JOIN DBAMV.PRODUTO PROD_COMP ON CIT.CD_PRODUTO = PROD_COMP.CD_PRODUTO
                WHERE CIT.CD_ITPRE_MED = IPM.CD_ITPRE_MED
            ) AS COMPONENTES
        FROM DBAMV.PRE_MED PM
        INNER JOIN DBAMV.ITPRE_MED IPM ON PM.CD_PRE_MED = IPM.CD_PRE_MED
        LEFT JOIN DBAMV.PRODUTO ON IPM.CD_PRODUTO = PRODUTO.CD_PRODUTO
        LEFT JOIN DBAMV.TIP_PRESC TP ON IPM.CD_TIP_PRESC = TP.CD_TIP_PRESC
        LEFT JOIN DBAMV.UNI_PRO UP ON IPM.CD_UNI_PRO = UP.CD_UNI_PRO
        LEFT JOIN DBAMV.UNIDADE U ON UP.CD_UNIDADE = U.CD_UNIDADE
        LEFT JOIN DBAMV.TIP_FRE TF ON IPM.CD_TIP_FRE = TF.CD_TIP_FRE
        WHERE PM.CD_ATENDIMENTO = :atendimento_id
          AND SYSDATE BETWEEN NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) AND NVL(PM.DT_VALIDADE, SYSDATE + 1)
          AND NVL(IPM.SN_CANCELADO, 'N') = 'N'
          AND (
              PRODUTO.DS_PRODUTO IS NOT NULL
              OR IPM.CD_TIP_PRESC IN (18254, 22533, 22515, 14337, 14338)
              OR UPPER(TP.DS_TIP_PRESC) LIKE '%GLICEMIA CAPILAR%'
              OR UPPER(TP.DS_TIP_PRESC) LIKE '%ESQUEMA%INSULINA%REGULAR%'
              OR UPPER(TP.DS_TIP_PRESC) LIKE '%KIT HIPOGLICEMIA%'
          )
        ORDER BY NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) DESC, COALESCE(PRODUTO.DS_PRODUTO, TP.DS_TIP_PRESC)
    ";

    $result = executarOracleQuery($sql, [':atendimento_id' => $atendimento_id]);
    $medicamentos_indexados = [];
    $medicamentos_excecao = []; // Para medicamentos que são exceções das profilaxias

    if ($result && isset($result['stid'])) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $classe = (int)($row['CD_CLASSE'] ?? 0);
            $subclasse = (int)($row['CD_SUB_CLA'] ?? 0);
            $cd_tip_presc = (int)($row['CD_TIP_PRESC'] ?? 0);
            $cd_produto = (int)($row['CD_PRODUTO'] ?? 0);
            $chave_classe = $classe . '-' . $subclasse;
            $chave_classe_geral = (string)$classe;
            $is_medidas_dm = isItemMedidasDMOracle(
                $cd_tip_presc,
                $row['DS_TIP_PRESC'] ?? '',
                $row['MEDICAMENTO'] ?? ''
            );
            $nome_medicamento = trim((string) ($row['MEDICAMENTO_PRODUTO'] ?? ''));
            $is_nutricao = (
                ($classe === 1 && $subclasse === 1) ||
                ($classe === 3 && $subclasse === 1)
            );
            
            // Verificar se é uma exceção de profilaxia (deve ir para Outros medicamentos)
            $is_excecao = isset($excecoes_profilaxias[$chave_classe]);
            $is_excecao_cd_tip_presc = isset($cds_tip_presc_outros[$cd_tip_presc]);
            $is_excecao_cd_produto = isset($cds_produto_outros[$cd_produto]);
            
            // Verificar se é profilaxia (para não incluir em Outros medicamentos)
            $is_profilaxia = !$is_excecao && !$is_excecao_cd_tip_presc && !$is_excecao_cd_produto && (
                isset($profilaxias_classes[$chave_classe]) || 
                isset($profilaxias_classes[$chave_classe_geral])
            );
            
            // Se for exceção OU não for profilaxia, vai para Outros medicamentos
            if ($is_excecao || $is_excecao_cd_tip_presc || $is_excecao_cd_produto || !$is_profilaxia) {
                if (!$is_medidas_dm && $nome_medicamento === '') {
                    continue;
                }

                if ($is_medidas_dm) {
                    $classe_destino = 'Medidas DM';
                } else {
                    $classe_destino = $is_nutricao ? 'Nutrição' : 'Outros';
                }
                $descricao_administracao = montarDescricaoAdministracaoOracle(
                    $row['QT_ITPRE_MED'] ?? '',
                    $row['UNIDADE_ITEM'] ?? '',
                    $row['VIA_ADMINISTRACAO'] ?? ''
                );

                $descricao_complementar = $descricao_administracao;

                $descricao_base = montarDescricaoMedicamentoOracle(
                    $is_medidas_dm ? ($row['MEDICAMENTO'] ?? '') : $nome_medicamento,
                    $descricao_complementar,
                    '',
                    $row['TP_SITUACAO'] ?? ''
                );
                
                if ($descricao_base === '') {
                    continue;
                }

                $descricao_final = montarDescricaoMedicamentoOracle(
                    $is_medidas_dm ? ($row['MEDICAMENTO'] ?? '') : $nome_medicamento,
                    $descricao_complementar,
                    $row['FREQUENCIA'] ?? '',
                    $row['TP_SITUACAO'] ?? ''
                );
                
                $chave_base = md5($classe_destino . '|' . strtoupper(removerAcentos($descricao_base)));

                if (!isset($medicamentos_indexados[$classe_destino])) {
                    $medicamentos_indexados[$classe_destino] = [];
                }

                if (!isset($medicamentos_indexados[$classe_destino][$chave_base])) {
                    $medicamentos_indexados[$classe_destino][$chave_base] = $descricao_final;
                }
            }
            // Se for profilaxia (e não exceção), será tratado na função de profilaxias
        }

        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }

    $medicamentos = [];
    foreach ($medicamentos_indexados as $classe => $itens) {
        $medicamentos[$classe] = array_values($itens);
    }

    $tipos_dieta = obterTiposDietaPacienteOracle($atendimento_id);
    if (!empty($tipos_dieta)) {
        if (!isset($medicamentos['Nutrição'])) {
            $medicamentos['Nutrição'] = [];
        }

        $nutricao_indexada = [];
        foreach ($medicamentos['Nutrição'] as $item) {
            $chave = md5('Nutrição|' . strtoupper(removerAcentos((string) $item)));
            $nutricao_indexada[$chave] = $item;
        }

        foreach ($tipos_dieta as $item) {
            $chave = md5('Nutrição|' . strtoupper(removerAcentos((string) $item)));
            $nutricao_indexada[$chave] = $item;
        }

        $medicamentos['Nutrição'] = array_values($nutricao_indexada);
    }

    return $medicamentos;
}

function obterProfilaxiasPacienteOracleAtualizado($atendimento_id) {
    if (isOracleMockMode()) {
        return obterColecaoMockOraclePorAtendimento('profilaxias', $atendimento_id, []);
    }

    $cds_tip_presc_outros = [
        7983 => true,
        7984 => true,
        8346 => true,
    ];
    $cds_produto_outros = [
        7983 => true,
        7984 => true,
        8346 => true,
    ];

    $profilaxias = [
        'Úlcera de Estresse (IBP)' => [],
        'TEV (Anticoagulante)' => [],
        'Lesão de Córnea' => [],
        'Antibióticos' => [],
        'Analgesia' => [],
        'Diuréticos' => []
    ];

    // EXCEÇÕES: medicamentos que mesmo com classe de profilaxia, 
    // devem ficar em "Outros medicamentos" (NÃO entrar aqui)
    $excecoes_profilaxias = [
        '8-34' => true,   // Antibiótico classe 8, subclasse 34 -> vai para Outros
        '7-94' => true,   // Classe 7, subclasse 94 (Hidrocortisona) -> vai para Outros
        '70-29' => true,  // Fenitoina -> vai para Outros
    ];

    $sql = "
        SELECT
            CASE
                WHEN PRODUTO.CD_CLASSE = 66 AND PRODUTO.CD_SUB_CLA = 51 THEN 'Úlcera de Estresse (IBP)'
                WHEN PRODUTO.CD_CLASSE = 65 AND PRODUTO.CD_SUB_CLA IN (21, 202, 113) THEN 'TEV (Anticoagulante)'
                WHEN PRODUTO.CD_CLASSE = 53 AND PRODUTO.CD_SUB_CLA = 35 THEN 'Lesão de Córnea'
                WHEN PRODUTO.CD_CLASSE = 8 THEN 'Antibióticos'
                WHEN PRODUTO.CD_CLASSE = 4 THEN 'Analgesia'
                WHEN PRODUTO.CD_CLASSE = 7 AND PRODUTO.CD_SUB_CLA = 152 THEN 'Analgesia'
                WHEN PRODUTO.CD_CLASSE = 88 AND PRODUTO.CD_SUB_CLA = 1 THEN 'Analgesia'
                WHEN PRODUTO.CD_CLASSE = 65 AND PRODUTO.CD_SUB_CLA = 87 THEN 'Diuréticos'
            END AS TIPO_PROFILAXIA,
            PRODUTO.CD_PRODUTO,
            PRODUTO.CD_CLASSE,
            PRODUTO.CD_SUB_CLA,
            IPM.CD_TIP_PRESC,
            PRODUTO.DS_PRODUTO AS MEDICAMENTO,
            IPM.QT_ITPRE_MED,
            COALESCE(UP.DS_UNIDADE_PRESC, U.DS_UNIDADE) AS UNIDADE_ITEM,
            IPM.CD_FOR_APL AS VIA_ADMINISTRACAO,
            TF.DS_TIP_FRE AS FREQUENCIA,
            IPM.TP_SITUACAO,
            TO_CHAR(NVL(IPM.DH_INICIAL, PM.HR_PRE_MED), 'DD/MM/YYYY HH24:MI') AS DATA_INICIO,
            (
                SELECT LISTAGG(
                    COALESCE(PROD_COMP.DS_PRODUTO, 'Componente ' || CIT.CD_PRODUTO) ||
                    CASE
                        WHEN CIT.QT_COMPONENTE IS NOT NULL THEN ' x' || TRIM(TO_CHAR(CIT.QT_COMPONENTE))
                        ELSE ''
                    END,
                    ', '
                ) WITHIN GROUP (ORDER BY CIT.CD_PRODUTO)
                FROM DBAMV.CITPRE_MED CIT
                LEFT JOIN DBAMV.PRODUTO PROD_COMP ON CIT.CD_PRODUTO = PROD_COMP.CD_PRODUTO
                WHERE CIT.CD_ITPRE_MED = IPM.CD_ITPRE_MED
            ) AS COMPONENTES
        FROM DBAMV.PRE_MED PM
        INNER JOIN DBAMV.ITPRE_MED IPM ON PM.CD_PRE_MED = IPM.CD_PRE_MED
        LEFT JOIN DBAMV.PRODUTO ON IPM.CD_PRODUTO = PRODUTO.CD_PRODUTO
        LEFT JOIN DBAMV.UNI_PRO UP ON IPM.CD_UNI_PRO = UP.CD_UNI_PRO
        LEFT JOIN DBAMV.UNIDADE U ON UP.CD_UNIDADE = U.CD_UNIDADE
        LEFT JOIN DBAMV.TIP_FRE TF ON IPM.CD_TIP_FRE = TF.CD_TIP_FRE
        WHERE PM.CD_ATENDIMENTO = :atendimento_id
          AND SYSDATE BETWEEN NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) AND NVL(PM.DT_VALIDADE, SYSDATE + 1)
          AND NVL(IPM.SN_CANCELADO, 'N') = 'N'
          AND PRODUTO.DS_PRODUTO IS NOT NULL
          AND (
              (PRODUTO.CD_CLASSE = 66 AND PRODUTO.CD_SUB_CLA = 51)
              OR (PRODUTO.CD_CLASSE = 65 AND PRODUTO.CD_SUB_CLA IN (21, 202, 113))
              OR (PRODUTO.CD_CLASSE = 53 AND PRODUTO.CD_SUB_CLA = 35)
              OR (PRODUTO.CD_CLASSE = 8)
              OR (PRODUTO.CD_CLASSE = 4)
              OR (PRODUTO.CD_CLASSE = 7 AND PRODUTO.CD_SUB_CLA = 152)
              OR (PRODUTO.CD_CLASSE = 88 AND PRODUTO.CD_SUB_CLA = 1)
              OR (PRODUTO.CD_CLASSE = 65 AND PRODUTO.CD_SUB_CLA = 87)
          )
        ORDER BY NVL(IPM.DH_INICIAL, PM.HR_PRE_MED) DESC, PRODUTO.DS_PRODUTO
    ";

    $result = executarOracleQuery($sql, [':atendimento_id' => $atendimento_id]);
    $profilaxias_indexadas = [];

    if ($result && isset($result['stid'])) {
        while ($row = oci_fetch_assoc($result['stid'])) {
            $tipo = $row['TIPO_PROFILAXIA'] ?? null;
            $medicamento = trim((string) ($row['MEDICAMENTO'] ?? ''));
            $classe = (int)($row['CD_CLASSE'] ?? 0);
            $subclasse = (int)($row['CD_SUB_CLA'] ?? 0);
            $cd_tip_presc = (int)($row['CD_TIP_PRESC'] ?? 0);
            $cd_produto = (int)($row['CD_PRODUTO'] ?? 0);
            $chave_excecao = $classe . '-' . $subclasse;

            // VERIFICAR EXCEÇÕES: se for exceção, NÃO incluir nas profilaxias
            if (
                isset($excecoes_profilaxias[$chave_excecao]) ||
                isset($cds_tip_presc_outros[$cd_tip_presc]) ||
                isset($cds_produto_outros[$cd_produto])
            ) {
                error_log("Exceção de profilaxia identificada: classe $classe, subclasse $subclasse - {$row['MEDICAMENTO']} (não será incluído em profilaxias)");
                continue; // Pula este medicamento (vai para Outros medicamentos)
            }

            if (!$tipo || $medicamento === '') {
                continue;
            }

            $descricao_administracao = montarDescricaoAdministracaoOracle(
                $row['QT_ITPRE_MED'] ?? '',
                $row['UNIDADE_ITEM'] ?? '',
                $row['VIA_ADMINISTRACAO'] ?? ''
            );

            $descricao_complementar = $descricao_administracao;

            $descricao_base = montarDescricaoMedicamentoOracle(
                $row['MEDICAMENTO'] ?? '',
                $descricao_complementar,
                '',
                $row['TP_SITUACAO'] ?? ''
            );
            $descricao_final = montarDescricaoMedicamentoOracle(
                $row['MEDICAMENTO'] ?? '',
                $descricao_complementar,
                $row['FREQUENCIA'] ?? '',
                $row['TP_SITUACAO'] ?? ''
            );
            $chave_base = md5($tipo . '|' . strtoupper(removerAcentos($descricao_base)));

            if (!isset($profilaxias_indexadas[$tipo])) {
                $profilaxias_indexadas[$tipo] = [];
            }

            if (!isset($profilaxias_indexadas[$tipo][$chave_base])) {
                $profilaxias_indexadas[$tipo][$chave_base] = [
                    'descricao' => $descricao_final,
                    'medicamento' => $row['MEDICAMENTO'],
                    'frequencia' => $row['FREQUENCIA'] ?? '',
                    'data_inicio' => $row['DATA_INICIO'] ?? ''
                ];
            }
        }

        oci_free_statement($result['stid']);
        oci_close($result['conn']);
    }

    foreach ($profilaxias_indexadas as $tipo => $itens) {
        $profilaxias[$tipo] = array_values($itens);
    }

    foreach ($profilaxias as $tipo => &$medicamentos) {
        if (empty($medicamentos)) {
            $medicamentos[] = [
                'descricao' => 'Não prescrita',
                'medicamento' => '',
                'frequencia' => '',
                'data_inicio' => ''
            ];
        }
    }
    unset($medicamentos);

    return $profilaxias;
}
?>
