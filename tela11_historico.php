<?php
require_once 'config.php';
require_once 'funcoes_uteis.php';
redirectIfNotLogged();

$periodos_historico = [
    'Últimas 24 horas' => 1,
    'Últimos 3 dias' => 3,
    'Últimos 7 dias' => 7, 
    'Completo' => 9999
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $periodo_selecionado = $_POST['periodo'] ?? 'Últimas 24 horas';
    
    $topicos_selecionados = [];
    
    $topicos = ['medicacao_suspensa', 'alteracao_laboratorial', 'nova_prescricao', 'evolucao', 'dispositivos'];
    
    foreach ($topicos as $topico) {
        if (isset($_POST['topicos'][$topico]) && $_POST['topicos'][$topico] == '1') {
            $topicos_selecionados[$topico] = ['selecionado' => '1'];
        }
    }
    
    $gerar_resumo = $_POST['gerar_resumo'] ?? 'sim';
    
    $_SESSION['periodo_historico'] = $periodo_selecionado;
    $_SESSION['topicos_historico'] = $topicos_selecionados;
    $_SESSION['gerar_resumo'] = $gerar_resumo;
    
    if ($gerar_resumo === 'sim') {
        header("Location: tela12_alerta.php");
    } else {
        header("Location: tela13_anamnese.php?round_paciente_id=" . ($_SESSION['round_paciente_id'] ?? 0));
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Histórico Clínico</title>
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
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: #f7fafc; 
        }
        .container { 
            max-width: 1000px; 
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
            font-size: 14px;
        }
        .progress {
            margin-bottom: 20px;
            text-align: center;
            color: #4a5568;
            font-size: 14px;
            font-weight: bold;
        }
        .periodo-list { 
            margin-bottom: 30px; 
        }
        .periodo-item { 
            padding: 15px; 
            border: 2px solid #e2e8f0; 
            border-radius: 5px; 
            margin-bottom: 10px; 
            cursor: pointer; 
            display: flex; 
            align-items: center;
            transition: all 0.3s;
        }
        .periodo-item:hover { 
            border-color: #667eea; 
            background: #f7fafc;
        }
        .periodo-item.selected { 
            border-color: #667eea; 
            background: #ebf4ff;
        }
        .radio-input { 
            margin-right: 15px; 
            transform: scale(1.2);
        }
        .periodo-info { 
            flex-grow: 1; 
            font-size: 18px;
        }
        .periodo-desc {
            color: #718096;
            font-size: 14px;
            margin-left: 10px;
        }
        
        .topicos-container {
            margin: 30px 0;
            padding: 20px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }
        
        .topicos-title {
            font-size: 18px;
            font-weight: bold;
            color: #2d3748;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .topicos-header-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
            margin-left: auto;
        }
        .topicos-select-all {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: #edf2f7;
            border-radius: 999px;
            font-size: 14px;
            color: #4a5568;
        }
        .topicos-select-all input {
            transform: scale(1.1);
            cursor: pointer;
        }
        
        .topicos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .topico-card {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .topico-card:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.1);
        }
        
        .topico-card.selected {
            border-color: #667eea;
            background: #ebf4ff;
        }
        
        .topico-checkbox {
            transform: scale(1.2);
            cursor: pointer;
        }
        
        .topico-nome {
            font-weight: 600;
            color: #2d3748;
            font-size: 15px;
        }
        
        .topico-icon {
            font-size: 24px;
            width: 32px;
            text-align: center;
        }
        
        .periodo-info-box {
            background: #e6fffa;
            border-left: 4px solid #319795;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        .resumo-option { 
            margin: 40px 0; 
            padding: 25px; 
            background: #edf2f7; 
            border-radius: 10px;
        }
        .resumo-title { 
            font-size: 20px; 
            margin-bottom: 20px; 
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
        .buttons { 
            display: flex; 
            gap: 10px; 
            justify-content: flex-end; 
            margin-top: 30px;
        }
        .buttons.buttons-inline {
            margin-top: 0;
        }
        .btn { 
            padding: 8px 20px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 16px;
            transition: all 0.3s;
            text-decoration: none;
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
        
        .contador-selecionados {
            background: #48bb78;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .exemplo {
            margin-top: 5px;
            font-size: 12px;
            color: #718096;
        }
        
        .medicacao-suspensa-exemplo {
            text-decoration: line-through;
            color: #c53030;
        }
        
        .alteracao-exemplo {
            color: #c05621;
            font-weight: bold;
        }

        .dispositivo-insercao {
            border-left-color: #3182ce;
            background: #ebf8ff;
        }
        .dispositivo-remocao {
            border-left-color: #e53e3e;
            background: #fff5f5;
        }
        .dispositivo-icon {
            font-size: 20px;
            margin-right: 8px;
        }
        .dispositivo-inserido {
            color: #2b6cb0;
            font-weight: bold;
        }
        .dispositivo-removido {
            color: #c53030;
            font-weight: bold;
        }
        .fonte-evolucao {
            font-size: 11px;
            color: #718096;
            font-style: italic;
            margin-top: 5px;
        }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>

    <div class="header">
        <h1>MultiCare - Histórico Clínico</h1>
        <div class="user-info">
            <?= $_SESSION['usuario_nome'] ?> | 
            <a href="logout.php" class="logout">Sair</a>
        </div>
    </div>

    <div class="container">
        <div class="progress">Passo 9 de 10 - Histórico Clínico</div>
        <h1>Registro de Alterações Clínicas</h1>
        <div class="subtitle">Selecione o período e os tópicos que deseja visualizar</div>
        <a href="dashboard.php" class="btn btn-secondary back-btn">← Voltar para Dashboard</a>

        <form method="POST" id="formHistorico">
            
            <div class="periodo-info-box">
                <strong>📅 Período único para todos os tópicos:</strong>
                <p style="margin-top: 8px; color: #234e52;">O período selecionado abaixo será aplicado a todos os tópicos de alteração.</p>
            </div>
            
            <div class="periodo-list">
                <h3 style="margin-bottom: 15px; color: #2d3748;">Período do Histórico</h3>
                <?php foreach($periodos_historico as $periodo => $dias): ?>
                    <label class="periodo-item" onclick="selectPeriodo(this)">
                        <input type="radio" name="periodo" value="<?= $periodo ?>" 
                               class="radio-input" 
                               <?= $periodo === 'Últimas 24 horas' ? 'checked' : '' ?>>
                        <div>
                            <div class="periodo-info">
                                <?= $periodo ?>
                                <?php if ($dias < 9999): ?>
                                    <span class="periodo-desc">(últimos <?= $dias ?> dia(s))</span>
                                <?php else: ?>
                                    <span class="periodo-desc">(toda a internação atual)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
            
            <!-- Tópicos de Alterações - ADICIONAR DISPOSITIVOS -->
            <div class="topicos-container">
                <div class="topicos-title">
                    <span>📌 Tópicos de Alterações</span>
                    <div class="topicos-header-actions">
                        <label class="topicos-select-all">
                            <input type="checkbox" id="selectAllTopicos" onchange="toggleTodosTopicos(this)">
                            <strong>Selecionar Todos</strong>
                        </label>
                        <span class="contador-selecionados" id="contadorTopicos">0 selecionados</span>
                        <div class="buttons buttons-inline">
                            <a href="tela11_gasometria_arterial.php" class="btn btn-secondary">Voltar</a>
                            <button type="submit" class="btn btn-primary" onclick="return validarFormulario()">Confirmar Seleção</button>
                        </div>
                    </div>
                </div>
                
                <div class="topicos-grid">
                    <!-- Medicação Suspensa (existente) -->
                    <div class="topico-card" onclick="toggleTopico(this, 'medicacao_suspensa')">
                        <span class="topico-icon">💊</span>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" name="topicos[medicacao_suspensa]" 
                                       value="1" class="topico-checkbox" 
                                       onchange="event.stopPropagation(); atualizarContador();"
                                       id="check-medicacao">
                                <span class="topico-nome">Medicação Suspensa</span>
                            </div>
                            <div class="exemplo">
                                <span class="medicacao-suspensa-exemplo">Morfina 10mg</span> → "se necessário"
                            </div>
                        </div>
                    </div>
                    
                    <!-- Alteração Laboratorial (existente) -->
                    <div class="topico-card" onclick="toggleTopico(this, 'alteracao_laboratorial')">
                        <span class="topico-icon">🔬</span>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" name="topicos[alteracao_laboratorial]" 
                                       value="1" class="topico-checkbox"
                                       onchange="event.stopPropagation(); atualizarContador();"
                                       id="check-laboratorial">
                                <span class="topico-nome">Alteração Laboratorial</span>
                            </div>
                            <div class="exemplo">
                                <span class="alteracao-exemplo">Potássio: 3.2</span> (anterior: 3.8)
                            </div>
                        </div>
                    </div>
                    
                    <!-- Nova Prescrição (existente) -->
                    <div class="topico-card" onclick="toggleTopico(this, 'nova_prescricao')">
                        <span class="topico-icon">📝</span>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" name="topicos[nova_prescricao]" 
                                       value="1" class="topico-checkbox"
                                       onchange="event.stopPropagation(); atualizarContador();"
                                       id="check-prescricao">
                                <span class="topico-nome">Nova Prescrição</span>
                            </div>
                            <div class="exemplo">
                                ➜ Ceftriaxona 1g EV 12/12h
                            </div>
                        </div>
                    </div>
                    
                    <!-- Evolução (existente) -->
                    <div class="topico-card" onclick="toggleTopico(this, 'evolucao')">
                        <span class="topico-icon">📈</span>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" name="topicos[evolucao]" 
                                       value="1" class="topico-checkbox"
                                       onchange="event.stopPropagation(); atualizarContador();"
                                       id="check-evolucao">
                                <span class="topico-nome">Evolução</span>
                            </div>
                            <div class="exemplo">
                                Paciente estável, afebril...
                            </div>
                        </div>
                    </div>
                    
                    <div class="topico-card" onclick="toggleTopico(this, 'dispositivos')">
                        <span class="topico-icon">🩺</span>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" name="topicos[dispositivos]" 
                                       value="1" class="topico-checkbox"
                                       onchange="event.stopPropagation(); atualizarContador();"
                                       id="check-dispositivos">
                                <span class="topico-nome">Dispositivos</span>
                            </div>
                            <div class="exemplo">
                                📌 Inserção/Remoção de CVC ou Sonda Vesical
                            </div>
                        </div>
                    </div>
                </div>
                
                <p style="margin-top: 15px; color: #718096; font-size: 13px; text-align: center;">
                    <strong>Importante:</strong> Todos os tópicos usarão o período selecionado acima
                </p>
            
            </div>
            
            <div class="resumo-option">
                <div class="resumo-title">Deseja gerar um Resumo da Anamnese?</div>
                <div class="radio-group">
                    <label class="radio-item">
                        <input type="radio" name="gerar_resumo" value="sim" checked>
                        Sim, quero ver o resumo dos pacientes
                    </label>
                    <label class="radio-item">
                        <input type="radio" name="gerar_resumo" value="nao">
                        Não, ir direto para anamnese deste paciente
                    </label>
                </div>
                <p style="margin-top: 15px; color: #718096; font-size: 14px;">
                    O resumo apresentará todos os pacientes selecionados com seus status de avaliação.
                </p>
            </div>
            
        </form>
    </div>

    <script>
        function selectPeriodo(element) {
            const radio = element.querySelector('.radio-input');
            radio.checked = true;
            
            document.querySelectorAll('.periodo-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            element.classList.add('selected');
        }
        
        function toggleTopico(card, topico) {
            const checkbox = card.querySelector('.topico-checkbox');
            checkbox.checked = !checkbox.checked;
            
            if (checkbox.checked) {
                card.classList.add('selected');
            } else {
                card.classList.remove('selected');
            }
            
            atualizarContador();
        }
        
        // Função para atualizar contador de tópicos selecionados
        function atualizarContador() {
            const selecionados = document.querySelectorAll('.topico-checkbox:checked').length;
            const contador = document.getElementById('contadorTopicos');
            contador.textContent = selecionados + ' de 5 selecionados';
            const selectAllTopicos = document.getElementById('selectAllTopicos');
            if (selectAllTopicos) {
                selectAllTopicos.checked = selecionados === document.querySelectorAll('.topico-checkbox').length;
            }
            
            document.querySelectorAll('.topico-card').forEach(card => {
                const checkbox = card.querySelector('.topico-checkbox');
                if (checkbox && checkbox.checked) {
                    card.classList.add('selected');
                } else {
                    card.classList.remove('selected');
                }
            });
        }

        function toggleTodosTopicos(elemento) {
            const marcar = elemento.checked;
            document.querySelectorAll('.topico-checkbox').forEach(checkbox => {
                checkbox.checked = marcar;
            });
            atualizarContador();
        }
        
        function validarFormulario() {
            const topicosSelecionados = document.querySelectorAll('.topico-checkbox:checked').length;
            
            if (topicosSelecionados === 0) {
                alert('Por favor, selecione pelo menos um tópico de alteração para o histórico clínico.');
                return false;
            }
            
            return true;
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const primeiroPeriodo = document.querySelector('.periodo-item');
            if (primeiroPeriodo) {
                primeiroPeriodo.classList.add('selected');
                atualizarContador();
            }
            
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
