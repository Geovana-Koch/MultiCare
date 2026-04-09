-- MultiCare - dados ficticios complementares
-- Execute depois de importar multicare_estrutura_minima.sql

USE `multicare`;

INSERT INTO `usuarios` (`id`, `cpf`, `nome`, `senha`, `tipo`, `registro_profissional`, `especialidade`, `ativo`) VALUES
  (2, '222.222.222-22', 'Farmaceutica Demo', '$2b$10$mtaVE3O2DVDZ8oEX9.J1i.VzSDQ/aGe2yUYRegJB32oJAXyPRXk0y', 'farmaceutico', 'CRF/SP 0001', 'Farmacia Clinica', 1)
ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`);

INSERT INTO `rounds` (`id`, `usuario_id`, `data_round`, `status`, `observacoes`, `concluido_em`) VALUES
  (1, 2, '2026-04-09 08:00:00', 'em_andamento', 'Round demonstrativo com dados ficticios.', NULL)
ON DUPLICATE KEY UPDATE `observacoes` = VALUES(`observacoes`);

INSERT INTO `round_setores` (`id`, `round_id`, `setor_id`, `created_at`) VALUES
  (1, 1, 1, '2026-04-09 08:00:00')
ON DUPLICATE KEY UPDATE `setor_id` = VALUES(`setor_id`);

INSERT INTO `round_pacientes` (`id`, `round_id`, `paciente_id`, `atendimento_id`, `fonte_dados`, `status`, `ordem_avaliacao`, `data_avaliacao`) VALUES
  (1, 1, 1001, 9001, 'oracle', 'avaliado', 1, '2026-04-09 10:40:00'),
  (2, 1, 1002, 9002, 'oracle', 'nao_avaliado', 2, NULL)
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`), `ordem_avaliacao` = VALUES(`ordem_avaliacao`);

INSERT INTO `logs_sistema` (`id`, `usuario_id`, `acao`, `descricao`, `tabela_afetada`, `registro_id`, `ip_address`, `user_agent`, `data_log`) VALUES
  (1, 2, 'seed_demo', 'Carga inicial de dados ficticios para ambiente publico.', 'usuarios', 2, '127.0.0.1', 'seed-script', '2026-04-09 10:50:00')
ON DUPLICATE KEY UPDATE `descricao` = VALUES(`descricao`);
