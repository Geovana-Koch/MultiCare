-- MultiCare - dump publico para demonstracao local
-- Uso sugerido: importar este arquivo diretamente no phpMyAdmin/XAMPP

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS `multicare`;
CREATE DATABASE `multicare`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `multicare`;

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cpf` varchar(14) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `tipo` enum('farmaceutico','enfermeiro','medico','administrador') DEFAULT 'farmaceutico',
  `registro_profissional` varchar(20) DEFAULT NULL,
  `especialidade` varchar(50) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usuarios_cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `rounds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `data_round` datetime DEFAULT current_timestamp(),
  `status` enum('em_andamento','concluido','cancelado') DEFAULT 'em_andamento',
  `observacoes` text DEFAULT NULL,
  `concluido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rounds_usuario` (`usuario_id`),
  KEY `idx_rounds_status` (`status`),
  CONSTRAINT `fk_rounds_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `round_pacientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `round_id` int(11) DEFAULT NULL,
  `paciente_id` int(11) DEFAULT NULL,
  `atendimento_id` int(11) DEFAULT NULL,
  `fonte_dados` varchar(20) DEFAULT 'local',
  `status` enum('nao_avaliado','avaliado','pendente') DEFAULT 'nao_avaliado',
  `ordem_avaliacao` int(11) DEFAULT NULL,
  `data_avaliacao` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_round_paciente` (`round_id`, `paciente_id`),
  KEY `idx_round_pacientes_status` (`round_id`, `status`),
  KEY `idx_round_pacientes_paciente` (`paciente_id`),
  CONSTRAINT `fk_round_pacientes_round`
    FOREIGN KEY (`round_id`) REFERENCES `rounds` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `round_setores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `round_id` int(11) NOT NULL,
  `setor_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_round_setores_round` (`round_id`),
  CONSTRAINT `fk_round_setores_round`
    FOREIGN KEY (`round_id`) REFERENCES `rounds` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `anamneses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `round_paciente_id` int(11) DEFAULT NULL,
  `registros_clinicos` longtext DEFAULT NULL,
  `dispositivos` longtext DEFAULT NULL,
  `profilaxias` longtext DEFAULT NULL,
  `medicamentos_prescritos` longtext DEFAULT NULL,
  `exames_bioquimicos` longtext DEFAULT NULL,
  `exames_hematologicos` longtext DEFAULT NULL,
  `gasometria_arterial` longtext DEFAULT NULL,
  `sinais_vitais` longtext DEFAULT NULL,
  `historico_clinico` varchar(50) DEFAULT NULL,
  `historico_clinico_estruturado` longtext DEFAULT NULL,
  `observacoes` longtext DEFAULT NULL,
  `data_anamnese` timestamp NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_anamneses_round_paciente` (`round_paciente_id`),
  CONSTRAINT `fk_anamneses_round_paciente`
    FOREIGN KEY (`round_paciente_id`) REFERENCES `round_pacientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `intervencoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `anamnese_id` int(11) DEFAULT NULL,
  `tipo_intervencao` varchar(50) DEFAULT NULL,
  `descricao` text DEFAULT NULL,
  `prioridade` enum('alta','media','baixa') DEFAULT 'media',
  `aceite` enum('aceito','nao_aceito','sinalizado_outro','pendente') DEFAULT 'pendente',
  `usuario_aceite_id` int(11) DEFAULT NULL,
  `data_aceite` datetime DEFAULT NULL,
  `justificativa_nao_aceite` text DEFAULT NULL,
  `consideracoes` text DEFAULT NULL,
  `data_intervencao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_intervencoes_anamnese` (`anamnese_id`),
  KEY `idx_intervencoes_aceite` (`aceite`),
  KEY `idx_intervencoes_usuario_aceite` (`usuario_aceite_id`),
  CONSTRAINT `fk_intervencoes_anamnese`
    FOREIGN KEY (`anamnese_id`) REFERENCES `anamneses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_intervencoes_usuario_aceite`
    FOREIGN KEY (`usuario_aceite_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `logs_sistema` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `acao` varchar(100) DEFAULT NULL,
  `descricao` text DEFAULT NULL,
  `tabela_afetada` varchar(50) DEFAULT NULL,
  `registro_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `data_log` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_logs_usuario_data` (`usuario_id`, `data_log`),
  CONSTRAINT `fk_logs_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `usuarios` (`id`, `cpf`, `nome`, `senha`, `tipo`, `registro_profissional`, `especialidade`, `ativo`) VALUES
  (1, '111.111.111-11', 'Administrador MultiCare', '$2b$10$mtaVE3O2DVDZ8oEX9.J1i.VzSDQ/aGe2yUYRegJB32oJAXyPRXk0y', 'administrador', 'ADMIN', 'Gestao do Sistema', 1),
  (2, '222.222.222-22', 'Farmaceutica Demo', '$2b$10$mtaVE3O2DVDZ8oEX9.J1i.VzSDQ/aGe2yUYRegJB32oJAXyPRXk0y', 'farmaceutico', 'CRF/SP 0001', 'Farmacia Clinica', 1);

INSERT INTO `rounds` (`id`, `usuario_id`, `data_round`, `status`, `observacoes`, `concluido_em`) VALUES
  (1, 2, '2026-04-09 08:00:00', 'em_andamento', 'Round demonstrativo com dados ficticios.', NULL),
  (2, 2, '2026-04-08 08:00:00', 'concluido', 'Round finalizado para exibicao no ambiente local.', '2026-04-08 11:30:00');

INSERT INTO `round_setores` (`id`, `round_id`, `setor_id`, `created_at`) VALUES
  (1, 1, 1, '2026-04-09 08:00:00'),
  (2, 2, 2, '2026-04-08 08:00:00');

INSERT INTO `round_pacientes` (`id`, `round_id`, `paciente_id`, `atendimento_id`, `fonte_dados`, `status`, `ordem_avaliacao`, `data_avaliacao`) VALUES
  (1, 1, 1001, 9001, 'oracle', 'avaliado', 1, '2026-04-09 10:40:00'),
  (2, 1, 1002, 9002, 'oracle', 'nao_avaliado', 2, NULL),
  (3, 2, 1003, 9003, 'oracle', 'avaliado', 1, '2026-04-08 11:10:00');

INSERT INTO `anamneses` (
  `id`, `round_paciente_id`, `registros_clinicos`, `dispositivos`, `profilaxias`,
  `medicamentos_prescritos`, `exames_bioquimicos`, `exames_hematologicos`,
  `gasometria_arterial`, `sinais_vitais`, `historico_clinico`,
  `historico_clinico_estruturado`, `observacoes`, `data_anamnese`, `atualizado_em`
) VALUES (
  1,
  1,
  '{"Diagnóstico":"J18 - Pneumonia adquirida na comunidade","Comorbidade":"Hipertensao arterial sistemica; Asma","Muc":"Nao informado","Alergias":"Penicilina"}',
  '{"Cateter Venoso Central":"4 dias de uso","Cateter Vesical de Permanencia":"2 dias de uso"}',
  '{"Ulcera de Estresse (IBP)":[{"descricao":"Pantoprazol 40 mg EV - 1x ao dia","medicamento":"Pantoprazol 40 mg EV","frequencia":"1x ao dia","data_inicio":"08/04/2026 08:00"}],"TEV (Anticoagulante)":[{"descricao":"Enoxaparina 40 mg SC - 1x ao dia","medicamento":"Enoxaparina 40 mg SC","frequencia":"1x ao dia","data_inicio":"08/04/2026 08:00"}],"Lesao de Cornea":[{"descricao":"Nao prescrita","medicamento":"","frequencia":"","data_inicio":""}],"Antibioticos":[{"descricao":"Ceftriaxona 1 g EV - 12/12h","medicamento":"Ceftriaxona 1 g EV","frequencia":"12/12h","data_inicio":"08/04/2026 08:00"}],"Analgesia":[{"descricao":"Dipirona 1 g EV - se necessario","medicamento":"Dipirona 1 g EV","frequencia":"Se necessario","data_inicio":"08/04/2026 08:00"}],"Diureticos":[{"descricao":"Nao prescrita","medicamento":"","frequencia":"","data_inicio":""}]}',
  '{"Outros":["Hidratacao venosa 0,9% 500 mL","Budesonida 200 mcg inalatoria"],"Analgésicos":["Dipirona 1 g EV"],"Antibióticos":["Ceftriaxona 1 g EV"],"TEV":["Enoxaparina 40 mg SC"]}',
  '{"Potássio":{"valor":"4,1","ref":"3.5-5.0","unidade":"mEq/L","data_liberacao":"09/04/2026 07:20","data_coleta":"09/04/2026","historico":[]},"Sódio":{"valor":"138","ref":"135-145","unidade":"mEq/L","data_liberacao":"09/04/2026 07:20","data_coleta":"09/04/2026","historico":[]},"Ureia":{"valor":"42","ref":"10-50","unidade":"mg/dL","data_liberacao":"09/04/2026 07:20","data_coleta":"09/04/2026","historico":[]},"Creatinina":{"valor":"0,9","ref":"0.6-1.2","unidade":"mg/dL","data_liberacao":"09/04/2026 07:20","data_coleta":"09/04/2026","historico":[]}}',
  '{"Hemoglobina":{"valor":"12,8","ref":"13-17","unidade":"g/dL","data_liberacao":"09/04/2026 07:20","data_coleta":"09/04/2026","historico":[]},"Leucócitos":{"valor":"11800","ref":"4000-10000","unidade":"mm3","data_liberacao":"09/04/2026 07:20","data_coleta":"09/04/2026","historico":[]}}',
  '{"tipo":"painel","datas":["09/04/2026 07:00"],"campos":["pH","PCO2","PO2"],"resultados":{"pH":{"09/04/2026 07:00":{"valor":"7,38","unidade":"","ref":""}},"PCO2":{"09/04/2026 07:00":{"valor":"39","unidade":"mmHg","ref":""}},"PO2":{"09/04/2026 07:00":{"valor":"82","unidade":"mmHg","ref":""}}}}',
  '{"tipo":"painel","datas":["Ultimas 6h"],"campos":["Glicemia","Temperatura","Pressao Art Sistolica (m2br)"],"resultados":{"Glicemia":{"Ultimas 6h":{"valor":"118","unidade":"mg/dL","ref":""}},"Temperatura":{"Ultimas 6h":{"valor":"37,1","unidade":"C","ref":""}},"Pressao Art Sistolica (m2br)":{"Ultimas 6h":{"valor":"118","unidade":"mmHg","ref":""}}}}',
  'Últimos 3 dias',
  '{"medicacoes_suspensas":{"08/04/2026":[{"medicamento":"Claritromicina 500 mg EV","data_hora":"08/04/2026 19:00"}]},"alteracoes_laboratoriais":{"09/04/2026":[{"exame":"PCR","valor":"7,4","ref":"0-6","unidade":"mg/dL","data_coleta":"09/04/2026 07:20"}]},"novas_prescricoes":{"09/04/2026":[{"medicamento":"Ceftriaxona 1 g EV","data_hora":"09/04/2026 08:00"}]},"evolucoes":{"09/04/2026":[{"texto":"Paciente em melhora clinica, mantendo dieta enteral e sem sinais de desconforto respiratorio.","data_hora":"09/04/2026 10:30"}]}}',
  'Anamnese demonstrativa para validacao do ambiente local.',
  '2026-04-09 10:45:00',
  '2026-04-09 10:45:00'
);

INSERT INTO `logs_sistema` (`id`, `usuario_id`, `acao`, `descricao`, `tabela_afetada`, `registro_id`, `ip_address`, `user_agent`, `data_log`) VALUES
  (1, 2, 'seed_demo', 'Carga inicial de dados ficticios para ambiente publico.', 'usuarios', 2, '127.0.0.1', 'seed-script', '2026-04-09 10:50:00');

SET FOREIGN_KEY_CHECKS = 1;
