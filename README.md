# MultiCare

Versão pública do sistema com:

- credenciais removidas do repositório;
- modo mock para testar sem Oracle real;
- SQL fictício para importar no phpMyAdmin/XAMPP;
- documentação de setup local em `Documentação/README.md`.

## Início rápido

1. Copie `config.local.example.php` para `config.local.php`.
2. Copie `config_oracle.local.example.php` para `config_oracle.local.php`.
3. Importe `multicare.sql` no phpMyAdmin.
4. Coloque o projeto em `C:\xampp\htdocs\MultiCare`.
5. Acesse `http://localhost/MultiCare/`.

Login demo:

- CPF: `222.222.222-22`
- Senha: `123456`

Para publicar no GitHub, mantenha apenas os arquivos `*.example.php` versionados e nunca suba os arquivos `config.local.php` e `config_oracle.local.php`.
