<?php
declare(strict_types=1);

namespace GlpiPlugin\Demandas;

use RuntimeException;
use Session;

/** Internal schedule repository. Callers must authorize the target user. */
final class WorkSchedule
{
    public const TRANSITION = '2026-12-14';
    public const BASELINE = '1000-01-01';
    public const FIELDS = ['work_start','work_end','lunch_minutes','tolerance_minutes','working_days_json','state_code','municipality'];
    public const BLOCK_MESSAGE = 'PONTO BLOQUEADO: configure sua nova jornada em Minha jornada, com início de vigência em 14/12/2026, antes de lançar ponto desta data em diante. Se não tiver permissão, solicite ao responsável pelo ponto.';

    public static function snapshot(array $settings): array
    {
        return array_intersect_key($settings, array_flip(self::FIELDS));
    }

    public static function rows(int $userId): array
    {
        global $DB;
        return array_values(iterator_to_array($DB->request(['FROM'=>'glpi_plugin_demandas_schedule_versions','WHERE'=>['users_id'=>$userId],'ORDER'=>'effective_from ASC'])));
    }

    public static function seed(int $userId, array $settings): void
    {
        global $DB;
        if (self::rows($userId)) return;
        OperationGuard::write($DB->insert('glpi_plugin_demandas_schedule_versions', [
            'users_id'=>$userId,'effective_from'=>self::BASELINE,
            'settings_json'=>json_encode(self::snapshot($settings), JSON_THROW_ON_ERROR),
            'reason'=>'Configuração anterior preservada na implantação das vigências.',
            'created_by'=>0,'date_creation'=>date('Y-m-d H:i:s'),
        ]));
    }

    public static function resolve(array $rows, string $date, array $fallback): array
    {
        foreach ($rows as $row) {
            if ($row['effective_from'] > $date) break;
            $fallback = array_replace($fallback, json_decode($row['settings_json'], true, 512, JSON_THROW_ON_ERROR));
            $fallback['schedule_from'] = $row['effective_from'];
        }
        return $fallback;
    }

    public static function blocked(array $rows, string $date): bool
    {
        if ($date < self::TRANSITION) return false;
        foreach ($rows as $row) {
            if ($row['effective_from'] >= self::TRANSITION && $row['effective_from'] <= $date) return false;
        }
        return true;
    }

    public static function append(int $userId, string $from, array $settings, string $reason): void
    {
        global $DB;
        $rows = self::rows($userId);
        $last = end($rows);
        if ($last && $from <= $last['effective_from']) throw new RuntimeException('A nova vigência deve começar depois da última cadastrada. As jornadas anteriores são preservadas.');
        // No silent recalculation of any existing facts, including future-dated ones.
        foreach ([['punches','punch_at',$from.' 00:00:00'],['absences','absence_date',$from]] as [$table,$field,$value]) {
            if (count($DB->request(['SELECT'=>'id','FROM'=>'glpi_plugin_demandas_'.$table,'WHERE'=>['users_id'=>$userId,$field=>['>=',$value]],'LIMIT'=>1]))) {
                throw new RuntimeException('Existem marcações ou ausências a partir desta data. Escolha uma vigência posterior aos registros para preservar os saldos históricos.');
            }
        }
        if ($reason === '' || mb_strlen($reason) > 500) throw new RuntimeException('Informe o motivo da nova jornada, com até 500 caracteres.');
        OperationGuard::write($DB->insert('glpi_plugin_demandas_schedule_versions',[
            'users_id'=>$userId,'effective_from'=>$from,'settings_json'=>json_encode(self::snapshot($settings), JSON_THROW_ON_ERROR),
            'created_by'=>(int)Session::getLoginUserID(),'reason'=>$reason,'date_creation'=>date('Y-m-d H:i:s'),
        ]));
    }
}
