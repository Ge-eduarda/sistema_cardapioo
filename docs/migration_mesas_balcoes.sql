-- =============================================================================
-- MIGRATION: Mesas e Balcões Fixos
-- =============================================================================
-- Este script garante que as tabelas mesas e balcoes estejam populadas
-- com os valores fixos necessários para o sistema de pedidos.
-- =============================================================================

USE cardapio;

-- Limpar dados existentes (apenas em desenvolvimento)
-- TRUNCATE TABLE mesas;
-- TRUNCATE TABLE balcoes;

-- Inserir mesas fixas (se não existirem)
INSERT IGNORE INTO mesas (numero_mesa, ativo) VALUES 
('Mesa 1', 1),
('Mesa 2', 1),
('Mesa 3', 1),
('Mesa 4', 1),
('Mesa 5', 1),
('Mesa 6', 1),
('Mesa 7', 1),
('Mesa 8', 1),
('Mesa 9', 1),
('Mesa 10', 1);

-- Inserir balcões fixos (se não existirem)
INSERT IGNORE INTO balcoes (nome_balcao, ativo) VALUES 
('Balcão 1', 1),
('Balcão 2', 1),
('Balcão 3', 1),
('Balcão 4', 1),
('Balcão 5', 1);

-- Verificar dados inseridos
SELECT 'Mesas cadastradas:' AS info;
SELECT id_mesa, numero_mesa, ativo FROM mesas ORDER BY numero_mesa;

SELECT 'Balcões cadastrados:' AS info;
SELECT id_balcao, nome_balcao, ativo FROM balcoes ORDER BY nome_balcao;
