<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';

redirectIfNotLogged();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['coletar_medicamentos'] = $_POST['coletar_medicamentos'] ?? 'nao';
    header("Location: tela9_exames_bioquimicos.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Medicamentos Prescritos</title>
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
        .medicamentos-option { 
            margin-bottom: 40px; 
            padding: 20px; 
            background: #edf2f7; 
            border-radius: 10px;
        }
        .option-title { 
            font-size: 20px; 
            margin-bottom: 15px; 
            color: #2d3748;
        }
        .radio-group { 
            display: flex; 
            gap: 30px; 
            margin-top: 10px;
        }
        .radio-item { 
            display: flex; 
            align-items: center; 
            cursor: pointer;
        }
        .radio-item input { 
            margin-right: 10px; 
            transform: scale(1.2);
        }
        .exemplo { 
            margin-top: 30px; 
            padding: 20px; 
            background: #f7fafc; 
            border-radius: 10px; 
            border-left: 4px solid #667eea;
        }
        .exemplo h3 { 
            color: #667eea; 
            margin-bottom: 15px;
        }
        .medicamento-classe { 
            margin-bottom: 15px; 
            padding: 10px; 
            background: white; 
            border-radius: 5px;
        }
        .medicamento-item { 
            padding: 5px 0; 
            color: #4a5568;
        }
        .buttons { 
            display: flex; 
            gap: 10px; 
            justify-content: center; 
            margin-top: 30px;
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
        .btn-secondary { 
            background: #e2e8f0; 
            color: #4a5568; 
        }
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
        <div class="progress">Passo 5 de 10 - Medicamentos Prescritos</div>
        <h1>Outros Medicamentos Prescritos</h1>
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>
        
        <form method="POST" id="formMedicamentos">
            <div class="medicamentos-option">
                <div class="option-title">Deseja coletar informações dos medicamentos prescritos?</div>
                <div class="radio-group">
                    <label class="radio-item">
                        <input type="radio" name="coletar_medicamentos" value="sim" checked>
                        Sim
                    </label>
                    <label class="radio-item">
                        <input type="radio" name="coletar_medicamentos" value="nao">
                        Não
                    </label>
                </div>
            </div>
            
            <div class="exemplo">
                <h3>Exemplo de como serão organizados os medicamentos:</h3>
                
                <div class="medicamento-classe">
                    <strong>Soros:</strong>
                    <div class="medicamento-item">• Soro Fisiológico 0,9% 500mL 12/12h</div>
                    <div class="medicamento-item">• Soro Glicosado 5% 1000mL 24/24h</div>
                </div>
                
                <div class="medicamento-classe">
                    <strong>Antibióticos:</strong>
                    <div class="medicamento-item">• Ceftriaxona 2g EV 24/24h</div>
                    <div class="medicamento-item">• Vancomicina 1g EV 12/12h</div>
                </div>
                
                <div class="medicamento-classe">
                    <strong>Antieméticos:</strong>
                    <div class="medicamento-item">• Bromoprida 10mg EV 8/8h</div>
                    <div class="medicamento-item">• Ondansetrona 4mg EV 8/8h</div>
                </div>
                
                <div class="medicamento-classe">
                    <strong>Analgésicos:</strong>
                    <div class="medicamento-item">• Dipirona 1g EV 6/6h</div>
                    <div class="medicamento-item">• Tramadol 50mg EV 8/8h</div>
                </div>
            </div>
            
            <div class="buttons">
                <a href="tela7_profilaxias.php" class="btn btn-secondary">Voltar</a>
                <button type="submit" class="btn btn-primary">Confirmar</button>
            </div>
        </form>
    </div>

    <script>
        document.querySelector('input[value="sim"]').checked = true;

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
