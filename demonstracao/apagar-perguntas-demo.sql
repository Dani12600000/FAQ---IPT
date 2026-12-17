-- Apaga o que a importação de perguntas-demo.csv criou. O resto do FAQ não muda.
-- Pode correr-se várias vezes: se já não houver nada para apagar, não faz nada.
USE faq_ipt;

START TRANSACTION;

-- 1. Perguntas novas. As ligações aos temas, o histórico e as avaliações delas
--    são apagados automaticamente pela base de dados (ON DELETE CASCADE).
DELETE FROM perguntas
WHERE slug IN (
    'posso-renovar-um-livro-por-telefone',
    'ha-opcoes-vegetarianas-na-cantina',
    'posso-receber-visitas-na-residencia'
);

-- 2. «Como renovo um empréstimo?» já existia: só se retira do tema onde a importação a pôs.
SET @pergunta = (SELECT id FROM perguntas WHERE slug = 'como-renovo-um-emprestimo');
SET @tema = (
    SELECT temas.id
    FROM temas
    JOIN servicos ON servicos.id = temas.servico_id
    WHERE temas.slug = 'acesso-remoto' AND servicos.slug = 'biblioteca'
);
DELETE FROM tema_pergunta WHERE pergunta_id = @pergunta AND tema_id = @tema;

COMMIT;
