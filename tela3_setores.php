<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
redirectIfNotLogged();

$conn = getConnection();
$usuario_id = $_SESSION['usuario_id'];

if (!isset($_GET['round_id'])) {
    $stmt = $conn->prepare("INSERT INTO rounds (usuario_id) VALUES (?)");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $round_id = $conn->insert_id;
    $_SESSION['round_id'] = $round_id;
    header("Location: tela3_setores.php?round_id=$round_id");
    exit();
}

$round_id = $_GET['round_id'];
$_SESSION['round_id'] = $round_id;

$setores = obterSetoresOracle();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $setores_selecionados = $_POST['setores'] ?? [];
    
    if (!empty($setores_selecionados)) {
        $_SESSION['setores_selecionados'] = $setores_selecionados;
        
        foreach ($setores_selecionados as $setor_id) {
            $stmt = $conn->prepare("INSERT INTO round_setores (round_id, setor_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $round_id, $setor_id);
            $stmt->execute();
        }
        
        header("Location: tela4_pacientes.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Selecionar Setores</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            background: #f7fafc; 
        }
        .container { 
            max-width: 800px; 
            margin: 0 auto; 
            margin-top: 20px;
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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

        .info-oracle {
            background: #e3f2fd;
            color: #0d47a1;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }
        .setor-list { 
            margin-bottom: 30px; 
        }
        .setor-item { 
            padding: 15px; 
            border: 2px solid #e2e8f0; 
            border-radius: 5px; 
            margin-bottom: 10px; 
            cursor: pointer; 
            display: flex; 
            align-items: center;
            transition: all 0.3s;
        }
        .setor-item:hover { 
            border-color: #667eea; 
            background: #f7fafc;
        }
        .setor-item.selected { 
            border-color: #667eea; 
            background: #ebf4ff;
        }
        .checkbox { 
            margin-right: 15px; 
            transform: scale(1.2);
        }
        .setor-info { 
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

        .btn:hover { background: #5a67d8; }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        .back-btn { 
            margin-bottom: 20px; 
            display: inline-block;
        }


        .btn { 
            padding: 12px 30px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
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

        .user-info { color: #718096; }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
                padding: 16px;
            }
            .header h1 {
                font-size: 22px;
                line-height: 1.2;
            }
            .container {
                margin: 12px;
                padding: 20px 16px;
            }
            .setor-item {
                align-items: flex-start;
            }
            .setor-info {
                font-size: 16px;
                line-height: 1.4;
            }
            .form-toolbar {
                flex-direction: column;
                align-items: stretch;
            }
            .buttons {
                flex-direction: column;
            }
            .btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 16px 12px;
            }
            .info-oracle {
                font-size: 13px;
            }
            .select-all {
                font-size: 14px;
            }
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
        
        <h1>Selecione os Setores</h1>
        
        
        <form method="POST" id="formSetores">
            <div class="form-toolbar">
                <div class="select-all">
                    <label>
                        <input type="checkbox" id="selectAll">
                        <strong>Selecionar Todos</strong>
                    </label>
                </div>
                <div class="buttons buttons-inline">
                    <a href="dashboard.php" class="btn btn-secondary">Voltar</a>
                    <button type="submit" class="btn btn-primary" <?= empty($setores) ? 'disabled' : '' ?>>Confirmar</button>
                </div>
            </div>
            
            <div class="setor-list">
                <?php if (!empty($setores)): ?>
                    <?php foreach($setores as $setor): ?>
                        <div class="setor-item" onclick="toggleSelection(this)">
                            <input type="checkbox" name="setores[]" value="<?= $setor['id'] ?>" 
                                   class="checkbox" id="setor<?= $setor['id'] ?>">
                            <div class="setor-info">
                                <?= htmlspecialchars($setor['nome']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 20px; color: #666;">
                        Nenhum setor encontrado. Verifique a conexão com o Oracle.
                    </div>
                <?php endif; ?>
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
            const items = document.querySelectorAll('.setor-item');
            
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
