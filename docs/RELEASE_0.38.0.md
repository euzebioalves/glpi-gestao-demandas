# 0.38.0 — Jornadas com vigência

Validação humana concluída e publicação na main/release autorizada em **14/12/2026**.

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

Backup privado de banco e configuração/chave antes de atualizar. Usar **Atualizar**, sem desinstalar, e manter volumes. A homologação local foi validada pelo usuário; a publicação da main e release 0.38.0 foi autorizada em 14/12/2026. Backup inclui `glpicrypt.key`. Testes mutáveis são exclusivos dos containers descartáveis 8386.

## Validação técnica

Regressão geral aprovada: instalação limpa, atualização repetida, política estática PHP, JavaScript, autorização administrativa/interna/cliente, CSRF, credenciais/conteúdo, rede, operações incertas, webhook e pacote. Teste específico: `tests/schedule-versions.php` (somente banco descartável); valida o bloqueio direto, ausência de gravação parcial, 40h/42h/44h, preservação do dia histórico e do saldo inicial, rejeição de sobreposição e repetição idempotente.


Testes específicos aprovados no Docker descartável: 40h/42h/44h, dia anterior preservado, saldo inicial e mapeamento OpenProject preservados, rejeição sem gravação parcial, rollback por falha de auditoria e permissão própria obrigatória. Navegador: bloqueio do botão e POST direto, salvamento da vigência, liberação do ponto, motivo escapado, CSRF e perfis interno/cliente sem acesso à jornada de terceiro. Interface conferida em 390/1366 px e temas claro/escuro. O calendário sinaliza dias de trabalho conforme a vigência, em vez de assumir sábado/domingo fixos.

Homologação 8180 atualizada e ativa na candidata 0.38.0. Todos os 21 grupos de tabelas/direitos anteriores preservados por hash; a configuração só mudou nos quatro metadados da consulta automática de release (versão, links, data de consulta). Credenciais e demais configurações comparadas com o backup sem diferenças. A nova tabela contém apenas cópias da configuração anterior; nenhuma nova jornada foi escolhida para os colaboradores da homologação.

Evidências privadas: `dist/schedule-quality.log`, `dist/schedule-specific.log`, `dist/schedule-ui.log`, capturas `dist/schedule-*.png` e hashes antes/depois. Backup privado do banco em `dist/before-schedule.sql`, ignorado pelo Git. Backup real de configuração/chave mantido exclusivamente no container em `/tmp/before-schedule-config-real.tar.gz`; a revisão automática recusou copiá-lo para o diretório do projeto. Antes de atualizar produção, a infraestrutura deve manter seu próprio backup externo, persistente e protegido, de banco, documentos e configuração/chave. Nenhum segredo acompanha o pacote ou o diff.


## Continuar a homologação no notebook pessoal

A preparação e os testes ocorreram na branch **`codex/schedule-effective-dates`**. Após a publicação, a tag **`v0.38.0`** identifica o código da release; use essa tag para reproduzir o pacote publicado. O código, os testes e este contexto são sincronizados pelo Git; bancos/volumes Docker, anexos, `.env`, `integration.env`, tokens, chaves e evidências privadas não acompanham o checkout. Um ambiente novo terá dados próprios de homologação.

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

Os testes automatizados têm requisitos adicionais e usam exclusivamente o Docker descartável 8386; consulte `docs/VALIDACAO_CONTINUA.md`. Não executar fixtures mutáveis na homologação 8180. Comece a continuação lendo `AGENTS.md`, `README.md`, `docs/CODEX_HANDOFF.md` e `plugins/demandas/README.md`. Validação humana aprovada; publicação autorizada em 14/12/2026.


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


## Atenção antes da liberação da 0.38.0

**O bloqueio de ponto passa a valer imediatamente para datas desde 14/12/2026 se não houver nova vigência aplicável.** Avise os colaboradores e o responsável pelo ponto antes da atualização. Não basta copiar o ZIP: será necessário atualizar o plugin e cadastrar/confirmar as jornadas individuais.

Antes da manutenção, verifique se já existem marcações ou ausências de 14/12/2026 em diante na produção. A proteção desta versão recusa cadastrar/editar uma vigência que atinja registros existentes. **Se já houver esses fatos, não prometa configurar retroativamente 14/12 sem análise:** preserve os registros e encaminhe o caso para revisão administrativa antes da liberação. Uma vigência iniciada depois desses registros só libera lançamentos a partir da sua própria data. Não apague registros, não altere datas nem force SQL para contornar a proteção. O comportamento foi validado em homologação e é um limite intencional para preservar saldos.

Após atualizar, siga “Como configurar e validar” acima, incluindo a operação de edição da ativa quando apropriada. O exemplo 08:00–18:00, intervalo de 120 minutos, segunda a sexta, totaliza 40h. A empresa confirma os horários aplicáveis a cada pessoa; o plugin continua sendo controle auxiliar.


## Instalação e atualização em produção — roteiro consolidado desde 0.32.0

Roteiro da release 0.38.0, reunindo os cuidados desde 0.32.0. Para a origem 0.37.0 existe uma nova tabela de vigências, sem recadastro de tokens nem mudança de permissões.

### 1. Identificar a origem e conferir os requisitos

Registre a versão instalada e os caminhos efetivos do GLPI, plugin, configuração, documentos e logs. Em Docker, identifique os volumes persistentes e a imagem utilizada. Os caminhos variam por instalação: não presuma que a configuração esteja dentro da pasta do plugin.

- Compatibilidade declarada pelo plugin: GLPI **11.0.x** (11.0.0 a 11.0.99) e OpenProject **17.x**. Matriz homologada: GLPI **11.0.9**, MariaDB **11.4** e OpenProject **17.7.2**.
- **MariaDB é necessário nesta implementação**: desde 0.33.0, o controle de transações usa `@@session.in_transaction`, específico desse banco. O uso de MariaDB em produção foi confirmado pela infraestrutura; isso não confirma que toda versão de MariaDB foi homologada. Outra base exige adaptação e validação antes de instalar.
- Mantenha as versões-base, o fuso horário e as configurações existentes durante esta atualização. Não é necessário atualizar GLPI, OpenProject ou MariaDB para aplicar o pacote do plugin na matriz compatível.
- Confirme espaço para backup/extração e acesso de leitura do processo PHP à chave e ao código, além das permissões de escrita já exigidas pelo GLPI nos diretórios de dados, temporários e logs. Preserve proprietário/grupo e política de permissões; não use `chmod 777` como correção.

| Versão de origem | Cuidados acumulados ao chegar à 0.38.0 |
|---|---|
| 0.32.0 / 0.32.1 | Preservar perfis/exceções; aplicar também as migrações de operações, credenciais e acompanhamento descritas abaixo. A 0.32.1 incorporou as melhorias da 0.32.0. |
| 0.33.0 | Preservar operações pendentes e fila; aplicar a proteção de credenciais da 0.34.0 e os campos da 0.35.0. |
| 0.34.0 | Preservar banco e chave correspondentes; aplicar os campos de acompanhamento da 0.35.0. |
| 0.35.0 / 0.36.0 / 0.37.0 | Aplicar a tabela de vigências e os cuidados operacionais desta release, preservando os dados e direitos existentes. |
| 0.38.0 já ativa | Conferir versão, origem do pacote e validações; não reinstalar nem desinstalar desnecessariamente. |

O instalador da 0.38.0 contém as migrações cumulativas e idempotentes; não exige instalar cada ZIP intermediário. Para saltos a partir de 0.32.x/0.33.x/0.34.x, ensaie primeiro em cópia isolada do banco, documentos e chave da origem. As evidências desta entrega cobrem instalação limpa, atualizações repetidas e evolução das etapas; não representam ensaio de toda combinação de base antiga real.

### 2. Backup e janela de manutenção

1. Combine uma janela com a equipe e impeça novas gravações durante a cópia e a atualização. Coordene acessos, automações e recebimento de webhooks para não processar operações com arquivos parcialmente substituídos; registre como retomá-los ao final.
2. Faça backup consistente do **banco completo do GLPI**, da **pasta atual do plugin**, dos **documentos/anexos**, do **diretório efetivo de configuração**, incluindo **`glpicrypt.key`**, e das configurações de implantação necessárias à restauração. Em Docker, preserve também a identificação da imagem e dos volumes. Não use reset nem remova volumes.
3. Confirme que o backup é legível e que existe um procedimento de restauração. Guarde a chave em local protegido, fora da pasta pública e separada dos arquivos de distribuição. Nunca envie chave, tokens, dumps ou configurações privadas para GitHub, chamados ou logs.
4. Registre as operações com resultado incerto e as edições/exclusões pendentes antes da manutenção. Não limpe esses estados nem a fila de acompanhamentos para atualizar.

**Desde a 0.34.0, banco criptografado sem a chave correspondente não permite recuperar os tokens.** A chave precisa existir e ser legível pelo GLPI. Não a substitua por uma chave nova para contornar falha de leitura. Uma rotação deve seguir o mecanismo nativo do GLPI, com plugin instalado/ativo e backup compatível; não é requisito desta atualização.

### 3. Baixar e conferir o pacote

Baixe da [release 0.38.0](https://github.com/euzebioalves/glpi-gestao-demandas/releases/tag/v0.38.0) os anexos **`demandas-0.38.0.zip`** e **`demandas-0.38.0.sha256`**. Não use os arquivos automáticos **Source code**: eles contêm o repositório e os recursos de homologação, não somente o plugin.

No Linux, com os dois anexos no mesmo diretório:

```bash
sha256sum -c demandas-0.38.0.sha256
unzip -l demandas-0.38.0.zip
```

O checksum deve retornar `OK`. O valor oficial acompanha o ZIP no anexo `.sha256` da mesma release; o manifesto registra o commit e os hashes por arquivo.

Extraia primeiro em diretório temporário fora da árvore pública. O ZIP contém a pasta `demandas/`; o destino final deve ser `plugins/demandas/setup.php`, sem uma segunda pasta `demandas` aninhada. Não copie scripts de teste, `bootstrap`, backups, `.env` ou dependências de desenvolvimento para o servidor.

### 4. Substituir os arquivos e executar a atualização

1. Com backup concluído e a janela ativa, substitua o código de `plugins/demandas` pela pasta `demandas` extraída. Mantenha a cópia antiga fora da árvore pública, sem deixar duas instalações do plugin em diretórios diferentes. Preserve os dados persistentes, proprietário/grupo e permissões adequadas ao serviço PHP.
2. Acesse **Configuração > Plugins** com usuário autorizado à administração de plugins e execute **Atualizar** em **Gestão de Demandas**. Aguarde a conclusão e ative se necessário. **Não desinstale**: a desinstalação remove dados. Apenas trocar os arquivos não substitui a atualização do banco pelo GLPI.
3. Confira a versão **0.38.0** e o estado ativo. Se o servidor mantiver código PHP antigo em OPcache, a infraestrutura deve aplicar seu procedimento de invalidação/recarregamento do serviço. Ctrl+F5 atualiza o navegador, não o OPcache.
4. Em caso de erro de migração, interrompa a liberação, preserve o backup e consulte os logs protegidos. Não force a versão no banco, não apague colunas ou históricos e não remova marcadores de migração. As alterações de schema são idempotentes, mas não se deve presumir rollback global de toda a atualização.
5. Após os testes abaixo, retome os acessos e automações coordenados na manutenção. Recarregue com **Ctrl+F5**; se menus/permissões não refletirem a versão, saia e entre novamente no GLPI.

O instalador realiza, quando ainda necessário:

- **0.33.0:** criação de `glpi_plugin_demandas_followup_jobs` e da coluna anulável `pending_operation_json` nas entradas de tempo. Preserva intenções pendentes e não importa eventos históricos para a fila.
- **0.34.0:** migração transacional dos tokens pessoais, automático/legado e segredo do webhook para criptografia nativa. Preserva seus valores; se a chave falhar ou uma credencial não couber no campo protegido, interrompe essa migração sem confirmar criptografia parcial. Não altere `credentials_encrypted_0340` nem grave tokens diretamente por SQL.
- **0.35.0:** adição de `owner_users_id`, `due_date` e `treatment_note` em `operational_findings`, e `metrics_json` em `operational_runs`, inicialmente nulos para os registros existentes.
- **0.36.0:** controles de desenvolvimento/CI, sem alteração de schema.
- **0.37.0:** desempenho, seletores, título de criação e ajuda dos indicadores, sem migração de schema.
- **0.38.0:** criação idempotente de `glpi_plugin_demandas_schedule_versions`, com cópia da configuração anterior por colaborador. Não regrava ponto, ausências ou permissões, nem escolhe uma nova jornada para cada pessoa. A data técnica 1000-01-01 da cópia não significa data de admissão; autoria original desconhecida é identificada como migração automática.

**Instalação nova:** se não existe instalação nem dados anteriores do plugin, use **Instalar** e **Ativar**. Configure URLs reais, token automático de usuário técnico dedicado, tokens pessoais, classificação, templates e webhook pela interface/Tutorial. Conceda somente os direitos aprovados aos perfis. Não execute o bootstrap de homologação em produção nem copie `integration.env` local. Em uma atualização existente, essas configurações e permissões devem ser preservadas, sem recadastro.

### 5. Requisitos de rede, anexos e extração local

- Mantenha URLs HTTP(S) válidas; em produção, use HTTPS. URLs administrativas não devem conter usuário/senha embutidos, query ou fragmento. A API não segue redirecionamentos: configure diretamente o endereço final, mantendo a rota `/api/v3` da API e a conectividade interna autorizada. Não substitua endereços de produção por exemplos `localhost`/Docker.
- Preserve URL e segredo do webhook existentes. Assinaturas SHA-1/SHA-256 continuam aceitas; a migração não exige regenerar o segredo. O endpoint limita o corpo a **2 MB** e o JSON a **64 níveis**. Um GET de saúde não prova que um evento assinado foi processado.
- Respostas JSON da API são limitadas a **16 MB** e **64 níveis**. Timeout configurado tem teto de **120 segundos** e leitura bloqueante de **15 segundos**. Limitação de taxa/conexões continua a cargo do proxy/servidor.
- Uploads continuam limitados a **15 MB por arquivo**, até **20 anexos por operação de ponto** ou **por edição de documentação**. PHP e proxy podem impor limites menores; confira suas configurações de upload/corpo da requisição conforme o uso aprovado, sem remover os limites de segurança. A validação usa conteúdo/MIME reais, não somente a extensão: imagens até 40 milhões de pixels e arquivos compactados/Office até 2.000 entradas e 100 MB descompactados, além do controle de expansão.
- **Somente para extração PDF/Office/OCR no preparo de contexto:** o servidor/container PHP precisa ter `pdftotext` (Poppler), `libreoffice`, `tesseract` com idiomas `por` e `eng`, e os executáveis **`/usr/bin/timeout`** e **`/usr/bin/prlimit`**. O ZIP não instala pacotes do sistema. Sem as ferramentas exigidas, as conversões correspondentes ficam indisponíveis; os demais módulos continuam funcionando. Em Docker, as ferramentas devem estar na imagem do serviço, não apenas no host.
- A extração admite até cinco anexos e limita cada processo a 35 segundos (mais dois para encerramento), 30 segundos de CPU, 1 GiB de endereçamento, 16 MB por arquivo produzido e 1 MB de stdout/stderr. Não reaproveita conversão parcial como sucesso. Mantenha conversores atualizados e isolados, com rede restrita; validação de formato não é antivírus e limites de processo não equivalem a sandbox.

### 6. Conferência após a atualização

Faça alterações de teste apenas em registros destinados à validação; não provoque falhas nem execute fixtures automatizados em produção.

| Área | O que conferir |
|---|---|
| Versão e logs | 0.38.0 ativa, páginas sem HTTP 500 e sem novos erros de migração. Consultar logs PHP/GLPI e `demandas-security.log` no diretório protegido; ao relatar falha, usar referência/categoria sem expor segredos. |
| Perfis e entidades | Administrador, equipe interna e cliente mantêm os acessos aprovados. Conferir grupos/ajudas em Administração > Perfis > Gestão de Demandas e exceções Herdar/Permitir/Negar; não recriar nem conceder direitos apenas para fazer uma tela aparecer. Conferir perfil e entidades ativos. |
| Tokens e Backlog | Testar token pessoal e conexão automática já existentes, sem substituí-los; abrir Backlog e monitoramento e conferir preferências e links. |
| Evolução da Demanda | Vínculos e histórico preservados; sincronização funcionando. Na criação, editor/anexos aparecem após projeto, tipo, campos e template carregados; em WP existente, Documentar carrega a documentação. Testar imagem/anexo válido em registro de validação. |
| Horas e Ponto | Confirmar tabela de vigências, histórico/status/autor e resumo salvo. Antes de gravar em 14/12 ou depois, cadastrar a nova vigência aplicável e testar o bloqueio/liberação apenas com usuário de validação. Jornadas, marcações, ausências, comprovantes e saldos anteriores preservados; salvar/reabrir quatro marcações em dia de teste, baixar comprovante autorizado. Dia sem marcação e sem ausência continua neutro. Ponto não é enviado ao OpenProject. |
| Entradas de Tempo | Conferir IDs remotos e estados pendentes. Sincronização repetida de uma entrada confirmada não deve criar outro ID; testar criação/edição/exclusão somente em lançamento de validação aprovado. |
| Webhook e acompanhamentos | Confirmar recebimento de evento assinado em WP de teste e histórico local; repetição sem mudança de status não deve duplicar acompanhamento. Falhas pendentes são retomadas na próxima sincronização manual ou webhook; não há novo worker periódico. |
| Pendências e dashboard | Verificar Bugs e Melhorias, evidências, qualidade dos dados e histórico. Rodada parcial não resolve pendências anteriores; sincronizar pela Evolução da Demanda e revisar evidências antes de verificar novamente. A central usa dados locais, não consulta o OpenProject nem fecha chamados. |
| Contexto e anexos | Se o recurso for utilizado, conferir PDF/Office/OCR e download dos comprovantes. Conversão indisponível/falha deve ser identificada, sem apresentar conteúdo parcial como completo. |

### 7. Tratamento de pendências preservadas

**Entradas de tempo:** resultado incerto exige **Conferir envio** e verificação humana no OpenProject. Informe o ID da entrada de tempo, não o da WP; o plugin confere usuário, WP, atividade, data, duração e comentário. Só declare ausência após comprovar que o lançamento não existe: uma declaração incorreta pode duplicar horas. Para edição/exclusão pendente, restaure acesso/token se necessário e use **Sincronizar** para retomar no mesmo ID. Evite editar diretamente no OpenProject enquanto essa intenção estiver pendente. Operações históricas não são reconstruídas automaticamente.

**Central de Pendências:** históricos legados insuficientes podem produzir resultado parcial; não são fabricados retroativamente. Uma rodada parcial preserva todas as pendências anteriores e chamados inacessíveis/fora de entidade nunca são resolvidos pela ausência de resultados. Pendências resolvidas indevidamente antes das correções não são reabertas automaticamente por uma migração.

Em **Tratar / histórico**, o operador autorizado pode assumir em seu nome, informar prazo entre hoje e os próximos 365 dias e observação de até 2.000 caracteres. Adiar por sete dias exige motivo de 10–2.000 caracteres e não corrige a causa. Leitura exige dados técnicos e visualização de pendências; executar/tratar exige também a permissão de gestão. A atualização não concede esses direitos. Tempo de etapa representa observações locais até a última sincronização, não a data exata da mudança no OpenProject.

### 8. Restauração e limites da entrega

Se for necessário voltar, mantenha a janela e restaure um conjunto consistente de **código, banco, documentos e configuração/chave** do mesmo backup. Em especial, voltar apenas aos arquivos da 0.33.0 ou anteriores não permite ler as credenciais criptografadas desde 0.34.0. Não elimine o marcador de criptografia ou colunas para tentar reverter manualmente.

O backup do GLPI não desfaz entradas de tempo ou WPs já criadas/alteradas no OpenProject depois dele. Antes de retomar envios após restauração, confira as operações remotas para evitar duplicação. Preserve evidências e investigue erros de chave, schema ou permissões antes de liberar o serviço.

Os testes/CI da 0.38.0 ficam fora do ZIP. Não é necessário instalar Node.js, Playwright ou executar `scripts/quality`, `tests`, `configure-mvp.ps1` ou scripts de reset no servidor de produção. A análise estática/segredos tem cobertura limitada e o inventário PHP não é auditoria completa de CVEs do GLPI ou do sistema operacional.

Fontes históricas deste roteiro: [0.32.0](RELEASE_0.32.0.md), [0.32.1](RELEASE_0.32.1.md), [0.33.0](RELEASE_0.33.0.md), [0.34.0](RELEASE_0.34.0.md) e [0.35.0](RELEASE_0.35.0.md).

Conferência em runner Linux limpo: o primeiro salvamento apenas de metadados agora grava também o baseline na mesma transação. Isso evita que uma atualização posterior acrescente esse baseline tardiamente, preservando a verificação de idempotência mesmo com operações remotas pendentes. Esse baseline não libera o bloqueio da transição.

A linha de vigência/motivo usa uma grade compartilhada para os rótulos e outra linha comum para os controles; mantém alinhamento mesmo com quebra de texto por fontes diferentes. A conferência de posição dos inputs permanece obrigatória no workflow Chromium/Linux.

Os seis controles principais também compartilham uma linha de grade no desktop. A medição de alinhamento lê todos os retângulos no mesmo quadro da página, depois de aguardar fontes e abertura do formulário, evitando comparar instantes diferentes de uma animação. O limite de diferença de posição continua inferior a dois pixels.
