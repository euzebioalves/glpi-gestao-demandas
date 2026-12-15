# Gestão de Demandas

## 0.38.3 — vigências e documentação de Work Packages

A aba Evolução da Demanda aparece logo após Chamado, também na navegação móvel. Inclui correção de perda de texto na alternância Markdown/visual e reorganização da Evolução da Demanda em seções, vínculos compactos e histórico recolhido, preservando campos e ações.

Gestão em tabela com status, datas, jornada, carga semanal, autoria e coluna de ações. Os botões abrem modais para editar ou confirmar a operação com motivo obrigatório. Vigências encerradas têm aviso e opção explícita de retomar sem término; ativar mantendo um fim passado não libera o ponto de hoje.

Gerenciar vigências permite editar a anterior, ativar/desativar, ajustar início/fim e remover logicamente a mais nova, preservando o histórico. Mudanças que afetariam dias registrados ficam bloqueadas. Exclusão de ponto somente na jornada vigente hoje; salvar a última exclusão permanece disponível. Direitos existentes preservados. [Roteiro de homologação](../../docs/RELEASE_0.38.3.md).

## Versão 0.38.2 — novo pacote de atualização

Contém as mesmas correções da 0.38.1, com nova identificação para reinstalação e conferência. Preserva regras, dados, schema e permissões. Instalar o pacote completo na pasta ativa e concluir a atualização/ativação no GLPI, sem desinstalar. [Roteiro resumido](https://github.com/euzebioalves/glpi-gestao-demandas/blob/v0.38.2/docs/RELEASE_0.38.2.md).

## 0.38.1 — manutenção de ponto

Permite corrigir/excluir marcações existentes sem a nova vigência, mantendo as permissões próprias/administrativas e o bloqueio de inclusões. Auditoria guarda antes/depois; calendário mostra saldo de ausência sem ponto. Nenhuma alteração de cálculo, dados por migração ou direitos. [Roteiro](https://github.com/euzebioalves/glpi-gestao-demandas/blob/v0.38.1/docs/RELEASE_0.38.1.md).

## Versão 0.38.0 — jornadas com vigência

Histórico por colaborador, novas cargas por data, preservação dos saldos anteriores e bloqueio de ponto a partir de 14/12/2026 sem nova vigência aplicável. Controle auxiliar; mudança interna da empresa. Validada pelo usuário em 14/12/2026, com publicação autorizada. Configure em Minha jornada; informe data e motivo. [Roteiro e limites](https://github.com/euzebioalves/glpi-gestao-demandas/blob/v0.38.0/docs/RELEASE_0.38.0.md).

## Versão 0.37.0 — desempenho das entradas de tempo

Esta versão também inclui pesquisa no seletor de WPs vinculadas (número da WP, chamado e título) e título editável ao criar uma WP, com sugestão baseada no chamado e validação no backend.

Listagem local paginada (50 registros), total do período preservado e relatório de custos consultado somente ao clicar. Pesquisas e atividades liberam a sessão durante a espera pelo OpenProject; o modal abre antes das atividades e ignora respostas antigas. Inclui ajuda clicável nos quatro cards de ponto, sem alterar cálculos. Dados, credenciais, permissões e proteções contra duplicação preservados. Validada pelo usuário em homologação; publicação autorizada. Consulte [DESEMPENHO_0.37.0.md](../../docs/DESEMPENHO_0.37.0.md).

Roteiro de instalação e atualização: [Release 0.37.0](https://github.com/euzebioalves/glpi-gestao-demandas/blob/main/docs/RELEASE_0.37.0.md). Inclui instruções acumuladas desde 0.32.0 e backup da `glpicrypt.key`.

## Versão 0.36.0 — validação contínua

Automação de testes e controles de segurança do desenvolvimento, inventário de dependências e verificação do pacote. Não modifica regras, dados, schema, credenciais ou permissões. Scripts de teste ficam fora do plugin instalado. Validação local aprovada; veja [RELEASE_0.36.0.md](../../docs/RELEASE_0.36.0.md).

## Versão 0.35.0 — indicadores e tratamentos

A Central de Pendências usa o histórico observado de etapas compartilhado com o dashboard. Distingue dados desatualizados, não consultados, datas inválidas, histórico insuficiente e falhas de sincronização. Rodadas incompletas não resolvem pendências anteriores. Acompanhamento com responsável voluntário, prazo, observação e adiamento justificado, com histórico auditável e gravação atômica. Atualização aditiva preserva dados e permissões. Roteiro e limitações: [RELEASE_0.35.0.md](../../docs/RELEASE_0.35.0.md).

## Versão 0.34.0 — segurança, etapa 3

Tokens e segredo do webhook criptografados com a chave nativa do GLPI, preservando os valores existentes e a rotação nativa. URLs e redirecionamentos protegidos, erros sem detalhes sensíveis, uploads conferidos pelo conteúdo e limites de webhook/conversores. Dados, permissões e regras de negócio preservados.

Atualize sem desinstalar e faça backup do banco, documentos e configuração do GLPI, incluindo `glpicrypt.key`. Apenas voltar o código antigo não desfaz a criptografia. Consulte [RELEASE_0.34.0.md](../../docs/RELEASE_0.34.0.md) para limites, testes e roteiro. Validação humana local aprovada; publicação da 0.34.0 autorizada.

## Versão 0.33.0 — operações recuperáveis

- serializa operações concorrentes de horas e ponto por usuário e sincronização por vínculo;
- grava ponto, ausência, metadados de anexos e auditoria do dia na mesma transação; arquivos antigos só são removidos após o commit;
- impede novo POST de horas após timeout/resposta perdida; oferece **Conferir envio** para associar um ID remoto validado ou liberar tentativa após confirmação explícita de ausência;
- preserva alterações/exclusões remotas pendentes e permite retomar a mesma operação pelo botão **Sincronizar**;
- mantém acompanhamentos pendentes em fila persistente; nova sincronização tenta novamente mesmo sem mudança de status, sem duplicar a mensagem gravada no GLPI;
- mantém permissões, cálculos de saldo, fases públicas e dados anteriores. Não envia marcações de ponto ao OpenProject.

Roteiro e limites em `docs/RELEASE_0.33.0.md` no repositório. Validação local aprovada pelo usuário, com publicação autorizada.

## Versão 0.32.1 — segurança de acesso e resolução de pendências

- Corrige a resolução indevida de pendências de chamados que o operador não consegue ler, não avaliados ou fora das entidades ativas.
- Uma falha de leitura/classificação interrompe a avaliação sem resolver pendências por ausência de resultados.
- Centraliza autorização de jornada, ponto, ausências, comprovantes e entradas de tempo; acesso direto exige as permissões do recurso e usuário-alvo no escopo.
- Preserva as oito exceções de horas/ponto já oferecidas no cadastro do usuário, valida o lote inteiro e audita alterações com autor e valores anterior/novo.
- Nenhuma migração de permissões, vínculos, saldos ou históricos. Atualize sem desinstalar; veja [RELEASE_0.32.1.md](../../docs/RELEASE_0.32.1.md).

## Versão 0.32.0 — permissões por módulo e editor contextual

- Aba de permissões por perfil com ícone de escudo, sete grupos funcionais e atalhos de navegação.
- Ajuda clicável em cada um dos 28 direitos: efeito, local de exibição e condições/dependências. Identificadores, valores salvos e autorização no backend preservados.
- Na criação de WP, o editor e os anexos aparecem somente após carregar projeto, tipo, campos e template. A troca de seleção recolhe o editor e preserva o texto já digitado; respostas antigas de seleção são descartadas.
- Edição de uma WP existente continua disponível pelo botão Documentar, após carregar sua documentação.

Atualize sem desinstalar. Consulte [RELEASE_0.32.0.md](../../docs/RELEASE_0.32.0.md).

Consulte o [manual operacional do plugin](../../docs/MANUAL_DO_PLUGIN.md) para instalação, configuração, permissões e fluxos de uso.

## Versão 0.31.1 — dashboard para tomada de decisão

- Cartões com quantidade, próxima ação e cores de contraste para pendências, divergências e conferência de entregas.
- Fila compacta com chamado, próximo passo, técnico GLPI e resumo dos status das WPs; detalhes expansíveis preservam todos os vínculos, responsáveis e datas.
- Filtros, opções, indicadores zerados e critérios recolhidos; envelhecimento em barras de quantidade, com maior tempo observado separado.
- Temas claro/escuro e celular verificados por Playwright; capturas sintéticas atualizadas no manual.
- Sem mudança de cálculos, direitos, integrações ou schema. Veja [RELEASE_0.31.1.md](../../docs/RELEASE_0.31.1.md).

## Versão 0.31.0

- adiciona a aba **Bugs e Melhorias** com seleção explícita dos status nativos do GLPI; o escopo inicial permanece aberto;
- prioriza **Precisam de ação**: dados desatualizados/desconhecidos, bloqueios, ausência de WP/responsável, entregas totais/parciais, divergências de encerramento e etapa acima do prazo;
- apresenta envelhecimento por etapa a partir de eventos locais bem-sucedidos, limitado à última sincronização, sem inventar tempo quando falta histórico;
- permite filtrar os técnicos GLPI e responsáveis OpenProject separadamente; consultar encerrados com WPs não entregues exige a permissão de conferência;
- conta chamados únicos e mostra todas as WPs vinculadas mesmo ao filtrar por status de uma WP;
- distingue todas as WPs em **Entregue**, entrega parcial e ausência de entrega, sem fechar chamados;
- mostra alertas técnicos individuais e a data da última sincronização, sem consultas externas;
- permite salvar a aba padrão do próprio usuário e revalida o perfil ativo em cada acesso;
- introduz quatro permissões independentes, desabilitadas por padrão; preserva o acesso e o comportamento da visão geral;
- atualiza manual, tutorial e testes sintéticos. A execução prática após recuperação do Docker está registrada na revisão 0.31.1.

Atualize sem desinstalar. A migração cria somente a tabela de preferências pessoais. Veja [RELEASE_0.31.0.md](../../docs/RELEASE_0.31.0.md).

## Versão 0.30.0

- Backlog com busca por WP, título, cliente, projeto, responsável e chamado, sem nova consulta à API;
- rolagem vertical independente em cada coluna, com cabeçalho fixo e rolagem horizontal do quadro;
- cards liberados antes das horas, que são consultadas em lotes; descoberta de Cliente usa schema de leitura em vez do formulário de criação;
- descrição carregada ao abrir o painel, com Markdown/HTML saneado e imagens de anexos por proxy autenticado;
- todos os chamados com vínculo confirmado e leitura permitida aparecem como links no card e no detalhe;
- consulta de colegas com o token do usuário logado, protegida por **Consultar Backlog de colegas com o próprio token**; não altera preferências dos colegas e o relógio continua pessoal.

Veja [RELEASE_0.30.0.md](../../docs/RELEASE_0.30.0.md). Atualize sem desinstalar e conceda a nova permissão somente aos perfis autorizados.

## Versão 0.29.1

- consulta as permissões da sessão antes de carregar automaticamente notificações e fase pública;
- limita a consulta de fase à tela de um chamado existente, evitando interpretar IDs de outras páginas como chamados;
- mantém as permissões atuais e a autorização independente de cada endpoint; não altera dados ou configuração de perfis;
- em falha na consulta de permissões, não dispara as consultas protegidas.

Consulte [RELEASE_0.29.1.md](../../docs/RELEASE_0.29.1.md). Após atualizar, recarregue as páginas abertas com Ctrl+F5.

## Versão 0.29.0

- bloqueia o envio repetido da conciliação e oferece seleção conjunta de até cinco referências;
- dispensa justificativa no primeiro vínculo efetivo; vínculos adicionais do chamado ou WP continuam exigindo direito de resolver conflitos e justificativa, inclusive em lote;
- permite confirmar uma relação entre a nova WP e uma WP anterior do chamado, com tipo e direção explícitos;
- acrescenta documentação na criação e o botão **Documentar** nas WPs vinculadas, com editor visual/Markdown, blocos de código por linguagem, imagens redimensionáveis e anexos;
- reutiliza TinyMCE, Monaco e conversores do GLPI; grava no OpenProject com token pessoal e controla alterações simultâneas por `lockVersion`;
- preserva a WP criada quando o relacionamento falha, permitindo repetir somente a relação na mesma sessão de edição.

Veja [RELEASE_0.29.0.md](../../docs/RELEASE_0.29.0.md) para limites, permissões e homologação. Atualize sem desinstalar.

## Versão 0.28.0

- posiciona a legenda de cobertura abaixo do gráfico e mostra o segundo nível da entidade no ranking de clientes, preservando os valores de filtros e contagens;
- mostra o nome do autor no histórico/modal da integração e o autor do vínculo na grade, inclusive em conciliações antigas que registravam somente o ID;
- acrescenta **TASKs e versões** às WPs vinculadas: consulta explícita das subtarefas e relações diretas visíveis, com seus status e builds extraídas dos comentários;
- distingue homologação e produção e não confunde referências a PR com publicação;
- usa exclusivamente o token pessoal, com progresso por tarefa, CSRF, direitos técnicos/sincronização e acesso nativo ao chamado;
- salva apenas consultas completas, identificadas por data, em coluna própria do vínculo e em eventos de auditoria; falhas preservam a consulta anterior;
- não consulta GitHub, não altera tarefas, fases públicas, acompanhamentos ou apontamentos. Não acompanha publicações em tempo real.

Atualize sem desinstalar. Consulte [RELEASE_0.28.0.md](../../docs/RELEASE_0.28.0.md) e o manual.

## Versão 0.27.0

- retorna à aba **Evolução da Demanda** quando a conciliação começa no chamado;
- permite múltiplos chamados na mesma WP e múltiplas WPs no chamado, sem remover os vínculos anteriores;
- exige **Resolver conflitos de conciliação de Work Packages** e justificativa de 10 a 2.000 caracteres nos casos de múltiplos vínculos;
- mantém unicidade por par chamado–WP e auditoria individual, preservando históricos e entradas de tempo;
- sincroniza todos os chamados vinculados à WP no webhook; consultas e cache do histórico respeitam o par chamado–WP.

Veja [RELEASE_0.27.0.md](../../docs/RELEASE_0.27.0.md).

## Versão 0.26.0

- adiciona **Backlog** ao menu Gerência: WPs de qualquer tipo sob responsabilidade do usuário do token pessoal, agrupadas por status;
- permite escolher colunas com persistência individual, inclusive status fechados ou nenhuma coluna;
- separa direitos de visualizar e configurar o próprio quadro; ambos exigem acesso técnico e não são concedidos automaticamente;
- apresenta número, título, projeto, cliente e responsável; o relógio soma o tempo daquele usuário registrado no OpenProject, inclusive fora do plugin;
- abre detalhes em painel lateral com link para o OpenProject, sem alterar WPs;
- preserva preferências nas atualizações e sinaliza falhas de consulta sem mostrar zero como se fosse um total confirmado.

Veja [RELEASE_0.26.0.md](../../docs/RELEASE_0.26.0.md).

## Versão 0.25.0

- disponibiliza **Plugins > Work Package** na configuração de colunas e nos filtros nativos da listagem de chamados;
- apresenta todas as WPs vinculadas como links separados por ` | `, mantendo uma linha por chamado;
- mantém a célula vazia quando não há vínculo local e suporta **está vazio**, sua negação, igualdade e busca parcial por número;
- exige **Visualizar dados técnicos do OpenProject** e respeita o acesso nativo aos chamados; exportações nativas apresentam os números como texto;
- usa vínculos criados ou conciliados pelo Gestão de Demandas. Uma URL somente no More Fields ainda não constitui esse vínculo.

Consulte [RELEASE_0.25.0.md](../../docs/RELEASE_0.25.0.md) para configuração e homologação.

## Versão 0.24.1

- corrige o modal de edição de ponto para manter **Cancelar** e **Salvar alterações** visíveis enquanto os registros rolam dentro do modal;
- adapta as colunas das marcações e as opções de ausência a telas menores, preservando o formulário e as regras de ponto.

Consulte [RELEASE_0.24.1.md](../../docs/RELEASE_0.24.1.md) para homologação e limitações.

## Versão 0.24.0

- detalha conflitos da conciliação de **Atividade DevOps** em modal, com referências visíveis, vínculo local atual e bloqueios de segurança;
- permite transferir somente o vínculo local de uma WP em conflito simples, com direito próprio, confirmação e auditoria nos dois chamados; bloqueia automaticamente referências múltiplas, entradas de tempo, fases públicas e acompanhamentos públicos;
- abre o número da WP indicada diretamente no OpenProject em nova aba e mostra o chamado GLPI vinculado nas entradas de tempo, respeitando a leitura nativa;
- permite lançar tempo em WPs sem chamado, pesquisando por ID ou título com token pessoal; resolve o projeto para o link de Tempo e Custos e mantém o apontamento sem criar vínculo GLPI;
- verifica diariamente a release oficial do GitHub, apresenta o estado aos administradores e disponibiliza um atualizador PowerShell externo que valida pacote e mantém backup; nenhuma instalação ocorre pelo navegador.

Consulte [RELEASE_0.24.0.md](../../docs/RELEASE_0.24.0.md) para operação, homologação e limitações.

## Versão 0.23.0

- abre a Visão Gerencial com chamados abertos (exclui solucionados/fechados), mantendo **Todos** nos filtros, gráficos, listagem e exportações;
- adiciona **Conciliar Work Packages existentes** no painel e no chamado: prévia de URLs completas do campo Fields **Atividade DevOps**, seguida de confirmação e consulta com token pessoal;
- registra apenas vínculos locais e auditoria, sem criar/alterar WPs ou publicar fases/acompanhamentos durante a importação;
- exige direitos técnicos e de criar/vincular, leitura/alteração do chamado e entidade ativa; bloqueia URLs de outra instância e conflitos, preservando vínculos anteriores;
- reconhece colunas textuais Fields com nome simples ou prefixo legado e corrige o filtro de status da WP no painel.

Consulte [RELEASE_0.23.0.md](../../docs/RELEASE_0.23.0.md) para operação, homologação e limitações.

## Versão 0.22.0

- adiciona **Gerência > Pendências de Integração**, uma central de diagnóstico baseada exclusivamente no estado já persistido no GLPI;
- identifica chamado elegível sem WP, WP parada em status inicial acima do prazo e WP sem sincronização recente;
- permite configurar os status iniciais e os prazos na aba **Integração e automação**;
- registra cada execução, pendência e tratativa localmente, sem consultar ou alterar o OpenProject;
- separa as permissões de visualizar e operar a central; ambas exigem também **Visualizar dados técnicos do OpenProject**;
- confirma a leitura efetiva do chamado antes de exibir uma pendência, inclusive no endpoint de ações.

Consulte `docs/RELEASE_0.22.0.md` para instalação, permissões e validação.

## Versão 0.21.2

- organiza os filtros da **Visão Gerencial de Demandas** em duas linhas, com campos mais amplos em telas grandes;
- torna o painel de filtros recolhido por padrão, preservando o indicador de filtros ativos;
- permite ordenar a grade por qualquer coluna, de forma segura no servidor e sem perder filtros, drill-down, paginação ou a ordem nas exportações.

Consulte `docs/RELEASE_0.21.2.md` para validação.

## Versão 0.21.1

- restringe o monitoramento pessoal, os alertas, as exportações e o preparo de contexto para IA a perfis com a permissão **Visualizar dados técnicos do OpenProject**;
- exige a mesma permissão nos menus, páginas e endpoints do backend, impedindo acesso direto por URL;
- mantém a evolução pública disponível somente a quem possui a permissão correspondente, mas não expõe nesse fluxo a existência, o ID ou o link da Work Package;
- confere a permissão de leitura efetiva do chamado antes de exibir a aba e os dados públicos da demanda;
- torna a matriz em **Administração > Perfis > Gestão de Demandas** a fonte de autorização para as capacidades do plugin.

Atualize sem desinstalar. Consulte `docs/RELEASE_0.21.1.md` para o roteiro de validação.

## Versão 0.21.0

- pagina as listagens pessoal e consolidada de Work Packages, com 25 itens por padrão e opções de 50, 100 e 200;
- mantém filtros e tamanho da página durante a navegação, com total de registros e controles no início e no final da tabela;
- exporta todos os resultados filtrados, inclusive os das demais páginas, em PDF paisagem e Excel `.xlsx`;
- registra no arquivo os filtros e a data de geração, sem consultar novamente o OpenProject;
- restringe a exportação pessoal ao usuário autenticado; a consolidada exige **Acessar a visão gerencial** e **Exportar a visão gerencial em PDF e Excel**, também no backend;
- usa as bibliotecas existentes do GLPI, sem novas dependências ou mudanças de banco.

Atualize sem desinstalar. Consulte `docs/RELEASE_0.21.0.md` para validação e limitações.

## Versão 0.20.1

- disponibiliza **Preparar IA** para todas as Work Packages da consulta pessoal, inclusive aquelas ainda sem chamado GLPI identificado;
- quando não houver chamado, prepara somente os dados selecionados da WP e seus links, sem exibir campos, acompanhamentos ou anexos que dependem de chamado;
- preserva a seleção completa de dados e anexos assim que um chamado vinculado for identificado.

Consulte `docs/RELEASE_0.20.1.md` para validação.

## Versão 0.20.0

- permite a quem possuir a permissão **Preparar contexto de chamado e WP para IA externa** selecionar dados da WP e do chamado na listagem de monitoramento pessoal;
- prepara o texto somente sob demanda, sem gravá-lo no banco nem enviá-lo a qualquer provedor de IA;
- exige confirmação do usuário antes de copiar conteúdo para uma IA externa;
- permite selecionar anexos individualmente e extrai localmente texto de PDF, documentos Office, texto estruturado e imagens com OCR em português e inglês;
- limita anexos a 15 MB, o texto de cada anexo a 30 mil caracteres e o contexto completo a 180 mil caracteres, para reduzir exposição e consumo de recursos;
- mantém privados fora do fluxo os acompanhamentos privados e qualquer anexo sem permissão efetiva de leitura no chamado.

Consulte `docs/RELEASE_0.20.0.md` para atualização, permissões e validação.

## Versão 0.19.6

- ancora o painel do sino de alertas abaixo do ícone, com altura máxima e rolagem interna;
- limita a prévia a três alertas não lidos, com atalho para os alertas restantes e para o histórico completo;
- limita o título e a mensagem da prévia para preservar o layout do cabeçalho.

Consulte `docs/RELEASE_0.19.6.md` para validação.

## Versão 0.19.5

- apresenta o botão **Consolidado geral** em **Gerência > Monitoramento de Work Packages > Minhas Work Packages** para perfis com a permissão **Acessar a visão gerencial**;
- mantém a validação da mesma permissão na página consolidada.

Consulte `docs/RELEASE_0.19.5.md` para validação.

## Versão 0.19.4

- torna os cards de status do monitoramento de Work Packages filtros de drill-down;
- inclui filtros por status da WP, chamado GLPI, cliente do OpenProject e responsável;
- interpreta corretamente o campo `Cliente` quando a API o devolve como uma lista de valores;
- reutiliza a descoberta do schema por projeto/tipo, evitando chamadas repetidas durante a consulta paginada.

Consulte `docs/RELEASE_0.19.4.md` para validação.

## Versão 0.19.3

- corrige a paginação do OpenProject para avançar de página em página (`offset=1`, `2`, `3`…), em vez de saltar para o número de itens recebidos;
- mantém blocos de 25 WPs e passa a consolidar todas as páginas até o total devolvido pela API.

Consulte `docs/RELEASE_0.19.3.md` para validação.

## Versão 0.19.2

- pagina a leitura de Work Packages abertas em blocos de 25 itens;
- usa o total devolvido pela API quando disponível para não executar uma página vazia adicional;
- evita timeout de respostas muito grandes sem reduzir o conjunto de WPs consolidado.

Consulte `docs/RELEASE_0.19.2.md` para validação.

## Versão 0.19.1

- exibe indicador de consulta na página **Minhas Work Packages**, com barra de progresso animada sem porcentagem fictícia enquanto o OpenProject processa e devolve o total;
- mantém o botão de consulta bloqueado durante a requisição para impedir disparos repetidos;
- posiciona o sino de alertas horizontalmente ao lado direito do campo de busca do cabeçalho do GLPI 11.

Consulte `docs/RELEASE_0.19.1.md` para validação.

## Versão 0.19.0

- adiciona **Monitoramento de Work Packages** no menu Gerência para qualquer usuário autenticado com token pessoal configurado;
- consulta no OpenProject somente **User Story**, **Épico/Epic** e **Bug** abertos cujo usuário do token é o **Responsável**;
- exibe cards por status, lista com identificador, título, criação, atualização, responsável, cliente e chamados vinculados; links de WP e chamado abrem em nova aba;
- identifica vínculos pela tabela do plugin, pelo campo do plugin Fields rotulado **Atividade DevOps** e por URLs de Work Package em acompanhamentos de chamados;
- grava o último resultado de cada consulta e disponibiliza o consolidado gerencial filtrável por responsável para perfis com **Acessar a visão gerencial**;
- cria alertas deduplicados para WPs abertas, com prioridade para status Novo e Em especificação, e os exibe no sino do cabeçalho e na página **Alertas de Work Packages**;
- cria as tabelas de monitoramento e alertas de forma idempotente. Atualize sem desinstalar e execute **Atualizar** em **Configuração > Plugins**.

Consulte `docs/RELEASE_0.19.0.md` para roteiro de validação e limitações.

## Versão 0.18.5

- disponibiliza **Salvar todas as configurações administrativas** e **Salvar e testar conexão** no início de Integração e automação, Classificação e Templates;
- troca as abas na própria página, preservando o preenchimento e a aba selecionada após salvar;
- corrige o fechamento do formulário compartilhado; as três abas administrativas são salvas juntas e o token pessoal continua separado;
- abre a aba de um campo obrigatório inválido e avisa antes de sair/recarregar com campos alterados;
- não armazena rascunhos ou tokens no armazenamento local do navegador e mantém autorização e CSRF no servidor.

Atualize substituindo `plugins/demandas` e usando **Atualizar** em **Configuração > Plugins**, sem desinstalar. Consulte `docs/RELEASE_0.18.5.md` para os testes e o roteiro de conferência.

## Versão 0.18.4

- configurações globais, teste da automação e as abas Integração e automação, Classificação, Templates e Tutorial usam `MANAGE_CONFIG` do perfil ativo; o nome do perfil não concede nem restringe direitos;
- sem essa permissão, somente o token pessoal fica disponível; URL administrativa e POST global retornam acesso negado;
- feriados usam `MANAGE_HOLIDAYS` e exceções individuais usam `MANAGE_TIME_ACCESS`, mantendo a política própria de horas; nenhuma dessas permissões concede configuração global;
- a gestão dos perfis continua exigindo o direito nativo do GLPI de alterar perfis;
- corrige a gravação de novas exceções de horas e restringe no servidor os direitos que podem receber essas exceções;
- preserva configurações, tokens, permissões e históricos; não cria migração de banco nem exige renomear perfis.

### Atualização da 0.18.4

Faça backup, substitua os arquivos de `plugins/demandas` pela pasta `demandas/` do ZIP e execute **Atualizar** em **Configuração > Plugins**. **Não desinstale**: isso remove dados. Em **Administração > Perfis > Gestão de Demandas**, confira **Administrar as configurações do plugin** e selecione o perfil autorizado na sessão. O GLPI recarrega os direitos após alterações feitas por sua interface nativa; o plugin consulta o perfil ativo em cada requisição. Tokens pessoais não autorizam configurações globais.

Testes automatizados, roteiro manual e limitações: `docs/RELEASE_0.18.4.md` no repositório. As referências a Super-Admin nas versões abaixo descrevem o comportamento histórico, substituído na 0.18.4.

## Versão 0.18.3

- elimina os avisos de uso de `DATETIME` na instalação, utilizando `TIMESTAMP` nos campos de data e hora;
- converte as colunas legadas durante a atualização, sem recriar tabelas, vínculos, tokens ou históricos;
- verifica previamente datas não representáveis e interrompe a atualização em vez de descartá-las;
- usa a conexão principal do GLPI no instalador e mantém a migração repetível;
- preserva campos `DATE` e `TIME` e as regras de ponto e banco de horas.
- corrige uma aspa ausente na descrição de faltas justificadas da auditoria, que impedia carregar o serviço de ponto na 0.18.2.

### Atualização da 0.18.3

Faça backup do banco e dos arquivos do GLPI. Substitua a pasta `plugins/demandas`
pelo conteúdo `demandas/` do pacote e execute **Atualizar** em **Configuração >
Plugins**; depois ative o plugin, se necessário. Não desinstale para atualizar:
a desinstalação apaga os dados do plugin. Preserve o fuso horário configurado no
GLPI durante a migração e confira os horários das marcações após atualizar.
Se houver datas inválidas ou fora do intervalo de `TIMESTAMP` do servidor, a
migração informa a coluna e para para revisão administrativa, sem corrigi-las
automaticamente. Consulte `docs/RELEASE_0.18.3.md` no repositório para os testes.

Os erros `plugin_propostas_index_exists` e `plugin_version_propostas` pertencem
ao plugin **propostas**, que não integra este repositório nem este pacote.
Esta release corrige o aviso referente ao plugin **demandas**.

## Versão 0.18.2

- apresenta faltas justificadas no extrato de auditoria apenas para conferência, sem crédito ou débito no banco de horas.

## Versão 0.18.1

- exibe no cabeçalho de **Horas e Ponto** os acessos diretos à auditoria do banco, às ausências e, para Super-Admin, à administração do ponto.

## Versão 0.18.0

- adiciona o extrato de auditoria do banco de horas, com saldo histórico, créditos, débitos e saldo acumulado por lançamento;
- adiciona a página **Minhas ausências**, com filtros para justificadas e não justificadas e download autorizado dos comprovantes;
- restringe o cadastro, a edição e a exclusão de feriados e dias não úteis ao perfil ativo **Super-Admin**;
- torna feriados, dias não úteis e suas compensações neutros no banco de horas, sem crédito ou débito mesmo se houver registros no dia;
- atualiza o tutorial administrativo com a configuração de dias sem expediente.

## Versão 0.17.9

- preenche novas marcações com a sequência **Entrada Manhã**, **Saída Manhã**, **Entrada Tarde** e **Saída Tarde**;
- preserva o tipo de marcações já registradas.

## Versão 0.17.8

- recolhe as marcações de ponto ao registrar ou editar uma ausência e expande automaticamente a ausência já existente;
- destaca visualmente o dia atual no calendário de ponto;
- permite informar saldo histórico positivo ou negativo e a data a partir da qual ele será acumulado com os novos registros.

## Versão 0.17.7

- organiza o calendário de ponto no padrão brasileiro, de domingo a sábado;
- apresenta o intervalo de almoço registrado entre **Saída Manhã** e **Entrada Tarde**, com ícone e duração;
- mantém o cálculo de jornada e do banco de horas inalterado.

## Versão 0.17.6

- adiciona a aba pessoal **OpenProject** em **Minhas configurações** para todos os usuários autenticados;
- permite salvar e testar o token pessoal sem conceder acesso às configurações globais do plugin;
- direciona os avisos de criação e sincronização manual para a aba pessoal correta.

## Versão 0.17.5

- corrige a rolagem excessiva das abas de configuração ao ocultar explicitamente os painéis inativos;
- amplia a coluna e a altura inicial de **Mensagem padrão** no De/Para de status;
- adiciona a aba **Tutorial**, exclusiva ao perfil ativo **Super-Admin**, com o roteiro de configuração, webhook, tokens, classificação, templates e checklist de validação;
- estabelece que novidades que alterem o processo de configuração devem atualizar o tutorial integrado.

## Versão 0.17.4

- separa o token automático do usuário técnico, usado apenas por webhook e outras sincronizações automáticas;
- bloqueia programaticamente a criação de Work Packages quando o cliente foi aberto com o token automático;
- adiciona token pessoal por usuário para criação, sincronização manual e entradas de tempo;
- restringe as configurações globais e o token automático ao perfil ativo **Super-Admin**;
- reorganiza a página de configuração em abas de acesso pessoal, integração e automação, classificação e templates.

## Versão 0.17.3

- O formulário de nova entrada de tempo é aberto em modal.
- Entradas em andamento podem receber o horário final diretamente na grid ou no modal de edição.
- O número da Work Package na grid abre a WP correspondente no OpenProject.

- direciona o ID sincronizado para o relatório de custos filtrado pela Work Package;
- armazena o identificador textual do projeto nos novos vínculos;
- resolve e grava automaticamente o identificador dos vínculos existentes.

## Versão 0.17.1

- habilita o módulo **Tempo e custos** (`costs`) na automação do projeto de homologação;
- mantém as permissões de visualização e lançamento de horas no papel da integração;
- informa claramente quando o projeto não possui atividades de tempo disponíveis ou quando o OpenProject rejeita a consulta.

## Versão 0.17.0

- separa **Entradas de Tempo** e **Horas e Ponto** em menus próprios;
- permite iniciar um apontamento sem informar o término e finalizá-lo posteriormente;
- carrega obrigatoriamente as atividades disponíveis no OpenProject ao selecionar a Work Package;
- mantém as entradas no GLPI com sincronização manual individual ou em lote;
- exibe o estado de sincronização e o ID vinculado à entrada no OpenProject;
- atualiza ou exclui imediatamente no OpenProject uma entrada já sincronizada;
- inclui automaticamente o prefixo `- ` no comentário opcional enviado ao OpenProject;
- lista os apontamentos em uma grade filtrável por intervalo de datas.

## Versão 0.16.8

- permite registrar faltas justificadas e não justificadas pelo calendário;
- utiliza automaticamente a jornada individual nas faltas de dia inteiro;
- exibe início e fim somente quando a falta for de período parcial;
- aceita múltiplos comprovantes em PDF, imagem, Word, Excel e OpenDocument, com limite de 15 MB por arquivo;
- mantém faltas justificadas neutras e debita faltas não justificadas do banco de horas;
- diferencia visualmente os dois tipos de falta no calendário.

## Versão 0.16.7

- corrige o erro HTTP 500 ao abrir **Gerência > Horas e Ponto**;
- impede que expressões JavaScript do calendário sejam interpretadas pelo PHP;
- preserva todos os recursos e dados adicionados na versão 0.16.6.

## Versão 0.16.6

- reformula o portal mensal de ponto com quatro indicadores e calendário compacto;
- permite editar, incluir e excluir múltiplas marcações do mesmo dia;
- registra tipo da marcação, NSR e observação individual;
- permite falta não justificada integral ou parcial no modal do dia;
- sinaliza ausências, feriados, registros completos e incompletos no calendário;
- preserva como neutros os dias sem marcação ou ausência registrada.

## Versão 0.16.5

- inclui `view_time_entries` e `log_own_time` nos papéis idempotentes de homologação;
- valida as permissões efetivas do usuário técnico após o bootstrap;
- apresenta orientação amigável quando o OpenProject responder com falta de permissão para entradas de tempo.

## Versão 0.16.4

- corrige o erro 404 na descoberta das atividades de entrada de tempo;
- remove a tentativa de consultar uma coleção global inexistente no OpenProject;
- obtém as atividades permitidas pelo schema oficial do formulário de entrada de tempo;
- consolida, sem duplicidade, as atividades disponíveis nas WPs acessíveis ao usuário.

## Versão 0.16.3

- torna neutros os dias sem marcações de ponto ou ausência registrada;
- mantém débito apenas quando há marcações insuficientes ou ausência não justificada;
- mantém ausências justificadas neutras no banco de horas;
- separa explicitamente o controle de ponto do tempo efetivamente gasto em Work Packages;
- envia ao OpenProject somente os lançamentos feitos na tela de horas por WP;
- adiciona início, fim, duração calculada, projeto, chamado, WP, tipo, atividade e situação do envio;
- adiciona acesso direto ao lançamento de tempo em cada WP vinculada ao chamado.

## Versão 0.16.2

- corrige o erro HTTP 500 apresentado depois da primeira gravação de ponto;
- normaliza os índices dos registros antes de formar os pares de entrada e saída;
- preserva integralmente as marcações que já foram salvas pela versão anterior;
- reduz o cálculo do saldo consolidado de centenas de consultas diárias para um conjunto fixo de consultas por período;
- mantém a ordenação cronológica das marcações antes do cálculo da jornada.

## Versão 0.16.1

- corrige o erro HTTP 500 ao abrir **Gerência > Horas e Ponto**, adequando os filtros de intervalo ao construtor de consultas do GLPI;
- remove a dependência da extensão PHP `intl` na apresentação do calendário;
- adiciona a aba **Horas e Ponto** ao cadastro de cada usuário;
- permite configurar jornada, localização e vínculo do usuário com o OpenProject;
- permite definir individualmente **Herdar do perfil**, **Permitir** ou **Negar** para cada permissão do módulo;
- garante que a decisão individual prevaleça sobre a permissão herdada do perfil.

## Versão 0.16.0

- adiciona o portal **Horas e Ponto** ao menu de Gerência;
- registra entradas de tempo diretamente nas Work Packages vinculadas aos chamados;
- consulta atividades de tempo do OpenProject e associa o lançamento ao usuário correspondente;
- mantém histórico local de sucessos e falhas no envio de horas;
- oferece calendário mensal de ponto com uma ou várias marcações por dia;
- calcula automaticamente períodos trabalhados, jornada esperada e saldo consolidado do banco de horas;
- permite que cada usuário configure entrada, saída, intervalo, tolerância e localização de sua jornada;
- trata marcações intermediárias e sinaliza dias com marcação sem par;
- registra ausências justificadas ou não justificadas, inclusive com anexos de até 15 MB;
- torna ausências justificadas neutras no banco e mantém o débito das não justificadas;
- administra feriados internacionais, nacionais, estaduais e municipais;
- permite marcar feriado trabalhado e transferir a folga para uma data de compensação;
- adiciona permissões por perfil e exceções individuais para visão, lançamento e administração;
- audita alterações de jornada, ponto, ausências e entradas de tempo.

## Versão 0.15.0

- reformula a Visão Gerencial com apresentação executiva inspirada em painéis analíticos;
- destaca KPIs de cobertura, documentação pendente, envelhecimento e sincronização;
- apresenta cobertura por Work Package em gráfico circular;
- apresenta classificações, clientes, idades, status, fases, projetos e tipos em gráficos proporcionais;
- preserva filtros, drill-down, exportações e tabela detalhada;
- oferece layout responsivo e compatível com os temas claro e escuro do GLPI.

## Versão 0.14.0

- templates Markdown configuráveis individualmente para cada tipo de Work Package disponibilizado pelo OpenProject;
- template inicial de User Story baseado no padrão corporativo informado;
- variáveis estruturadas do GLPI para ID, URL, título, abertura, cliente, sistema, classificação, requerente, contato, e-mail e motivo de WP adicional;
- bloqueio explícito das variáveis de descrição/conteúdo para impedir o envio do relato bruto do cliente à documentação da WP;
- criação bloqueada com mensagem objetiva quando o tipo escolhido ainda não possui template configurado.

## Versão 0.13.0

- adiciona total de melhorias e bugs ainda sem Work Package no OpenProject;
- adiciona totais não solucionados para bugs, melhorias e coletores;
- adiciona total de sugestões de melhoria;
- apresenta os cinco clientes com mais melhorias ou bugs abertos;
- permite abrir os chamados correspondentes diretamente pelos indicadores;
- inclui cliente e classificação na grade e nas exportações PDF e Excel;
- mantém contagem única por chamado mesmo quando há múltiplas WPs vinculadas.

## Versão 0.12.1

- substitui o formulário adicional por um botão junto da sincronização manual;
- abre a criação de outra Work Package em um modal;
- exige e valida o motivo da nova WP quando o chamado já possui vínculos;
- registra a justificativa na descrição da WP e nos detalhes da integração;
- identifica o número da Work Package em cada evento do histórico.

## Versão 0.12.0

- permite criar múltiplas Work Packages (User Stories e/ou Bugs) a partir do mesmo chamado;
- mantém vínculo, webhook, cache e histórico independentes por Work Package;
- exibe número, status, atribuído, responsável, abertura, projeto, prioridade e cliente antes do histórico da integração;
- sincroniza manualmente todas as Work Packages vinculadas ao chamado;

- reconhece automaticamente os campos corporativos **ServiceDesk** e **Link ServiceDesk**;
- mantém compatibilidade com **Ticket GLPI**, **URL do Ticket GLPI** e **URL do Ticket**;
- envia o número do chamado como inteiro quando o campo correspondente utiliza esse formato;
- preenche automaticamente o número e o link do chamado ao criar a Work Package.

## Versão 0.10.1

- preenche os modais de eventos antigos usando os dados atuais armazenados no vínculo da Work Package;
- consulta o OpenProject e atualiza o cache automaticamente quando o vínculo ainda não possui detalhes;
- preserva os snapshots próprios dos eventos novos, mantendo a informação correspondente ao momento da sincronização.

## Versão 0.10.0

- carrega dinamicamente, conforme projeto e tipo, os valores permitidos para **Atribuído para**, **Encarregado**, **Prioridade** e o campo customizado **Cliente**;
- descobre o campo **Cliente** pelo schema do formulário da API, sem exigir acesso administrativo aos campos customizados do OpenProject;
- valida novamente no servidor todos os valores selecionados antes da criação da Work Package;
- exibe o vínculo direto da Work Package no painel lateral do chamado, junto à **Fase Pública**;
- registra nas sincronizações os dados úteis da WP para consulta no histórico da integração;
- simplifica o histórico removendo a coluna de evento, substitui o resultado por um indicador visual com tooltip e apresenta os detalhes em modal.

## Versão 0.9.1

- corrige a identificação do responsável usando o nome gravado pelo histórico nativo do GLPI;
- remove do evento consolidado linhas técnicas redundantes geradas pela mesma alteração;
- resume as referências de auditoria em uma contagem, preservando os IDs nativos em uma dica de contexto.

## Versão 0.9.0

- adiciona o **Log do Chamado**, ativado opcionalmente nas configurações do plugin;
- adiciona permissão específica por perfil para visualizar a nova aba;
- apresenta datas em `dd/mm/aaaa hh:mm:ss` e eventos em ordem cronológica crescente;
- consolida alterações realizadas no mesmo segundo em um único evento legível;
- traduz alterações para o formato campo, valor anterior e valor novo;
- oculta atualizações técnicas redundantes quando o mesmo evento contém mudanças relevantes;
- oferece paginação com 25 registros por padrão e opções de 50, 100 e 200 registros;
- mantém íntegro e acessível o histórico nativo do GLPI para auditoria.

## Versão 0.8.1

- detecta automaticamente listas suspensas do plugin **Fields** aplicadas a chamados;
- carrega as classificações cadastradas no Fields sem exigir consultas diretas ao banco;
- permite relacionar cada classificação aos tipos de Work Package por caixas de seleção;
- preserva a configuração técnica manual como modo avançado de contingência;
- valida a tabela e as colunas escolhidas antes de salvar a configuração.

## Versão 0.8.0

- permite configurar os nomes exibidos para **Fase Pública**, **Evolução da Demanda** e **Visão Gerencial de Demandas**;
- inclui um ícone próprio no menu e no título da visão gerencial;
- permite obter a classificação de um campo do chamado ou de uma tabela customizada relacionada;
- configura os tipos de Work Package permitidos para cada valor de classificação pelo nome do tipo, sem IDs fixos do OpenProject;
- filtra a seleção de tipos no ticket e repete a validação no servidor antes da criação;
- bloqueia, por segurança, classificações configuradas que não possuam regra correspondente.

## Versão 0.7.0

- adiciona a **Visão Gerencial de Demandas** ao menu **Gerência** do GLPI;
- aplica escopo pelas entidades ativas e permissões próprias de visualização e exportação;
- apresenta KPIs de volume, vínculo com Work Package, idade e sincronização;
- apresenta distribuições por status do GLPI, status da WP, fase pública, projeto e tipo;
- permite drill-down dos cartões e indicadores até os chamados correspondentes;
- oferece filtros por período, idade, vínculo, status, fase pública, projeto, tipo e texto;
- exporta o resumo e a relação filtrada em PDF e Excel.

Plugin MVP para rastrear a evolução de solicitações entre tickets do GLPI 11 e Work Packages do OpenProject 17.

## Versão 0.6.6

- insere a **Fase Pública** somente no painel lateral do chamado, imediatamente antes de **Origem da requisição**;
- impede que o campo seja inserido no formulário de acompanhamento;
- concede, sem remover outros direitos, a permissão nativa mínima do GLPI para perfis autorizados visualizarem acompanhamentos públicos;
- repara automaticamente perfis configurados em versões anteriores durante a atualização.

## Versão 0.6.5

- corrige a localização dos campos-alvo no painel lateral do GLPI 11;
- insere a Fase Pública imediatamente antes de Origem da requisição usando a estrutura real do painel lateral;
- confirma no banco a visibilidade pública ou privada configurada para cada acompanhamento automático.

- insere a Fase Pública como campo bloqueado no painel principal do chamado;
- posiciona o campo exatamente entre Status e Origem da requisição usando os identificadores estáveis do formulário do GLPI 11.

## Versão 0.6.3

- converte explicitamente a máscara retornada por `Session::haveRight()` para booleano;
- torna idempotente o registro de direitos durante instalações e atualizações, evitando violações de unicidade em `glpi_profilerights`.

## Versão 0.6.2

- corrige o erro HTTP 500 ao abrir um chamado no GLPI 11, aceitando as duas assinaturas utilizadas pelo hook da seção ITIL;
- publica o JavaScript no diretório público esperado pelo roteamento de recursos dos plugins.

## Versão 0.6.1

- corrige o conflito de assinatura com `CommonDBTM::check()` que impedia a atualização para a matriz de permissões;
- mantém a migração idempotente, sem alterar vínculos, configurações ou histórico existentes.

## Versão 0.6.0

- adiciona uma matriz de permissões própria do plugin em **Administração > Perfis > Gestão de Demandas**;
- separa os direitos de visão pública, dados técnicos, histórico, criação de WP, sincronização e configuração;
- valida cada direito tanto na interface quanto nos endpoints do servidor;
- aplica ao perfil Cliente somente a visualização pública e ao perfil Requisitos os direitos operacionais;
- impede que permissões genéricas de alteração do chamado concedam acesso às ações do OpenProject.

## Versão 0.5.3

- identifica a audiência pela permissão efetiva no chamado, inclusive quando o perfil Cliente usa a interface central;
- limita a visão do cliente à fase e à atualização públicas, sem expor WP, status técnico, sincronização ou histórico;
- insere a fase pública clonando a linha completa de **Origem da requisição**, conforme a estrutura do formulário lateral do GLPI 11;
- preserva a exibição técnica completa para administradores e perfis internos com permissão de atualização.

## Versão 0.5.2

- usa o hook nativo `post_itil_info_section` do GLPI 11 como fonte da fase pública;
- exibe a fase pública tanto na interface central quanto na simplificada;
- localiza **Origem da requisição** por campo técnico ou pelo rótulo traduzido;
- mantém o endpoint autenticado como fallback para páginas renderizadas por AJAX.

## Versão 0.5.1

- corrige a criação de acompanhamentos automáticos em webhooks stateless;
- seleciona um usuário interno válido como autor do acompanhamento;
- executa a regra do status inicial imediatamente após criar a Work Package;
- carrega o campo **Fase pública** na visão simplificada por endpoint autenticado;
- insere o campo antes de **Origem da requisição** mesmo com a renderização AJAX do GLPI 11.

## Versão 0.5.0

- remove a configuração manual de IDs de projetos, tipos e campos personalizados;
- lista dinamicamente os projetos acessíveis ao usuário técnico;
- carrega os tipos de Work Package disponíveis no projeto selecionado;
- identifica automaticamente os campos corporativos `ServiceDesk` e `Link ServiceDesk`, preservando os nomes legados `Ticket GLPI`, `URL do Ticket GLPI` e `URL do Ticket`;
- permite ao administrador cadastrar as fases públicas;
- configura por status a mensagem padrão, o envio automático e a privacidade do acompanhamento;
- disponibiliza variáveis de ticket, requerente, status, fase, projeto e Work Package;
- apresenta a fase pública como campo bloqueado no formulário padrão do chamado para o cliente;
- adiciona ícone à aba **Evolução da Demanda**.

Variáveis disponíveis nas mensagens:

- `{{ticket.id}}`, `{{ticket.name}}` e `{{requester.name}}`;
- `{{status.previous}}`, `{{status.current}}`;
- `{{phase.previous}}`, `{{phase.current}}`;
- `{{work_package.id}}` e `{{project.name}}`.

## Permissões por perfil

Depois de instalar ou atualizar o plugin, acesse **Administração > Perfis**, abra o perfil desejado e selecione a aba **Gestão de Demandas**. Os direitos disponíveis são:

- visualizar a evolução pública da demanda;
- visualizar dados técnicos do OpenProject;
- visualizar o histórico da integração;
- criar e vincular Work Packages;
- executar sincronização manual;
- administrar as configurações do plugin.
- acessar a visão gerencial;
- exportar a visão gerencial em PDF e Excel.

## Versão 0.4.1

- adiciona os botões **Mostrar/Ocultar** e **Copiar** ao segredo do webhook;
- mantém o segredo mascarado por padrão;
- informa visualmente quando o segredo foi copiado.

## Versão 0.4.0

- endpoint stateless para webhooks do OpenProject;
- validação da assinatura `X-Op-Signature` com comparação resistente a temporização;
- sincronização automática por ID da Work Package;
- nova origem `webhook` no histórico da integração;
- teste de saúde do endpoint por GET;
- segredo compartilhado gerado automaticamente.

## Configuração do webhook

No OpenProject, cadastre um webhook ativo com:

- URL: `http://glpi/plugins/demandas/webhook.php`;
- segredo: o valor exibido na configuração do plugin;
- evento: Work package atualizada;
- projeto: Homologação — Gestão de Demandas.

O endereço de saúde acessível no navegador é `http://localhost:8180/plugins/demandas/webhook.php`.

## Versão 0.3.0

- carrega os status reais pela API do OpenProject;
- matriz administrativa de status técnico para fase pública;
- opção de manter a fase pública anterior;
- sincronização baseada primeiro no mapeamento configurado;
- regras padrão usadas como sugestão para status ainda não configurados.

## Versão 0.2.0

- sincronização manual da Work Package;
- tradução do status técnico para fase pública;
- histórico interno de sincronizações e falhas;
- registro da origem e do resultado de cada sincronização;
- preparação da camada de serviços usada futuramente pelo webhook.

## Versão 0.1.3

- utiliza diretamente o hostname interno `openproject` autorizado no Compose;
- remove cabeçalhos de proxy simulados da comunicação entre contêineres.

## Versão 0.1.2

- preserva o caminho `/api/v3` nas requisições ao OpenProject;
- envia o hostname externo configurado ao acessar o serviço pela rede interna do Docker;
- corrige `400 Bad Request: Invalid host_name configuration`.

## Versão 0.1.1

- remove a validação manual duplicada de CSRF dos endpoints POST;
- corrige o bloqueio ao salvar a configuração ou criar uma Work Package no GLPI 11.

## Primeiro incremento

- instalação e desinstalação pelo GLPI;
- configuração da conexão com o OpenProject;
- teste de conectividade;
- aba **Evolução da Demanda** no ticket;
- visão pública resumida e visão técnica interna;
- criação de User Story ou Bug no OpenProject;
- persistência do vínculo ticket ↔ Work Package.

## Instalação

1. mantenha a pasta com o nome `demandas` dentro de `plugins`;
2. acesse **Configuração > Plugins** no GLPI;
3. instale e ative **Gestão de Demandas**;
4. abra a configuração do plugin;
5. informe as URLs e o token registrado em `integration.env`;
6. execute **Salvar e testar conexão**.

A versão 0.36.0 foi validada em homologação e publicada para instalação em produção. Consulte o [roteiro consolidado desde 0.32.0](https://github.com/euzebioalves/glpi-gestao-demandas/blob/main/docs/RELEASE_0.36.0.md), incluindo MariaDB, migrações, backup da glpicrypt.key, conversores e restauração. Em atualizações, use Atualizar, sem desinstalar. A revisão documental posterior à publicação não altera o ZIP, a tag ou o checksum da 0.36.0.
