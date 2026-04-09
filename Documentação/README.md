# MultiCare

Guia público para subir o projeto no GitHub sem expor credenciais reais e ainda conseguir testar localmente com XAMPP/phpMyAdmin.

## O que mudou nesta versão

- Credenciais reais foram removidas de `config.php` e `config_oracle.php`.
- A configuração local agora fica em arquivos não versionados:
  - `config.local.php`
  - `config_oracle.local.php`
- O sistema pode rodar em modo mock quando o Oracle real não estiver disponível.
- O antigo dump com dados sensíveis foi substituído por arquivos SQL fictícios.

## Arquivos importantes

- `config.php`: leitura da configuração local do MySQL.
- `config_oracle.php`: leitura da configuração Oracle e ativação do modo mock.
- `config.local.example.php`: modelo de configuração local do MySQL.
- `config_oracle.local.example.php`: modelo de configuração Oracle/local mock.
- `mock_oracle_data.php`: dados fictícios que simulam o Oracle.
- `multicare.sql`: importação completa para ambiente local.
- `multicare_estrutura_minima.sql`: somente schema mínimo.
- `multicare_dados_ficticios.sql`: seed complementar com dados fictícios.
- `teste_oracle.php`: tela simples para validar se o ambiente está em mock ou conectado ao Oracle real.

## Requisitos

- Windows com XAMPP
- Apache e MySQL ligados
- Projeto em `C:\xampp\htdocs\MultiCare`
- PHP com `mysqli`, `json` e `session`
- `oci8` apenas se você realmente quiser integrar com Oracle real

## Passo a passo no XAMPP

### 1. Copiar o projeto

Coloque a pasta do projeto em:

```text
C:\xampp\htdocs\MultiCare
```

### 2. Criar os arquivos locais de configuração

Copie:

- `config.local.example.php` para `config.local.php`
- `config_oracle.local.example.php` para `config_oracle.local.php`

Configuração sugerida para `config.local.php`:

```php
<?php

return [
    'db_host' => '127.0.0.1',
    'db_user' => 'root',
    'db_pass' => '',
    'db_name' => 'multicare',
    'allowed_networks' => '',
];
```

Configuração sugerida para `config_oracle.local.php` em ambiente público/local:

```php
<?php

return [
    'enabled' => false,
    'mock_mode' => true,
    'host' => '',
    'port' => '1521',
    'service_name' => '',
    'username' => '',
    'password' => '',
    'charset' => 'AL32UTF8',
];
```

Com isso, o sistema usa os dados fictícios de `mock_oracle_data.php` e não tenta abrir conexão real.

### 3. Criar o banco no phpMyAdmin

Opção recomendada:

1. Abra o phpMyAdmin.
2. Vá em `Importar`.
3. Escolha o arquivo `multicare.sql`.
4. Execute a importação.

Esse arquivo já cria a base `multicare`, as tabelas mínimas e dados fictícios para login e demonstração.

Opção em duas etapas:

1. Importe `multicare_estrutura_minima.sql`.
2. Depois importe `multicare_dados_ficticios.sql`.

### 4. Iniciar serviços

No XAMPP Control Panel, ligue:

- Apache
- MySQL

### 5. Abrir o sistema

Acesse:

```text
http://localhost/MultiCare/
```

## Credenciais de teste

Usuário fictício já incluído no SQL:

- CPF: `222.222.222-22`
- Senha: `123456`

Usuário administrador fictício:

- CPF: `111.111.111-11`
- Senha: `123456`

## Como validar se o mock está funcionando

Abra:

```text
http://localhost/MultiCare/teste_oracle.php
```

Resultados esperados:

- Se `mock_mode = true` e `enabled = false`, a tela deve informar que o sistema está em modo mock local.
- Se você configurar Oracle real corretamente, a tela deve mostrar conexão ativa.

Se o PHP do XAMPP mostrar warnings de inicialização sobre `oci8` ou `pdo_oci` mesmo em modo mock:

1. abra o `php.ini`;
2. comente temporariamente as linhas dessas extensões;
3. reinicie o Apache;
4. só reative quando for usar Oracle real.

## Como testar o fluxo principal

1. Faça login.
2. Abra um round no dashboard.
3. Selecione um setor fictício.
4. Selecione um ou mais pacientes fictícios.
5. Avance pelas telas de seleção clínica.
6. Gere e salve a anamnese.
7. Consulte a anamnese salva.

No modo mock, os dados de pacientes, prescrições, exames, dispositivos e histórico vêm de `mock_oracle_data.php`.

## Como usar Oracle real depois

Quando for testar com Oracle real:

1. Instale o Oracle Instant Client compatível com sua versão do PHP.
2. Habilite a extensão `oci8`.
3. Preencha `config_oracle.local.php`.
4. Altere:

```php
'enabled' => true,
'mock_mode' => false,
```

5. Acesse `teste_oracle.php` para validar.

## Instalação do OCI8 no XAMPP

Resumo:

1. Descubra a versão do PHP via `phpinfo()`.
2. Baixe o Instant Client compatível.
3. Baixe a DLL do `oci8` compatível com a mesma versão do PHP.
4. Copie a DLL para `xampp\php\ext`.
5. Habilite a extensão no `php.ini`.
6. Ajuste as variáveis de ambiente do Windows, se necessário.

Observação:

- Para publicar e testar localmente no GitHub, você não precisa do OCI8 se usar o modo mock.

## Dados fictícios incluídos

Os dados públicos simulam:

- 3 setores
- 3 pacientes
- 2 usuários
- rounds e anamneses de exemplo
- exames, sinais vitais, profilaxias e medicamentos simulados

Todos esses dados são fictícios e servem apenas para demonstração do fluxo.

## Boas práticas para o GitHub

- Versione somente os arquivos `*.example.php`.
- Não suba `config.local.php`.
- Não suba `config_oracle.local.php`.
- Não suba dumps extraídos do ambiente hospitalar.
- Se precisar atualizar a massa de teste, altere apenas os SQLs fictícios e o arquivo `mock_oracle_data.php`.

## Observações de teste

- O fluxo principal local agora depende do modo mock, não do Oracle real.
- Algumas telas antigas de diagnóstico podem continuar sendo úteis apenas em ambiente integrado.
- O arquivo `diagnostico_paciente_oracle.php` faz mais sentido quando o Oracle real está configurado.
