<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
require_once 'config_oracle.php';
redirectIfNotLogged();

$exames_bioquimicos = [
    'Potássio' => ['ref' => '3.5-5.0', 'unidade' => 'mEq/L'],
    'Sódio' => ['ref' => '135-145', 'unidade' => 'mEq/L'],
    'Ureia' => ['ref' => '10-50', 'unidade' => 'mg/dL'],
    'Creatinina' => ['ref' => '0.6-1.2', 'unidade' => 'mg/dL'],
    'TGO (AST)' => ['ref' => '<40', 'unidade' => 'U/L'],
    'TGP (ALT)' => ['ref' => '<41', 'unidade' => 'U/L'],
    'Gama GT (GGT)' => ['ref' => '<55', 'unidade' => 'U/L'],
    'FA (Fosfatase Alcalina)' => ['ref' => '40-130', 'unidade' => 'U/L'],
    'Magnésio' => ['ref' => '1.7-2.2', 'unidade' => 'mg/dL'],
    'Fósforo' => ['ref' => '2.5-4.5', 'unidade' => 'mg/dL'],
    'Cálcio iônico' => ['ref' => '1.12-1.32', 'unidade' => 'mmol/L'],
    'Cálcio total' => ['ref' => '8.5-10.5', 'unidade' => 'mg/dL'],
    'Albumina' => ['ref' => '3.5-5.0', 'unidade' => 'g/dL'],
    'Lactato' => ['ref' => '0.5-2.2', 'unidade' => 'mmol/L'],
    'PCR' => ['ref' => '<0.5', 'unidade' => 'mg/dL'],
    'Bilirrubinas Total e Frações' => ['ref' => 'Conforme fração', 'unidade' => 'mg/dL']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['exames_bioquimicos_selecionados'] = $_POST['exames'] ?? [];
    header("Location: tela10_exames_hematologicos.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Exames Bioquímicos</title>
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

        .header h1 { color: #667eea; }

        body { 
            font-family: Arial, sans-serif; 
            background: #f7fafc; 
        }
        .container { 
            max-width: 900px; 
            margin: 0 auto; 
            margin-top: 20px;
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
        .btn-primary:hover { 
            background: #5a67d8; 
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
        .select-all input { 
            transform: scale(1.2);
            cursor: pointer;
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
        .color-legend {
            margin-top: 30px;
            padding: 15px;
            background: #f7fafc;
            border-radius: 8px;
            font-size: 14px;
            display: flex;
            gap: 30px;
            justify-content: center;
            border: 1px solid #e2e8f0;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .color-box {
            width: 20px;
            height: 20px;
            border-radius: 4px;
        }
        .color-normal { background: #38a169; }
        .color-anormal { background: #e53e3e; }
        .contador {
            background: #667eea;
            color: white;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 14px;
            margin-left: 15px;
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
        <div class="progress">
            Passo <span>6</span> de 10 - Exames Bioquímicos
        </div>
        
        <h1>Exames Bioquímicos</h1>
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>
        <div class="subtitle">
            Selecione os exames que deseja visualizar na anamnese
            <span class="contador" id="contador">0 selecionados</span>
        </div>
        
        <form method="POST" id="formExames">
            <div class="form-toolbar">
                <div class="select-all">
                    <input type="checkbox" id="selectAll" class="checkbox">
                    <label for="selectAll"><strong>Selecionar Todos os Exames</strong></label>
                </div>
                <div class="buttons buttons-inline">
                    <a href="tela8_medicamentos.php" class="btn btn-secondary">Voltar</a>
                    <button type="submit" class="btn btn-primary" id="btnConfirmar">Confirmar Seleção</button>
                </div>
            </div>
            
            <div class="exames-grid">
                <?php foreach($exames_bioquimicos as $exame => $dados): ?>
                    <div class="exame-item" onclick="toggleSelection(this)">
                        <input type="checkbox" name="exames[]" value="<?= $exame ?>" 
                               class="checkbox" id="exame<?= preg_replace('/[^a-zA-Z0-9]/', '', $exame) ?>">
                        <div class="exame-info">
                            <div class="exame-nome"><?= $exame ?></div>
                            <div class="exame-ref">
                                Valor de referência: <span><?= $dados['ref'] ?></span> <?= $dados['unidade'] ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="color-legend">
                <div class="legend-item">
                    <div class="color-box color-normal"></div>
                    <span>Valores dentro do valor de referência</span>
                </div>
                <div class="legend-item">
                    <div class="color-box color-anormal"></div>
                    <span>Valores fora do valor de referência</span>
                </div>
            </div>
            
        </form>
    </div>

    <script>
        function toggleSelection(element) {
            const checkbox = element.querySelector('.checkbox');
            checkbox.checked = !checkbox.checked;
            element.classList.toggle('selected', checkbox.checked);
            atualizarContador();
        }
        
        document.getElementById('selectAll').addEventListener('change', function(e) {
            const checkboxes = document.querySelectorAll('.exame-item .checkbox');
            const items = document.querySelectorAll('.exame-item');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = e.target.checked;
            });
            
            items.forEach(item => {
                item.classList.toggle('selected', e.target.checked);
            });
            
            atualizarContador();
        });
        
        document.querySelectorAll('.checkbox').forEach(checkbox => {
            checkbox.addEventListener('click', function(e) {
                e.stopPropagation();
                const item = this.closest('.exame-item');
                if (item) {
                    item.classList.toggle('selected', this.checked);
                }
                atualizarContador();
            });
        });
        
        function atualizarContador() {
            const selecionados = document.querySelectorAll('.exame-item .checkbox:checked').length;
            const total = document.querySelectorAll('.exame-item .checkbox').length;
            const contador = document.getElementById('contador');
            const btnConfirmar = document.getElementById('btnConfirmar');
            
            contador.textContent = selecionados + ' de ' + total + ' selecionados';
            
            if (selecionados > 0) {
                contador.style.background = '#38a169';
            } else {
                contador.style.background = '#667eea';
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            atualizarContador();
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
