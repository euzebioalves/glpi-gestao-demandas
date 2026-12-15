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
        $rows=array_values(iterator_to_array($DB->request(['FROM'=>'glpi_plugin_demandas_schedule_versions','WHERE'=>['users_id'=>$userId],'ORDER'=>'effective_from ASC'])));
        foreach($rows as $i=>&$row){
            if(empty($row['period_initialized']))$row['effective_to']=isset($rows[$i+1])?date('Y-m-d',strtotime($rows[$i+1]['effective_from'].' -1 day')):null;
            $row['is_enabled']=(int)($row['is_enabled']??1);$row['is_removed']=(int)($row['is_removed']??0);$row['confirmed_from']=$row['confirmed_from']??null;
        }unset($row);
        return $rows;
    }

    public static function migratePeriods():void
    {
        global $DB;
        $users=[];foreach($DB->request(['SELECT'=>'users_id','FROM'=>'glpi_plugin_demandas_schedule_versions','WHERE'=>['period_initialized'=>0]])as$row)$users[(int)$row['users_id']]=true;
        foreach(array_keys($users)as$userId)foreach(self::rows($userId)as$row)if(empty($row['period_initialized']))OperationGuard::write($DB->update('glpi_plugin_demandas_schedule_versions',['effective_to'=>$row['effective_to'],'period_initialized'=>1],['id'=>(int)$row['id'],'period_initialized'=>0]));
    }

    public static function seed(int $userId, array $settings): void
    {
        global $DB;
        if (self::rows($userId)) return;
        OperationGuard::write($DB->insert('glpi_plugin_demandas_schedule_versions', [
            'users_id'=>$userId,'effective_from'=>self::BASELINE,
            'settings_json'=>json_encode(self::snapshot($settings), JSON_THROW_ON_ERROR),
            'reason'=>'Configuração anterior preservada na implantação das vigências.',
            'created_by'=>0,'date_creation'=>date('Y-m-d H:i:s'),'period_initialized'=>1,
        ]));
    }

    public static function resolve(array $rows, string $date, array $fallback): array
    {
        $row=self::at($rows,$date);
        if ($row) {
            $fallback = array_replace($fallback, json_decode($row['settings_json'], true, 512, JSON_THROW_ON_ERROR));
            $fallback['schedule_from'] = $row['effective_from'];
            $fallback['schedule_id'] = (int)$row['id'];
            $fallback['schedule_revision'] = self::revision($row);
        }
        return $fallback;
    }

    public static function blocked(array $rows, string $date): bool
    {
        if(!$rows&&$date<self::TRANSITION)return false;
        $row=self::at($rows,$date);if(!$row)return true;
        return $date>=self::TRANSITION&&$row['effective_from']<self::TRANSITION&&(!$row['confirmed_from']||$row['confirmed_from']>$date);
    }

    public static function at(array $rows,string $date):?array
    {
        $found=null;
        foreach($rows as$i=>$row){
            if($row['effective_from']>$date)break;
            $end=array_key_exists('effective_to',$row)?$row['effective_to']:(isset($rows[$i+1])?date('Y-m-d',strtotime($rows[$i+1]['effective_from'].' -1 day')):null);
            if(!empty($row['is_removed'])||(isset($row['is_enabled'])&&!$row['is_enabled'])||($end!==null&&$date>$end))continue;
            $row['effective_to']=$end;$found=$row;
        }
        return $found;
    }

    public static function active(array $rows, string $date): ?array
    {
        $active=self::at($rows,$date);
        if($active)$active['effective_until']=$active['effective_to']?date('Y-m-d',strtotime($active['effective_to'].' +1 day')):null;
        return $active;
    }

    public static function revision(array $row): string
    {
        return hash('sha256', json_encode([$row['id'],$row['effective_from'],$row['settings_json'],$row['reason'],$row['effective_to']??null,$row['is_enabled']??1,$row['is_removed']??0,$row['confirmed_from']??null], JSON_THROW_ON_ERROR));
    }

    /** Caller holds the attendance lock and transaction, and records before/after audit. */
    public static function editActive(int $userId, int $id, string $revision, string $from, array $settings, string $reason): array
    {
        $row = self::active(self::rows($userId),date('Y-m-d'));
        if (!$row || (int)$row['id'] !== $id || !hash_equals(self::revision($row),$revision)) {
            throw new RuntimeException('A vigência ativa mudou. Atualize a página antes de editar.');
        }
        if ($from < self::TRANSITION || ($row['effective_to'] !== null && $from > $row['effective_to'])) {
            throw new RuntimeException('A data da alteração deve pertencer ao período da vigência ativa, sem atingir a próxima vigência.');
        }
        return WorkScheduleManager::change($userId,$from>$row['effective_from']?'split':'edit',$id,$revision,['effective_from'=>$from,'schedule_reason'=>$reason,'snapshot'=>$settings]);
    }

    public static function append(int $userId, string $from, array $settings, string $reason): array
    {
        $rows = array_values(array_filter(self::rows($userId),static fn($r)=>!$r['is_removed']));
        $last=end($rows);
        if ($last && $from <= $last['effective_from']) throw new RuntimeException('A nova vigência deve começar depois da última cadastrada. As jornadas anteriores são preservadas.');
        return WorkScheduleManager::change($userId,'create',0,'',['effective_from'=>$from,'schedule_reason'=>$reason,'snapshot'=>$settings]);
    }
}
