<?php
declare(strict_types=1);
namespace GlpiPlugin\Demandas;

use RuntimeException;
use Session;

/** Schedule mutations share the caller's attendance lock, transaction and audit. */
final class WorkScheduleManager
{
    public static function change(int $userId,string $action,int $id,string $revision,array $input):array
    {
        TimeAccess::checkSettings($userId);
        if(!OperationGuard::inTransaction())throw new RuntimeException('A gestão de vigências exige uma transação de ponto.');
        if(!in_array($action,['create','split','edit','activate','deactivate','remove'],true))throw new RuntimeException('Operação de vigência inválida.');
        $before=WorkSchedule::rows($userId);$after=$before;$index=null;$selected=null;
        foreach($before as$i=>$row)if((int)$row['id']===$id){$index=$i;$selected=$row;break;}
        if($action!=='create'&&(!$selected||!hash_equals(WorkSchedule::revision($selected),$revision)))throw new RuntimeException('A vigência mudou. Atualize a página antes de editar.');
        $reason=trim((string)($input['schedule_reason']??''));
        if($reason===''||mb_strlen($reason)>500)throw new RuntimeException('Informe o motivo, com até 500 caracteres.');
        if($selected&&$selected['is_removed']&&$action!=='activate')throw new RuntimeException('Esta vigência foi removida. Use Ativar para restaurá-la antes de editar.');
        if(in_array($action,['create','split'],true)){
            $from=self::date((string)($input['effective_from']??''));
            if($from<WorkSchedule::TRANSITION)throw new RuntimeException('Novas vigências devem iniciar em 14/12/2026 ou depois.');
            foreach($before as$r)if($r['effective_from']===$from)throw new RuntimeException('Já existe uma vigência nesta data, inclusive no histórico removido. Edite ou restaure esse registro.');
            $settings=self::settings($input,$selected?json_decode($selected['settings_json'],true,512,JSON_THROW_ON_ERROR):[]);
            $to=$action==='split'?$selected['effective_to']:self::end($input['effective_to']??null);
            foreach($after as&$previous)if($previous['is_enabled']&&!$previous['is_removed']&&$previous['effective_from']<$from&&($previous['effective_to']===null||$previous['effective_to']>=$from))$previous['effective_to']=self::dayBefore($from);unset($previous);
            $after[]=['id'=>0,'users_id'=>$userId,'effective_from'=>$from,'effective_to'=>$to,'settings_json'=>json_encode($settings,JSON_THROW_ON_ERROR),'created_by'=>(int)Session::getLoginUserID(),'reason'=>$reason,'date_creation'=>date('Y-m-d H:i:s'),'is_enabled'=>1,'is_removed'=>0,'confirmed_from'=>$from,'period_initialized'=>1];
        }else{
            $row=$selected;$row['reason']=$reason;
            if($action==='deactivate')$row['is_enabled']=0;
            elseif($action==='remove'){
                $last=null;foreach($before as$r)if(!$r['is_removed'])$last=$r;
                if($selected['effective_from']===WorkSchedule::BASELINE||!$last||(int)$last['id']!==$id)throw new RuntimeException('Só a vigência mais nova pode ser removida. A configuração anterior é preservada.');
                $row['is_enabled']=0;$row['is_removed']=1;
            }else{
                $from=array_key_exists('effective_from',$input)?(string)$input['effective_from']:$row['effective_from'];
                if($row['effective_from']===WorkSchedule::BASELINE){
                    if($from!==WorkSchedule::BASELINE)throw new RuntimeException('O início original desconhecido não pode ser substituído. Ajuste o fim ou cadastre uma nova vigência.');
                }else{
                    $from=self::date($from);if($from<WorkSchedule::TRANSITION)throw new RuntimeException('O início deve ser em 14/12/2026 ou depois.');
                }
                $row['effective_from']=$from;
                if(array_key_exists('effective_to',$input))$row['effective_to']=self::end($input['effective_to']);
                $row['settings_json']=json_encode(self::settings($input,json_decode($selected['settings_json'],true,512,JSON_THROW_ON_ERROR)),JSON_THROW_ON_ERROR);
                if($action==='activate'){
                    $row['is_enabled']=1;$row['is_removed']=0;
                    // Explicit reactivation confirms the chosen previous schedule
                    // for the transition; merely changing metadata does not.
                    $row['confirmed_from']=max(WorkSchedule::TRANSITION,$from);
                }
                // Editing the previous schedule in this dedicated manager is
                // also an explicit confirmation, unlike saving bank metadata.
                if($action==='edit'&&$from===WorkSchedule::BASELINE)$row['confirmed_from']=WorkSchedule::TRANSITION;
                if($from!==$selected['effective_from']&&$row['is_enabled']){
                    foreach($after as&$previous)if((int)$previous['id']!==$id&&$previous['is_enabled']&&!$previous['is_removed']&&$previous['effective_to']===self::dayBefore($selected['effective_from'])){
                        if($from<=$previous['effective_from'])throw new RuntimeException('A data não pode apagar ou atravessar o início da vigência anterior.');
                        $previous['effective_to']=self::dayBefore($from);
                    }unset($previous);
                }
            }
            $after[$index]=$row;
        }
        usort($after,static fn($a,$b)=>strcmp($a['effective_from'],$b['effective_from']));
        self::validatePeriods($after);
        self::protectFacts($userId,$before,$after);
        self::persist($userId,$before,$after);
        return ['selected_before'=>$selected,'before'=>$before,'after'=>WorkSchedule::rows($userId),'operation'=>$action];
    }

    private static function settings(array $input,array $base):array
    {
        if(isset($input['snapshot']))return WorkSchedule::snapshot($input['snapshot']); // Already validated by saveSettings.
        $settings=$base;
        foreach(['work_start','work_end']as$field){
            $time=(string)($input[$field]??$base[$field]??'');
            if(!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](:00)?$/',$time))throw new RuntimeException('Informe horários válidos para a jornada.');
            $settings[$field]=substr($time,0,5).':00';
        }
        foreach(['lunch_minutes'=>360,'tolerance_minutes'=>60]as$field=>$max){
            $value=filter_var($input[$field]??$base[$field]??null,FILTER_VALIDATE_INT);
            if($value===false||$value<0||$value>$max)throw new RuntimeException('Intervalo ou tolerância inválidos.');$settings[$field]=$value;
        }
        $days=array_key_exists('working_days',$input)?(array)$input['working_days']:(json_decode($base['working_days_json']??'[]',true)?:[]);
        $days=array_values(array_intersect([1,2,3,4,5,6,7],array_map('intval',$days)));
        if(!$days)throw new RuntimeException('Selecione ao menos um dia de trabalho.');
        $settings['working_days_json']=json_encode($days,JSON_THROW_ON_ERROR);
        $minutes=static fn($t)=>(int)substr($t,0,2)*60+(int)substr($t,3,2);
        if($minutes($settings['work_end'])-$minutes($settings['work_start'])<=$settings['lunch_minutes'])throw new RuntimeException('Saída e intervalo devem formar uma jornada diária positiva.');
        $settings['state_code']=array_key_exists('state_code',$base)?$base['state_code']:'';$settings['municipality']=array_key_exists('municipality',$base)?$base['municipality']:'';
        return WorkSchedule::snapshot($settings);
    }

    private static function validatePeriods(array $rows):void
    {
        $last=null;$starts=[];
        foreach($rows as$row){
            if(isset($starts[$row['effective_from']]))throw new RuntimeException('Já existe uma vigência com esse início.');$starts[$row['effective_from']]=true;
            if($row['effective_to']!==null&&$row['effective_to']<$row['effective_from'])throw new RuntimeException('O fim não pode ser anterior ao início da vigência.');
            if(!$row['is_enabled']||$row['is_removed'])continue;
            if($last&&($last['effective_to']===null||$last['effective_to']>=$row['effective_from']))throw new RuntimeException('Os períodos se sobrepõem. Desative a vigência conflitante ou ajuste as datas antes de ativar outra.');
            $last=$row;
        }
    }

    private static function protectFacts(int $userId,array $before,array $after):void
    {
        global $DB;$dates=[];
        foreach($DB->request(['SELECT'=>'punch_at','FROM'=>'glpi_plugin_demandas_punches','WHERE'=>['users_id'=>$userId]])as$row)$dates[substr($row['punch_at'],0,10)]=true;
        foreach($DB->request(['SELECT'=>'absence_date','FROM'=>'glpi_plugin_demandas_absences','WHERE'=>['users_id'=>$userId]])as$row)$dates[$row['absence_date']]=true;
        $fallback=(new TimeManagementService())->settings($userId);
        foreach($before as$old)foreach($after as$new)if((int)$old['id']===(int)$new['id']&&WorkSchedule::snapshot(json_decode($old['settings_json'],true,512,JSON_THROW_ON_ERROR))!=WorkSchedule::snapshot(json_decode($new['settings_json'],true,512,JSON_THROW_ON_ERROR))){
            foreach(array_keys($dates)as$date)if($date>=$old['effective_from']&&($old['effective_to']===null||$date<=$old['effective_to']))throw new RuntimeException('Existem marcações ou ausências no período desta jornada. Os parâmetros não podem ser alterados, mesmo com a vigência desativada, para preservar o histórico.');
        }
        foreach(array_keys($dates)as$date)if(WorkSchedule::snapshot(WorkSchedule::resolve($before,$date,$fallback))!=WorkSchedule::snapshot(WorkSchedule::resolve($after,$date,$fallback)))throw new RuntimeException('Existem marcações ou ausências em '.date('d/m/Y',strtotime($date)).' que seriam afetadas. A operação foi bloqueada para preservar os saldos históricos.');
    }

    private static function persist(int $userId,array $before,array $after):void
    {
        global $DB;$existing=[];foreach($before as$row)$existing[(int)$row['id']]=$row;
        $columns=['effective_from','effective_to','settings_json','is_enabled','is_removed','confirmed_from','reason','period_initialized'];
        foreach($after as$row){
            $id=(int)$row['id'];$data=array_intersect_key($row,array_flip($columns));$data['period_initialized']=1;
            if($id===0){$data+=['users_id'=>$userId,'created_by'=>(int)Session::getLoginUserID(),'date_creation'=>date('Y-m-d H:i:s')];OperationGuard::write($DB->insert('glpi_plugin_demandas_schedule_versions',$data));}
            elseif($data!=array_intersect_key($existing[$id],array_flip($columns)))OperationGuard::write($DB->update('glpi_plugin_demandas_schedule_versions',$data+['date_mod'=>date('Y-m-d H:i:s'),'updated_by'=>(int)Session::getLoginUserID()],['id'=>$id,'users_id'=>$userId]));
        }
    }

    private static function date(string $date):string
    {
        if(!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/',$date,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])||(int)$m[1]<1000)throw new RuntimeException('Informe uma data válida.');return $date;
    }
    private static function end(mixed $date):?string{return $date===null||$date===''?null:self::date((string)$date);}
    private static function dayBefore(string $date):string{return date('Y-m-d',strtotime($date.' -1 day'));}
}
