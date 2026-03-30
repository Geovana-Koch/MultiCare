<?php
require_once 'config.php';

$tiposUsuario = [
    'farmaceutico' => 'Farmaceutico',
    'enfermeiro' => 'Enfermeiro',
    'medico' => 'Medico',
    'administrador' => 'Administrador',
];

$dadosFormulario = [
    'nome' => '',
    'cpf' => '',
    'tipo' => 'farmaceutico',
    'registro_profissional' => '',
    'especialidade' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dadosFormulario['nome'] = trim($_POST['nome'] ?? '');
    $dadosFormulario['cpf'] = formatCpf($_POST['cpf'] ?? '');
    $dadosFormulario['tipo'] = $_POST['tipo'] ?? 'farmaceutico';
    $dadosFormulario['registro_profissional'] = trim($_POST['registro_profissional'] ?? '');
    $dadosFormulario['especialidade'] = trim($_POST['especialidade'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';

    if ($dadosFormulario['nome'] === '' || strlen(normalizeCpf($dadosFormulario['cpf'])) !== 11) {
        $erro = 'Preencha nome e CPF validos.';
    } elseif (!isset($tiposUsuario[$dadosFormulario['tipo']])) {
        $erro = 'Tipo de usuario invalido.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmarSenha) {
        $erro = 'As senhas nao conferem.';
    } else {
        $conn = getConnection();
        $cpf = formatCpf($dadosFormulario['cpf']);

        $stmt = $conn->prepare('SELECT id FROM usuarios WHERE cpf = ? LIMIT 1');
        $stmt->bind_param('s', $cpf);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $erro = 'Ja existe um usuario cadastrado com este CPF.';
        } else {
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            $stmt = $conn->prepare('
                INSERT INTO usuarios (cpf, nome, senha, tipo, registro_profissional, especialidade, ativo)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ');
            $stmt->bind_param(
                'ssssss',
                $cpf,
                $dadosFormulario['nome'],
                $senhaHash,
                $dadosFormulario['tipo'],
                $dadosFormulario['registro_profissional'],
                $dadosFormulario['especialidade']
            );

            if ($stmt->execute()) {
                header('Location: index.php?cadastro=sucesso');
                exit();
            }

            $erro = 'Nao foi possivel concluir o cadastro.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Cadastro de Usuario</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .cadastro-container {
            width: 100%;
            max-width: 520px;
            background: white;
            padding: 36px;
            border-radius: 12px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
        }
        .logo {
            text-align: center;
            margin-bottom: 10px;
            color: #667eea;
            font-size: 28px;
            font-weight: bold;
        }
        .subtitle {
            text-align: center;
            color: #4a5568;
            margin-bottom: 24px;
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .field {
            margin-bottom: 14px;
        }
        .field.full {
            grid-column: 1 / -1;
        }
        label {
            display: block;
            margin-bottom: 6px;
            color: #4a5568;
            font-size: 14px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 15px;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background: #5a67d8;
        }
        .mensagem {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            text-align: center;
        }
        .mensagem.erro {
            background: #fee2e2;
            color: #b91c1c;
        }
        .links {
            margin-top: 18px;
            text-align: center;
        }
        .links a {
            color: #667eea;
            text-decoration: none;
        }
        @media (max-width: 640px) {
            body {
                align-items: flex-start;
                padding: 14px;
            }
            .cadastro-container {
                padding: 24px 18px;
                margin-top: 12px;
            }
            .grid {
                grid-template-columns: 1fr;
            }
            .logo {
                font-size: 24px;
            }
            .subtitle {
                font-size: 14px;
            }
            input, select, button {
                font-size: 14px;
            }
        }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>
    <div class="cadastro-container">
        <div class="logo">
            <img src="logo.png" alt="Logo do hospital" class="brand-mark">
            <span>MultiCare</span>
        </div>
        <div class="subtitle">Cadastro de usuarios do sistema</div>

        <?php if (isset($erro)): ?>
            <div class="mensagem erro"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="grid">
                <div class="field full">
                    <label for="nome">Nome completo</label>
                    <input type="text" id="nome" name="nome" required value="<?= htmlspecialchars($dadosFormulario['nome'], ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="field">
                    <label for="cpf">CPF</label>
                    <input type="text" id="cpf" name="cpf" maxlength="14" required value="<?= htmlspecialchars($dadosFormulario['cpf'], ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="field">
                    <label for="tipo">Tipo de usuario</label>
                    <select id="tipo" name="tipo" required>
                        <?php foreach ($tiposUsuario as $valor => $label): ?>
                            <option value="<?= $valor ?>" <?= $dadosFormulario['tipo'] === $valor ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="registro_profissional">Registro profissional</label>
                    <input type="text" id="registro_profissional" name="registro_profissional" value="<?= htmlspecialchars($dadosFormulario['registro_profissional'], ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="field">
                    <label for="especialidade">Especialidade</label>
                    <input type="text" id="especialidade" name="especialidade" value="<?= htmlspecialchars($dadosFormulario['especialidade'], ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="field">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" minlength="6" required>
                </div>

                <div class="field">
                    <label for="confirmar_senha">Confirmar senha</label>
                    <input type="password" id="confirmar_senha" name="confirmar_senha" minlength="6" required>
                </div>
            </div>

            <button type="submit">Cadastrar usuario</button>
        </form>

        <div class="links">
            <a href="index.php">Voltar para o login</a>
        </div>
    </div>

    <script>
        const cpfInput = document.getElementById('cpf');

        cpfInput.addEventListener('input', function () {
            let value = this.value.replace(/\D/g, '').slice(0, 11);

            if (value.length > 9) {
                value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
            } else if (value.length > 6) {
                value = value.replace(/(\d{3})(\d{3})(\d+)/, '$1.$2.$3');
            } else if (value.length > 3) {
                value = value.replace(/(\d{3})(\d+)/, '$1.$2');
            }

            this.value = value;
        });
    </script>
</body>
</html>
