<?php
require_once 'config.php';
redirectIfNotLogged();

if (!isset($_SESSION['pacientes_selecionados'])) {
    header('Location: tela3_setores.php');
    exit();
}

$sinais_vitais = [
    'Glicemia' => ['ref' => 'Conforme prescrição', 'unidade' => 'mg/dL'],
    'Temperatura' => ['ref' => '36,0 - 37,5', 'unidade' => '°C'],
    'Pressão Art Sistólica (m2br)' => ['ref' => 'Conforme contexto clínico', 'unidade' => 'mmHg'],
    'Pressão Art Diastólica (m2br)' => ['ref' => 'Conforme contexto clínico', 'unidade' => 'mmHg'],
    'Saturação de O2 (m2br)' => ['ref' => 'Conforme contexto clínico', 'unidade' => '%']
];

$selecionados = $_SESSION['sinais_vitais_selecionados'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['sinais_vitais_selecionados'] = $_POST['sinais_vitais'] ?? [];
    header("Location: tela6_dispositivos.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Sinais Vitais</title>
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
        .header h1 { color: #667eea; }
        .container {
            max-width: 900px;
            margin: 20px auto 0;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .progress {
            margin-bottom: 20px;
            text-align: center;
            color: #4a5568;
            font-size: 14px;
        }
        .progress span {
            color: #667eea;
            font-weight: bold;
        }
        .subtitle {
            text-align: center;
            color: #718096;
            margin-bottom: 30px;
            font-size: 16px;
        }
        .sinais-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .sinal-item {
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            background: white;
        }
        .sinal-item:hover {
            border-color: #667eea;
            background: #f7fafc;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .sinal-item.selected {
            border-color: #667eea;
            background: #ebf4ff;
        }
        .checkbox {
            margin-right: 15px;
            transform: scale(1.2);
            min-width: 20px;
        }
        .sinal-info {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .sinal-nome {
            font-size: 16px;
            font-weight: bold;
            color: #2d3748;
            margin-bottom: 5px;
        }
        .sinal-ref {
            color: #718096;
            font-size: 13px;
        }
        .sinal-ref span {
            color: #667eea;
            font-weight: bold;
        }
        .form-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }
        .select-all {
            margin-bottom: 0;
            padding: 15px;
            background: #edf2f7;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }
        .select-all label {
            margin-left: 10px;
            font-weight: bold;
            cursor: pointer;
            color: #2d3748;
            font-size: 16px;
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
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }
        .btn-secondary:hover {
            background: #cbd5e0;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .back-btn {
            margin-bottom: 20px;
            display: inline-block;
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
        <div class="progress">Passo <span>2</span> de 10 - Sinais Vitais</div>
        <h1>Sinais Vitais</h1>
        <p class="subtitle">Selecione quais parâmetros de sinais vitais devem retornar na anamnese.</p>
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>

        <form method="POST" id="formSinaisVitais">
            <div class="form-toolbar">
                <div class="select-all">
                    <input type="checkbox" id="selectAll">
                    <label for="selectAll"><strong>Selecionar Todos</strong></label>
                </div>
                <div class="buttons buttons-inline">
                    <a href="tela5_registros.php" class="btn btn-secondary">Voltar</a>
                    <button type="submit" class="btn btn-primary">Confirmar</button>
                </div>
            </div>

            <div class="sinais-grid">
                <?php foreach ($sinais_vitais as $sinal => $dados): ?>
                    <?php $checked = in_array($sinal, $selecionados, true); ?>
                    <div class="sinal-item<?= $checked ? ' selected' : '' ?>" onclick="toggleSelection(this)">
                        <input type="checkbox" name="sinais_vitais[]" value="<?= htmlspecialchars($sinal) ?>"
                               class="checkbox" <?= $checked ? 'checked' : '' ?>>
                        <div class="sinal-info">
                            <div class="sinal-nome"><?= htmlspecialchars($sinal) ?></div>
                            <div class="sinal-ref">
                                VR: <span><?= htmlspecialchars($dados['ref']) ?></span> <?= htmlspecialchars($dados['unidade']) ?>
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
            syncSelectAll();
        }

        document.getElementById('selectAll').addEventListener('change', function(e) {
            const checkboxes = document.querySelectorAll('.checkbox');
            const items = document.querySelectorAll('.sinal-item');

            checkboxes.forEach(checkbox => {
                checkbox.checked = e.target.checked;
            });

            items.forEach(item => {
                item.classList.toggle('selected', e.target.checked);
            });
        });

        document.querySelectorAll('.checkbox').forEach(checkbox => {
            checkbox.addEventListener('click', function(e) {
                e.stopPropagation();
                this.closest('.sinal-item').classList.toggle('selected', this.checked);
                syncSelectAll();
            });
        });

        function syncSelectAll() {
            const checkboxes = Array.from(document.querySelectorAll('.checkbox'));
            const selectAll = document.getElementById('selectAll');
            selectAll.checked = checkboxes.length > 0 && checkboxes.every(checkbox => checkbox.checked);
        }

        syncSelectAll();
    </script>
</body>
</html>
