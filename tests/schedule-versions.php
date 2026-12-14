<?php
declare(strict_types=1);
if(getenv('GLPI_DB_HOST')!=='demandas-test-021-db')throw new RuntimeException('Somente banco descartável.');
require '/var/www/glpi/vendor/autoload.php';
(new Glpi\Kernel\Kernel('production',false))->boot();
use GlpiPlugin\Demandas\TimeManagementService as Times;
use GlpiPlugin\Demandas\WorkSchedule as Schedule;
use GlpiPlugin\Demandas\Profile as DP;
global $DB;
function ok(bool $yes,string $what):void{if(!$yes)throw new RuntimeException($what);echo "PASS: $what\n";}
function fails(callable $fn,string $text):void{$failed=false;try{$fn();}catch(Throwable $e){$failed=str_contains($e->getMessage(),$text);}ok($failed,'Recusa: '.$text);}
$user=new User();$uid=(int)$user->add(['name'=>'schedule-qa-'.bin2hex(random_bytes(5)),'entities_id'=>0,'is_active'=>1]);
ok($uid>0,'Usuário sintético criado');
$_SESSION['glpiID']=$uid;$_SESSION['glpiactiveentities']=[0];$_SESSION['glpiactiveentities_string']='0';
$_SESSION['glpiactiveprofile']=['interface'=>'central'];foreach(DP::definitions()as$key=>$_)$_SESSION['glpiactiveprofile'][$key]=READ;
$DB->insert('glpi_plugin_demandas_user_time_settings',['users_id'=>$uid,'work_start'=>'08:00:00','work_end'=>'18:18:00','lunch_minutes'=>90,'tolerance_minutes'=>0,'working_days_json'=>'[1,2,3,4,5]','openproject_user_href'=>'/api/v3/users/999','openproject_user_name'=>'QA sintético','bank_initial_minutes'=>123,'bank_start_date'=>'2026-01-01','state_code'=>'GO','municipality'=>'Cidade QA']);
$metadataUser=new User();$mid=(int)$metadataUser->add(['name'=>'schedule-metadata-'.bin2hex(random_bytes(5)),'entities_id'=>0,'is_active'=>1]);
$_SESSION['glpiID']=$mid;$metadataService=new Times();
$metadataService->saveSettings($mid,['work_start'=>'08:00','work_end'=>'17:00','lunch_minutes'=>60,'tolerance_minutes'=>5,'working_days'=>[1,2,3,4,5]]);
$metadataHistory=Schedule::rows($mid);
ok(count($metadataHistory)===1&&$metadataHistory[0]['effective_from']===Schedule::BASELINE,'Primeiro salvamento sem nova vigência já preserva baseline');
ok($metadataService->pointBlocked($mid,'2026-12-14'),'Metadados não liberam ponto na transição');
Schedule::seed($mid,$metadataService->settings($mid));ok(Schedule::rows($mid)===$metadataHistory,'Atualização não precisa acrescentar baseline após salvamento de metadados');
$_SESSION['glpiID']=$uid;
$t=new Times();Schedule::seed($uid,$t->settings($uid));
$old=[['time'=>'08:00'],['time'=>'12:00'],['time'=>'13:30'],['time'=>'18:18']];
$t->saveDay($uid,'2026-12-11',$old,'keep',[]);
$before=$t->month($uid,2026,12)['2026-12-11'];
$base=['work_start'=>'08:00','work_end'=>'18:00','lunch_minutes'=>120,'tolerance_minutes'=>0,'working_days'=>[1,2,3,4,5],'effective_from'=>'2026-12-14','schedule_reason'=>'Mudança interna para 40h'];
fails(fn()=>$t->saveDay($uid,'2026-12-14',$old,'keep',[]),'PONTO BLOQUEADO');
fails(fn()=>$t->savePunches($uid,'2026-12-14',['08:00']),'PONTO BLOQUEADO');
fails(fn()=>$t->saveDayPunches($uid,'2026-12-14',$old),'PONTO BLOQUEADO');
fails(fn()=>$t->saveAbsence($uid,['absence_date'=>'2026-12-14','kind'=>'unjustified']),'PONTO BLOQUEADO');
ok(count($DB->request(['FROM'=>'glpi_plugin_demandas_punches','WHERE'=>['users_id'=>$uid]]))===4,'Bloqueio sem gravação parcial');
$t->saveSettings($uid,$base);
ok($t->month($uid,2026,12)['2026-12-11']===$before,'Dia histórico preservado após jornada 40h');
ok((int)$t->settings($uid)['bank_initial_minutes']===123,'Saldo inicial preservado');
ok($t->settings($uid)['openproject_user_href']==='/api/v3/users/999','Mapeamento OpenProject preservado');
ok($t->settingsAt($uid,'2026-12-14')['state_code']==='GO'&&$t->settingsAt($uid,'2026-12-14')['municipality']==='Cidade QA','Localização anterior preservada sem campos no formulário');
$active=Schedule::active(Schedule::rows($uid),date('Y-m-d'));
$edit=array_replace($base,['schedule_action'=>'edit_active','schedule_id'=>$active['id'],'schedule_revision'=>Schedule::revision($active),'lunch_minutes'=>90,'schedule_reason'=>'Ajuste da vigência ativa']);
$t->saveSettings($uid,$edit);
ok($t->settingsAt($uid,'2026-12-14')['lunch_minutes']===90,'Edição ativa sem fatos atualiza a vigência');
fails(fn()=>$t->saveSettings($uid,$edit),'mudou');
$active=Schedule::active(Schedule::rows($uid),date('Y-m-d'));
$edit['schedule_revision']=Schedule::revision($active);$edit['lunch_minutes']=120;
$t->saveSettings($uid,$edit);
ok($t->month($uid,2026,12)['2026-12-11']===$before,'Edição ativa preserva dia anterior');
$active=Schedule::active(Schedule::rows($uid),date('Y-m-d'));$edit['schedule_revision']=Schedule::revision($active);$edit['lunch_minutes']=90;
$editBefore=Schedule::rows($uid);
$DB->doQuery("CREATE TRIGGER schedule_edit_fail_audit BEFORE INSERT ON glpi_plugin_demandas_time_audit FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Synthetic edit audit failure'");
try{$failed=false;try{$t->saveSettings($uid,$edit);}catch(Throwable){$failed=true;}ok($failed&&Schedule::rows($uid)===$editBefore,'Falha de auditoria reverte edição da ativa');}
finally{$DB->doQuery('DROP TRIGGER IF EXISTS schedule_edit_fail_audit');}

$t->saveDay($uid,'2026-12-14',[['time'=>'08:00'],['time'=>'12:00'],['time'=>'14:00'],['time'=>'18:00']],'keep',[]);
$day=$t->month($uid,2026,12)['2026-12-14'];ok($day['expected']===480&&$day['balance']===0,'Nova vigência calcula oito horas');
fails(fn()=>$t->saveSettings($uid,$base),'depois da última');
$next=array_replace($base,['effective_from'=>'2026-12-15','lunch_minutes'=>90,'schedule_reason'=>'Sobreposição com fato futuro']);
$t->saveDay($uid,'2026-12-16',[['time'=>'08:00'],['time'=>'18:00']],'keep',[]);
fails(fn()=>$t->saveSettings($uid,$next),'Existem marcações');
fails(fn()=>$t->saveSettings($uid,array_replace($next,['effective_from'=>'2099-01-01','schedule_reason'=>''])),'motivo');
$t->saveSettings($uid,array_replace($base,['effective_from'=>'2099-01-01','work_end'=>'18:00','lunch_minutes'=>96,'schedule_reason'=>'42 horas']));
$t->saveSettings($uid,array_replace($base,['effective_from'=>'2099-02-01','work_end'=>'18:18','lunch_minutes'=>90,'schedule_reason'=>'44 horas']));
ok($t->settingsAt($uid,'2099-01-04')['lunch_minutes']===96,'42h em nova vigência');
ok($t->settingsAt($uid,'2099-02-01')['lunch_minutes']===90,'44h em nova vigência');
ok($t->month($uid,2026,12)['2026-12-11']===$before,'Histórico intacto após três novas cargas');
$active=Schedule::active(Schedule::rows($uid),date('Y-m-d'));
$edit=array_replace($base,['schedule_action'=>'edit_active','schedule_id'=>$active['id'],'schedule_revision'=>Schedule::revision($active),'lunch_minutes'=>90,'schedule_reason'=>'Alteração protegida']);
fails(fn()=>$t->saveSettings($uid,$edit),'Existem marcações');
$edit['effective_from']='2026-12-17';$t->saveSettings($uid,$edit);
ok($t->settingsAt($uid,'2026-12-16')['lunch_minutes']===120&&$t->settingsAt($uid,'2026-12-17')['lunch_minutes']===90,'Edição divide período após fatos sem recalcular dias anteriores');
ok($t->settingsAt($uid,'2099-01-04')['lunch_minutes']===96&&$t->settingsAt($uid,'2099-02-01')['lunch_minutes']===90,'Edição ativa preserva vigências futuras');
$edit['schedule_id']=99999999;fails(fn()=>$t->saveSettings($uid,$edit),'mudou');
$edits=count($DB->request(['FROM'=>'glpi_plugin_demandas_time_audit','WHERE'=>['target_users_id'=>$uid,'action'=>'schedule.edit']]));ok($edits===3,'Edições auditadas com trilha anterior e posterior');
$history=Schedule::rows($uid);Schedule::seed($uid,$t->settings($uid));ok(Schedule::rows($uid)===$history,'Migração idempotente');
$state=Schedule::rows($uid);$settings=$t->settings($uid);
$DB->doQuery("CREATE TRIGGER schedule_fail_audit BEFORE INSERT ON glpi_plugin_demandas_time_audit FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Synthetic schedule audit failure'");
try { $failed=false;try{$t->saveSettings($uid,array_replace($base,['effective_from'=>'2099-03-01','schedule_reason'=>'Rollback']));}catch(Throwable){$failed=true;}ok($failed&&Schedule::rows($uid)===$state&&$t->settings($uid)===$settings,'Falha de auditoria reverte vigência e metadados'); }
finally { $DB->doQuery('DROP TRIGGER IF EXISTS schedule_fail_audit'); }
$_SESSION['glpiactiveprofile'][DP::VIEW_OWN_ATTENDANCE]=0;
$denied=false;try{$t->saveSettings($uid,$base);}catch(\Glpi\Exception\Http\AccessDeniedHttpException){$denied=true;}ok($denied,'Permissão de alteração própria continua obrigatória');
echo 'UID='.$uid."\n";
