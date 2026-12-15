# 0.38.3 — vigências e documentação de Work Packages

Versão validada no ambiente local e publicação autorizada pelo usuário em 15/12/2026. Mantém GLPI 11.0.x, MariaDB e OpenProject 17.x. O controle de ponto permanece auxiliar, sem envio das marcações ao OpenProject.

## Documentação de Work Packages e Evolução da Demanda

Corrige perda de texto ao voltar do Markdown ao visual: o TinyMCE é reexibido antes de receber o HTML convertido, com sincronização do textarea de origem. O texto Markdown original é preservado enquanto a apresentação visual não for editada, inclusive após colorização de código. Durante conversões, edição e envio ficam bloqueados temporariamente; falhas mantêm o modo/texto atual e permitem repetir. Não há gravação automática nem cópia do conteúdo para armazenamento persistente do navegador. A proteção de saída com alterações não salvas permanece. O popup de código usa `occurrencesHighlight: off` para evitar o cancelamento pendente do realce de ocorrências ao fechar rapidamente o Monaco fornecido pelo GLPI; coloração de sintaxe e seleção de linguagem continuam. Não há filtro global de exceções nem supressão de erros no teste. Referência técnica da biblioteca: [Monaco #4702](https://github.com/microsoft/monaco-editor/issues/4702). O teste inclui três aberturas/fechamentos rápidos do popup e registra a stack completa em caso de erro.

A aba **Evolução da Demanda** fica logo abaixo de **Chamado**, antes de **Estatísticas** quando essa aba estiver disponível. O ajuste de apresentação move os links nativos já autorizados e sincroniza ordem/índices do seletor móvel, preservando seleção, eventos e identificadores. Não altera o núcleo do GLPI nem concede acesso a abas ausentes.

Criação organizada em Identificação, Responsáveis e configurações, e Documentação. WPs vinculadas têm tabela compacta de cinco colunas, ações agrupadas e metadados secundários expansíveis. Histórico de integração começa recolhido e pode ser aberto. Ajuda longa do editor recolhida e modo atual identificado. Todos os campos, ações e verificações de acesso anteriores permanecem; sem alteração de vínculos, dados ou direitos.

Validação do complemento em 15/12/2026: `tests/documentation.cjs` reproduziu a perda antes da correção e passou após o ajuste. Cobertura: texto longo/acentuação, três alternâncias sem editar a prévia, complemento visual, falha de conversão com repetição, persistência do texto salvo, criação em Markdown, código, tabela, imagem redimensionada, anexos, relação com repetição segura, conflito remoto, 401/403/503, CSRF e perfis. Captura da criação em `dist/documentation-create-1366.png`; capturas adicionais ficam no diretório temporário local, sem publicação automática.

A regressão geral foi executada em etapas: `dist/documentation-evolution-quality.log` cobre regras estáticas, instalação/atualização, conteúdo/rede, perfis, indicadores e operações; uma colisão de portas entre mocks interrompeu a etapa de desempenho. Após separar a API de documentação em **8392** (desempenho continua em 8397), a retomada em `dist/documentation-evolution-quality-resumed.log` aprovou desempenho, ponto/vigências, documentação e pacote. O runner passou a incluir o teste de documentação e iniciar seu mock em 8392. Ambos os logs são evidências locais não versionadas; o log inicial interrompido não representa aprovação isoladamente. Nenhum teste mutável foi executado na homologação compartilhada.

## Regras confirmadas pelo usuário

- Preservar os saldos históricos: bloquear alterações de jornada que afetariam dias já registrados. Sem recálculo automático de ponto/ausência.
- Excluir marcações somente quando a jornada correspondente à data do ponto for a vigência ativa hoje, inclusive para manutenção administrativa. Permissões e escopo de entidades permanecem os atuais.
- Permitir gerenciar a vigência anterior, desativar a atual, reativar a anterior, ajustar as datas e remover a mais nova, preservando o histórico.
- Data de fim é inclusiva. Uma vigência encerrada não pode autorizar novos registros após o término.

## Uso

Em **Gerência > Horas e Ponto**, abrir **Gerenciar vigências**. O mesmo acesso existe na aba Horas e Ponto do cadastro do usuário para quem já pode administrar esse alvo.

A página apresenta uma tabela com status, início/fim, jornada, dias/carga semanal, motivo/autoria e coluna **Ações**. Os botões **Editar**, **Ativar / reativar**, **Desativar**, **Remover** ou **Restaurar** abrem um modal da vigência, com motivo obrigatório e confirmação explícita. A tabela tem rolagem horizontal em telas pequenas; os modais têm rolagem interna e rodapé acessível. Não há gravação ao abrir ou fechar o modal.

Cada vigência permite **Salvar alterações**, **Ativar / reativar** e **Desativar**. **Remover vigência** fica disponível apenas na mais nova, excluindo a configuração anterior importada. O motivo é obrigatório. Vigências removidas continuam no histórico e podem ser restauradas por Ativar; as marcações não são apagadas por essas operações.

Para retomar a jornada anterior, desativar a conflitante e ajustar o término da anterior antes de ativá-la. Ativar uma jornada cujo fim já passou não a torna vigente hoje. A tabela a identifica como **Encerrada**, distinguindo de **Desativada**. O modal avisa sobre término passado/início futuro e oferece **Retomar sem data de fim** para limpar explicitamente o término no formulário, sem gravação até confirmar. A mensagem após ativação também informa quando o período escolhido não cobre hoje. Não há extensão automática nem alteração dos parâmetros da jornada; as proteções de fatos e sobreposição permanecem. Períodos habilitados sobrepostos são recusados. A reativação ou edição da configuração anterior pelo gerenciador confirma explicitamente a jornada escolhida para a transição de 14/12; salvar somente metadados em Minha jornada continua sem desbloquear o ponto.

Se a mais nova começou em 15/12 por engano, pode-se corrigir o início para 14/12 quando não houver fatos que seriam afetados. Quando os períodos eram contíguos, o fim da anterior é ajustado junto, com auditoria. Marcações posteriores já existentes permanecem intactas se continuarem com a mesma jornada. A configuração anterior mantém o início original desconhecido: esse dado não é substituído por uma data fictícia.

Alterar os parâmetros de uma jornada com registros no seu período é bloqueado mesmo se ela estiver desativada. Antes de qualquer outra mutação, o servidor compara a jornada aplicável de todos os dias do colaborador com marcação ou ausência, incluindo registros futuros; mudanças de parâmetros nesses dias são recusadas. Dias sem ponto/ausência permanecem neutros. Não há exclusão automática para liberar uma edição.

O botão **Salvar alterações** no modal do dia permanece habilitado para quem pode manter o próprio ponto/alvo, inclusive após remover a última linha ou ao reabrir um dia vazio. Isso não libera novos registros fora da vigência. Lixeiras de marcações de jornadas que não são vigentes hoje ficam desabilitadas; POST direto repete a validação. A remoção de ausências segue sua autorização própria anterior.

Ao abrir Novo registro enquanto outro mês está selecionado, o modal carrega os dados reais de hoje, evitando tratar como vazio um dia que já possui marcações.

## Dados, autorização e auditoria

Migração aditiva em `schedule_versions`: fim explícito, habilitação, remoção lógica, confirmação da transição, marcador de inicialização, data/ator da alteração. Os fins antes derivados da próxima vigência são materializados uma única vez. Migração repetível; não regrava parâmetros antigos, marcações, ausências, saldo-base, tokens ou direitos. Não há exclusão física de vigências.

Gerenciamento compartilha lock de ponto por colaborador, transação e auditoria com antes/depois de todo o conjunto de vigências. Falha na auditoria reverte a operação. Formulários antigos são recusados por revisão do registro. Autoria/data originais são preservadas; motivo e ator das alterações ficam auditados. Endpoints verificam sessão, permissão própria/administrativa e entidade, com CSRF nativo do GLPI.

## Homologação e atualização

Testes mutáveis exclusivos do Docker descartável 8386. Casos em `schedule-start.php`, `schedule-management.php` e `schedule-management.cjs`, integrados ao runner de qualidade. Cobrem correção 15 -> 14, conservação de fatos/saldos, ativar/desativar/remover/restaurar, limites de término, sobreposição, revisão obsoleta, rollback de auditoria, perfil próprio sem administração, gestão administrativa, cliente/fora do escopo/CSRF e temas claro/escuro 390/1366.

Validação técnica concluída em 15/12/2026: `python scripts/quality/run.py --integration` aprovado, incluindo instalação limpa, atualização repetida, regressões de integração e os novos testes de vigências. Homologação em `http://localhost:8180` atualizada e ativa em 0.38.3. Comparação antes/depois confirmou os dados originais das 20 tabelas do plugin, os períodos efetivos existentes e os direitos de perfil preservados. Nenhuma jornada ou marcação real da homologação foi alterada para os testes.

Backups privados anteriores à atualização ficam exclusivamente nos containers: banco em `/tmp/before-schedule-manager-0383.sql` no serviço de banco e configuração/chave em `/tmp/before-schedule-manager-0383-config.tar.gz` no GLPI. Evidências locais em `dist/schedule-management-quality.log` e `dist/schedule-manager-hml-before.json` / `dist/schedule-manager-hml-after.json`, fora do versionamento. Esses backups temporários não substituem o backup da infraestrutura para produção.

Revisão da tabela validada em 15/12/2026: teste de interface `schedule-management.cjs` aprovado usando os botões das linhas e os novos modais, incluindo edição, ativação/desativação/remoção, acesso próprio/administrativo, recusas de cliente/fora do escopo e CSRF. Sintaxe PHP/JavaScript, verificação de segredos/pacote e `git diff --check` aprovados. Capturas locais da tabela em `dist/schedule-grid-{light,dark}-{390,1366}.png` e dos modais em `dist/schedule-manager-{light,dark}-{390,1366}.png`. Revisão exclusivamente visual, sem nova migração ou alteração de regras. Complemento de reativação aprovado em `dist/schedule-reactivation-ui.log`: manter o término passado não cria jornada vigente hoje; aviso exibido; opção explícita limpa o fim e a confirmação reativa a anterior sem alterar fatos. A suíte mantém testes de permissões, CSRF e limites de datas.

Homologar também com dados próprios, especialmente o fluxo de reativar a jornada anterior para poder excluir seus lançamentos. Se a troca afetaria dias registrados, o bloqueio é intencional conforme a decisão confirmada; revisar com o responsável pelo ponto sem forçar SQL.

Antes de atualizar produção, fazer backup do banco, documentos, plugin e configuração incluindo `glpicrypt.key`. Usar Atualizar, nunca desinstalar. Não modificar versões já publicadas ou seus ZIPs. Roteiro acumulado: [0.38.0](RELEASE_0.38.0.md); correções anteriores: [0.38.1](RELEASE_0.38.1.md) e [0.38.2](RELEASE_0.38.2.md). Validação humana concluída; publicação autorizada em 15/12/2026.


## Instalação e atualização em produção — 0.32.0 a 0.38.2 para 0.38.3

Requisitos mantidos: GLPI 11.0.x, MariaDB da instalação atual e OpenProject 17.x. Não há novas dependências. O controle de ponto continua auxiliar. Para os cuidados acumulados desde 0.32.0 (criptografia, conversores opcionais, webhook e operações pendentes), consulte também [0.38.0](RELEASE_0.38.0.md) e [0.36.0](RELEASE_0.36.0.md).

1. Em janela de manutenção, impedir novos lançamentos durante a troca e fazer backup consistente do banco, documentos/anexos, pasta atual do plugin e configuração do GLPI, **incluindo a chave `glpicrypt.key`**. Guardar esses backups fora da pasta pública e verificar que podem ser restaurados. Não substituir/regenerar a chave; ela é necessária para ler as credenciais criptografadas.
2. Baixar desta release `demandas-0.38.3.zip` e `demandas-0.38.3.sha256`, mantendo os nomes dos arquivos na mesma pasta. Conferir o checksum antes de extrair:

   ```bash
   sha256sum -c demandas-0.38.3.sha256
   ```

3. Extrair o ZIP em uma pasta temporária. O pacote contém uma única pasta `demandas/`. Substituir a pasta de código **efetivamente carregada** pelo GLPI (`plugins/demandas` ou `marketplace/demandas`), preservando proprietário/permissões do serviço PHP. Manter o backup fora dessas duas pastas, evitar cópias ativas duplicadas e `demandas/demandas`. Não desinstalar o plugin, apagar tabelas, limpar volumes ou alterar a versão diretamente no banco.
4. Se o serviço PHP mantiver código antigo em OPcache, renovar o cache/reiniciar o serviço PHP que atende o site conforme o procedimento da infraestrutura. Limpar OPcache pelo PHP CLI não garante a limpeza do processo que atende o navegador. O ZIP preserva timestamps UTC do commit; cache sem validação de timestamps pode exigir reinício mesmo assim.
5. Em **Configurar > Plugins**, executar **Atualizar** e ativar o plugin, se necessário. A migração adiciona fim/estado/remoção lógica/auditoria às vigências e materializa os períodos existentes uma única vez. Não muda marcações, ausências, saldos-base, tokens ou direitos. Se o botão não aparecer, na raiz correta do GLPI, como usuário do serviço PHP, usar o mecanismo nativo:

   ```bash
   php bin/console plugin:install --force --no-interaction --username='LOGIN_ADMIN_GLPI' demandas
   php bin/console plugin:activate --no-interaction demandas
   ```

   Substituir `LOGIN_ADMIN_GLPI` por um administrador existente. Executar ativação somente se a atualização terminar sem erros. Esses comandos atualizam sem desinstalar. Se a versão ainda divergir, conferir a instância, pasta carregada e cache antes de liberar o acesso.
6. Confirmar **0.38.3** no painel do GLPI e no plugin. Conferir os logs PHP/SQL da aplicação. Reabrir a sessão se o menu estiver desatualizado. Após salvar/copiar qualquer rascunho aberto, atualizar o navegador com Ctrl+F5 para carregar os novos scripts.
7. Conferir com um usuário autorizado e um administrador: vigência ativa, períodos anteriores, total mensal/acumulado, marcações/ausências e escopo de colaboradores. Não criar, excluir ou recalcular dados reais apenas para testar. A exclusão de ponto agora exige que a jornada da data seja a vigente hoje; uma jornada **Encerrada** precisa ter o fim ajustado explicitamente para cobrir hoje, sujeito à proteção dos saldos. Desativar ou remover outra jornada não estende a anterior automaticamente.
8. Em um chamado de teste autorizado, conferir a ordem Chamado → Evolução da Demanda → Estatísticas (quando disponível), lista compacta/histórico e alternância Markdown → visual → Markdown. Alternar não salva no OpenProject; verificar o conteúdo e salvar explicitamente na WP de teste. Conferir que perfis sem direitos continuam sem acesso e que vínculos existentes permanecem íntegros. Liberar o uso após essas conferências.

### Se a atualização falhar

Manter a janela de manutenção, guardar os logs e não desinstalar ou forçar SQL. A restauração deve recuperar o conjunto consistente de banco, documentos, configuração/chave e código do backup. Trocar somente o ZIP por uma versão antiga não é um rollback completo: versões antigas não interpretam os novos estados e limites explícitos de vigência. Não sobrescrever lançamentos feitos após o backup; combinar a recuperação com o responsável pela infraestrutura antes de restaurar.
