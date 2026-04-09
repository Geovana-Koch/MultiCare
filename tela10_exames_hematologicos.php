<?php
require_once 'config.php';
redirectIfNotLogged();

$exames_hematologicos = [
    'Hemácias' => ['ref' => '4.5-5.9', 'unidade' => 'milhões/mm³'],
    'Hemoglobina' => ['ref' => '13.5-17.5', 'unidade' => 'g/dL'],
    'Hematócrito' => ['ref' => '41-53', 'unidade' => '%'],
    'Leucócitos' => ['ref' => '4000-11000', 'unidade' => 'mm³'],
    'Bastonetes' => ['ref' => '1-5', 'unidade' => '%'],
    'Plaquetas' => ['ref' => '150000-450000', 'unidade' => 'mm³'],
    'TAP - Tempo atividade protrombina (PLASMA)' => ['ref' => 'Conforme parâmetro', 'unidade' => 'painel'],
    'KPTT/TTPA - Tempo Tromboplastina Parcial Ativada (PLASMA)' => ['ref' => 'Conforme parametro', 'unidade' => 'painel'],
    'Concentrado de Hemácias' => ['ref' => 'Conforme parâmetro', 'unidade' => 'painel'],
    'Creatina Quinase - CK Total' => ['ref' => 'Nao informado', 'unidade' => 'painel'],
    'Ferritina' => ['ref' => 'Nao informado', 'unidade' => 'painel'],
    'Ferro Sérico' => ['ref' => 'Nao informado', 'unidade' => 'painel'],
    'VHS - Velocidade de Hemossedimentação' => ['ref' => 'Nao informado', 'unidade' => 'painel']
];

$selecionados = $_SESSION['exames_hematologicos_selecionados'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['exames_hematologicos_selecionados'] = $_POST['exames'] ?? [];
    header("Location: tela11_gasometria_arterial.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Exames Hematológicos</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        .header {
            background: white;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 { color: #667eea; text-align: center; }

        body {
            font-family: Arial, sans-serif;
            background: #f7fafc;
        }
        .container {
            max-width: 700px;
            margin: 0 auto;
            margin-top: 20px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .exames-list {
            margin-bottom: 30px;
        }
        .exame-item {
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
            margin-bottom: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }
        .exame-item:hover {
            border-color: #667eea;
            background: #f7fafc;
        }
        .exame-item.selected {
            border-color: #667eea;
            background: #ebf4ff;
        }
        .checkbox {
            margin-right: 15px;
            transform: scale(1.2);
        }
        .exame-info {
            flex-grow: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }
        .exame-nome {
            font-size: 18px;
            font-weight: bold;
        }
        .exame-ref {
            color: #718096;
            font-size: 14px;
            text-align: right;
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
        <div class="progress">Passo 7 de 10 - Exames Hematológicos</div>
        <h1>Exames Hematológicos</h1>
        <a href="dashboard.php" class="btn btn-secondary back-btn">Voltar para Dashboard</a>

        <form method="POST" id="formExames">
            <div class="form-toolbar">
                <div class="select-all">
                    <label>
                        <input type="checkbox" id="selectAll">
                        <strong>Selecionar Todos</strong>
                    </label>
                </div>
                <div class="buttons buttons-inline">
                    <a href="tela9_exames_bioquimicos.php" class="btn btn-secondary">Voltar</a>
                    <button type="submit" class="btn btn-primary">Confirmar</button>
                </div>
            </div>

            <div class="exames-list">
                <?php foreach ($exames_hematologicos as $exame => $dados): ?>
                    <?php $checked = in_array($exame, $selecionados, true); ?>
                    <div class="exame-item<?= $checked ? ' selected' : '' ?>" onclick="toggleSelection(this)">
                        <input type="checkbox" name="exames[]" value="<?= htmlspecialchars($exame) ?>"
                               class="checkbox" <?= $checked ? 'checked' : '' ?>>
                        <div class="exame-info">
                            <div class="exame-nome"><?= htmlspecialchars($exame) ?></div>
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

        (function syncSelectAll() {
            const checkboxes = Array.from(document.querySelectorAll('.checkbox'));
            const selectAll = document.getElementById('selectAll');
            if (checkboxes.length > 0) {
                selectAll.checked = checkboxes.every(checkbox => checkbox.checked);
            }
        })();

        document.addEventListener('contextmenu', (e) => e.preventDefault());

        document.addEventListener('keydown', (e) => {
            if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && e.key === 'I') || (e.ctrlKey && e.key === 'U')) {
                e.preventDefault();
                alert('Inspecao desativada!');
            }
        });

        setInterval(() => {
            if (window.outerWidth - window.innerWidth > 150 || window.outerHeight - window.innerHeight > 150) {
                document.body.innerHTML = 'DevTools detectado!';
                window.location.href = '/';
            }
        }, 500);
    </script>
</body>
</html>
