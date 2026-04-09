<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/config_oracle.php';
require_once __DIR__ . '/funcoes_uteis.php';

$paciente_id = (int) ($_GET['paciente_id'] ?? 1001);
$atendimento_id = (int) ($_GET['atendimento_id'] ?? 9001);
$dados = obterDadosCompletosPacienteOracle($paciente_id, $atendimento_id);

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico Oracle - MultiCare</title>
    <link rel="stylesheet" href="tema_hospital.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f7fafc; margin: 0; padding: 24px; }
        .card { max-width: 960px; margin: 0 auto; background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); }
        .ok { color: #166534; }
        .warn { color: #92400e; }
        pre { background: #111827; color: #e5e7eb; padding: 16px; border-radius: 12px; overflow: auto; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Diagnóstico da integração Oracle</h1>
        <p><strong>Paciente ID:</strong> <?= $paciente_id ?></p>
        <p><strong>Atendimento ID:</strong> <?= $atendimento_id ?></p>

        <?php if (isOracleMockMode()): ?>
            <p class="warn">Modo mock ativo. Os dados abaixo estão vindo de <code>mock_oracle_data.php</code>.</p>
        <?php elseif ($dados): ?>
            <p class="ok">Conexão Oracle real disponível.</p>
        <?php else: ?>
            <p class="warn">Nenhum dado retornado. Revise a configuração Oracle e os IDs informados.</p>
        <?php endif; ?>

        <pre><?= htmlspecialchars(print_r($dados, true), ENT_QUOTES, 'UTF-8') ?></pre>
    </div>
</body>
</html>
