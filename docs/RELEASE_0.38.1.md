# 0.38.1 — manutenção de ponto durante a transição de jornada

Publicação autorizada pelo usuário em 14/12/2026. Complementa a [0.38.0](RELEASE_0.38.0.md) sem novo schema, dependências ou alteração de direitos. GLPI 11 / MariaDB / OpenProject 17.x; ponto continua como controle auxiliar, sem envio ao OpenProject.

## Correção

A 0.38.0 bloqueava o salvamento de qualquer alteração no dia sem a nova vigência, inclusive a exclusão de uma marcação feita antes da atualização. Ao mesmo tempo, o registro existente impedia cadastrar uma vigência que o afetasse.

- Usuário autorizado pode editar/excluir as próprias marcações já existentes, mesmo sem a nova jornada.
- Quem possui **Administrar jornadas, marcações e ausências** pode realizar essa manutenção para outros usuários dentro do escopo de entidades ativo. Nenhum direito é concedido automaticamente; o nome do perfil não substitui a autorização.
- Novas marcações continuam bloqueadas a partir de 14/12/2026 enquanto não houver vigência aplicável. Informar um ID de outro dia/usuário não libera inclusão.
- Exclusões exigem lixeira e **Salvar alterações** no modal do dia. A auditoria passa a guardar as marcações anteriores e posteriores, além do ator/alvo. Pontos e auditoria permanecem na mesma transação, sob lock por colaborador.
- A remoção de ausência já existente continua disponível. A criação/alteração de ausência continua exigindo jornada válida.
- Calendário mostra o saldo diário de ausências sem marcações, que já participava do card mensal e do extrato.

Não altera cálculos: dias sem marcação e sem ausência são neutros; incompletos participam do saldo geral/mensal e são excluídos do consolidado. Exemplo sintético: saldo até ontem de −13h16min e entrada sem par hoje, com jornada de 8h, geram −21h16min provisórios. O fechamento dos pares atualiza esse resultado. Jornadas anteriores continuam resolvidas pela vigência da data.

## Atualização e uso em produção

1. Seguir o [roteiro consolidado da 0.38.0](RELEASE_0.38.0.md), com backup do banco, documentos, pasta do plugin e configuração incluindo `glpicrypt.key`. Não desinstalar.
2. Substituir `plugins/demandas` pela pasta `demandas` do pacote oficial. Executar **Atualizar** no GLPI, ativar se necessário, renovar OPcache conforme a infraestrutura e recarregar com Ctrl+F5.
3. Se houver marcação anterior à atualização impedindo a vigência de 14/12: primeiro conferir os horários e demais campos; abrir o dia, remover explicitamente as marcações afetadas e salvar. Cadastrar a nova vigência com data/motivo e relançar os horários corretos. Não há exclusão automática ou SQL de reparação.
4. Ausências no período também impedem nova vigência; revisar cada uma e preservar seus dados/comprovantes antes de qualquer manutenção. Se houver dúvida, encaminhar ao responsável pelo ponto. Não remover períodos antigos apenas para facilitar configuração.
5. Testar acesso próprio, administrador autorizado e usuário sem gestão; conferir o extrato, as jornadas e os registros anteriores à transição. Os direitos atuais são preservados, inclusive negativas individuais e entidades.

Restaurar exige conjunto consistente de código, banco, documentos e chave. Trocar só o código não desfaz uma exclusão explícita realizada pelo usuário.

## Validação

Regressões em `tests/attendance-maintenance.php` e `.cjs`, integradas ao runner de qualidade. Cobrem exclusão/edição próprias e administrativas, bloqueio de novas marcações, negativa sem gestão, auditoria antes/depois, rollback por falha de auditoria, cadastro da vigência após exclusão, relançamento, CSRF, temas claro/escuro e composição mensal por vigência. Testes mutáveis exclusivos dos containers descartáveis da porta 8386; nenhum registro de produção é alterado.

Execução local em 14/12/2026: `python scripts/quality/run.py --integration` aprovado, incluindo instalação limpa, atualização repetida com preservação, perfis/entidades, CSRF, conteúdo, operações, webhook e vigências. Complemento de backend confirmou recusa de ID de outro dia, exigência de direito próprio e ator/conteúdo na auditoria. Homologação 8180 ativa em 0.38.1: hashes das 20 tabelas existentes do plugin e de todos os direitos de perfil idênticos antes/depois. Backup privado do banco e configuração/chave dentro dos respectivos containers em `/tmp/before-attendance-0381*`, fora do Git/pacote. Evidências privadas em `dist/attendance-*` e `dist/maintenance-*`. Publicação da correção autorizada pelo usuário em 14/12/2026.
