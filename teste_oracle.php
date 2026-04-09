<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/config_oracle.php';

$config = getOracleConfig();
$conn = getOracleConnection();

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste Oracle - MultiCare</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f7fafc; margin: 0; padding: 24px; color: #1f2937; }
        .card { max-width: 720px; margin: 0 auto; background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); }
        .ok { color: #166534; }
        .warn { color: #92400e; }
        .info { color: #1d4ed8; }
        code { background: #f3f4f6; padding: 2px 6px; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Teste da integração Oracle</h1>

        <?php if ($conn): ?>
            <p class="ok"><strong>Status:</strong> conexão Oracle ativa.</p>
            <p>Host configurado: <code><?= htmlspecialchars($config['host'], ENT_QUOTES, 'UTF-8') ?></code></p>
            <p>Service name: <code><?= htmlspecialchars($config['service_name'], ENT_QUOTES, 'UTF-8') ?></code></p>
            <?php oci_close($conn); ?>
        <?php elseif (isOracleMockMode()): ?>
            <p class="warn"><strong>Status:</strong> Oracle real desativado, usando modo mock local.</p>
            <p>Esse é o modo recomendado para publicar o repositório sem credenciais reais e ainda validar o fluxo no XAMPP.</p>
        <?php else: ?>
            <p class="warn"><strong>Status:</strong> sem conexão Oracle.</p>
            <p>Revise <code>config_oracle.local.php</code>, variáveis de ambiente e a instalação do OCI8.</p>
        <?php endif; ?>

        <p class="info">Dica: para testes locais públicos, mantenha <code>enabled = false</code> e <code>mock_mode = true</code>.</p>
    </div>
</body>
</html>
