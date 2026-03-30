<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';

redirectIfNotLogged();

$conn = getConnection();
$usuario_id = $_SESSION['usuario_id'];

$query = "SELECT r.* FROM rounds r 
          WHERE r.usuario_id = ? AND r.status = 'em_andamento' 
          ORDER BY r.data_round DESC LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$round_em_andamento = $stmt->get_result()->fetch_assoc();

if (!$round_em_andamento) {
    die("Nenhum round em andamento encontrado.");
}

$query = "SELECT p.*, rp.status, rp.id as round_paciente_id, a.id as anamnese_id
          FROM round_pacientes rp 
          JOIN pacientes p ON rp.paciente_id = p.id 
          LEFT JOIN anamneses a ON rp.id = a.round_paciente_id 
          WHERE rp.round_id = ? AND rp.status = 'avaliado'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $round_em_andamento['id']);
$stmt->execute();
$pacientes_avaliados = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Resumo do Round</title>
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
            margin-bottom: 30px;
        }
        .header h1 { color: #667eea; text-align: center; }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 20px;
        }
        .intervencao-list { 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .intervencao-item { 
            padding: 20px; 
            border: 1px solid #e2e8f0; 
            border-radius: 5px; 
            margin-bottom: 20px;
        }
        .intervencao-header { 
            display: flex; 
            justify-content: space-between; 
            margin-bottom: 15px;
        }
        .aceite-select { 
            padding: 8px 15px; 
            border: 2px solid #e2e8f0; 
            border-radius: 5px; 
            background: white;
        }
        .aceite-aceito { border-color: #38a169; color: #38a169; }
        .aceite-nao_aceito { border-color: #e53e3e; color: #e53e3e; }
        .aceite-sinalizado_outro { border-color: #d69e2e; color: #d69e2e; }
        .buttons { 
            display: flex; 
            gap: 10px; 
            justify-content: center; 
            margin-top: 30px;
        }
        .btn { 
            padding: 12px 30px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 16px;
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
        .back-btn { 
            margin-bottom: 20px; 
            display: inline-block;
        }
        textarea { 
            width: 100%; 
            padding: 15px; 
            border: 2px solid #e2e8f0; 
            border-radius: 5px; 
            margin-top: 10px;
            resize: vertical;
        }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>
    <div class="header">
        <h1>Resumo do Round #<?= $round_em_andamento['id'] ?></h1>
    </div>
    
    <div class="container">
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>
        
        <div class="intervencao-list">
            <h3>Lista de Intervenções</h3>
            
            <?php while($paciente = $pacientes_avaliados->fetch_assoc()): ?>
                <div class="intervencao-item">
                    <div class="intervencao-header">
                        <div>
                            <strong><?= date('d/m/Y') ?></strong> - 
                            <strong><?= $paciente['nome'] ?></strong> 
                            (<?= $paciente['registro_atendimento'] ?>)
                            <br>Setor: <?= $paciente['setor_id'] ?> | 
                            Leito: <?= $paciente['leito'] ?> | 
                            Idade: <?= $paciente['idade'] ?> anos
                        </div>
                        <div>
                            <select class="aceite-select" 
                                    name="aceite_<?= $paciente['anamnese_id'] ?>" 
                                    id="aceite_<?= $paciente['anamnese_id'] ?>">
                                <option value="nao_aceito">Não Aceito</option>
                                <option value="aceito">Aceito</option>
                                <option value="sinalizado_outro">Sinalizado por outro profissional</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="margin: 15px 0;">
                        <strong>Tipo de Intervenção:</strong>
                        <select style="margin-left: 10px; padding: 5px;">
                            <option>Otimização Terapêutica</option>
                            <option>Monitorização</option>
                            <option>Educação</option>
                            <option>Interação Medicamentosa</option>
                            <option>Ajuste de Dose</option>
                        </select>
                    </div>
                    
                    <div>
                        <strong>Intervenção Descrição:</strong>
                        <textarea rows="3" placeholder="Descreva a intervenção realizada..."></textarea>
                    </div>
                    
                    <div style="margin-top: 15px;">
                        <strong>Considerações:</strong>
                        <textarea rows="2" placeholder="Adicione considerações sobre a intervenção..."></textarea>
                    </div>
                    
                    <div style="margin-top: 15px; text-align: right;">
                        <button class="btn btn-secondary" 
                                onclick="salvarIntervencao(<?= $paciente['anamnese_id'] ?>)">
                            Salvar Intervenção
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        
        <div class="buttons">
            <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
            <button class="btn btn-primary" onclick="concluirRound()">Concluir Round</button>
        </div>
    </div>

    <script>
        function salvarIntervencao(anamneseId) {
            const aceite = document.getElementById(`aceite_${anamneseId}`).value;
            const descricao = document.querySelector(`#aceite_${anamneseId}`)
                .closest('.intervencao-item')
                .querySelector('textarea').value;
            
            alert(`Intervenção salva para anamnese ${anamneseId}\nAceite: ${aceite}`);
        }
        
        function concluirRound() {
            if (confirm('Tem certeza que deseja concluir este round? Esta ação não poderá ser desfeita.')) {
                window.location.href = 'concluir_round.php?round_id=<?= $round_em_andamento['id'] ?>';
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
