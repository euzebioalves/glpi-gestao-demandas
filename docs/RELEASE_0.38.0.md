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
- Novas versões são acrescentadas com início, snapshot, autor, motivo e data da gravação. A edição da ativa segue as proteções e auditoria descritas abaixo. O término é inferido pelo início seguinte menos um dia; não há sobreposição nem lacuna de cálculo. Datas de novas vigências anteriores a 14/12/2026 são recusadas nesta etapa.
- Não se permite cadastrar uma vigência que atinja qualquer marcação ou ausência já existente, inclusive futura. Isso evita recalcular saldos já registrados silenciosamente. Casos excepcionais precisam de análise administrativa específica; não apagar registros para contornar a proteção. Não há cancelamento nem edição de vigências inativas ou programadas nesta etapa. A edição da ativa é descrita abaixo.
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


## Continuar a homologação no notebook pessoal

A candidata está na branch **`codex/schedule-effective-dates`**. A main continua na versão publicada 0.37.0. O código, os testes e este contexto são sincronizados pelo Git; bancos/volumes Docker, anexos, `.env`, `integration.env`, tokens, chaves e evidências privadas não acompanham o checkout. Um ambiente novo terá dados próprios de homologação.

Com Git, Docker Desktop e PowerShell disponíveis, para um clone novo:

```powershell
git clone --branch codex/schedule-effective-dates https://github.com/euzebioalves/glpi-gestao-demandas.git Demandas
cd Demandas
.\start.ps1
```

Em um clone já existente, primeiro confira `git status` e preserve qualquer trabalho local antes de trocar de branch:

```powershell
git fetch origin
git switch codex/schedule-effective-dates
git pull --ff-only origin codex/schedule-effective-dates
.\start.ps1
```

Não use reset nem remova volumes para fazer a atualização. Se o Git recusar a troca por alterações locais, preserve-as antes de prosseguir. Em clone novo, `git switch` descobre a branch remota após o fetch.

Siga o README para a preparação inicial dos ambientes e da massa fictícia, inclusive `configure-mvp.ps1` quando necessário. Depois, no GLPI `http://localhost:8180`, acesse **Configuração > Plugins**: em instalação nova, **Instalar/Ativar** Gestão de Demandas; em instalação existente, **Atualizar** sem desinstalar. Confirme **0.38.0 ativa** e recarregue com Ctrl+F5. O OpenProject local fica em `http://localhost:8280`; a senha inicial é gerada no `.env` dessa máquina. Não reutilize automaticamente as credenciais do outro computador.

Roteiro manual mínimo:

1. Antes de cadastrar nova vigência, confira os saldos e uma data anterior a 14/12/2026; tente lançar em 14/12 e confirme o aviso e o bloqueio.
2. Cadastre a nova jornada com início em 14/12/2026, horários/dias que totalizem 40 horas semanais, intervalo de 120 minutos conforme a decisão interna e motivo. Confira a prévia e o histórico.
3. Confirme a liberação de 14/12 e a preservação das datas/saldos anteriores. Use apenas dados fictícios de homologação.
4. Para testar mudanças futuras para 42h/44h, escolha datas posteriores à última vigência **e a todos os registros existentes**. Como esta etapa não permite cancelar vigências ou editar as programadas/inativas, use um colaborador fictício separado para ensaiar vários cenários.
5. Teste também um perfil sem administração: ele não pode configurar a jornada de terceiros. Consulte as limitações acima antes de registrar novas marcações.

Os testes automatizados têm requisitos adicionais e usam exclusivamente o Docker descartável 8386; consulte `docs/VALIDACAO_CONTINUA.md`. Não executar fixtures mutáveis na homologação 8180. Comece a continuação lendo `AGENTS.md`, `README.md`, `docs/CODEX_HANDOFF.md` e `plugins/demandas/README.md`. Aguardar a validação humana para autorizar merge e release.


## Ajuste visual após primeira validação — 14/12/2026

Minha jornada apresenta Entrada, Saída, Intervalo, Tolerância, Saldo histórico e Início da acumulação na primeira linha em telas grandes, com quebra responsiva em telas menores. Vigência e motivo ficam alinhados pelo topo, sem deslocamento provocado pelas dicas. UF e Município foram retirados dos dois formulários individuais; valores já existentes continuam preservados no servidor e nas versões, inclusive em um salvamento sem esses campos, para manter as regras anteriores de feriados.

O título editável da WP permanece disponível na criação inicial e adicional pelo chamado. É possível alterar a sugestão antes de criar a WP. A edição de documentação de uma WP já criada não renomeia seu título nesta versão.

Validação do ajuste: sintaxe/política PHP, alinhamento medido dos seis inputs principais e de vigência/motivo no desktop, ausência de UF/Município nos formulários, layouts 390/1366 e temas claro/escuro. Backend confirmou preservação da localização antiga sem esses campos no POST. Evidências privadas: `dist/schedule-alignment-ui.log` e `dist/schedule-alignment-backend.log`.


## Identificação e edição da ativa — 14/12/2026

- O quadro **Jornada ativa salva** mostra horários, intervalo, dias, carga diária/semanal e limites do período. A saída **Prévia do formulário (não salva)** muda com a digitação e só passa a ser jornada salva após confirmação bem-sucedida. 08:00–18:00 menos 120 minutos, cinco dias, resulta em 8h/dia e 40h/semana; com 90 minutos são 8h30/dia e 42h30/semana.
- Histórico com **Ativa**, **Inativa** ou **Programada**, início e fim explícitos. O fim é derivado do início seguinte menos um dia. O início original da configuração importada é desconhecido e não é exibido como uma data de admissão fictícia.
- Criações manuais exibem o nome atual do usuário autor cadastrado no GLPI. ID zero significa **Migração automática — autor original não registrado**, não o usuário que consulta a tela. Não reatribuir esse histórico ao colaborador ou administrador atual.
- Escolha **Editar vigência ativa**, informe início da aplicação e motivo. Somente a ativa do colaborador autorizado pode ser editada; ID e revisão são revalidados sob lock para rejeitar formulário desatualizado, troca de ativa ou alvo forjado.
- Se a aplicação coincidir com o início de uma ativa formal e não houver fatos no período afetado, os horários dessa versão podem ser corrigidos. Autor/data originais permanecem, e o editor, motivo e antes/depois ficam na auditoria `schedule.edit`.
- Se a aplicação for posterior ao início, a edição cria uma sucessora dentro do período da ativa. A parte anterior permanece no histórico; vigências futuras não são alteradas. O baseline importado nunca é sobrescrito.
- Existindo marcações ou ausências entre a aplicação e a próxima vigência, a alteração é recusada. Escolha uma data posterior aos fatos, ainda dentro do período da ativa. Não há recálculo retroativo silencioso de saldos nem apagamento de registros.
- Edição e auditoria são transacionais e usam os mesmos direitos e escopo de entidade atuais. Repetição de um formulário antigo é recusada sem sobrescrever outra alteração. Não há mudança de schema nesta revisão da candidata.

Validação desta revisão: regressão integrada completa aprovada (`dist/schedule-active-quality.log`), incluindo instalação limpa/repetida, autorização, conteúdo/rede, operações, webhook, interface e pacote. Teste adicional de rollback de edição ativa por falha na auditoria aprovado em `dist/schedule-active-edit-final.log`. Teste de navegador cobriu edição da configuração legada e da ativa formal, identificação do autor, status, limites, prévia independente e CSRF. Os 23 hashes de dados/configuração/direitos da homologação permaneceram iguais antes/depois; nenhuma jornada real foi modificada durante os testes sintéticos.
