-- MultiCare - estrutura minima
-- Importe este arquivo primeiro se quiser criar o schema
-- e depois rode multicare_dados_ficticios.sql para popular.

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
  (1, '111.111.111-11', 'Administrador MultiCare', '$2b$10$mtaVE3O2DVDZ8oEX9.J1i.VzSDQ/aGe2yUYRegJB32oJAXyPRXk0y', 'administrador', 'ADMIN', 'Gestao do Sistema', 1);

SET FOREIGN_KEY_CHECKS = 1;
