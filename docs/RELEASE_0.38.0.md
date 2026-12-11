# 0.38.0 — Jornadas com vigência (candidata local)

## Escopo autorizado

Controle auxiliar de ponto. A mudança interna da empresa começa em **14/12/2026**; essa data é uma decisão interna e não uma data legal deduzida pelo plugin. Não há certificação como registrador eletrônico oficial. Cargas futuras de 40, 42, 44 horas ou outras são configuráveis pelos horários e dias selecionados; a validade do enquadramento é responsabilidade da empresa.

## Como configurar e validar

1. Abra **Gerência > Horas e Ponto > Minha jornada**. Consulte o histórico, incluindo futuras vigências.
2. Informe entrada, saída, intervalo, tolerância e dias. O formulário exibe a carga diária/semanal calculada. Exemplo fictício de 40h: 08:00 às 18:00, intervalo de 120 minutos, segunda a sexta.
3. Informe **Início da nova vigência = 14/12/2026** e o motivo da mudança interna. Salve e confira o histórico. Não há preenchimento automático de uma jornada de 40h para todos.
4. A partir de 14/12/2026, o servidor recusa lançamentos de ponto nessa data ou posteriores se o colaborador ainda não possuir uma vigência explicitamente cadastrada a partir de 14/12 e aplicável à data lançada. O bloqueio também vale para administradores lançando por outra pessoa. Registros anteriores continuam permitidos. O aviso já aparece antecipadamente para permitir a configuração.
5. Uma vigência posterior (ex.: 01/01/2027) libera somente os registros a partir dela; não libera o intervalo de 14/12 até a sua data. Mesmo salvar metadados sem cadastrar vigência não libera o bloqueio.
6. Para mudar novamente a carga, acrescente outra vigência com data posterior à última. A mudança não sobrescreve versões anteriores nem marcações/ausências. Os mesmos direitos de visualizar/registrar ponto próprio e administrar ponto de colaboradores continuam aplicáveis, respeitando entidades.

## Preservação e limites

- Migração cria `glpi_plugin_demandas_schedule_versions` e copia a jornada existente como configuração anterior, com data técnica 1000-01-01 (não representa admissão ou comprovação da jornada em toda a vida do colaborador). Não reconstrói jornadas antigas a partir da auditoria. Sem configuração prévia, a referência é o padrão anterior do plugin, capturado ao cadastrar a primeira vigência.
- Versões são somente acrescentadas: início, snapshot, autor, motivo e data da gravação. O término é inferido pelo início seguinte menos um dia; não há sobreposição nem lacuna de cálculo. Datas de novas vigências anteriores a 14/12/2026 são recusadas nesta etapa.
- Não se permite cadastrar uma vigência que atinja qualquer marcação ou ausência já existente, inclusive futura. Isso evita recalcular saldos já registrados silenciosamente. Casos excepcionais precisam de análise administrativa específica; não apagar registros para contornar a proteção. Não há edição/cancelamento de vigências nesta etapa.
- Cálculo diário, saldo geral, consolidado, mensal e auditoria usam a jornada aplicável à data. Ausência integral nova usa essa mesma jornada. Ausências antigas mantêm seus minutos gravados; marcações reais não são substituídas pelo intervalo previsto.
- Saldo inicial, início da acumulação e mapeamento OpenProject continuam na configuração individual separada. Regras anteriores de feriados, tolerância, dias neutros e ausências são preservadas. Não há nova validação legal de horas extras, repousos ou banco. Não há envio de ponto ao OpenProject nem alteração nas Entradas de Tempo.
- Guardas de ponto e configuração compartilham lock por colaborador; gravação da vigência, metadados e auditoria ocorre em transação. Repetir o cadastro com a mesma data não cria nova versão.
- Tutorial da configuração e formulários de Minha jornada/cadastro do usuário foram atualizados. Histórico consultável e destaque de bloqueio, com confirmação no backend.

## Atualização local

Backup privado de banco e configuração/chave antes de atualizar. Usar **Atualizar**, sem desinstalar, e manter volumes. A homologação local recebe a candidata 0.38.0 para validação humana; não há publicação de main ou release autorizada neste pedido. Backup inclui `glpicrypt.key`. Testes mutáveis são exclusivos dos containers descartáveis 8386.

## Validação técnica

Regressão geral aprovada: instalação limpa, atualização repetida, política estática PHP, JavaScript, autorização administrativa/interna/cliente, CSRF, credenciais/conteúdo, rede, operações incertas, webhook e pacote. Teste específico: `tests/schedule-versions.php` (somente banco descartável); valida o bloqueio direto, ausência de gravação parcial, 40h/42h/44h, preservação do dia histórico e do saldo inicial, rejeição de sobreposição e repetição idempotente.


Testes específicos aprovados no Docker descartável: 40h/42h/44h, dia anterior preservado, saldo inicial e mapeamento OpenProject preservados, rejeição sem gravação parcial, rollback por falha de auditoria e permissão própria obrigatória. Navegador: bloqueio do botão e POST direto, salvamento da vigência, liberação do ponto, motivo escapado, CSRF e perfis interno/cliente sem acesso à jornada de terceiro. Interface conferida em 390/1366 px e temas claro/escuro. O calendário sinaliza dias de trabalho conforme a vigência, em vez de assumir sábado/domingo fixos.

Homologação 8180 atualizada e ativa na candidata 0.38.0. Todos os 21 grupos de tabelas/direitos anteriores preservados por hash; a configuração só mudou nos quatro metadados da consulta automática de release (versão, links, data de consulta). Credenciais e demais configurações comparadas com o backup sem diferenças. A nova tabela contém apenas cópias da configuração anterior; nenhuma nova jornada foi escolhida para os colaboradores da homologação.

Evidências privadas: `dist/schedule-quality.log`, `dist/schedule-specific.log`, `dist/schedule-ui.log`, capturas `dist/schedule-*.png` e hashes antes/depois. Backup privado do banco em `dist/before-schedule.sql`, ignorado pelo Git. Backup real de configuração/chave mantido exclusivamente no container em `/tmp/before-schedule-config-real.tar.gz`; a revisão automática recusou copiá-lo para o diretório do projeto. Antes de atualizar produção, a infraestrutura deve manter seu próprio backup externo, persistente e protegido, de banco, documentos e configuração/chave. Nenhum segredo acompanha o pacote ou o diff.
