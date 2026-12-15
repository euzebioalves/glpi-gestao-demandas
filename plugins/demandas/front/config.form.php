<?php

declare(strict_types=1);

use GlpiPlugin\Demandas\Config as DemandasConfig;
use GlpiPlugin\Demandas\OpenProjectClient;
use GlpiPlugin\Demandas\StatusMapper;
use GlpiPlugin\Demandas\Profile as DemandasProfile;
use GlpiPlugin\Demandas\ClassificationPolicy;
use GlpiPlugin\Demandas\FieldsClassificationProvider;
use GlpiPlugin\Demandas\WorkPackageTemplate;
use GlpiPlugin\Demandas\PluginUpdateService;

Session::checkLoginUser();
$canManageConfiguration = DemandasConfig::canManageConfiguration();
$currentUserId = (int) Session::getLoginUserID();
$administrativeTabs = ['automation', 'classification', 'templates', 'tutorial'];
$isPersonalAction = isset($_POST['save_personal_token']) || isset($_POST['test_personal_token']);
$isUpdateCheckAction = isset($_POST['check_plugin_update']);
// A negativa deve ocorrer antes do tratamento de erros e de qualquer escrita.
if (!$canManageConfiguration && (
    in_array((string) ($_GET['tab'] ?? ''), $administrativeTabs, true)
    || ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isPersonalAction)
)) {
    throw new Glpi\Exception\Http\AccessDeniedHttpException();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isUpdateCheckAction) {
        try {
            $status = PluginUpdateService::refresh();
            $message = $status['available']
                ? 'Atualização disponível: versão ' . $status['latest_version'] . '. Use o atualizador externo controlado para aplicá-la.'
                : 'A instalação já está na versão mais recente publicada, ou não há release mais nova disponível.';
            Session::addMessageAfterRedirect($message, true, INFO);
        } catch (Throwable) {
            Session::addMessageAfterRedirect('Não foi possível consultar o repositório oficial agora. Tente novamente mais tarde.', true, ERROR);
        }
        Html::redirect('/plugins/demandas/front/config.form.php?tab=automation');
    }
    try {
        if ($isPersonalAction) {
            DemandasConfig::savePersonalToken($currentUserId, (string) ($_POST['personal_openproject_api_token'] ?? ''));
            if (isset($_POST['test_personal_token'])) {
                OpenProjectClient::forCurrentUser()->testConnection();
                Session::addMessageAfterRedirect('Seu token foi salvo e a conexão com o OpenProject foi validada.', true, INFO);
            } else {
                Session::addMessageAfterRedirect('Seu token de acesso ao OpenProject foi salvo.', true, INFO);
            }
            Html::redirect('/plugins/demandas/front/config.form.php?tab=my-access');
        }

        $input = $_POST;
        $input['ticket_log_enabled'] = isset($_POST['ticket_log_enabled']) ? '1' : '0';
        $input['plugin_update_check_enabled'] = isset($_POST['plugin_update_check_enabled']) ? '1' : '0';
        $phases = [];
        foreach ((array) ($_POST['public_phases'] ?? []) as $index => $phaseInput) {
            $name = trim((string) ($phaseInput['name'] ?? ''));
            if ($name === '') continue;
            $id = trim((string) ($phaseInput['id'] ?? ''));
            if ($id === '') $id = 'phase_' . substr(hash('sha256', $name . ':' . $index), 0, 12);
            $phases[] = ['id' => preg_replace('/[^a-zA-Z0-9_-]/', '_', $id), 'name' => $name];
        }
        if ($phases === []) {
            throw new RuntimeException('Cadastre pelo menos uma fase pública.');
        }
        $phaseIds = array_column($phases, 'id');
        $input['public_phases_json'] = json_encode($phases, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $rules = [];
        if (array_key_exists('status_mapping', $_POST) && is_array($_POST['status_mapping'])) {
            $mapping = [];
            foreach ($_POST['status_mapping'] as $statusId => $phase) {
                $statusId = (int) $statusId;
                $phase = trim((string) $phase);
                if ($statusId > 0 && ($phase === '' || in_array($phase, $phaseIds, true))) {
                    $mapping[(string) $statusId] = $phase;
                    $rules[(string) $statusId] = [
                        'message' => trim((string) ($_POST['status_message'][$statusId] ?? '')),
                        'auto_followup' => isset($_POST['status_auto_followup'][$statusId]),
                        'private_followup' => isset($_POST['status_private_followup'][$statusId]),
                    ];
                }
            }
            $input['status_mapping_json'] = json_encode($mapping, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $input['status_rules_json'] = json_encode($rules, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        $sourceMode = (string) ($_POST['classification_mode'] ?? 'none');
        $source = ['mode' => in_array($sourceMode, ['none', 'fields_plugin', 'ticket_field', 'related_table'], true) ? $sourceMode : 'none'];
        if ($source['mode'] === 'ticket_field') {
            $source['field'] = trim((string) ($_POST['classification_ticket_field'] ?? ''));
        } elseif ($source['mode'] === 'fields_plugin') {
            $source['field_id'] = (int) ($_POST['classification_fields_plugin_field_id'] ?? 0);
        } elseif ($source['mode'] === 'related_table') {
            $source += [
                'table' => trim((string) ($_POST['classification_table'] ?? '')),
                'ticket_key' => trim((string) ($_POST['classification_ticket_key'] ?? 'tickets_id')),
                'value_field' => trim((string) ($_POST['classification_value_field'] ?? '')),
                'itemtype_field' => trim((string) ($_POST['classification_itemtype_field'] ?? '')),
            ];
        }
        ClassificationPolicy::validateSource($source);
        $input['classification_source_json'] = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $classificationRules = [];
        foreach ((array) ($_POST['classification_rules'] ?? []) as $ruleInput) {
            $value = trim((string) ($ruleInput['value'] ?? ''));
            if ($value === '') continue;
            $rawTypes = $ruleInput['allowed_type_names'] ?? ($ruleInput['allowed_types'] ?? '');
            $typeNames = is_array($rawTypes)
                ? $rawTypes
                : (preg_split('/[,;\r\n]+/', (string) $rawTypes) ?: []);
            $classificationRules[] = [
                'value' => $value,
                'label' => trim((string) ($ruleInput['label'] ?? '')) ?: $value,
                'allowed_type_names' => array_values(array_unique(array_filter(array_map('trim', $typeNames)))),
            ];
        }
        $input['classification_rules_json'] = json_encode($classificationRules, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (array_key_exists('work_package_templates', $_POST)) {
            $workPackageTemplates = [];
            foreach ((array) $_POST['work_package_templates'] as $typeName => $template) {
                $typeName = trim((string) $typeName);
                $template = str_replace(["\r\n", "\r"], "\n", (string) $template);
                if ($typeName === '' || trim($template) === '') continue;
                if (mb_strlen($template) > 50000) {
                    throw new RuntimeException('Cada template de Work Package deve possuir no máximo 50.000 caracteres.');
                }
                $workPackageTemplates[$typeName] = $template;
            }
            $input['work_package_templates_json'] = json_encode($workPackageTemplates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        DemandasConfig::save($input);
        if (isset($_POST['test_connection'])) {
            OpenProjectClient::forAutomation()->testConnection();
            Session::addMessageAfterRedirect(
                'Conexão automática realizada com sucesso. As ações manuais usarão o token pessoal de cada usuário.',
                true,
                INFO
            );
        } else {
            Session::addMessageAfterRedirect('Configuração salva.', true, INFO);
        }
    } catch (Throwable $exception) {
        Session::addMessageAfterRedirect(\GlpiPlugin\Demandas\IntegrationSecurity::html($exception), true, ERROR);
    }

    if ($isPersonalAction) {
        Html::redirect('/plugins/demandas/front/config.form.php?tab=my-access');
    }
    $redirectTab = (string) ($_GET['tab'] ?? 'automation');
    if (!in_array($redirectTab, ['automation', 'classification', 'templates'], true)) {
        $redirectTab = 'automation';
    }
    Html::redirect('/plugins/demandas/front/config.form.php?tab=' . rawurlencode($redirectTab));
}

$config = $canManageConfiguration ? DemandasConfig::all() : [];
$updateStatus = $canManageConfiguration ? PluginUpdateService::status() : [];
if ($canManageConfiguration) {
    $config['webhook_secret'] = DemandasConfig::webhookSecret();
}
$statuses = [];
$statusLoadError = null;
if ($canManageConfiguration && DemandasConfig::isAutomationReady()) {
    try {
        $statuses = OpenProjectClient::forAutomation()->getStatuses();
    } catch (Throwable $exception) {
        $statusLoadError = \GlpiPlugin\Demandas\IntegrationSecurity::message($exception);
    }
}
$configuredMapping = StatusMapper::configuredMapping();
$configuredRules = StatusMapper::configuredRules();
$publicPhases = StatusMapper::phases();
$classificationSource = ClassificationPolicy::source();
$classificationRules = ClassificationPolicy::rules();
$fieldsPluginFields = FieldsClassificationProvider::fields();
$fieldsPluginOptions = [];
foreach (array_keys($fieldsPluginFields) as $fieldId) {
    try {
        $fieldsPluginOptions[(string) $fieldId] = FieldsClassificationProvider::options((int) $fieldId);
    } catch (Throwable) {
        $fieldsPluginOptions[(string) $fieldId] = [];
    }
}
$typeNames = [];
if ($canManageConfiguration && DemandasConfig::isAutomationReady()) {
    try {
        foreach (OpenProjectClient::forAutomation()->getTypes() as $type) {
            $name = trim((string) ($type['name'] ?? ''));
            if ($name !== '') $typeNames[$name] = $name;
        }
        ksort($typeNames, SORT_NATURAL | SORT_FLAG_CASE);
    } catch (Throwable) {
        // A configuração continua disponível mesmo se o OpenProject estiver temporariamente indisponível.
    }
}
$workPackageTemplates = WorkPackageTemplate::templates();

Html::header('Gestão de Demandas', $_SERVER['PHP_SELF'], 'config', 'plugins');

function demandasField(string $name, string $label, array $config, string $type = 'text'): void
{
    $value = htmlspecialchars((string) ($config[$name] ?? ''), ENT_QUOTES);
    echo "<div class='col-md-6'><label class='form-label' for='{$name}'>{$label}</label>";
    echo "<input class='form-control' id='{$name}' name='{$name}' type='{$type}' value='{$value}'></div>";
}

function demandasTabPaneAttributes(string $id, bool $isActive): string
{
    return " id='{$id}' class='tab-pane' role='tabpanel' style='display: " . ($isActive ? 'block' : 'none') . "'";
}

function demandasRenderConfigurationTutorial(): void
{
    echo <<<'HTML'
<div class="card">
  <div class="card-header"><h3 class="card-title">Tutorial de configuração</h3></div>
  <div class="card-body">
    <div class="alert alert-info">
      <strong>Quem configura:</strong> o perfil ativo com a permissão <strong>Administrar as configurações do plugin</strong>, independentemente do nome. O token automático é exclusivo da automação; cada pessoa que cria ou sincroniza Work Packages manualmente configura o próprio token na aba <strong>Meu acesso ao OpenProject</strong>.
    </div>
    <div class="row g-4">
      <div class="col-lg-7">
        <h3 class="h4">Configuração inicial</h3>
        <ol class="mb-0">
          <li class="mb-3"><strong>Prepare o usuário técnico no OpenProject.</strong> Crie um usuário de serviço com as permissões mínimas necessárias para consultar e atualizar Work Packages. Gere o token dele e não use uma conta pessoal ou a conta <code>admin</code>.</li>
          <li class="mb-3"><strong>Conecte o plugin.</strong> Na aba <strong>Integração e automação</strong>, informe a URL interna da API, a URL externa de navegação, a URL externa do GLPI e o token automático do bot. Clique em <strong>Salvar e testar conexão</strong>.</li>
          <li class="mb-3"><strong>Defina a comunicação com o cliente.</strong> Cadastre as fases públicas e, no <strong>De/Para de status</strong>, escolha a fase, a mensagem padrão, o envio automático e a privacidade para cada status técnico do OpenProject.</li>
          <li class="mb-3"><strong>Configure o webhook.</strong> No OpenProject, crie o webhook para <em>Work package atualizada</em>, usando a URL interna exibida nesta tela e o mesmo segredo de assinatura. Restrinja-o ao projeto necessário.</li>
          <li class="mb-3"><strong>Revise a classificação.</strong> Na aba <strong>Classificação</strong>, escolha a origem e libere os tipos de Work Package para cada classificação. Uma classificação sem regra não poderá criar WP.</li>
          <li class="mb-3"><strong>Conceda o monitoramento somente a perfis técnicos.</strong> Em <strong>Administração &gt; Perfis &gt; Gestão de Demandas</strong>, marque <strong>Visualizar dados técnicos do OpenProject</strong> para cada perfil que poderá usar <strong>Gerência &gt; Monitoramento de Work Packages</strong>, ver os alertas e abrir links de WPs. Cada pessoa autorizada configura o token pessoal em <strong>Minhas configurações &gt; OpenProject</strong>. A consulta é somente de leitura e encontra User Stories, Épicos e Bugs abertos sob sua responsabilidade. Perfis sem esse direito, inclusive os de cliente com apenas visão pública, não recebem o menu, alertas nem dados de WPs. Para consultar o consolidado, conceda também <strong>Acessar a visão gerencial</strong>.</li>
          <li class="mb-3"><strong>Consulte e exporte a listagem de WPs.</strong> Escolha 25, 50, 100 ou 200 itens por página e aplique os filtros. Os botões PDF e Excel exportam todos os resultados filtrados da última consulta. Cada pessoa exporta sua própria listagem; para exportar o consolidado, o perfil precisa de <strong>Acessar a visão gerencial</strong> e <strong>Exportar a visão gerencial em PDF e Excel</strong>.</li>
          <li class="mb-3"><strong>Configure e opere as pendências de integração.</strong> Na aba <strong>Integração e automação</strong>, informe os status iniciais e os prazos de alerta. Em <strong>Administração &gt; Perfis &gt; Gestão de Demandas</strong>, conceda <strong>Visualizar pendências operacionais da integração</strong> a quem fará a conferência e <strong>Executar e tratar pendências operacionais da integração</strong> somente a quem poderá executar a verificação e reconhecer, ignorar temporariamente ou reabrir itens. Os dois direitos também exigem <strong>Visualizar dados técnicos do OpenProject</strong>.</li>
          <li class="mb-3"><strong>Controle o preparo de contexto para IA externa.</strong> Em <strong>Administração &gt; Perfis &gt; Gestão de Demandas</strong>, conceda <strong>Preparar contexto de chamado e WP para IA externa</strong> somente a quem pode revisar e compartilhar esses dados. Na listagem de WPs, a pessoa seleciona os campos e anexos que deseja incluir; a extração ocorre localmente e o plugin não envia conteúdo a nenhuma IA. Antes de copiar o texto, o usuário confirma que possui autorização para compartilhá-lo.</li>
          <li class="mb-3"><strong>Concilie os vínculos antigos.</strong> Na Visão Gerencial, use <strong>Conciliar Work Packages existentes</strong>. O campo Fields <strong>Atividade DevOps</strong> deve conter a URL completa da WP na URL externa configurada. Conceda <strong>Visualizar dados técnicos do OpenProject</strong> e <strong>Criar e vincular Work Packages</strong> aos responsáveis, que também precisam poder ler e alterar o chamado. Com token pessoal, confira e confirme até cinco referências por vez. A operação registra o vínculo local sem criar WPs nem publicar fases ou acompanhamentos. Em situações com múltiplos chamados por WP ou múltiplas WPs por chamado, use <strong>Detalhes</strong> para conferir as referências. Um perfil com <strong>Resolver conflitos de conciliação de Work Packages</strong> pode selecionar cada referência e informar uma justificativa de 10 a 2.000 caracteres para adicionar o vínculo preservando os anteriores. A justificativa fica no histórico do chamado. A transferência local permanece disponível apenas para um vínculo único sem tempo, fase ou acompanhamento público, com autorização nos dois chamados. Quando a conciliação é iniciada na aba do chamado, a confirmação retorna à <strong>Evolução da Demanda</strong> daquele chamado. O painel abre em <strong>Abertos</strong>; escolha <strong>Todos</strong> para incluir solucionados e fechados.</li>
          <li class="mb-3"><strong>Planeje as atualizações.</strong> Em <strong>Integração e automação</strong>, mantenha a verificação diária de release habilitada e confira a versão disponível. O navegador nunca baixa ou instala código. Durante uma janela de manutenção, um administrador executa o atualizador externo controlado, que valida o ZIP oficial, preserva a pasta anterior e depois exige o clique em <strong>Atualizar</strong> no GLPI.</li>
          <li class="mb-3"><strong>Preencha os templates.</strong> Na aba <strong>Templates</strong>, cadastre o Markdown de cada tipo de WP que poderá ser criado. O plugin bloqueia a criação quando o tipo não possui template.</li>
          <li class="mb-3"><strong>Oriente os operadores.</strong> Cada usuário que cria, sincroniza ou lança tempo manualmente deve abrir <strong>Minhas configurações &gt; OpenProject</strong> e informar o próprio token da instância configurada. Em <strong>Entradas de Tempo &gt; Nova entrada</strong>, selecione <strong>Relacionada ao GLPI</strong> para uma WP vinculada a chamado ou <strong>Outra WP do OpenProject</strong> para pesquisar por ID ou título. A segunda opção não cria vínculo com chamado. Selecione a atividade, informe o período e salve no GLPI; sincronize quando desejar.</li>
          <li><strong>Configure os dias sem expediente.</strong> Em <strong>Gerência &gt; Horas e Ponto &gt; Administração do ponto</strong>, quem possui a permissão Administrar feriados e compensações cadastra feriados e dias não úteis. Eles são neutros e não geram crédito ou débito no banco de horas.</li>
        </ol>
      </div>
      <div class="col-lg-5">
        <div class="border rounded p-3 h-100">
          <h3 class="h4">Roteiro visual</h3>
          <p class="text-muted small">Siga as abas da esquerda para a direita. Elas foram organizadas para evitar rolagem entre configurações não relacionadas.</p>
          <div class="d-flex flex-column gap-2">
            <div class="p-2 border rounded"><strong>1. Integração e automação</strong><br><span class="text-muted small">URLs, token do bot, fases, webhook e status.</span></div>
            <div class="text-center text-muted"><i class="ti ti-arrow-down"></i></div>
            <div class="p-2 border rounded"><strong>2. Classificação</strong><br><span class="text-muted small">Origem e tipos permitidos por classificação.</span></div>
            <div class="text-center text-muted"><i class="ti ti-arrow-down"></i></div>
            <div class="p-2 border rounded"><strong>3. Templates</strong><br><span class="text-muted small">Descrição Markdown obrigatória por tipo de WP.</span></div>
            <div class="text-center text-muted"><i class="ti ti-arrow-down"></i></div>
            <div class="p-2 border rounded"><strong>4. Minhas configurações &gt; OpenProject</strong><br><span class="text-muted small">Token individual de quem executa ações manuais.</span></div>
            <div class="text-center text-muted"><i class="ti ti-arrow-down"></i></div>
            <div class="p-2 border rounded"><strong>5. Administração do ponto</strong><br><span class="text-muted small">Feriados e dias não úteis, com a permissão Administrar feriados e compensações.</span></div>
            <div class="text-center text-muted"><i class="ti ti-arrow-down"></i></div>
            <div class="p-2 border rounded"><strong>6. Pendências de Integração</strong><br><span class="text-muted small">Diagnóstico local, permissões específicas e histórico de tratativas.</span></div>
          </div>
        </div>
      </div>
    </div>
    <hr class="my-4">
    <h3 class="h4">Salvar configurações</h3>
    <p>Use os botões no início de Integração e automação, Classificação ou Templates. Eles salvam as três abas juntas. A troca de abas mantém os campos preenchidos sem recarregar a página; alterações só são gravadas ao salvar. O token de Meu acesso ao OpenProject é salvo separadamente. Antes de sair ou recarregar, salve suas alterações.</p>
    <h3 class="h4">Permissões administrativas</h3>
    <p><strong>Horas e ponto:</strong> telas e endpoints exigem acesso ao portal e a permissão específica da ação. Alterações próprias de jornada e ponto exigem visualizar/registrar o próprio ponto; para outro usuário, administrar jornadas, marcações e ausências. Consultas de colegas exigem visualizar o ponto de outros usuários. O usuário-alvo deve existir e pertencer às entidades ativas, incluindo associações recursivas. Exceções individuais aceitam somente os oito direitos de horas/ponto e as decisões Herdar, Permitir ou Negar; alterações são auditadas com autor e valores anterior/novo. Direitos já cadastrados não são regravados pela atualização.</p>
    <p><strong>Pendências de integração:</strong> uma verificação só resolve automaticamente ocorrências de chamados efetivamente avaliados e acessíveis ao operador. Chamados inacessíveis, excluídos ou fora do escopo são preservados. Se a avaliação falhar, nenhuma resolução automática é realizada; revise a configuração indicada e execute novamente.</p>
    <p>A aba <strong>Gestão de Demandas</strong> nos perfis tem um ícone de escudo e organiza os direitos por módulo. Use os atalhos de grupos e abra <strong>Ajuda</strong> ao lado de cada permissão para ler o que libera, onde aparece e quais dependências exige. A navegação e a ajuda preservam as seleções; clique <strong>Salvar permissões</strong> para aplicar. A organização não concede nem revoga direitos automaticamente.</p>
    <p>Em Administração &gt; Perfis &gt; Gestão de Demandas, marque somente os direitos necessários para cada perfil e selecione esse perfil na sessão. Nomes como Master ou Administrador não alteram os direitos. <strong>Visualizar a evolução pública da demanda</strong> libera apenas a fase e os acompanhamentos públicos; não libera IDs, links, status ou demais dados técnicos das WPs. O monitoramento, alertas, exportações pessoais, preparo de IA e pendências de integração exigem <strong>Visualizar dados técnicos do OpenProject</strong>, além dos direitos específicos de cada ação. Para a central operacional, a visualização e a operação são direitos independentes. Sem <strong>Administrar as configurações do plugin</strong>, somente o token pessoal fica disponível. Feriados e exceções de acesso usam permissões próprias.</p>
    <h3 class="h4">Work Package na listagem de chamados</h3>
    <p>Em <strong>Assistência &gt; Chamados</strong>, abra a configuração de colunas e adicione <strong>Plugins &gt; Work Package</strong> à visão pessoal ou padrão, conforme suas permissões. O perfil precisa de <strong>Visualizar dados técnicos do OpenProject</strong>. Cada número abre a WP na URL externa configurada; múltiplas WPs são separadas por <code> | </code>. Sem vínculo, a célula fica vazia: use o filtro <strong>Work Package — está vazio</strong>, ou negue esse critério para localizar chamados com WP. A coluna considera vínculos criados ou conciliados pelo Gestão de Demandas. URLs somente em <strong>Atividade DevOps</strong> precisam ser conciliadas antes. Exportações nativas mostram os números como texto.</p>
    <h3 class="h4">Backlog pessoal</h3>
    <p>A busca filtra os cards por WP, título, cliente, projeto, responsável ou chamado, sem consultar novamente a API. Cada coluna possui rolagem independente. Os cards aparecem antes das horas; aguarde o relógio terminar a consulta. Chamados conciliados e acessíveis aparecem como links em nova aba. A descrição formatada e as imagens dos anexos são carregadas ao abrir o painel lateral.</p>
    <p>Para consultar outro responsável, conceda <strong>Consultar Backlog de colegas com o próprio token</strong> ao perfil autorizado, além dos direitos de Backlog e dados técnicos. Clique <strong>Consultar colegas</strong> e selecione uma pessoa. A consulta continua usando seu token e as permissões dele no OpenProject; não acessa o token nem muda as preferências do colega. O relógio continua mostrando as suas horas na WP. A nova permissão não é concedida automaticamente.</p>
    <p>Conceda <strong>Visualizar o Backlog pessoal</strong> junto com <strong>Visualizar dados técnicos do OpenProject</strong> ao perfil autorizado. Para escolher colunas, conceda também <strong>Configurar as colunas do próprio Backlog</strong>. Cada pessoa usa seu token pessoal em <strong>Gerência &gt; Backlog</strong>. O quadro consulta WPs sob sua responsabilidade, de qualquer tipo, e começa pelos status abertos, priorizando Novo, Em Especificação e Em Dúvida quando existirem. Em <strong>Escolher colunas</strong>, selecione os status e clique em <strong>Salvar colunas</strong>; a preferência é individual e não muda ao atualizar o quadro. O relógio soma somente as horas do usuário do token no OpenProject, inclusive lançamentos externos ao plugin, e indica indisponibilidade quando a consulta falha. A pessoa precisa de permissão para visualizar tempo gasto nos projetos. Os cards abrem detalhes e um link para o OpenProject; não movem nem editam WPs.</p>
    <h3 class="h4">Documentação e relações entre Work Packages</h3>
    <p>Conceda <strong>Visualizar dados técnicos do OpenProject</strong> e <strong>Criar e vincular Work Packages</strong> aos operadores com leitura e alteração do chamado. O token pessoal deve permitir criar/editar WPs, anexar arquivos e gerenciar relações no OpenProject. Na criação, carregue e complemente o template. Para editar uma WP existente, use <strong>Documentar</strong>. A criação está dividida em identificação, responsáveis/configurações e documentação. Na lista de WPs, use a coluna Ações; abra Outros dados do vínculo e Histórico da integração quando precisar de informações secundárias. O editor preserva o conteúdo ao alternar entre visual e Markdown; aguarde a conversão, que bloqueia temporariamente edição e envio. Se houver falha, o texto permanece no modo atual para repetir. Alternar o modo não salva no OpenProject. O editor visual oferece imagens redimensionáveis e código por linguagem; use Markdown para construções específicas do OpenProject. Anexos são enviados imediatamente e associados ao salvar, com até 20 arquivos de 15 MB por edição, sujeitos aos limites da instância. Copie seu rascunho antes de recarregar; a sessão dura duas horas e alterações simultâneas da WP exigem comparação.</p>
    <p>Ao criar outra WP, selecione opcionalmente a anterior e o tipo de relação, sempre na perspectiva da nova WP, e confirme. Se a relação falhar após a criação, tente novamente na mesma tela: o plugin reutiliza a WP criada. Se a comunicação não confirmar a criação, confira o OpenProject antes de iniciar outra. Na conciliação, a primeira associação efetiva não exige justificativa; as seguintes exigem permissão de resolver conflitos e justificativa. Use a seleção conjunta e a justificativa comum quando todas as possibilidades forem corretas, em lotes de até cinco referências. O botão fica bloqueado durante o envio.</p>
    <p><strong>TASKs e publicações SGE:</strong> em Evolução da Demanda, use <strong>TASKs e versões &gt; Consultar agora</strong>. A consulta usa o token pessoal e exige dados técnicos, sincronização manual e leitura/alteração do chamado. Percorre subtarefas imediatas e relações diretas visíveis, apresentando status e builds identificadas nos comentários “Incluída na build”, separadas por homologação/produção. Não consulta GitHub nem altera WPs. A grade e o histórico mostram a última consulta completa com sua data; uma falha preserva o resultado anterior. O botão deve ser usado após novas publicações: não há monitoramento automático de builds. Uma TASK publicada não confirma a publicação da WP inteira. O autor dos vínculos e eventos é exibido pelo nome do usuário GLPI.</p>
    <h3 class="h4">Atualização do plugin</h3>
    <p>A verificação diária mostra apenas releases oficiais. Ela não instala arquivos pelo navegador. Durante janela de manutenção, faça backup do banco, pare o serviço web, execute o script externo controlado <code>update-plugin-release.ps1</code> em modo de verificação e então com <code>-Apply</code>. Ele valida o pacote e preserva a pasta anterior como backup. Inicie o GLPI e execute <strong>Atualizar</strong> em <strong>Configuração &gt; Plugins</strong>. Não desinstale para atualizar, pois isso apaga os dados do plugin.</p>
    <h3 class="h4">Indicadores e acompanhamento das pendências</h3>
    <p>Na Central de Pendências, expanda <strong>Regra e evidências</strong> para consultar status, qualidade, última sincronização, início observado, limite e ação recomendada. <strong>Minhas últimas verificações e critérios</strong> distingue rodadas completas, parciais e falhas e mostra volume/duração. Dados ausentes, desatualizados ou uma última tentativa falha tornam a rodada parcial: nenhuma pendência anterior é resolvida automaticamente. Sincronize os vínculos indicados e repita. Falhas de classificação interrompem a rodada, preservando as ocorrências anteriores.</p>
    <p>Em <strong>Tratar / histórico</strong>, o operador pode assumir o acompanhamento em seu nome, definir prazo de até 365 dias e registrar observação. <strong>Adiar por sete dias</strong> exige motivo de 10 a 2.000 caracteres. Reconhecimento e adiamento não corrigem a causa; reabertura e resolução por rodada completa são auditadas. O histórico mostra até as 100 tratativas mais recentes, sem apagar as anteriores. Nenhum direito é concedido na atualização.</p>
    <p>A regra de etapa inicial usa os nomes já configurados, com o mesmo cálculo de permanência do dashboard: troca dentro da mesma etapa mantém a contagem, saída/retorno reinicia. Histórico insuficiente permanece desconhecido. Somente <strong>Entregue</strong> confirma entrega no painel; filtros remotos de WPs abertas e fases públicas mantêm suas regras. Falha de classificação no dashboard gera aviso de totais parciais, inclusive nas exportações.</p>
    <h3 class="h4">Conferência e recuperação de operações</h3>
    <p>Em <strong>Entradas de Tempo</strong>, um envio com resposta perdida fica em <strong>Conferir envio</strong>. Confira as horas na WP do OpenProject. Se o lançamento existe, informe o ID da entrada de tempo: o plugin valida usuário, WP, atividade, data, duração e comentário antes de associar, sem criar outra entrada. Se não existe, marque explicitamente a confirmação para liberar nova tentativa. Esta decisão é auditada; declarar ausência sem conferir pode duplicar horas.</p>
    <p>Estados <strong>Atualização pendente</strong> e <strong>Exclusão pendente</strong> conservam a operação original no mesmo ID remoto. Use <strong>Sincronizar</strong> para concluir antes de fazer outra edição. Em caso de recusa de permissão, corrija o acesso no OpenProject e repita. Não exclua o registro local para contornar uma falha de comunicação.</p>
    <p>Ponto e ausência do mesmo dia são salvos juntos; se houver erro, corrija os campos e reenvie o formulário. Acompanhamentos automáticos com falha ficam em fila: repita a sincronização do chamado após resolver o problema. A fila mantém a mensagem e a privacidade configuradas no momento da transição, sem alterar as permissões do perfil.</p>
    <h3 class="h4">Proteção de credenciais e arquivos</h3>
    <p>Os tokens e o segredo do webhook são criptografados com a chave nativa do GLPI. A atualização conserva os valores: não é necessário cadastrar novamente. O backup precisa incluir banco, documentos e o diretório de configuração com <code>glpicrypt.key</code>. Preserve essa chave; trocar somente o código por uma versão anterior não desfaz a criptografia. Use o procedimento nativo do GLPI para rotacionar a chave, com o plugin ativo.</p>
    <p>Informe URLs HTTP(S) sem usuário/senha, parâmetros ou fragmentos. Use HTTPS em produção e a URL final da API: redirecionamentos não são seguidos. Erros da API exibem uma referência para a infraestrutura localizar no log protegido, sem registrar corpos ou credenciais.</p>
    <p>O webhook aceita até 2 MB e mantém a assinatura existente. Anexos são conferidos pelo conteúdo real: até 15 MB por arquivo, 20 por operação de ponto ou edição de documentação. Imagens limitadas a 40 milhões de pixels; arquivos compactados têm limites de expansão. Formatos incompatíveis são recusados sem apagar anexos anteriores. Na preparação de contexto, selecione até cinco anexos; conversões exigem as ferramentas locais com <code>timeout</code> e <code>prlimit</code>. Arquivos que excedam os limites são indicados como não extraídos.</p>
    <h3 class="h4">Checklist de validação</h3>
    <ul class="mb-0">
      <li>o teste de conexão automática foi concluído sem erro;</li>
      <li>o webhook usa o segredo correto e o evento <em>Work package atualizada</em>;</li>
      <li>cada status relevante possui uma fase pública e, quando aplicável, uma mensagem revisada;</li>
      <li>os tipos liberados por classificação têm template configurado;</li>
      <li>o usuário técnico não é usado para criar Work Packages e cada operador possui token pessoal.</li>
      <li>os status iniciais e os prazos da central de pendências foram revisados, e apenas os perfis responsáveis receberam suas permissões.</li>
      <li>os feriados e dias não úteis locais foram cadastrados antes da conferência do banco de horas.</li>
    </ul>
    <section class="mt-4">
      <h4>Bugs e Melhorias e conferência de entregas</h4>
      <p>Em Administração &gt; Perfis &gt; Gestão de Demandas, conceda explicitamente <strong>Acessar a aba Bugs e Melhorias</strong>, além de acesso gerencial e leitura técnica. Para os cards de entregas, conceda também <strong>Conferir entregas com chamado aberto</strong>. Os novos direitos começam desabilitados.</p>
      <p>Na aba Bugs e Melhorias, selecione os status nativos do GLPI em <strong>Filtros estratégicos</strong>, recolhidos por padrão. O escopo inicial é de abertos; para incluir solucionados/fechados, escolha Todos e marque os status correspondentes. A classificação usa as regras já configuradas no plugin; sugestões e coletores ficam fora. Cada chamado aparece uma vez, com todas as WPs e seus status, mesmo ao filtrar por uma WP.</p>
      <p>Comece por <strong>Precisam de ação</strong>: clique nos cartões de próxima ação para filtrar a grade. Indicadores zerados ficam em <strong>Sem ocorrências</strong>. Na fila <strong>Por onde começar</strong>, expanda <strong>Ver detalhes</strong> para conferir todas as WPs, responsáveis e datas. A fila mostra até dez chamados do filtro; a lista completa fica abaixo. Conferir solucionados/fechados com WPs não entregues exige a mesma permissão de conferência. Indicadores secundários ficam em Mais indicadores; a Visão geral continua disponível.</p>
      <p>O <strong>Envelhecimento por etapa</strong> usa a sequência de observações locais bem-sucedidas da mesma etapa, até a última sincronização, não a última edição ou comentário da WP. Saída e retorno reiniciam a contagem; histórico insuficiente fica explícito. Não é o momento exato da transição no OpenProject e não captura mudanças não observadas entre consultas. O prazo de atenção pode ser ajustado no filtro, de 1 a 365 dias (padrão 14), sem mudar as regras da Central de Pendências.</p>
      <p>Apenas <strong>Entregue</strong> indica conclusão. Entrega parcial ou status desconhecido exige avaliação. Confira a última sincronização; o painel usa dados locais e não encerra chamados automaticamente. “Para desenvolvimento” não é convertido em outro status GLPI.</p>
      <p>Conceda <strong>Visualizar alerta de WPs no chamado</strong> junto com leitura técnica para exibir o bloco individual de status, sempre respeitando leitura nativa e entidade. Conceda <strong>Definir minha visão gerencial padrão</strong> para permitir que cada pessoa salve sua aba inicial em <strong>Opções do painel &gt; Preferência de visão inicial</strong> na aba Bugs e Melhorias (ou no topo da Visão geral). A escolha é revalidada pelo perfil ativo e não concede acesso adicional. Saia e entre novamente após alterar direitos.</p>
    </section>
    <h3 class="h4">Jornadas com vigência — controle auxiliar</h3>
    <p>Em Gerência &gt; Horas e Ponto &gt; Minha jornada, informe horários, intervalo, dias, início da nova vigência e motivo. O histórico anterior é preservado. Na transição interna de 14/12/2026, cada colaborador precisa cadastrar uma nova vigência para lançar ponto dessa data em diante. O servidor também aplica esse bloqueio. Quem já administra o ponto pode configurar para colaboradores no seu escopo, sem novas permissões. Novas cargas (inclusive 40h, 42h ou 44h) dependem dos horários e dias escolhidos; sua validade deve ser confirmada pela empresa. O plugin não certifica conformidade trabalhista.</p>
    <p>O histórico identifica status, início, fim e autor; registros legados importados são identificados como migração automática, sem atribuição fictícia de autoria. Para editar, selecione Editar vigência ativa, informe a data de aplicação e o motivo. Sem marcações/ausências no período, é possível corrigir a vigência; se houver registros, escolha uma data posterior para preservar o período anterior. Edições são auditadas e não alteram vigências futuras.</p>
    <p>Em Gerenciar vigências, consulte a tabela e use a coluna Ações para abrir o modal da operação. Confira os dados e informe o motivo antes de confirmar. Cada usuário autorizado pode editar suas jornadas anteriores, ativar/desativar, ajustar início/fim e remover a mais nova do uso, preservando o histórico. Quem já administra o ponto pode gerenciar colaboradores no escopo de entidades. Motivo obrigatório e auditoria antes/depois; nenhuma marcação é excluída pelo gerenciamento. Alterações que afetariam dias com marcação ou ausência ficam bloqueadas, mesmo em jornadas desativadas. Períodos habilitados não podem se sobrepor. Ativar uma jornada encerrada não libera registros depois do fim: ajuste o término se necessário. O modal avisa quando o período não cobre hoje e oferece Retomar sem data de fim, aplicado somente após confirmação. A tabela distingue Encerrada (fim passado) de Desativada (desabilitada pelo usuário). A edição/reativação da configuração anterior nesse gerenciador confirma explicitamente a jornada para a transição.</p>
    <p>Para excluir marcações, a jornada da data do ponto deve ser a vigente hoje. Use a lixeira e Salvar alterações; o botão continua disponível após remover a última linha ou abrir um dia vazio, sem liberar novas marcações fora do período válido. A exclusão registra os dados anteriores na auditoria. Para corrigir uma vigência iniciada em 15/12 para 14/12, use Gerenciar vigências; a correção é aceita quando não altera a jornada de dias já registrados. Não force SQL ou apague registros automaticamente para liberar mudanças. O calendário exibe também o saldo de ausências sem ponto.</p>
    <p class="form-hint mt-4 mb-0">Este tutorial é parte da configuração do plugin. Toda nova funcionalidade que altere o processo de configuração deve atualizar esta aba e o histórico do plugin.</p>
  </div>
</div>
HTML;
}

$activeTab = (string) ($_GET['tab'] ?? ($canManageConfiguration ? 'automation' : 'my-access'));
if (!$canManageConfiguration || !in_array($activeTab, ['automation', 'classification', 'templates', 'tutorial'], true)) {
    $activeTab = 'my-access';
}
echo <<<'HTML'
<style>
.demandas-status-mapping-table { min-width: 980px; table-layout: fixed; }
.demandas-status-mapping-table textarea { min-height: 5.75rem; resize: vertical; }
</style>
HTML;
echo "<div class='container-xl' id='demandas-configuration'><ul class='nav nav-tabs mb-4' role='tablist'>";
echo "<li class='nav-item'><a class='nav-link" . ($activeTab === 'my-access' ? ' active' : '') . "' href='?tab=my-access' role='tab'>Meu acesso ao OpenProject</a></li>";
if ($canManageConfiguration) {
    echo "<li class='nav-item'><a class='nav-link" . ($activeTab === 'automation' ? ' active' : '') . "' href='?tab=automation' role='tab'>Integração e automação</a></li>";
    echo "<li class='nav-item'><a class='nav-link" . ($activeTab === 'classification' ? ' active' : '') . "' href='?tab=classification' role='tab'>Classificação</a></li>";
    echo "<li class='nav-item'><a class='nav-link" . ($activeTab === 'templates' ? ' active' : '') . "' href='?tab=templates' role='tab'>Templates</a></li>";
    echo "<li class='nav-item'><a class='nav-link" . ($activeTab === 'tutorial' ? ' active' : '') . "' href='?tab=tutorial' role='tab'>Tutorial</a></li>";
}
echo "</ul><div class='tab-content'>";
echo '<div' . demandasTabPaneAttributes('demandas-my-access', $activeTab === 'my-access') . "><div class='card'><div class='card-header'><h3 class='card-title'>Meu acesso ao OpenProject</h3></div><div class='card-body'>";
echo "<p class='text-muted'>Este token é pessoal e será usado nas suas criações, sincronizações manuais e lançamentos de tempo. O token automático do plugin não é usado nessas ações.</p>";
echo "<form method='post' action='?tab=my-access' class='row g-3'><input type='hidden' name='_glpi_csrf_token' value='" . Session::getNewCSRFToken() . "'>";
echo "<div class='col-md-8'><label class='form-label' for='personal_openproject_api_token'>Meu token da API</label><input class='form-control' id='personal_openproject_api_token' name='personal_openproject_api_token' type='password' autocomplete='new-password' placeholder='" . (DemandasConfig::hasPersonalToken($currentUserId) ? 'Token já configurado — informe outro valor para substituí-lo' : 'Informe o token de acesso do OpenProject') . "'><div class='form-hint'>O valor não é exibido novamente. Deixe em branco para manter o token atual.</div></div>";
echo "<div class='col-md-4 d-flex align-items-end gap-2'><button class='btn btn-primary' name='save_personal_token' value='1'>Salvar meu token</button><button class='btn btn-outline-primary' name='test_personal_token' value='1'>Salvar e testar</button></div></form>";
echo "</div></div></div>";

if ($canManageConfiguration) {
$showAdministrativeForm = in_array($activeTab, ['automation', 'classification', 'templates'], true);
echo "<form method='post' id='demandas-administrative-form' style='display: " . ($showAdministrativeForm ? 'block' : 'none') . "'>";
echo "<input type='hidden' name='_glpi_csrf_token' value='" . Session::getNewCSRFToken() . "'>";
echo "<div class='card card-body mb-3'><div class='d-flex flex-wrap gap-2'><button class='btn btn-primary' name='save' value='1'>Salvar todas as configurações administrativas</button>";
echo "<button class='btn btn-outline-primary' name='test_connection' value='1'>Salvar e testar conexão</button></div><p class='form-hint mb-0 mt-2'>Você pode alternar entre as abas sem perder o preenchimento. Salvar grava Integração e automação, Classificação e Templates juntas. O token pessoal é salvo separadamente.</p></div>";
echo '<div' . demandasTabPaneAttributes('demandas-automation', $activeTab === 'automation') . "><div class='card'><div class='card-header'><h3 class='card-title'>Integração com OpenProject</h3></div><div class='card-body'><div class='row g-3'>";
demandasField('openproject_internal_url', 'URL interna da API', $config);
demandasField('openproject_external_url', 'URL externa para navegação', $config);
demandasField('glpi_external_url', 'URL externa do GLPI', $config);
demandasField('request_timeout', 'Timeout em segundos', $config, 'number');
echo "<div class='col-md-6'><label class='form-label' for='openproject_automation_api_token'>Token automático do bot</label><input class='form-control' id='openproject_automation_api_token' name='openproject_automation_api_token' type='password' autocomplete='new-password' placeholder='" . (DemandasConfig::automationToken() !== '' ? 'Token já configurado — informe outro valor para substituí-lo' : 'Informe o token do usuário técnico') . "'><div class='form-hint'>Usado somente por webhook e sincronizações automáticas. O plugin bloqueia seu uso para criar Work Packages.</div></div>";
echo '</div>';

$updateCheckEnabled = (string) ($config['plugin_update_check_enabled'] ?? '1') === '1' ? ' checked' : '';
$releaseLink = trim((string) ($updateStatus['release_url'] ?? ''));
$latestVersion = htmlspecialchars((string) ($updateStatus['latest_version'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$currentVersion = htmlspecialchars((string) ($updateStatus['current_version'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$lastChecked = htmlspecialchars((string) ($updateStatus['last_checked_at'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
echo "<hr class='my-4'><h3 class='h4'>Atualizações do plugin</h3>";
echo "<p class='text-muted'>O GLPI consulta diariamente apenas a release oficial no GitHub. Nenhum arquivo é baixado ou instalado pelo navegador: a aplicação é feita por um agente externo controlado, com backup e validação.</p>";
echo "<div class='row g-3 align-items-center'><div class='col-md-5'><label class='form-check form-switch'><input class='form-check-input' type='checkbox' name='plugin_update_check_enabled' value='1'{$updateCheckEnabled}><span class='form-check-label'>Verificar automaticamente novas releases</span></label></div><div class='col-md-7 d-flex flex-wrap align-items-center gap-2'><span class='badge text-bg-secondary'>Instalada: v{$currentVersion}</span>";
if (!empty($updateStatus['available'])) {
    echo "<span class='badge text-bg-warning'>Disponível: v{$latestVersion}</span>";
} elseif ($latestVersion !== '') {
    echo "<span class='badge text-bg-success'>Atualizada: v{$latestVersion}</span>";
}
echo "<button class='btn btn-outline-primary' type='submit' name='check_plugin_update' value='1' formnovalidate><i class='ti ti-refresh me-1'></i>Verificar agora</button>";
if ($releaseLink !== '') {
    echo "<a class='btn btn-outline-secondary' href='" . htmlspecialchars($releaseLink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "' target='_blank' rel='noopener'>Ver release</a>";
}
echo "</div></div>";
if ($lastChecked !== '') echo "<p class='form-hint mt-2 mb-0'>Última verificação: {$lastChecked}.</p>";
if (!empty($updateStatus['last_error'])) echo "<div class='alert alert-warning mt-3 mb-0'>A última consulta não foi concluída. O plugin continuará usando a versão instalada.</div>";

echo "<hr class='my-4'><h3 class='h4'>Pendências operacionais da integração</h3>";
echo "<p class='text-muted'>Define as regras locais usadas em Gerência &gt; Pendências de Integração. A verificação não consulta nem altera o OpenProject: ela usa o último estado já salvo pelo plugin.</p><div class='row g-3'>";
demandasField('operational_health_initial_statuses', 'Status iniciais para alerta (separados por vírgula)', $config);
demandasField('operational_health_initial_days', 'Dias máximos no status inicial', $config, 'number');
demandasField('operational_health_stale_days', 'Dias máximos sem sincronização', $config, 'number');
echo "</div><p class='form-hint mt-2 mb-0'>Um chamado sem Work Package somente é listado quando a classificação está configurada e permite User Story, Épico ou Bug. O tempo inicial vem do histórico observado até a última sincronização, nunca da criação do vínculo. A qualidade e o frescor são verificados para todos os vínculos, inclusive Entregue; nomes de status não dispensam a conferência.</p>";

echo "<hr class='my-4'><h3 class='h4'>Nomenclaturas da interface</h3>";
echo "<p class='text-muted'>Personalize os nomes exibidos pelo plugin. A alteração do menu pode exigir uma nova autenticação para renovar o cache do GLPI.</p><div class='row g-3'>";
demandasField('label_public_phase', 'Nome de “Fase Pública”', $config);
demandasField('label_demand_evolution', 'Nome de “Evolução da Demanda”', $config);
demandasField('label_management_dashboard', 'Nome de “Visão Gerencial de Demandas”', $config);
echo '</div>';

$ticketLogEnabled = (string) ($config['ticket_log_enabled'] ?? '0') === '1' ? ' checked' : '';
echo "<hr class='my-4'><h3 class='h4'>Log organizado do chamado</h3>";
echo "<p class='text-muted'>Cria uma linha do tempo legível a partir do histórico nativo do GLPI, sem alterar ou excluir os registros originais.</p>";
echo "<div class='row g-3 align-items-end'>";
demandasField('label_ticket_log', 'Nome da aba de log', $config);
echo "<div class='col-md-6 pb-2'><label class='form-check form-switch'><input class='form-check-input' type='checkbox' name='ticket_log_enabled' value='1'{$ticketLogEnabled}><span class='form-check-label'>Ativar o log organizado nos chamados</span></label></div></div>";

echo "</div></div><div class='card mt-4'><div class='card-header'><h3 class='card-title'>Fases públicas e sincronização automática</h3></div><div class='card-body'>";
echo "<h3 class='h4'>Fases públicas</h3>";
echo "<p class='text-muted'>Cadastre os nomes apresentados ao cliente. Eles não dependem dos status técnicos do OpenProject.</p>";
echo "<div class='table-responsive'><table class='table table-sm align-middle' id='demandas-phases-table'><thead><tr><th>Nome da fase</th><th class='w-1'>Ação</th></tr></thead><tbody>";
$phaseIndex = 0;
foreach ($publicPhases as $phaseId => $phaseName) {
    echo "<tr><td><input type='hidden' name='public_phases[{$phaseIndex}][id]' value='" . htmlspecialchars($phaseId, ENT_QUOTES) . "'><input class='form-control' name='public_phases[{$phaseIndex}][name]' value='" . htmlspecialchars($phaseName, ENT_QUOTES) . "' required></td><td><button class='btn btn-outline-danger demandas-remove-phase' type='button' aria-label='Remover fase'><i class='ti ti-trash'></i></button></td></tr>";
    $phaseIndex++;
}
echo "</tbody></table></div><button class='btn btn-outline-secondary' id='demandas-add-phase' type='button'><i class='ti ti-plus'></i> Adicionar fase</button>";

$webhookUrl = rtrim((string) ($config['glpi_external_url'] ?? ''), '/') . '/plugins/demandas/webhook.php';
$internalWebhookUrl = 'http://glpi/plugins/demandas/webhook.php';
echo "<hr class='my-4'><h3 class='h4'>Sincronização automática</h3>";
echo "<p class='text-muted'>Cadastre o endereço interno e o mesmo segredo no webhook do OpenProject.</p>";
echo "<div class='row g-3'>";
echo "<div class='col-md-6'><label class='form-label'>URL do webhook na rede Docker</label><input class='form-control' type='text' readonly value='" . htmlspecialchars($internalWebhookUrl, ENT_QUOTES) . "'></div>";
echo "<div class='col-md-6'><label class='form-label'>URL externa para teste de saúde</label><input class='form-control' type='text' readonly value='" . htmlspecialchars($webhookUrl, ENT_QUOTES) . "'></div>";
$webhookSecret = htmlspecialchars((string) ($config['webhook_secret'] ?? ''), ENT_QUOTES);
echo "<div class='col-md-6'><label class='form-label' for='webhook_secret'>Segredo de assinatura do webhook</label>";
echo "<div class='input-group'>";
echo "<input class='form-control' id='webhook_secret' name='webhook_secret' type='password' value='{$webhookSecret}' autocomplete='new-password'>";
echo "<button class='btn btn-outline-secondary' id='demandas-toggle-secret' type='button' aria-controls='webhook_secret' aria-pressed='false'>Mostrar</button>";
echo "<button class='btn btn-outline-secondary' id='demandas-copy-secret' type='button'>Copiar</button>";
echo "</div><div class='form-hint' id='demandas-secret-feedback'>O segredo permanece oculto até você clicar em Mostrar.</div></div>";
echo "</div>";

echo "<hr class='my-4'><h3 class='h4'>De/Para de status</h3>";
echo "<p class='text-muted'>Defina a fase pública apresentada no GLPI para cada status técnico do OpenProject.</p>";
echo "<p class='form-hint'><strong>Privado desmarcado:</strong> o acompanhamento será visível ao cliente. <strong>Privado marcado:</strong> será exibido somente aos perfis com permissão para visualizar acompanhamentos privados.</p>";
echo "<p class='form-hint'>Variáveis: <code>{{ticket.id}}</code>, <code>{{ticket.name}}</code>, <code>{{requester.name}}</code>, <code>{{status.previous}}</code>, <code>{{status.current}}</code>, <code>{{phase.previous}}</code>, <code>{{phase.current}}</code>, <code>{{work_package.id}}</code> e <code>{{project.name}}</code>.</p>";
if ($statusLoadError !== null) {
    echo "<div class='alert alert-warning'>Não foi possível carregar os status: " . htmlspecialchars($statusLoadError) . '</div>';
} elseif ($statuses === []) {
    echo "<div class='alert alert-info'>Salve e teste a conexão para carregar os status do OpenProject.</div>";
} else {
    echo "<div class='table-responsive'><table class='table table-sm align-middle demandas-status-mapping-table'><colgroup><col style='width:4%'><col style='width:15%'><col style='width:25%'><col style='width:42%'><col style='width:7%'><col style='width:7%'></colgroup><thead><tr><th>ID</th><th>Status do OpenProject</th><th>" . htmlspecialchars(DemandasConfig::label('public_phase')) . "</th><th>Mensagem padrão</th><th>Automático</th><th>Privado</th></tr></thead><tbody>";
    foreach ($statuses as $status) {
        $statusId = (int) ($status['id'] ?? 0);
        $statusName = (string) ($status['name'] ?? $status['_links']['self']['title'] ?? ('Status #' . $statusId));
        if ($statusId <= 0) {
            continue;
        }
        $selectedPhase = array_key_exists((string) $statusId, $configuredMapping)
            ? (string) $configuredMapping[(string) $statusId]
            : StatusMapper::defaultPhase($statusName, '');
        echo '<tr><td>' . $statusId . '</td><td>' . htmlspecialchars($statusName) . '</td><td>';
        echo "<select class='form-select' name='status_mapping[{$statusId}]'>";
        echo "<option value=''" . ($selectedPhase === '' ? ' selected' : '') . ">Manter fase pública anterior</option>";
        foreach ($publicPhases as $phaseId => $phaseName) {
            $selected = ($selectedPhase === $phaseId || $selectedPhase === $phaseName) ? ' selected' : '';
            echo "<option value='" . htmlspecialchars($phaseId, ENT_QUOTES) . "'{$selected}>" . htmlspecialchars($phaseName) . '</option>';
        }
        $rule = is_array($configuredRules[(string) $statusId] ?? null) ? $configuredRules[(string) $statusId] : [];
        $message = htmlspecialchars((string) ($rule['message'] ?? ''), ENT_QUOTES);
        $auto = !empty($rule['auto_followup']) ? ' checked' : '';
        $private = !empty($rule['private_followup']) ? ' checked' : '';
        echo "</select></td><td><textarea class='form-control' rows='3' name='status_message[{$statusId}]' placeholder='Ex.: Chamado #{{ticket.id}} avançou para {{phase.current}}.'>{$message}</textarea></td>";
        echo "<td class='text-center'><input class='form-check-input' type='checkbox' name='status_auto_followup[{$statusId}]' value='1'{$auto}></td>";
        echo "<td class='text-center'><input class='form-check-input' type='checkbox' name='status_private_followup[{$statusId}]' value='1'{$private}></td></tr>";
    }
echo '</tbody></table></div>';
}

echo "</div></div></div><div" . demandasTabPaneAttributes('demandas-classification', $activeTab === 'classification') . "><div class='card'><div class='card-header'><h3 class='card-title'>Classificação do chamado e tipos de Work Package</h3></div><div class='card-body'>";
echo "<p class='text-muted'>Defina de onde vem a classificação e quais tipos do OpenProject são permitidos para cada valor. Uma classificação configurada sem regra correspondente não poderá criar WP.</p>";
$mode = (string) ($classificationSource['mode'] ?? 'none');
echo "<div class='row g-3'><div class='col-md-6'><label class='form-label' for='classification_mode'>Origem da classificação</label><select class='form-select' id='classification_mode' name='classification_mode'>";
foreach ([
    'none' => 'Não aplicar restrição',
    'fields_plugin' => 'Campo do plugin Fields (recomendado)',
    'ticket_field' => 'Avançado: campo da tabela principal do chamado',
    'related_table' => 'Avançado: campo em tabela relacionada',
] as $value => $label) {
    echo "<option value='{$value}'" . ($mode === $value ? ' selected' : '') . ">{$label}</option>";
}
echo "</select></div>";
$selectedFieldsPluginId = (int) ($classificationSource['field_id'] ?? 0);
echo "<div class='col-md-6 demandas-classification-source demandas-source-fields_plugin'><label class='form-label' for='classification_fields_plugin_field_id'>Campo de classificação</label>";
if ($fieldsPluginFields === []) {
    echo "<div class='alert alert-warning mb-0'>Nenhuma lista suspensa do plugin Fields vinculada a chamados foi encontrada.</div>";
} else {
    echo "<select class='form-select' id='classification_fields_plugin_field_id' name='classification_fields_plugin_field_id'><option value=''>Selecione o campo</option>";
    foreach ($fieldsPluginFields as $fieldId => $field) {
        $selected = $selectedFieldsPluginId === (int) $fieldId ? ' selected' : '';
        $fieldLabel = (string) $field['container_label'] . ' — ' . (string) $field['label'];
        echo "<option value='" . (int) $fieldId . "'{$selected}>" . htmlspecialchars($fieldLabel) . '</option>';
    }
    echo "</select><div class='form-hint'>O plugin localizará automaticamente a tabela, as colunas e as opções cadastradas no Fields.</div>";
}
echo '</div>';
$ticketField = htmlspecialchars((string) ($classificationSource['field'] ?? 'itilcategories_id'), ENT_QUOTES);
echo "<div class='col-md-6 demandas-classification-source demandas-source-ticket_field'><label class='form-label'>Nome técnico do campo</label><input class='form-control' name='classification_ticket_field' value='{$ticketField}' placeholder='Ex.: itilcategories_id'><div class='form-hint'>O nome deve existir nos dados do chamado (glpi_tickets).</div></div>";
$relatedFields = [
    'classification_table' => ['Tabela customizada', (string) ($classificationSource['table'] ?? ''), 'glpi_plugin_fields_...'],
    'classification_ticket_key' => ['Coluna de vínculo com o chamado', (string) ($classificationSource['ticket_key'] ?? 'tickets_id'), 'tickets_id ou items_id'],
    'classification_value_field' => ['Coluna que contém a classificação', (string) ($classificationSource['value_field'] ?? ''), 'nome_tecnico_do_campo'],
    'classification_itemtype_field' => ['Coluna itemtype (opcional)', (string) ($classificationSource['itemtype_field'] ?? ''), 'itemtype'],
];
foreach ($relatedFields as $fieldName => [$label, $value, $placeholder]) {
    echo "<div class='col-md-3 demandas-classification-source demandas-source-related_table'><label class='form-label'>{$label}</label><input class='form-control' name='{$fieldName}' value='" . htmlspecialchars($value, ENT_QUOTES) . "' placeholder='{$placeholder}'></div>";
}
echo '</div>';
if ($typeNames !== []) {
    echo "<p class='form-hint mt-3'>Tipos encontrados no OpenProject: " . htmlspecialchars(implode(', ', $typeNames)) . '.</p>';
}
echo "<div class='table-responsive mt-3' id='demandas-classification-rules-wrapper'><table class='table table-sm align-middle' id='demandas-classification-rules'><thead><tr><th>Classificação encontrada no GLPI</th><th>Tipos de WP permitidos</th><th class='w-1 demandas-manual-rule-column'>Ação</th></tr></thead><tbody>";
$classificationIndex = 0;
$rulesByValue = [];
foreach ($classificationRules as $rule) $rulesByValue[(string) ($rule['value'] ?? '')] = $rule;
if ($mode === 'fields_plugin' && $selectedFieldsPluginId > 0) {
    foreach ($fieldsPluginOptions[(string) $selectedFieldsPluginId] ?? [] as $valueRaw => $labelRaw) {
        $value = htmlspecialchars((string) $valueRaw, ENT_QUOTES);
        $label = htmlspecialchars((string) $labelRaw, ENT_QUOTES);
        $allowedNames = array_map('mb_strtolower', (array) ($rulesByValue[(string) $valueRaw]['allowed_type_names'] ?? []));
        echo "<tr><td><strong>{$label}</strong><div class='text-muted small'>Valor interno: {$value}</div><input type='hidden' name='classification_rules[{$classificationIndex}][value]' value='{$value}'><input type='hidden' name='classification_rules[{$classificationIndex}][label]' value='{$label}'></td><td><div class='d-flex flex-wrap gap-3'>";
        foreach ($typeNames as $typeName) {
            $escapedType = htmlspecialchars($typeName, ENT_QUOTES);
            $checked = in_array(mb_strtolower($typeName), $allowedNames, true) ? ' checked' : '';
            echo "<label class='form-check'><input class='form-check-input' type='checkbox' name='classification_rules[{$classificationIndex}][allowed_type_names][]' value='{$escapedType}'{$checked}><span class='form-check-label'>{$escapedType}</span></label>";
        }
        echo "</div></td><td class='demandas-manual-rule-column'></td></tr>";
        $classificationIndex++;
    }
} else {
    foreach ($classificationRules as $rule) {
        $value = htmlspecialchars((string) ($rule['value'] ?? ''), ENT_QUOTES);
        $label = htmlspecialchars((string) ($rule['label'] ?? ''), ENT_QUOTES);
        $allowed = htmlspecialchars(implode(', ', (array) ($rule['allowed_type_names'] ?? [])), ENT_QUOTES);
        echo "<tr><td><div class='row g-2'><div class='col-md-5'><input class='form-control' name='classification_rules[{$classificationIndex}][value]' value='{$value}' placeholder='Valor armazenado' required></div><div class='col-md-7'><input class='form-control' name='classification_rules[{$classificationIndex}][label]' value='{$label}' placeholder='Nome apresentado' required></div></div></td><td><input class='form-control' name='classification_rules[{$classificationIndex}][allowed_types]' value='{$allowed}' placeholder='Bug, User Story'></td><td><button class='btn btn-outline-danger demandas-remove-classification' type='button'><i class='ti ti-trash'></i></button></td></tr>";
        $classificationIndex++;
    }
}
echo "</tbody></table></div><button class='btn btn-outline-secondary' id='demandas-add-classification' type='button'><i class='ti ti-plus'></i> Adicionar regra manual</button>";

echo "</div></div></div><div" . demandasTabPaneAttributes('demandas-templates', $activeTab === 'templates') . "><div class='card'><div class='card-header'><h3 class='card-title'>Templates de Work Package</h3></div><div class='card-body'>";
echo "<p class='text-muted'>Configure o Markdown enviado como descrição para cada tipo permitido. O conteúdo bruto do chamado não é copiado automaticamente.</p>";
echo "<p class='form-hint'>Variáveis disponíveis: <code>{" . implode('}</code>, <code>{', WorkPackageTemplate::availableVariables()) . "}</code>. As variáveis <code>{descricao}</code>, <code>{{descricao}}</code>, <code>{conteudo}</code> e equivalentes são bloqueadas por segurança.</p>";
if ($typeNames === []) {
    echo "<div class='alert alert-info'>Salve e teste a conexão para carregar os tipos e configurar seus templates.</div>";
} else {
    echo "<div class='accordion mt-3' id='demandas-wp-templates'>";
    $templateIndex = 0;
    foreach ($typeNames as $typeName) {
        $normalizedType = mb_strtolower(trim($typeName));
        $template = WorkPackageTemplate::forType($typeName);
        if ($template === '' && $normalizedType === 'user story') {
            $template = WorkPackageTemplate::defaultUserStory();
        }
        $id = 'demandas-template-' . $templateIndex;
        echo "<div class='accordion-item'><h2 class='accordion-header'><button class='accordion-button" . ($templateIndex > 0 ? ' collapsed' : '') . "' type='button' data-bs-toggle='collapse' data-bs-target='#{$id}'>" . htmlspecialchars($typeName) . "</button></h2>";
        echo "<div id='{$id}' class='accordion-collapse collapse" . ($templateIndex === 0 ? ' show' : '') . "' data-bs-parent='#demandas-wp-templates'><div class='accordion-body'>";
        echo "<label class='form-label' for='{$id}-markdown'>Template Markdown</label><textarea class='form-control font-monospace' id='{$id}-markdown' name='work_package_templates[" . htmlspecialchars($typeName, ENT_QUOTES) . "]' rows='18' maxlength='50000' placeholder='Informe o template Markdown para este tipo de WP'>" . htmlspecialchars($template) . "</textarea>";
        echo "<div class='form-hint'>A criação deste tipo ficará bloqueada enquanto o template estiver vazio.</div></div></div></div>";
        $templateIndex++;
    }
    echo '</div>';
}

echo '<script>window.demandasClassificationData = ' . json_encode([
    'optionsByField' => $fieldsPluginOptions,
    'typeNames' => array_values($typeNames),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';</script>';

// Fecha o painel de templates antes do formulário compartilhado.
echo '</div></div></div></form>';

echo '<div' . demandasTabPaneAttributes('demandas-tutorial', $activeTab === 'tutorial') . '>';
demandasRenderConfigurationTutorial();
echo '</div>';
}

echo '</div></div>';

echo <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    const configuration = document.getElementById('demandas-configuration');
    const administrativeForm = document.getElementById('demandas-administrative-form');
    const tabLinks = Array.from(configuration.querySelectorAll('[role="tab"]'));
    const tabName = link => new URL(link.href).searchParams.get('tab');
    const showTab = name => {
        const selected = tabLinks.find(link => tabName(link) === name);
        if (!selected) return;
        tabLinks.forEach(link => {
            const active = link === selected;
            link.classList.toggle('active', active);
            link.setAttribute('aria-selected', String(active));
            link.setAttribute('aria-controls', 'demandas-' + tabName(link));
            const pane = document.getElementById('demandas-' + tabName(link));
            if (pane) pane.style.display = active ? 'block' : 'none';
        });
        if (administrativeForm) {
            administrativeForm.style.display = ['automation', 'classification', 'templates'].includes(name) ? 'block' : 'none';
        }
        // Atualiza o destino do POST, sem recarregar nem armazenar dados/segredos.
        const url = new URL(window.location.href);
        url.searchParams.set('tab', name);
        window.history.replaceState(null, '', url);
    };
    tabLinks.forEach(link => link.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        showTab(tabName(link));
    }));
    const initialTab = tabLinks.find(link => link.classList.contains('active'));
    if (initialTab) showTab(tabName(initialTab));
    // Campos obrigatórios em outra aba devem ficar visíveis para correção.
    administrativeForm?.addEventListener('invalid', event => {
        const pane = event.target.closest('.tab-pane');
        if (pane) showTab(pane.id.replace('demandas-', ''));
    }, true);

    let hasUnsavedChanges = false;
    configuration.addEventListener('input', () => { hasUnsavedChanges = true; });
    configuration.addEventListener('change', () => { hasUnsavedChanges = true; });
    configuration.addEventListener('submit', () => { hasUnsavedChanges = false; });
    window.addEventListener('beforeunload', event => {
        if (!hasUnsavedChanges) return;
        event.preventDefault();
        event.returnValue = '';
    });

    const phaseBody = document.querySelector('#demandas-phases-table tbody');
    const addPhase = document.getElementById('demandas-add-phase');
    let phaseIndex = phaseBody ? phaseBody.children.length : 0;
    addPhase?.addEventListener('click', () => {
        const row = document.createElement('tr');
        row.innerHTML = `<td><input type="hidden" name="public_phases[${phaseIndex}][id]" value=""><input class="form-control" name="public_phases[${phaseIndex}][name]" required></td><td><button class="btn btn-outline-danger demandas-remove-phase" type="button" aria-label="Remover fase"><i class="ti ti-trash"></i></button></td>`;
        phaseBody.appendChild(row);
        phaseIndex++;
    });
    phaseBody?.addEventListener('click', event => {
        const button = event.target.closest('.demandas-remove-phase');
        if (button) button.closest('tr').remove();
    });

    const classificationMode = document.getElementById('classification_mode');
    const fieldsPluginField = document.getElementById('classification_fields_plugin_field_id');
    const classificationBody = document.querySelector('#demandas-classification-rules tbody');
    const classificationWrapper = document.getElementById('demandas-classification-rules-wrapper');
    const addClassification = document.getElementById('demandas-add-classification');
    const classificationData = window.demandasClassificationData || {optionsByField: {}, typeNames: []};
    let classificationIndex = classificationBody ? classificationBody.children.length : 0;
    const escapeHtml = value => String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const renderAssistedRules = () => {
        if (!classificationBody) return;
        classificationBody.innerHTML = '';
        classificationIndex = 0;
        const options = classificationData.optionsByField[String(fieldsPluginField?.value || '')] || {};
        Object.entries(options).forEach(([value, label]) => {
            const row = document.createElement('tr');
            const typeChoices = (classificationData.typeNames || []).map(typeName => {
                const escapedType = escapeHtml(typeName);
                return `<label class="form-check"><input class="form-check-input" type="checkbox" name="classification_rules[${classificationIndex}][allowed_type_names][]" value="${escapedType}"><span class="form-check-label">${escapedType}</span></label>`;
            }).join('');
            row.innerHTML = `<td><strong>${escapeHtml(label)}</strong><div class="text-muted small">Valor interno: ${escapeHtml(value)}</div><input type="hidden" name="classification_rules[${classificationIndex}][value]" value="${escapeHtml(value)}"><input type="hidden" name="classification_rules[${classificationIndex}][label]" value="${escapeHtml(label)}"></td><td><div class="d-flex flex-wrap gap-3">${typeChoices}</div></td><td class="demandas-manual-rule-column d-none"></td>`;
            classificationBody.appendChild(row);
            classificationIndex++;
        });
    };

    const addManualRule = () => {
        if (!classificationBody) return;
        const row = document.createElement('tr');
        row.innerHTML = `<td><div class="row g-2"><div class="col-md-5"><input class="form-control" name="classification_rules[${classificationIndex}][value]" placeholder="Valor armazenado" required></div><div class="col-md-7"><input class="form-control" name="classification_rules[${classificationIndex}][label]" placeholder="Nome apresentado" required></div></div></td><td><input class="form-control" name="classification_rules[${classificationIndex}][allowed_types]" placeholder="Bug, User Story"></td><td><button class="btn btn-outline-danger demandas-remove-classification" type="button"><i class="ti ti-trash"></i></button></td>`;
        classificationBody.appendChild(row);
        classificationIndex++;
    };

    const refreshClassificationSource = () => {
        document.querySelectorAll('.demandas-classification-source').forEach(element => element.classList.add('d-none'));
        document.querySelectorAll('.demandas-source-' + classificationMode?.value).forEach(element => element.classList.remove('d-none'));
        const mode = classificationMode?.value || 'none';
        const manual = mode === 'ticket_field' || mode === 'related_table';
        classificationWrapper?.classList.toggle('d-none', mode === 'none');
        addClassification?.classList.toggle('d-none', !manual);
        document.querySelectorAll('.demandas-manual-rule-column').forEach(element => element.classList.toggle('d-none', !manual));
    };
    classificationMode?.addEventListener('change', () => {
        const mode = classificationMode.value;
        if (classificationBody) {
            classificationBody.innerHTML = '';
            classificationIndex = 0;
        }
        if (mode === 'fields_plugin') renderAssistedRules();
        if (mode === 'ticket_field' || mode === 'related_table') addManualRule();
        refreshClassificationSource();
    });
    fieldsPluginField?.addEventListener('change', renderAssistedRules);
    refreshClassificationSource();
    addClassification?.addEventListener('click', addManualRule);
    classificationBody?.addEventListener('click', event => event.target.closest('.demandas-remove-classification')?.closest('tr')?.remove());

    const secret = document.getElementById('webhook_secret');
    const toggle = document.getElementById('demandas-toggle-secret');
    const copy = document.getElementById('demandas-copy-secret');
    const feedback = document.getElementById('demandas-secret-feedback');

    if (!secret || !toggle || !copy || !feedback) {
        return;
    }

    toggle.addEventListener('click', () => {
        const showing = secret.type === 'text';
        secret.type = showing ? 'password' : 'text';
        toggle.textContent = showing ? 'Mostrar' : 'Ocultar';
        toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
        feedback.textContent = showing
            ? 'O segredo permanece oculto até você clicar em Mostrar.'
            : 'O segredo está visível. Evite compartilhá-lo ou incluí-lo em capturas de tela.';
    });

    copy.addEventListener('click', async () => {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(secret.value);
            } else {
                const originalType = secret.type;
                secret.type = 'text';
                secret.select();
                document.execCommand('copy');
                secret.type = originalType;
            }
            feedback.textContent = 'Segredo copiado para a área de transferência.';
        } catch (error) {
            feedback.textContent = 'Não foi possível copiar automaticamente. Clique em Mostrar e copie o valor selecionado.';
        }
    });
});
</script>
HTML;

Html::footer();
