# MultiCare

Sistema web em PHP para apoio ao round farmaceutico hospitalar, com autenticacao local em MySQL e consulta de dados clinicos em Oracle.

## Visao geral

O MultiCare foi estruturado para apoiar o fluxo de avaliacao farmaceutica de pacientes internados. O sistema permite:

- autenticar usuarios localmente;
- cadastrar usuarios em pagina dedicada;
- abrir rounds por usuario;
- selecionar setores e pacientes internados vindos do Oracle;
- configurar quais blocos de dados serao coletados;
- gerar e salvar anamnese estruturada por paciente;
- consultar anamneses ja registradas;
- acompanhar rounds em andamento e rounds concluidos.

## Arquitetura atual

O projeto usa duas fontes de dados:

- `MySQL`: autenticacao, controle de rounds, associacao de pacientes ao round, anamneses e logs.
- `Oracle`: setores, pacientes internados, prescricoes, dispositivos, profilaxias, exames e historico clinico.

### Papel de cada banco

`config.php`
- abre a sessao;
- conecta no MySQL via `mysqli`;
- protege paginas com `redirectIfNotLogged()`;
- pode restringir acesso por IP/CIDR quando `MULTICARE_ALLOWED_NETWORKS` estiver configurado.

`config_oracle.php`
- conecta no Oracle via `oci_connect()`;
- executa queries Oracle com tratamento basico de erro;
- em `localhost`, pode retornar `false` sem derrubar a aplicacao inteira.

## Fluxo principal do sistema

1. Acesso em `index.php`
- login por CPF e senha;
- validacao de senha com `password_verify()`;
- link para cadastro em `cadastro.php`;
- redirecionamento para `dashboard.php`.

2. Cadastro em `cadastro.php`
- cria usuarios na tabela `usuarios`;
- registra nome, CPF, tipo, registro profissional e especialidade;
- salva a senha com hash do PHP.

3. Dashboard em `dashboard.php`
- lista round em andamento do usuario;
- mostra rounds recentes;
- permite excluir rounds do proprio usuario;
- executa limpeza automatica de rounds vazios com mais de 1 hora.

4. Abertura de round em `tela3_setores.php`
- cria um registro em `rounds` quando necessario;
- consulta setores no Oracle;
- salva setores escolhidos em sessao e em `round_setores`.

5. Selecao de pacientes em `tela4_pacientes.php`
- busca pacientes internados no Oracle pelos setores escolhidos;
- salva os selecionados em `round_pacientes`;
- vincula `paciente_id`, `atendimento_id` e `fonte_dados = 'oracle'`.

6. Configuracao da coleta clinica
- `tela5_registros.php`: diagnostico, comorbidade, MUC e alergias;
- `tela6_dispositivos.php`: dispositivos;
- `tela7_profilaxias.php`: profilaxias;
- `tela8_medicamentos.php`: coleta ou nao de medicamentos prescritos;
- `tela9_exames_bioquimicos.php`: exames bioquimicos;
- `tela10_exames_hematologicos.php`: exames hematologicos;
- `tela11_historico.php`: periodo do historico e topicos do resumo.

7. Resumo antes da anamnese em `tela12_alerta.php`
- valida se paciente e atendimento existem no Oracle;
- apresenta os pacientes do round com dados resumidos;
- encaminha para a anamnese do primeiro paciente.

8. Registro da anamnese em `tela13_anamnese.php`
- carrega dados completos do paciente no Oracle;
- aplica filtros definidos nas telas anteriores;
- salva blocos estruturados em JSON na tabela `anamneses`;
- permite edicao, exceto quando o round ja estiver concluido.

9. Consulta da anamnese em `consultar_anamnese.php`
- reabre a anamnese salva;
- decodifica os campos JSON;
- complementa dados clinicos com Oracle quando necessario.

10. Visualizacao e fechamento
- `ver_round.php`: exibe pacientes, status e anamneses do round;
- `concluir_round.php`: marca o round como `concluido`;
- `logout.php`: encerra a sessao.

## Estrutura de arquivos

### Arquivos principais

- `index.php`: login.
- `cadastro.php`: cadastro de usuarios.
- `dashboard.php`: painel principal.
- `tela3_setores.php` a `tela13_anamnese.php`: fluxo operacional do round.
- `consultar_anamnese.php`: visualizacao da anamnese.
- `ver_round.php`: consulta do round.
- `concluir_round.php`: finalizacao do round.
- `funcoes_uteis.php`: funcoes de integracao, formatacao e consultas.
- `config.php`: sessao e MySQL.
- `config_oracle.php`: Oracle OCI8.
- `.htaccess`: `DirectoryIndex`, reescrita e bloqueio basico de arquivos sensiveis.


## Requisitos

- Windows com XAMPP ou ambiente equivalente
- Apache
- PHP 8.1 com extensoes:
  - `mysqli`
  - `session`
  - `json`
  - `oci8`
- MySQL/MariaDB para a base local
- Oracle Instant Client para o acesso ao banco hospitalar

## Instalacao local

1. Coloque o projeto em `C:\xampp\htdocs\MultiCare`.
2. Aponte o Apache do XAMPP para esse diretorio.
3. Garanta que o PHP tenha `mysqli` e `oci8` habilitados.
4. Crie a base local `multicare` no MySQL.
5. Ajuste as credenciais em `config.php`.
6. Ajuste as credenciais e o host Oracle em `config_oracle.php`.
7. Inicie Apache e MySQL.
8. Acesse:

http://localhost/MultiCare/


## Como configurar o oci8 para conexão ao banco Oracle?
Primeiro precisa ver a versão do PHP<br>
Criar um arquivo com o seguinte conteúdo:

< ?php<br>
phpinfo();<br>
? >

- **PASSO 1:**
Baixar instant client em https://www.oracle.com/br/database/technologies/instant-client/downloads.html para a versão 8.1.25 do PHP. ARQUIVO: instantclient-basic-windows.x64-21.20.0.0.0dbru.zip

- **PASSO 2:**
colar o oci.dll no xampp/apache/bin e no xampp/php

- **PASSO 3:**
Baixar o php_oci8-3.2.1-8.1-ts-vs16-x64 em https://windows.php.net/downloads/pecl/releases/oci8/3.2.1/

- **PASSO 4:**
Extrair os arquivos

- **PASSO 5:**
Copiar o php_oci8_11g.dll e colar no xamp/php/ext

- **PASSO 6:**
Renomear php_oci8_19. dll para php_oci8.dll (Não existe php_oci8.dll para PHP 8.1), copiar e colar no xamp/php/ext

- **PASSO 7:**
Configure extension=php_oci8_19g.dll no php.ini

- **PASSO 8:**<br>
Tecle Win + X <br>
Clique em Sistema <br>
Vá em Configurações avançadas do sistema <br>
Em Variáveis de ambiente você vai encontrar: <br>
Variáveis de usuário e Variáveis do sistema
Em Variáveis de usuário vá em - Path - Editar - Procurar e insira o caminho C:\oracle\instantclient em primeiro lugar <br>
Depois em Variáveis do sistema adicione: <br>
Variável: NLS_LANG            Valor: AMERICAN_AMERICA.AL32UTF8 <br>
Variável: ORACLE_HOME            Valor: C:\oracle\instantclient<br>
Em Variável: Path - Editar - Procurar e inserir o caminho C:\oracle\instantclient em primeiro lugar <br>
Variável: TNS_ADMIN          Valor: C:\oracle\instantclient


## Configuracao do MySQL

O arquivo `config.php` espera:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'multicare');
```

### Tabelas locais esperadas

Pelo codigo atual, o banco local deve conter ao menos estas tabelas:

- `usuarios`
- `rounds`
- `round_pacientes`
- `round_setores`
- `anamneses`
- `logs_sistema`
- possivelmente `pacientes` e `setores` para fluxos antigos ou complementares

### Campos identificados no codigo

`usuarios`
- `id`
- `nome`
- `cpf`
- `senha`

`rounds`
- `id`
- `usuario_id`
- `status`
- `data_round`

`round_pacientes`
- `id`
- `round_id`
- `paciente_id`
- `atendimento_id`
- `status`
- `fonte_dados`

`round_setores`
- `round_id`
- `setor_id`

`anamneses`
- `id`
- `round_paciente_id`
- `registros_clinicos`
- `dispositivos`
- `profilaxias`
- `medicamentos_prescritos`
- `exames_bioquimicos`
- `exames_hematologicos`
- `historico_clinico`
- `historico_clinico_estruturado`
- `observacoes`
- `data_anamnese`
- `atualizado_em`

`logs_sistema`
- `usuario_id`
- `acao`
- `descricao`
- `tabela_afetada`
- `registro_id`
- `ip_address`
- `user_agent`

Observacao: o repositorio nao contem migracoes SQL nem dump oficial do schema. Se o banco ainda nao existir, sera necessario montar esse schema a partir das consultas do codigo.

## Configuracao do Oracle

O projeto depende de OCI8 e Oracle Instant Client.

### Resumo da configuracao

1. Instale o Oracle Instant Client compativel com a versao do PHP.
2. Copie as DLLs necessarias para o ambiente do XAMPP/PHP.
3. Habilite a extensao OCI8 no `php.ini`.
4. Configure as variaveis de ambiente do Windows para o Instant Client.
5. Valide a conexao usando `teste_oracle.php`.

### Parametros usados hoje

O arquivo `config_oracle.php` usa:

- host
- porta
- identificador do servico/SID
- usuario
- senha
- charset `AL32UTF8`

Importante: atualmente essas credenciais estao hardcoded no codigo. O ideal e mover tudo para variaveis de ambiente ou arquivo local fora do versionamento.

## Como testar rapidamente

### Login

1. Crie um usuario na tabela `usuarios`.
2. Gere a senha com `password_hash()` no padrao do PHP.
3. Acesse `http://localhost/MultiCare/`.

Exemplo para gerar hash:

```php
<?php
echo password_hash('123456', PASSWORD_DEFAULT);
```

### Oracle

Acesse:

```text
http://localhost/MultiCare/teste_oracle.php
```

Se a extensao OCI8 e as credenciais estiverem corretas, a conexao deve ser estabelecida.

### Acesso pela rede

Por padrao, o sistema aceita conexoes de qualquer cliente que consiga alcancar o servidor web.

Se quiser restringir apenas a rede interna, configure em `config.php` ou na variavel de ambiente `MULTICARE_ALLOWED_NETWORKS` uma lista de IPs ou CIDRs, por exemplo:

```php
define('MULTICARE_ALLOWED_NETWORKS', '172.16.0.0/16,192.168.0.0/24');
```

Observacoes:

- `localhost`, `127.0.0.1` e `::1` continuam liberados;
- o sistema passa a considerar `X-Forwarded-For` e `HTTP_CLIENT_IP` quando existirem;
- se a variavel estiver vazia, nao ha bloqueio por faixa de rede.

## Regras de negocio observadas

- o sistema pode ser restringido por IP/CIDR em `MULTICARE_ALLOWED_NETWORKS`, mas sem configuracao dessa variavel o acesso de rede permanece liberado;
- cada round pertence a um usuario;
- rounds vazios antigos sao removidos automaticamente no dashboard;
- um round em andamento pode conter varios pacientes;
- a anamnese fica vinculada a `round_paciente_id`;
- o sistema impede nova anamnese para o mesmo paciente no mesmo round quando ela ja existe;
- rounds concluidos nao devem permitir edicao de anamnese;
- parte significativa dos dados da interface vem em tempo real do Oracle.

## Limitacoes atuais

- nao ha migration, seed ou instalador automatizado do banco local;
- ha credenciais sensiveis diretamente no codigo;

## Solucao de problemas

### Tela vazia ou erro de conexao Oracle

- confirme se a extensao `oci8` esta habilitada;
- revise `PATH`, `ORACLE_HOME`, `TNS_ADMIN` e `NLS_LANG`;
- valide a versao do Instant Client contra a versao do PHP;
- execute `teste_oracle.php`.

### Login nao funciona

- confirme se a tabela `usuarios` existe;
- valide se a senha foi gravada com `password_hash()`;
- revise as credenciais de `config.php`.

### Round sem pacientes

- confirme se os setores selecionados retornam internacoes no Oracle;
- verifique se `round_pacientes` recebeu registros;
- confira os logs do PHP/Apache.

## Proximos passos recomendados

- separar camada de acesso a dados;
- padronizar codificacao UTF-8 em todos os arquivos;
- adicionar arquivos de validacoes e testes para o fluxo de round e anamnese.
