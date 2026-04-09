<?php
require_once 'config.php';
redirectIfNotLogged();

$gasometria_arterial = [
    'PH' => ['ref' => 'Conforme análise', 'unidade' => ''],
    'PCO2' => ['ref' => 'Conforme análise', 'unidade' => 'mmHg'],
    'PO2' => ['ref' => 'Conforme análise', 'unidade' => 'mmHg'],
    'HCO3' => ['ref' => 'Conforme análise', 'unidade' => 'mEq/L'],
    'BE' => ['ref' => 'Conforme análise', 'unidade' => ''],
    'SATURACAO' => ['ref' => 'Conforme análise', 'unidade' => '%'],
    'LACTATO' => ['ref' => 'Conforme análise', 'unidade' => ''],
    'MATERIAL' => ['ref' => 'Conforme coleta', 'unidade' => '']
];

$selecionados = $_SESSION['gasometria_arterial_selecionada'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['gasometria_arterial_selecionada'] = $_POST['gasometria'] ?? [];
    header("Location: tela11_historico.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Gasometria Arterial</title>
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
        .subtitle {
            text-align: center;
            color: #718096;
            margin-bottom: 30px;
            font-size: 16px;
        }
        .exames-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .exame-item {
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            background: white;
        }
        .exame-item:hover {
            border-color: #667eea;
            background: #f7fafc;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .exame-item.selected {
            border-color: #667eea;
            background: #ebf4ff;
        }
        .checkbox {
            margin-right: 15px;
            transform: scale(1.2);
            min-width: 20px;
        }
        .exame-info {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .exame-nome {
            font-size: 16px;
            font-weight: bold;
            color: #2d3748;
            margin-bottom: 5px;
        }
        .exame-ref {
            color: #718096;
            font-size: 13px;
        }
        .exame-ref span {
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
        <div class="progress">Passo 8 de 10 - Gasometria Arterial</div>
        <h1>Gasometria Arterial</h1>
        <p class="subtitle">Selecione quais parâmetros de gasometria devem retornar na anamnese.</p>
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>

        <form method="POST" id="formGasometria">
            <div class="form-toolbar">
                <div class="select-all">
                    <input type="checkbox" id="selectAll">
                    <label for="selectAll"><strong>Selecionar Todos</strong></label>
                </div>
                <div class="buttons buttons-inline">
                    <a href="tela10_exames_hematologicos.php" class="btn btn-secondary">Voltar</a>
                    <button type="submit" class="btn btn-primary">Confirmar</button>
                </div>
            </div>

            <div class="exames-grid">
                <?php foreach ($gasometria_arterial as $campo => $dados): ?>
                    <?php $checked = in_array($campo, $selecionados, true); ?>
                    <div class="exame-item<?= $checked ? ' selected' : '' ?>" onclick="toggleSelection(this)">
                        <input type="checkbox" name="gasometria[]" value="<?= htmlspecialchars($campo) ?>"
                               class="checkbox" <?= $checked ? 'checked' : '' ?>>
                        <div class="exame-info">
                            <div class="exame-nome"><?= htmlspecialchars($campo) ?></div>
                            <div class="exame-ref">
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
            const items = document.querySelectorAll('.exame-item');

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
                this.closest('.exame-item').classList.toggle('selected', this.checked);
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
