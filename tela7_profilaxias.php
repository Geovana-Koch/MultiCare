<?php
require_once 'config.php';
redirectIfNotLogged();

$profilaxias = [
    'Úlcera de Estresse',
    'TEV',
    'Lesão de Córnea', 
    'Antibióticos',
    'Analgesia',
    'Diuréticos'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['profilaxias_selecionadas'] = $_POST['profilaxias'] ?? [];
    header("Location: tela8_medicamentos.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Profilaxias</title>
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
            max-width: 600px; 
            margin: 0 auto; 
            margin-top: 20px;
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .profilaxias-list { 
            margin-bottom: 30px; 
        }
        .profilaxia-item { 
            padding: 15px; 
            border: 2px solid #e2e8f0; 
            border-radius: 5px; 
            margin-bottom: 10px; 
            cursor: pointer; 
            display: flex; 
            align-items: center;
            transition: all 0.3s;
        }
        .profilaxia-item:hover { 
            border-color: #667eea; 
            background: #f7fafc;
        }
        .profilaxia-item.selected { 
            border-color: #667eea; 
            background: #ebf4ff;
        }
        .checkbox { 
            margin-right: 15px; 
            transform: scale(1.2);
        }
        .profilaxia-info { 
            flex-grow: 1; 
            font-size: 18px;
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
        <div class="progress">Passo 4 de 10 - Profilaxias</div>
        <h1>Profilaxias</h1>
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>

        
        <form method="POST" id="formProfilaxias">
            <div class="form-toolbar">
                <div class="select-all">
                    <label>
                        <input type="checkbox" id="selectAll">
                        <strong>Selecionar Todos</strong>
                    </label>
                </div>
                <div class="buttons buttons-inline">
                    <a href="tela6_dispositivos.php" class="btn btn-secondary">Voltar</a>
                    <button type="submit" class="btn btn-primary">Confirmar</button>
                </div>
            </div>
            
            <div class="profilaxias-list">
                <?php foreach($profilaxias as $profilaxia): ?>
                    <div class="profilaxia-item" onclick="toggleSelection(this)">
                        <input type="checkbox" name="profilaxias[]" value="<?= $profilaxia ?>" 
                               class="checkbox" id="profilaxia<?= $profilaxia ?>">
                        <div class="profilaxia-info">
                            <?= $profilaxia ?>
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
            const items = document.querySelectorAll('.profilaxia-item');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = e.target.checked;
            });
            
            items.forEach(item => {
                item.classList.toggle('selected', e.target.checked);
            });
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
