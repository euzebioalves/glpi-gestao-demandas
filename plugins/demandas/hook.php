<?php

declare(strict_types=1);

use GlpiPlugin\Demandas\Profile as DemandasProfile;
use GlpiPlugin\Demandas\TicketSearch;

function plugin_demandas_getAddSearchOptionsNew($itemtype): array
{
    return TicketSearch::options((string) $itemtype);
}

function plugin_demandas_giveItem($itemtype, $id, $data, $num): string
{
    if ($itemtype !== Ticket::class || (int) $id !== TicketSearch::WORK_PACKAGE) {
        return '';
    }
    return TicketSearch::render($data, (string) $num);
}

function plugin_demandas_addWhere($link, $not, $itemtype, $id, $value, $searchtype): array
{
    if ($itemtype !== Ticket::class || (int) $id !== TicketSearch::WORK_PACKAGE) {
        return [];
    }
    return TicketSearch::criteria((bool) $not, (string) $value, (string) $searchtype);
}

/**
 * Converte somente as colunas legadas do plugin, mantendo o fuso da sessão.
 * A pré-validação ocorre antes de qualquer DDL: datas não representáveis não
 * podem ser substituídas por zero/NULL, mesmo em bancos sem modo SQL estrito.
 */
function plugin_demandas_migrate_timestamps(DBmysql $db): void
{
    $columns = [
        'user_time_settings' => ['date_creation', 'date_mod'],
        'punches' => ['punch_at', 'date_creation'],
        'absences' => ['date_creation'],
        'absence_files' => ['date_creation'],
        'holidays' => ['date_creation'],
        'user_rights' => ['date_mod'],
        'time_entries' => ['date_creation', 'date_mod'],
        'time_audit' => ['date_creation'],
        'user_tokens' => ['date_creation', 'date_mod'],
        'work_package_monitors' => ['last_queried_at', 'date_creation', 'date_mod'],
        'work_package_notifications' => ['date_creation', 'date_mod'],
        'operational_runs' => ['started_at', 'finished_at', 'date_creation'],
        'operational_findings' => ['first_detected_at', 'last_detected_at', 'ignored_until', 'date_creation', 'date_mod'],
        'operational_actions' => ['date_creation'],
    ];
    $changes = [];
    foreach ($columns as $suffix => $names) {
        $table = 'glpi_plugin_demandas_' . $suffix;
        if (!$db->tableExists($table, false)) {
            continue;
        }
        $fields = $db->listFields($table, false);
        foreach ($names as $name) {
            if (strtolower((string) ($fields[$name]['Type'] ?? '')) !== 'datetime') {
                continue;
            }
            $quotedTable = $db->quoteName($table);
            $quotedColumn = $db->quoteName($name);
            $invalid = $db->doQuery(
                "SELECT 1 FROM {$quotedTable} WHERE {$quotedColumn} IS NOT NULL"
                . " AND (UNIX_TIMESTAMP({$quotedColumn}) IS NULL OR UNIX_TIMESTAMP({$quotedColumn}) <= 0) LIMIT 1"
            );
            if ($invalid->num_rows > 0) {
                throw new RuntimeException(
                    'Atualização interrompida: existem datas fora do intervalo suportado em '
                    . $table . '.' . $name . '. Nenhuma data foi descartada; solicite revisão ao administrador.'
                );
            }
            // DEFAULT explícito impede ON UPDATE implícito em servidores legados.
            $definition = $name === 'punch_at'
                ? 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
                : 'TIMESTAMP NULL DEFAULT NULL';
            $changes[$table][] = "MODIFY COLUMN {$quotedColumn} {$definition}";
        }
    }
    foreach ($changes as $table => $clauses) {
        $db->doQuery('ALTER TABLE ' . $db->quoteName($table) . ' ' . implode(', ', $clauses));
    }
}

function plugin_demandas_install(): bool
{
    global $DB;
    $db = $DB; // O instalador deve usar a conexão de escrita do GLPI.
    \GlpiPlugin\Demandas\CredentialStore::register();
    plugin_demandas_migrate_timestamps($db);

    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_followup_jobs` (
        `id` int unsigned NOT NULL AUTO_INCREMENT,
        `links_id` int unsigned NOT NULL, `tickets_id` int unsigned NOT NULL,
        `payload_json` longtext NOT NULL, `state` varchar(20) NOT NULL DEFAULT 'pending',
        `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        `date_mod` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`), KEY `pending_link` (`links_id`,`state`,`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_dashboard_preferences` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL,
        `default_view` varchar(20) NOT NULL DEFAULT 'general', `date_mod` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `uniq_user` (`users_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_backlog_preferences` (
        `id` int unsigned NOT NULL AUTO_INCREMENT,
        `users_id` int unsigned NOT NULL,
        `status_ids_json` text NOT NULL,
        `date_mod` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `uniq_user` (`users_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->doQuery(
        "CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_links` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `tickets_id` int unsigned NOT NULL,
            `openproject_work_package_id` int unsigned NOT NULL,
            `openproject_project_id` int unsigned DEFAULT NULL,
            `openproject_project_name` varchar(255) DEFAULT NULL,
            `openproject_project_identifier` varchar(255) DEFAULT NULL,
            `openproject_type_id` int unsigned DEFAULT NULL,
            `openproject_type_name` varchar(255) DEFAULT NULL,
            `openproject_status` varchar(120) DEFAULT NULL,
            `public_phase` varchar(120) NOT NULL DEFAULT 'Em análise',
            `public_message` text DEFAULT NULL,
            `last_synced_at` timestamp NULL DEFAULT NULL,
            `work_package_details_json` longtext DEFAULT NULL,
            `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            `date_mod` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ticket` (`tickets_id`),
            UNIQUE KEY `unicity_ticket_work_package` (`tickets_id`,`openproject_work_package_id`),
            KEY `idx_work_package` (`openproject_work_package_id`),
            KEY `idx_last_synced_at` (`last_synced_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` ADD COLUMN IF NOT EXISTS `openproject_project_id` int unsigned DEFAULT NULL AFTER `openproject_work_package_id`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` ADD COLUMN IF NOT EXISTS `openproject_project_name` varchar(255) DEFAULT NULL AFTER `openproject_project_id`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` ADD COLUMN IF NOT EXISTS `openproject_project_identifier` varchar(255) DEFAULT NULL AFTER `openproject_project_name`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` ADD COLUMN IF NOT EXISTS `openproject_type_name` varchar(255) DEFAULT NULL AFTER `openproject_type_id`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` ADD COLUMN IF NOT EXISTS `work_package_details_json` longtext DEFAULT NULL AFTER `last_synced_at`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` ADD COLUMN IF NOT EXISTS `release_details_json` longtext DEFAULT NULL AFTER `work_package_details_json`');
    // Migração 0.27.0: preserva linhas/IDs/históricos e torna único o par.
    $indexes = [];
    foreach ($db->request(['FROM' => 'information_schema.STATISTICS', 'WHERE' => [
        'TABLE_SCHEMA' => $db->dbdefault, 'TABLE_NAME' => 'glpi_plugin_demandas_links',
    ]]) as $index) $indexes[$index['INDEX_NAME']] = true;
    $clauses = [];
    if (!isset($indexes['unicity_ticket_work_package'])) $clauses[] = 'ADD UNIQUE KEY `unicity_ticket_work_package` (`tickets_id`,`openproject_work_package_id`)';
    if (!isset($indexes['idx_work_package'])) $clauses[] = 'ADD KEY `idx_work_package` (`openproject_work_package_id`)';
    if (isset($indexes['unicity_work_package'])) $clauses[] = 'DROP INDEX `unicity_work_package`';
    if ($clauses !== []) $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` ' . implode(', ', $clauses));
    // Migração 0.12.0: tickets_id deixa de ser chave única.
    $ticketUniqueIndex = $db->request([
        'FROM' => 'information_schema.STATISTICS',
        'WHERE' => [
            'TABLE_SCHEMA' => $db->dbdefault,
            'TABLE_NAME' => 'glpi_plugin_demandas_links',
            'INDEX_NAME' => 'unicity_ticket',
        ],
        'LIMIT' => 1,
    ]);
    foreach ($ticketUniqueIndex as $_index) {
        $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` DROP INDEX `unicity_ticket`');
        break;
    }
    $ticketIndex = $db->request([
        'FROM' => 'information_schema.STATISTICS',
        'WHERE' => [
            'TABLE_SCHEMA' => $db->dbdefault,
            'TABLE_NAME' => 'glpi_plugin_demandas_links',
            'INDEX_NAME' => 'idx_ticket',
        ],
        'LIMIT' => 1,
    ]);
    $hasTicketIndex = false;
    foreach ($ticketIndex as $_index) {
        $hasTicketIndex = true;
        break;
    }
    if (!$hasTicketIndex) {
        $db->doQuery('ALTER TABLE `glpi_plugin_demandas_links` ADD INDEX `idx_ticket` (`tickets_id`)');
    }

    $db->doQuery(
        "CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_events` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `tickets_id` int unsigned NOT NULL,
            `openproject_work_package_id` int unsigned NOT NULL,
            `event_type` varchar(80) NOT NULL,
            `source` varchar(40) NOT NULL DEFAULT 'manual',
            `previous_status` varchar(120) DEFAULT NULL,
            `new_status` varchar(120) DEFAULT NULL,
            `previous_public_phase` varchar(120) DEFAULT NULL,
            `new_public_phase` varchar(120) DEFAULT NULL,
            `is_success` tinyint NOT NULL DEFAULT 1,
            `message` text DEFAULT NULL,
            `details_json` longtext DEFAULT NULL,
            `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ticket_date` (`tickets_id`, `date_creation`),
            KEY `idx_wp_date` (`openproject_work_package_id`, `date_creation`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_events` ADD COLUMN IF NOT EXISTS `details_json` longtext DEFAULT NULL AFTER `message`');

    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_user_time_settings` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL,
        `work_start` time NOT NULL DEFAULT '08:00:00', `work_end` time NOT NULL DEFAULT '17:00:00',
        `lunch_minutes` smallint unsigned NOT NULL DEFAULT 60, `tolerance_minutes` smallint unsigned NOT NULL DEFAULT 5,
        `working_days_json` varchar(100) NOT NULL DEFAULT '[1,2,3,4,5]', `state_code` varchar(2) DEFAULT NULL,
        `municipality` varchar(120) DEFAULT NULL, `bank_initial_minutes` int NOT NULL DEFAULT 0,
        `bank_start_date` date DEFAULT NULL, `openproject_user_href` varchar(255) DEFAULT NULL,
        `openproject_user_name` varchar(255) DEFAULT NULL, `date_creation` timestamp NULL DEFAULT NULL, `date_mod` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `uniq_user` (`users_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_schedule_versions` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL,
        `effective_from` date NOT NULL, `settings_json` text NOT NULL,
        `created_by` int unsigned NOT NULL DEFAULT 0, `reason` varchar(500) NOT NULL DEFAULT '',
        `date_creation` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `uniq_user_effective` (`users_id`,`effective_from`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    foreach([
        'effective_to'=>'date DEFAULT NULL','is_enabled'=>'tinyint NOT NULL DEFAULT 1',
        'is_removed'=>'tinyint NOT NULL DEFAULT 0','confirmed_from'=>'date DEFAULT NULL',
        'period_initialized'=>'tinyint NOT NULL DEFAULT 0','date_mod'=>'timestamp NULL DEFAULT NULL',
        'updated_by'=>'int unsigned DEFAULT NULL',
    ]as$column=>$definition)$db->doQuery('ALTER TABLE `glpi_plugin_demandas_schedule_versions` ADD COLUMN IF NOT EXISTS '.$db->quoteName($column).' '.$definition);
    \GlpiPlugin\Demandas\WorkSchedule::migratePeriods();
    // Materialize the formerly derived ends once; never rewrite existing facts/settings.
    foreach ($db->request(['FROM'=>'glpi_plugin_demandas_user_time_settings']) as $row) {
        \GlpiPlugin\Demandas\WorkSchedule::seed((int)$row['users_id'], $row);
    }
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_punches` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL, `punch_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `punch_type` varchar(30) DEFAULT NULL, `nsr` varchar(50) DEFAULT NULL,
        `source` varchar(30) NOT NULL DEFAULT 'manual', `note` varchar(500) DEFAULT NULL, `created_by` int unsigned NOT NULL,
        `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uniq_punch` (`users_id`,`punch_at`),
        KEY `idx_user_date` (`users_id`,`punch_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_punches` ADD COLUMN IF NOT EXISTS `punch_type` varchar(30) DEFAULT NULL AFTER `punch_at`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_punches` ADD COLUMN IF NOT EXISTS `nsr` varchar(50) DEFAULT NULL AFTER `punch_type`');
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_absences` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL, `absence_date` date NOT NULL,
        `kind` varchar(20) NOT NULL, `minutes` smallint unsigned DEFAULT NULL, `reason` text DEFAULT NULL,
        `created_by` int unsigned NOT NULL, `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), KEY `idx_user_date` (`users_id`,`absence_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_absences` ADD COLUMN IF NOT EXISTS `starts_at` time DEFAULT NULL AFTER `minutes`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_absences` ADD COLUMN IF NOT EXISTS `ends_at` time DEFAULT NULL AFTER `starts_at`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_absences` ADD COLUMN IF NOT EXISTS `is_full_day` tinyint NOT NULL DEFAULT 1 AFTER `ends_at`');
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_absence_files` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `absences_id` int unsigned NOT NULL, `users_id` int unsigned NOT NULL,
        `original_name` varchar(255) NOT NULL, `stored_name` varchar(120) NOT NULL, `mime_type` varchar(120) DEFAULT NULL,
        `file_size` int unsigned NOT NULL DEFAULT 0, `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), KEY `idx_absence` (`absences_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_holidays` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `name` varchar(255) NOT NULL, `holiday_date` date NOT NULL,
        `scope` varchar(20) NOT NULL DEFAULT 'national', `state_code` varchar(2) DEFAULT NULL, `municipality` varchar(120) DEFAULT NULL,
        `is_working_day` tinyint NOT NULL DEFAULT 0, `substitute_date` date DEFAULT NULL, `notes` text DEFAULT NULL,
        `created_by` int unsigned NOT NULL, `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), KEY `idx_date` (`holiday_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_user_rights` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL, `right_name` varchar(120) NOT NULL,
        `decision` tinyint NOT NULL, `date_mod` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uniq_user_right` (`users_id`,`right_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_time_entries` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL, `tickets_id` int unsigned DEFAULT NULL,
        `openproject_work_package_id` int unsigned NOT NULL, `openproject_time_entry_id` int unsigned DEFAULT NULL,
        `spent_on` date NOT NULL, `started_at` time DEFAULT NULL, `ended_at` time DEFAULT NULL,
        `minutes` int unsigned NOT NULL DEFAULT 0, `activity_href` varchar(255) DEFAULT NULL, `activity_name` varchar(255) DEFAULT NULL,
        `comment` text DEFAULT NULL, `sync_status` varchar(20) NOT NULL DEFAULT 'pending', `is_success` tinyint NOT NULL DEFAULT 0, `error_message` text DEFAULT NULL,
        `created_by` int unsigned NOT NULL, `date_creation` timestamp NULL DEFAULT NULL, `date_mod` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), KEY `idx_user_date` (`users_id`,`spent_on`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_time_entries` ADD COLUMN IF NOT EXISTS `started_at` time DEFAULT NULL AFTER `spent_on`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_time_entries` ADD COLUMN IF NOT EXISTS `ended_at` time DEFAULT NULL AFTER `started_at`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_time_entries` MODIFY COLUMN `minutes` int unsigned NOT NULL DEFAULT 0');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_time_entries` ADD COLUMN IF NOT EXISTS `activity_href` varchar(255) DEFAULT NULL AFTER `minutes`');
    $db->doQuery("ALTER TABLE `glpi_plugin_demandas_time_entries` ADD COLUMN IF NOT EXISTS `sync_status` varchar(20) NOT NULL DEFAULT 'pending' AFTER `comment`");
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_time_entries` ADD COLUMN IF NOT EXISTS `date_mod` timestamp NULL DEFAULT NULL AFTER `date_creation`');
    $db->doQuery('ALTER TABLE `glpi_plugin_demandas_time_entries` ADD COLUMN IF NOT EXISTS `pending_operation_json` longtext DEFAULT NULL');
    $db->doQuery("UPDATE `glpi_plugin_demandas_time_entries` SET `sync_status`='synced' WHERE `openproject_time_entry_id` IS NOT NULL AND `openproject_time_entry_id` > 0 AND `sync_status` NOT IN ('update_pending','delete_pending')");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_time_audit` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `action` varchar(80) NOT NULL, `actor_users_id` int unsigned NOT NULL,
        `target_users_id` int unsigned DEFAULT NULL, `details_json` longtext DEFAULT NULL, `date_creation` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`), KEY `idx_actor_date` (`actor_users_id`,`date_creation`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_user_tokens` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL,
        `openproject_api_token` text NOT NULL, `date_creation` timestamp NULL DEFAULT NULL,
        `date_mod` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uniq_user` (`users_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_work_package_monitors` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL,
        `openproject_work_package_id` int unsigned NOT NULL, `responsible_name` varchar(255) DEFAULT NULL,
        `status_name` varchar(120) DEFAULT NULL, `is_open` tinyint NOT NULL DEFAULT 1,
        `details_json` longtext DEFAULT NULL, `ticket_ids_json` longtext DEFAULT NULL,
        `last_queried_at` timestamp NULL DEFAULT NULL, `date_creation` timestamp NULL DEFAULT NULL,
        `date_mod` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_user_work_package` (`users_id`,`openproject_work_package_id`),
        KEY `idx_open_responsible` (`is_open`,`responsible_name`), KEY `idx_work_package` (`openproject_work_package_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_work_package_notifications` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL,
        `openproject_work_package_id` int unsigned NOT NULL, `fingerprint` char(64) NOT NULL,
        `priority` varchar(20) NOT NULL DEFAULT 'info', `title` varchar(255) NOT NULL,
        `message` text NOT NULL, `details_json` longtext DEFAULT NULL, `is_read` tinyint NOT NULL DEFAULT 0,
        `date_creation` timestamp NULL DEFAULT NULL, `date_mod` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `uniq_user_work_package_notice` (`users_id`,`openproject_work_package_id`,`fingerprint`),
        KEY `idx_user_unread` (`users_id`,`is_read`,`date_creation`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_operational_runs` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `users_id` int unsigned NOT NULL,
        `scope_entities_json` longtext DEFAULT NULL, `status` varchar(20) NOT NULL DEFAULT 'running',
        `findings_count` int unsigned NOT NULL DEFAULT 0, `error_message` text DEFAULT NULL,
        `started_at` timestamp NULL DEFAULT NULL, `finished_at` timestamp NULL DEFAULT NULL,
        `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`),
        KEY `idx_user_date` (`users_id`,`date_creation`), KEY `idx_status_date` (`status`,`date_creation`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_operational_findings` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `fingerprint` char(64) NOT NULL,
        `rule_code` varchar(80) NOT NULL, `severity` varchar(20) NOT NULL DEFAULT 'medium',
        `state` varchar(20) NOT NULL DEFAULT 'open', `tickets_id` int unsigned NOT NULL,
        `entities_id` int unsigned NOT NULL, `openproject_work_package_id` int unsigned DEFAULT NULL,
        `evidence_json` longtext DEFAULT NULL, `last_run_id` int unsigned DEFAULT NULL,
        `first_detected_at` timestamp NULL DEFAULT NULL, `last_detected_at` timestamp NULL DEFAULT NULL,
        `ignored_until` timestamp NULL DEFAULT NULL, `date_creation` timestamp NULL DEFAULT NULL,
        `date_mod` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uniq_fingerprint` (`fingerprint`),
        KEY `idx_scope_state` (`entities_id`,`state`,`severity`), KEY `idx_ticket` (`tickets_id`),
        KEY `idx_wp` (`openproject_work_package_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_demandas_operational_actions` (
        `id` int unsigned NOT NULL AUTO_INCREMENT, `operational_findings_id` int unsigned NOT NULL,
        `users_id` int unsigned NOT NULL, `action` varchar(40) NOT NULL, `details_json` longtext DEFAULT NULL,
        `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`),
        KEY `idx_finding_date` (`operational_findings_id`,`date_creation`), KEY `idx_user_date` (`users_id`,`date_creation`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Additive migration only: legacy findings, states and audit remain untouched.
    foreach ([
        'operational_findings' => ['owner_users_id'=>'int unsigned DEFAULT NULL', 'due_date'=>'date DEFAULT NULL', 'treatment_note'=>'text DEFAULT NULL'],
        'operational_runs' => ['metrics_json'=>'longtext DEFAULT NULL'],
    ] as $suffix => $columns) {
        foreach ($columns as $column => $definition) {
            $table = 'glpi_plugin_demandas_' . $suffix;
            if (!$db->fieldExists($table, $column, false)) {
                $db->doQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD COLUMN ' . $db->quoteName($column) . ' ' . $definition);
            }
        }
    }

    $defaults = [
        'openproject_internal_url' => 'http://openproject/api/v3',
        'openproject_external_url' => 'http://localhost:8280',
        'glpi_external_url' => 'http://localhost:8180',
        'openproject_api_token' => '', // Legado; preservado para atualizar instalações anteriores.
        'openproject_automation_api_token' => '',
        'status_mapping_json' => '{}',
        'public_phases_json' => json_encode([
            ['id' => 'analysis', 'name' => 'Em análise'],
            ['id' => 'specification', 'name' => 'Em especificação'],
            ['id' => 'prioritization', 'name' => 'Aguardando priorização'],
            ['id' => 'planned', 'name' => 'Planejada'],
            ['id' => 'development', 'name' => 'Em desenvolvimento'],
            ['id' => 'validation', 'name' => 'Em validação interna'],
            ['id' => 'homologation', 'name' => 'Aguardando homologação'],
            ['id' => 'completed', 'name' => 'Implementação concluída'],
            ['id' => 'cancelled', 'name' => 'Não seguirá para implementação'],
        ], JSON_UNESCAPED_UNICODE),
        'status_rules_json' => '{}',
        'webhook_secret' => bin2hex(random_bytes(32)),
        'request_timeout' => '15',
        'label_public_phase' => 'Fase Pública',
        'label_demand_evolution' => 'Evolução da Demanda',
        'label_management_dashboard' => 'Visão Gerencial de Demandas',
        'classification_source_json' => '{"mode":"none"}',
        'classification_rules_json' => '[]',
        'ticket_log_enabled' => '0',
        'label_ticket_log' => 'Log do Chamado',
        'holiday_overtime_multiplier' => '2',
        'operational_health_initial_statuses' => 'Novo,Em especificação',
        'operational_health_initial_days' => '7',
        'operational_health_stale_days' => '7',
        'plugin_update_check_enabled' => '1',
        'plugin_update_latest_version' => '',
        'plugin_update_release_url' => '',
        'plugin_update_asset_url' => '',
        'plugin_update_last_checked_at' => '',
        'plugin_update_last_error' => '',
    ];
    $current = \GlpiPlugin\Demandas\Config::all();
    Config::setConfigurationValues('plugin:demandas', array_diff_key($defaults, $current));
    CronTask::register(\GlpiPlugin\Demandas\PluginUpdateService::class, 'checkRelease', DAY_TIMESTAMP, [
        'comment' => 'Verificar novas releases publicadas do plugin Gestão de Demandas',
        'mode' => CronTask::MODE_EXTERNAL,
    ]);
    if (
        trim((string) ($current['openproject_automation_api_token'] ?? '')) === ''
        && trim((string) ($current['openproject_api_token'] ?? '')) !== ''
    ) {
        Config::setConfigurationValues('plugin:demandas', [
            'openproject_automation_api_token' => (string) $current['openproject_api_token'],
        ]);
    }

    \GlpiPlugin\Demandas\CredentialStore::migrate();

    $profileRight = new ProfileRight();
    foreach (DemandasProfile::getAllRights() as $right) {
        // addProfileRights() inserts the right for every GLPI profile and is
        // not idempotent. Only call it when this right has never been
        // registered; otherwise an update fails on the unicity constraint.
        if ($profileRight->find(['name' => $right['field']], [], 1) === []) {
            ProfileRight::addProfileRights([$right['field']]);
        }
    }

    if (($current['rights_initialized_060'] ?? '0') !== '1') {
        $profile = new Profile();
        foreach ($profile->find(['name' => 'Cliente — Gestão de Demandas']) as $profileId => $row) {
            foreach (DemandasProfile::definitions() as $right => $label) {
                DemandasProfile::setRight(
                    (int) $profileId,
                    $right,
                    $right === DemandasProfile::VIEW_PUBLIC
                );
            }
        }
        foreach ($profile->find(['name' => 'Requisitos — Gestão de Demandas']) as $profileId => $row) {
            $enabled = [
                DemandasProfile::VIEW_PUBLIC,
                DemandasProfile::VIEW_TECHNICAL,
                DemandasProfile::VIEW_HISTORY,
                DemandasProfile::CREATE_WORK_PACKAGE,
                DemandasProfile::SYNC_WORK_PACKAGE,
            ];
            foreach (DemandasProfile::definitions() as $right => $label) {
                DemandasProfile::setRight((int) $profileId, $right, in_array($right, $enabled, true));
            }
        }
        Config::setConfigurationValues('plugin:demandas', ['rights_initialized_060' => '1']);
    }

    // Repair profiles configured before 0.6.6. GLPI independently checks its
    // native followup right when building the ticket timeline.
    foreach ($profileRight->find(['name' => DemandasProfile::VIEW_PUBLIC]) as $row) {
        if (((int) ($row['rights'] ?? 0) & READ) === READ) {
            DemandasProfile::ensurePublicFollowupRight((int) $row['profiles_id']);
        }
    }

    if (($current['rights_initialized_070'] ?? '0') !== '1') {
        $profilesToEnable = [];
        foreach ($profileRight->find(['name' => DemandasProfile::MANAGE_CONFIG]) as $row) {
            if (((int) ($row['rights'] ?? 0) & READ) === READ) {
                $profilesToEnable[(int) $row['profiles_id']] = true;
            }
        }
        $profile = new Profile();
        foreach ($profile->find(['name' => 'Requisitos — Gestão de Demandas']) as $profileId => $row) {
            $profilesToEnable[(int) $profileId] = true;
        }
        foreach ($profile->find(['name' => 'Super-Admin']) as $profileId => $row) {
            $profilesToEnable[(int) $profileId] = true;
        }
        foreach (array_keys($profilesToEnable) as $profileId) {
            DemandasProfile::setRight($profileId, DemandasProfile::VIEW_DASHBOARD, true);
            DemandasProfile::setRight($profileId, DemandasProfile::EXPORT_DASHBOARD, true);
        }
        Config::setConfigurationValues('plugin:demandas', ['rights_initialized_070' => '1']);
    }

    if (($current['rights_initialized_090'] ?? '0') !== '1') {
        $profilesToEnable = [];
        foreach ($profileRight->find(['name' => DemandasProfile::MANAGE_CONFIG]) as $row) {
            if (((int) ($row['rights'] ?? 0) & READ) === READ) {
                $profilesToEnable[(int) $row['profiles_id']] = true;
            }
        }
        $profile = new Profile();
        foreach (['Requisitos — Gestão de Demandas', 'Super-Admin'] as $profileName) {
            foreach ($profile->find(['name' => $profileName]) as $profileId => $row) {
                $profilesToEnable[(int) $profileId] = true;
            }
        }
        foreach (array_keys($profilesToEnable) as $profileId) {
            DemandasProfile::setRight($profileId, DemandasProfile::VIEW_TICKET_LOG, true);
        }
        Config::setConfigurationValues('plugin:demandas', ['rights_initialized_090' => '1']);
    }

    if (($current['rights_initialized_160'] ?? '0') !== '1') {
        $profile = new Profile();
        foreach ($profile->find([]) as $profileId => $row) {
            $basic = ['Cliente — Gestão de Demandas', 'Requisitos — Gestão de Demandas', 'Super-Admin'];
            if (in_array((string)($row['name'] ?? ''), $basic, true)) {
                foreach ([DemandasProfile::VIEW_TIME_PORTAL, DemandasProfile::LOG_OWN_TIME, DemandasProfile::VIEW_OWN_ATTENDANCE] as $right) {
                    DemandasProfile::setRight((int)$profileId, $right, true);
                }
            }
            if ((string)($row['name'] ?? '') === 'Super-Admin') {
                foreach ([DemandasProfile::LOG_OTHERS_TIME, DemandasProfile::VIEW_TEAM_ATTENDANCE, DemandasProfile::MANAGE_ATTENDANCE, DemandasProfile::MANAGE_HOLIDAYS, DemandasProfile::MANAGE_TIME_ACCESS] as $right) {
                    DemandasProfile::setRight((int)$profileId, $right, true);
                }
            }
        }
        Config::setConfigurationValues('plugin:demandas', ['rights_initialized_160' => '1']);
    }

    if (($current['rights_initialized_200'] ?? '0') !== '1') {
        // Somente quem já pode consultar dados técnicos recebe o recurso que
        // prepara contexto para uma IA externa. O conteúdo continua sujeito
        // às permissões efetivas do chamado no momento da solicitação.
        foreach ($profileRight->find(['name' => DemandasProfile::VIEW_TECHNICAL]) as $row) {
            if (((int) ($row['rights'] ?? 0) & READ) === READ) {
                DemandasProfile::setRight((int) $row['profiles_id'], DemandasProfile::PREPARE_AI_CONTEXT, true);
            }
        }
        Config::setConfigurationValues('plugin:demandas', ['rights_initialized_200' => '1']);
    }

    return true;
}

function plugin_demandas_uninstall(): bool
{
    $db = DBConnection::getReadConnection();
    $db->doQuery('DROP TABLE IF EXISTS `glpi_plugin_demandas_backlog_preferences`');
    $db->doQuery('DROP TABLE IF EXISTS `glpi_plugin_demandas_dashboard_preferences`');
    foreach (['schedule_versions','followup_jobs','operational_actions','operational_findings','operational_runs','work_package_notifications','work_package_monitors','user_tokens','time_audit','time_entries','user_rights','holidays','absence_files','absences','punches','user_time_settings'] as $table) {
        $db->doQuery('DROP TABLE IF EXISTS `glpi_plugin_demandas_' . $table . '`');
    }
    $db->doQuery('DROP TABLE IF EXISTS `glpi_plugin_demandas_events`');
    $db->doQuery('DROP TABLE IF EXISTS `glpi_plugin_demandas_links`');
    Config::deleteConfigurationValues('plugin:demandas');
    foreach (DemandasProfile::getAllRights() as $right) {
        ProfileRight::deleteProfileRights([$right['field']]);
    }

    return true;
}

function plugin_demandas_post_itil_info_section(mixed $params): void
{
    $alertTicket = $params instanceof Ticket ? $params : (is_array($params) ? ($params['item'] ?? null) : null);
    if ($alertTicket instanceof Ticket) \GlpiPlugin\Demandas\DeliveryReview::showTicketAlert($alertTicket);
    if (!DemandasProfile::has(DemandasProfile::VIEW_PUBLIC)) {
        return;
    }
    // GLPI 11 may call this hook with the ITIL object itself or with the
    // legacy parameter array, depending on the form renderer in use.
    $item = $params instanceof Ticket
        ? $params
        : (is_array($params) ? ($params['item'] ?? null) : null);
    if (!$item instanceof Ticket || $item->getID() <= 0) {
        return;
    }

    if (!$item->can($item->getID(), READ)) {
        return;
    }

    $links = \GlpiPlugin\Demandas\TicketDemand::findAllByTicket($item->getID());
    $link = $links[0] ?? null;
    if ($link === null) {
        return;
    }

    $phase = htmlspecialchars((string) ($link['public_phase'] ?? ''), ENT_QUOTES);
    $label = htmlspecialchars(\GlpiPlugin\Demandas\Config::label('public_phase'), ENT_QUOTES);
    $technicalAttributes = '';
    if (DemandasProfile::has(DemandasProfile::VIEW_TECHNICAL)) {
        $wpId = (int) ($link['openproject_work_package_id'] ?? 0);
        $wpUrl = $wpId > 0
            ? rtrim((string) \GlpiPlugin\Demandas\Config::get('openproject_external_url', ''), '/') . '/work_packages/' . $wpId
            : '';
        $technicalAttributes = " data-work-package-id='{$wpId}' data-work-package-count='" . count($links) . "' data-work-package-url='" . htmlspecialchars($wpUrl, ENT_QUOTES) . "'";
    }
    echo "<section id='demandas-public-phase-source' class='d-none' data-public-phase='{$phase}' data-public-phase-label='{$label}'{$technicalAttributes}></section>";
    echo "<script>window.dispatchEvent(new CustomEvent('demandas:phase-ready'));</script>";
}
