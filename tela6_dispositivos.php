<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
redirectIfNotLogged();

$dispositivos = [
    'Cateter Vesical de Permanência',
    'Cateter Venoso Central'
];

try {
    $conn_oracle = getOracleConnection();
    if ($conn_oracle) {
        $sql_exemplo = "SELECT CD_ATENDIMENTO FROM DBAMV.ATENDIME WHERE ROWNUM = 1";
        $stmt_exemplo = oci_parse($conn_oracle, $sql_exemplo);
        oci_execute($stmt_exemplo);
        $atendimento_exemplo = oci_fetch_assoc($stmt_exemplo);
        oci_free_statement($stmt_exemplo);
        
        if ($atendimento_exemplo) {
            $dispositivos_oracle = obterDispositivosAtuaisOraclePorPrescricao($atendimento_exemplo['CD_ATENDIMENTO']);
            if (!empty($dispositivos_oracle)) {
                $dispositivos = array_keys($dispositivos_oracle);
                error_log("Dispositivos encontrados no Oracle: " . print_r($dispositivos, true));
            }
        }
        oci_close($conn_oracle);
    }
} catch (Exception $e) {
    error_log("Erro ao buscar dispositivos do Oracle: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['dispositivos_selecionados'] = $_POST['dispositivos'] ?? [];
    error_log("Dispositivos selecionados salvos: " . print_r($_SESSION['dispositivos_selecionados'], true));
    header("Location: tela7_profilaxias.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Dispositivos</title>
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
            display: flex; 
            justify-content: space-between; 
            align-items: center;
        }

        .header h1 { color: #667eea}

        .container { 
            max-width: 600px; 
            margin: 0 auto; 
            margin-top: 20px;
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .dispositivos-list { 
            margin-bottom: 30px; 
        }
        .dispositivo-item { 
            padding: 15px; 
            border: 2px solid #e2e8f0; 
            border-radius: 5px; 
            margin-bottom: 10px; 
            cursor: pointer; 
            display: flex; 
            align-items: center;
            transition: all 0.3s;
        }
        .dispositivo-item:hover { 
            border-color: #667eea; 
            background: #f7fafc;
        }
        .dispositivo-item.selected { 
            border-color: #667eea; 
            background: #ebf4ff;
        }
        .checkbox { 
            margin-right: 15px; 
            transform: scale(1.2);
        }
        .dispositivo-info { 
            flex-grow: 1; 
            font-size: 18px;
        }
        .dias-uso {
            color: #718096;
            font-size: 14px;
            margin-top: 5px;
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
            justify-content: flex-end; 
            margin-top: 30px;
        }
        .buttons.buttons-inline {
            margin-top: 0;
            margin-left: auto;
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
        .btn-primary:hover { background: #5a67d8; }
        .btn-secondary { 
            background: #e2e8f0; 
            color: #4a5568; 
        }
        .btn-secondary:hover { background: #cbd5e0; }
        .select-all { 
            margin-bottom: 0; 
            padding: 10px; 
            background: #edf2f7; 
            border-radius: 5px;
        }
        .select-all input { 
            margin-right: 10px; 
            transform: scale(1.1);
        }
        .progress {
            margin-bottom: 20px;
            text-align: center;
            color: #4a5568;
        }
        .database-info {
            margin-bottom: 15px;
            padding: 10px;
            background: #e6fffa;
            border-radius: 5px;
            font-size: 14px;
            text-align: center;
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
        <div class="progress">Passo 3 de 10 - Dispositivos</div>
        <h1>Dispositivos</h1>
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>
        
        <?php if (empty($dispositivos_array)): ?>
            <div class="database-info">
                ℹ️ Usando dispositivos padrão.
            </div>
        <?php else: ?>
            <div class="database-info">
                ✅ <?= count($dispositivos_array) ?> dispositivo(s) encontrado(s) no banco de dados
            </div>
        <?php endif; ?>
        
        <form method="POST" id="formDispositivos">
            <div class="form-toolbar">
                <div class="select-all">
                    <label>
                        <input type="checkbox" id="selectAll">
                        <strong>Selecionar Todos</strong>
                    </label>
                </div>
                <div class="buttons buttons-inline">
                    <a href="tela6_sinais_vitais.php" class="btn btn-secondary">Voltar</a>
                    <button type="submit" class="btn btn-primary">Confirmar</button>
                </div>
            </div>
            
            <div class="dispositivos-list">
                <?php foreach($dispositivos as $dispositivo): ?>
                    <div class="dispositivo-item" onclick="toggleSelection(this)">
                        <input type="checkbox" name="dispositivos[]" value="<?= htmlspecialchars($dispositivo) ?>" 
                               class="checkbox" id="dispositivo<?= preg_replace('/[^a-zA-Z0-9]/', '', $dispositivo) ?>">
                        <div>
                            <div class="dispositivo-info">
                                <?= htmlspecialchars($dispositivo) ?>
                            </div>
                            <div class="dias-uso">
                                Dias de uso: <span id="dias<?= preg_replace('/[^a-zA-Z0-9]/', '', $dispositivo) ?>">0</span> dias
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
        </form>
    </div>

    <script>
        function toggleSelection(element) {
            const checkbox = element.querySelector('.checkbox');
            checkbox.checked = !checkbox.checked;
            element.classList.toggle('selected', checkbox.checked);

        }
        
        document.getElementById('selectAll').addEventListener('change', function(e) {
            const checkboxes = document.querySelectorAll('.checkbox');
            const items = document.querySelectorAll('.dispositivo-item');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = e.target.checked;
                if (checkbox.checked) {
                    const randomDays = Math.floor(Math.random() * 30) + 1;
                    const dispositivoId = checkbox.id.replace('dispositivo', '');
                    const diasElement = document.getElementById('dias' + dispositivoId);
                    if (diasElement) {
                        diasElement.textContent = randomDays;
                    }
                } else {
                    const dispositivoId = checkbox.id.replace('dispositivo', '');
                    const diasElement = document.getElementById('dias' + dispositivoId);
                    if (diasElement) {
                        diasElement.textContent = '0';
                    }
                }
            });
            
            items.forEach(item => {
                item.classList.toggle('selected', e.target.checked);
            });
        });


        document.getElementById('formDispositivos').addEventListener('submit', function(e) {
            const selecionados = [];
            document.querySelectorAll('.checkbox:checked').forEach(cb => {
                selecionados.push(cb.value);
            });
            console.log('Enviando dispositivos selecionados:', selecionados);
        });

        document.getElementById('selectAll').addEventListener('change', function(e) {
            const selecionados = e.target.checked ? 
                Array.from(document.querySelectorAll('.checkbox')).map(cb => cb.value) : [];
            console.log('Select all - dispositivos:', selecionados);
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
