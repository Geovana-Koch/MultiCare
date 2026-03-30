<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cpf = formatCpf($_POST['cpf'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id, nome, senha, ativo FROM usuarios WHERE cpf = ?");
    $stmt->bind_param("s", $cpf);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();

        if ((int) $usuario['ativo'] !== 1) {
            $error = "Usuario inativo. Procure o administrador.";
        } elseif (password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];

            if (isset($_POST['lembrar'])) {
                setcookie('usuario_cpf', $cpf, time() + (30 * 24 * 60 * 60), '/');
            }

            header('Location: dashboard.php');
            exit();
        }
    }

    if (!isset($error)) {
        $error = "CPF ou senha invalidos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MultiCare - Login</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-container {
            background: white;
            width: 100%;
            max-width: 350px;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
            color: #667eea;
            font-size: 28px;
            font-weight: bold;
        }
        .slogan {
            text-align: center;
            color: #764ba2;
            margin-bottom: 20px;
            font-size: 14px;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        .checkbox {
            margin: 15px 0;
            display: flex;
            align-items: center;
        }
        .checkbox input { margin-right: 8px; }
        button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover { background: #5a67d8; }
        .links {
            margin-top: 20px;
            text-align: center;
        }
        .links a {
            color: #667eea;
            text-decoration: none;
            display: block;
            margin: 5px 0;
        }
        .error {
            color: #e53e3e;
            text-align: center;
            margin-bottom: 15px;
        }
        .success {
            color: #2f855a;
            text-align: center;
            margin-bottom: 15px;
        }
        @media (max-width: 480px) {
            body {
                align-items: flex-start;
                padding: 14px;
            }
            .login-container {
                padding: 24px 18px;
                border-radius: 14px;
                margin-top: 18px;
            }
            .logo {
                font-size: 24px;
                margin-bottom: 18px;
            }
            .slogan {
                font-size: 13px;
            }
            input[type="text"], input[type="password"], button {
                font-size: 15px;
            }
        }
    </style>
    <link rel="stylesheet" href="tema_hospital.css">
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <img src="logo.png" alt="Logo do hospital" class="logo-image">
            <span>MultiCare</span>
        </div>
        <div class="slogan">Gestao Clinica Farmaceutica</div>

        <?php if (isset($_GET['cadastro']) && $_GET['cadastro'] === 'sucesso'): ?>
            <div class="success">Cadastro realizado com sucesso. Entre com suas credenciais.</div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="cpf" placeholder="CPF" required maxlength="14"
                   value="<?= htmlspecialchars($_COOKIE['usuario_cpf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <input type="password" name="senha" placeholder="Senha" required>

            <div class="checkbox">
                <input type="checkbox" name="lembrar" id="lembrar">
                <label for="lembrar">Lembrar meu acesso</label>
            </div>

            <button type="submit">ENTRAR</button>
        </form>

    </div>

    <script>
        const cpfInput = document.querySelector('input[name="cpf"]');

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
