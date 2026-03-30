<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
redirectIfNotLogged();

// LIMPEZA AUTOMÁTICA - Executa sempre que alguém acessa o dashboard
function limparRoundsVaziosAuto() {
    $conn = getConnection();
    
    // Remover rounds sem pacientes com mais de 1 hora
    $query = "
        DELETE r FROM rounds r
        LEFT JOIN round_pacientes rp ON r.id = rp.round_id
        WHERE rp.id IS NULL 
        AND r.data_round < DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ";
    
    $conn->query($query);
    $removidos = $conn->affected_rows;
    
    if ($removidos > 0) {
        error_log("Limpeza automática: $removidos rounds vazios removidos");
    }
}

limparRoundsVaziosAuto();

$conn = getConnection();
$usuario_id = $_SESSION['usuario_id'];

if (isset($_POST['excluir_round']) && isset($_POST['round_id'])) {
    $round_id = $_POST['round_id'];
    
    if (excluirRoundComLog($round_id, $usuario_id)) {
        $mensagem = "Round excluído com sucesso!";
        $tipo_mensagem = "sucesso";
    } else {
        $mensagem = "Erro ao excluir o round.";
        $tipo_mensagem = "erro";
    }
}

// Verificar rounds em andamento (apenas com pacientes)
$query = "SELECT r.*, COUNT(rp.id) as total_pacientes 
          FROM rounds r 
          LEFT JOIN round_pacientes rp ON r.id = rp.round_id 
          WHERE r.usuario_id = ? AND r.status = 'em_andamento' 
          GROUP BY r.id
          HAVING COUNT(rp.id) > 0";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$round_em_andamento = $stmt->get_result()->fetch_assoc();

// Rounds recentes (apenas com pacientes)
$query = "SELECT r.*, COUNT(rp.id) as total_pacientes 
          FROM rounds r 
          LEFT JOIN round_pacientes rp ON r.id = rp.round_id 
          WHERE r.usuario_id = ? 
          AND r.data_round >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
          GROUP BY r.id 
          HAVING COUNT(rp.id) > 0
          ORDER BY r.data_round DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$rounds_recentes = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Dashboard</title>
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
        .user-info { color: #718096; }
        .container { padding: 25px; max-width: 1200px; margin: 0 auto; }
        .cards { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 20px; 
            margin-top: 30px;
        }
        .card { 
            background: white; 
            padding: 15px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        .card:hover { transform: translateY(-5px); }
        .icon { 
            font-size: 48px; 
            margin-bottom: 15px;
            color: #667eea;
        }
        .btn { 
            display: inline-block; 
            background: #667eea; 
            color: white; 
            padding: 8px 18px; 
            border-radius: 5px; 
            text-decoration: none; 
            margin-top: 15px;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover { background: #5a67d8; }
        .btn-excluir { 
            background: #e53e3e;
            padding: 8px 15px;
            font-size: 14px;
            margin-top: 15px;
        }
        .btn-excluir:hover { background: #c53030; }

        .pacientes {
            font-size: 13px;
        }

        .round-list { 
            margin-top: 40px; 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .round-item { 
            padding: 15px; 
            border-bottom: 1px solid #e2e8f0; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
        }
        .round-actions {
            display: flex;
            gap: 10px;
        }
        .status { 
            padding: 5px 10px; 
            border-radius: 20px; 
            font-size: 10px; 
            font-weight: bold;
            margin-left: 0px;
            text-align: center;
            align-items: center;
        }
        .status-em_andamento { background: #fed7d7; color: #c53030; }
        .status-concluido { background: #c6f6d5; color: #276749; }
        .logout { 
            color: #667eea; 
            text-decoration: none; 
            font-weight: bold;
        }
        .mensagem {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .mensagem.sucesso {
            background: #c6f6d5;
            color: #276749;
            border: 1px solid #9ae6b4;
        }
        .mensagem.erro {
            background: #fed7d7;
            color: #c53030;
            border: 1px solid #fc8181;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 30px;
            border-radius: 10px;
            width: 400px;
            max-width: 90%;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        .modal-content h3 {
            margin-bottom: 20px;
            color: #2d3748;
        }
        .modal-content p {
            margin-bottom: 25px;
            color: #718096;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .modal-buttons button,
        .modal-buttons .btn {
            margin: 0;
            min-width: 100px;
        }
        .btn-cancelar {
            background: #a0aec0;
        }
        .btn-cancelar:hover {
            background: #718096;
        }
        .btn-confirmar {
            background: #e53e3e;
        }
        .btn-confirmar:hover {
            background: #c53030;
        }
        .aviso {
            background: #fed7d7;
            color: #c53030;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }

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
                padding: 16px;
            }
            .cards {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .round-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            .round-actions {
                width: 100%;
                flex-wrap: wrap;
            }
            .round-actions .btn,
            .round-actions button {
                flex: 1 1 140px;
                text-align: center;
            }
            .modal-content {
                margin: 25% auto;
                padding: 24px 18px;
            }
            .modal-buttons {
                flex-direction: column;
            }
        }

        @media (max-width: 600px) { 
            .pacientes {
                font-size: 11px;
                text-align: left;
            }
           
            .btn { 
                display: inline-block; 
                background: #667eea; 
                color: white; 
                padding: 6px 8px; 
                border-radius: 5px; 
                text-decoration: none; 
                margin-top: 15px;
                border: none;
                cursor: pointer;
                font-size: 12px;
            }
            .btn:hover { background: #5a67d8; }
            .btn-excluir { 
                display: inline-block; 
                background: #e53e3e;
                padding: 2px 4px;
                font-size: 12px;
                margin-top: 15px;
            }
            .btn-excluir:hover { background: #c53030; }
            .container { padding: 14px; max-width: 1200px; margin: 0 auto; }

            .status { 
                padding: 3px 5px; 
                font-size: 10px;
                display: inline-block;
            }
            .round-list {
                padding: 16px 12px;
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
        <?php if (isset($mensagem)): ?>
            <div class="mensagem <?= $tipo_mensagem ?>">
                <?= $mensagem ?>
            </div>
        <?php endif; ?>


        
        <div class="cards">
            <div class="card">
                <div class="icon">➕</div>
                <h2>Novo Round</h2>
                <p>Inicie um novo round de avaliação</p>
                <a href="tela3_setores.php" class="btn">Gerar Novo Round</a>
            </div>
            
            <div class="card">
                <div class="icon">✅</div>
                <h2>Todos os Rounds</h2>
                <p>Lista de Rounds antigos</p>
                <a href="lista_completa.php" class="btn">Ver Rounds</a>
            </div>
        </div>
        
        <div class="round-list">
            <h2>Rounds Recentes (últimas 24h)</h2>
            <?php if ($rounds_recentes->num_rows > 0): ?>
                <?php while($round = $rounds_recentes->fetch_assoc()): ?>
                    <div class="round-item">
                        <div class= "round_andamento">
                            <strong>Round #<?= $round['id'] ?></strong>
                            <span class="status status-<?= $round['status'] ?>">
                                <?= str_replace('_', ' ', ucfirst($round['status'])) ?>
                            </span>
                        </div>
                        <div class= "pacientes">
                            <?= $round['total_pacientes'] ?> pacientes |
                            <?= date('d/m/Y H:i', strtotime($round['data_round'])) ?>
                        </div>
                        <div class="round-actions">
                            <a href="ver_round.php?id=<?= $round['id'] ?>" class="btn">Visualizar</a>
                            <button onclick="abrirModal(<?= $round['id'] ?>)" class="btn btn-excluir">Excluir</button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; padding: 20px; color: #718096;">Nenhum round encontrado nas últimas 24 horas.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de confirmação -->
    <div id="modalConfirmacao" class="modal">
        <div class="modal-content">
            <h3>Confirmar Exclusão</h3>
            <p>Tem certeza que deseja excluir este round? Esta ação não pode ser desfeita.</p>
            <div class="modal-buttons">
                <button onclick="fecharModal()" class="btn btn-cancelar">Cancelar</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="round_id" id="round_id_excluir">
                    <button type="submit" name="excluir_round" class="btn btn-confirmar">Confirmar</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function abrirModal(roundId) {
            document.getElementById('round_id_excluir').value = roundId;
            document.getElementById('modalConfirmacao').style.display = 'block';
        }

        function fecharModal() {
            document.getElementById('modalConfirmacao').style.display = 'none';
        }

        // Fechar modal se clicar fora dele
        window.onclick = function(event) {
            var modal = document.getElementById('modalConfirmacao');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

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
