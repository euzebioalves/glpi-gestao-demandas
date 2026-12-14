<?php
declare(strict_types=1);
if (getenv('GLPI_DB_HOST') !== 'demandas-test-021-db') throw new RuntimeException('Somente banco descartável.');
require '/var/www/glpi/vendor/autoload.php';
(new Glpi\Kernel\Kernel('production', false))->boot();
use GlpiPlugin\Demandas\TimeManagementService as Times;
use GlpiPlugin\Demandas\WorkSchedule as Schedule;
use GlpiPlugin\Demandas\Profile as DP;
global $DB;
function check(bool $yes, string $message): void { if (!$yes) throw new RuntimeException($message); echo "PASS: $message\n"; }
function rejected(callable $fn, string $text): void { $caught=false; try {$fn();} catch(Throwable $e) {$caught=str_contains($e->getMessage(),$text);} check($caught,'Recusa: '.$text); }
$user=new User(); $uid=(int)$user->add(['name'=>'maintenance-qa-'.bin2hex(random_bytes(6)),'entities_id'=>0,'is_active'=>1]);
$_SESSION['glpiID']=$uid; $_SESSION['glpiactiveentities']=[0]; $_SESSION['glpiactiveentities_string']='0';
$_SESSION['glpiactiveprofile']=['interface'=>'central']; foreach(DP::definitions() as $key=>$_) $_SESSION['glpiactiveprofile'][$key]=READ;
$DB->insert('glpi_plugin_demandas_user_time_settings',['users_id'=>$uid,'work_start'=>'08:00:00','work_end'=>'18:00:00','lunch_minutes'=>90,'tolerance_minutes'=>5,'working_days_json'=>'[1,2,3,4,5]','bank_start_date'=>'2026-12-01']);
$t=new Times(); Schedule::seed($uid,$t->settings($uid));
// A point captured by 0.37 before the update, not by bypassing the new service.
$DB->insert('glpi_plugin_demandas_punches',['users_id'=>$uid,'punch_at'=>'2026-12-14 08:03:00','source'=>'manual','created_by'=>$uid,'note'=>'QA anterior']);
$row=$DB->request(['FROM'=>'glpi_plugin_demandas_punches','WHERE'=>['users_id'=>$uid]])->current();
$record=['id'=>$row['id'],'time'=>'08:03','note'=>'QA anterior'];
check($t->pointBlocked($uid,'2026-12-14'),'Nova marcação bloqueada sem vigência');
$t->saveDay($uid,'2026-12-14',[],'keep',[]);
check(count($t->month($uid,2026,12)['2026-12-14']['punches'])===0,'Exclusão própria liberada antes de configurar vigência');
rejected(fn()=>$t->saveDay($uid,'2026-12-14',[['time'=>'08:00']],'keep',[]),'PONTO BLOQUEADO');
$DB->insert('glpi_plugin_demandas_punches',$row);
$record['time']='08:04'; $record['note']='Correção QA';
$t->saveDay($uid,'2026-12-14',[$record],'keep',[]);
check($t->month($uid,2026,12)['2026-12-14']['punches'][0]['punch_at']==='2026-12-14 08:04:00','Edição própria de registro existente liberada');
rejected(fn()=>$t->saveDay($uid,'2026-12-14',[$record,['time'=>'12:00']],'keep',[]),'PONTO BLOQUEADO');
check(count($t->month($uid,2026,12)['2026-12-14']['punches'])===1,'Tentativa de inclusão não deixa gravação parcial');
$DB->insert('glpi_plugin_demandas_punches',['users_id'=>$uid,'punch_at'=>'2026-12-13 09:00:00','source'=>'manual','created_by'=>$uid]);
$wrongDay=(int)$DB->insertId();
rejected(fn()=>$t->saveDay($uid,'2026-12-14',[['id'=>$wrongDay,'time'=>'09:00']],'keep',[]),'PONTO BLOQUEADO');
$_SESSION['glpiactiveprofile'][DP::VIEW_OWN_ATTENDANCE]=0;
$selfDenied=false;try{$t->saveDay($uid,'2026-12-14',[],'keep',[]);}catch(Glpi\Exception\Http\AccessDeniedHttpException){$selfDenied=true;}check($selfDenied,'Direito próprio continua obrigatório mesmo para excluir');
$_SESSION['glpiactiveprofile'][DP::VIEW_OWN_ATTENDANCE]=READ;
$before=$t->month($uid,2026,12)['2026-12-14']['punches'];
$DB->doQuery("CREATE TRIGGER maintenance_fail_audit BEFORE INSERT ON glpi_plugin_demandas_time_audit FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Synthetic failure'");
try {$failed=false; try {$t->saveDay($uid,'2026-12-14',[],'keep',[]);} catch(Throwable) {$failed=true;} check($failed&&$t->month($uid,2026,12)['2026-12-14']['punches']===$before,'Falha na auditoria reverte exclusão');}
finally {$DB->doQuery('DROP TRIGGER IF EXISTS maintenance_fail_audit');}
$actor=new User();$actorId=(int)$actor->add(['name'=>'maintenance-actor-'.bin2hex(random_bytes(6)),'entities_id'=>0,'is_active'=>1]);
$_SESSION['glpiID']=$actorId;
// Explicit self-test scope membership is established through a native profile association.
$profile=new Profile();$pid=(int)$profile->add(['name'=>'Maintenance QA '.bin2hex(random_bytes(5)),'interface'=>'central']);
$pu=new Profile_User();$pu->add(['users_id'=>$uid,'profiles_id'=>$pid,'entities_id'=>0,'is_recursive'=>0]);
$_SESSION['glpiactiveprofile'][DP::MANAGE_ATTENDANCE]=0;
$denied=false;try{$t->saveDay($uid,'2026-12-14',[],'keep',[]);}catch(Glpi\Exception\Http\AccessDeniedHttpException){$denied=true;}check($denied,'Colega sem gestão não exclui ponto de terceiro');
$_SESSION['glpiactiveprofile'][DP::MANAGE_ATTENDANCE]=READ;
$t->saveDay($uid,'2026-12-14',[],'keep',[]);
check(count($t->month($uid,2026,12)['2026-12-14']['punches'])===0,'Administrador autorizado exclui ponto de outro usuário');
$audit=$DB->request(['FROM'=>'glpi_plugin_demandas_time_audit','WHERE'=>['target_users_id'=>$uid,'action'=>'punches.sync'],'ORDER'=>'id DESC','LIMIT'=>1])->current();
$details=json_decode($audit['details_json'],true,512,JSON_THROW_ON_ERROR);
check((int)$audit['actor_users_id']===$actorId&&count($details['before'])===1&&$details['after']===[],'Exclusão registra ator, alvo e conteúdo anterior na auditoria');
$_SESSION['glpiID']=$uid;
$t->saveSettings($uid,['work_start'=>'08:00','work_end'=>'18:00','lunch_minutes'=>120,'tolerance_minutes'=>5,'working_days'=>[1,2,3,4,5],'effective_from'=>'2026-12-14','schedule_reason'=>'QA transição 40 horas']);
check(!$t->pointBlocked($uid,'2026-12-14'),'Após exclusão explícita, nova vigência desbloqueia a data');
// Synthetic monthly composition: sum visible days, absence-only debit, current incomplete day.
$minutes=[1=>539,2=>498,3=>525,4=>515,7=>528,8=>147,10=>483,11=>564];
foreach($minutes as $day=>$worked) {$date=sprintf('2026-12-%02d',$day);$t->saveDay($uid,$date,[['time'=>'08:00'],['time'=>sprintf('%02d:%02d',8+intdiv($worked,60),$worked%60)]],'keep',[]);}
$t->syncDayAbsence($uid,'2026-12-09','set',['absence_kind'=>'unjustified','absence_scope'=>'whole']);
$t->saveDay($uid,'2026-12-14',[['time'=>'08:03']],'keep',[]);
$days=$t->month($uid,2026,12);$monthly=array_sum(array_column($days,'balance'));
check($monthly===-1276,'Composição mensal: -21h16 com ausência integral e dia atual incompleto');
check($monthly-$days['2026-12-14']['balance']===-796,'Até ontem: -13h16, sem o débito provisório de hoje');
check($days['2026-12-09']['balance']===-510,'Falta integral anterior à transição debita 8h30');
check($days['2026-12-14']['balance']===-480,'Hoje incompleto debita provisoriamente 8h');
check($days['2026-12-15']['balance']===0,'Dia sem fatos permanece neutro');
check($t->balance($uid)-$t->balance($uid,true)===-480,'Consolidado exclui somente o dia incompleto');
check($t->bankLedger($uid)['current_minutes']===$t->balance($uid),'Extrato e acumulado usam o mesmo cálculo por vigência');
echo "PASS: manutenção sem migração de dados/permissões e cálculo histórico preservado\n";
