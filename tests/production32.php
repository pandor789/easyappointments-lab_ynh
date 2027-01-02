<?php
try {
// Loaded only inside the disposable CLI test runner.
assert(is_cli());
$provider=$this->providers_model->get()[0];
$id=(int)$provider['id'];
if (getenv('EA_BOOKING_FIXTURE')==='1') {
    if (!is_cli() || getenv('GITHUB_ACTIONS')!=='true' || Config::DB_HOST!=='127.0.0.1' || Config::DB_PASSWORD!=='fake-password-ci-only') throw new RuntimeException('Invalid fixture');
    require_once APPPATH.'libraries/Booking_commit.php';
    $this->load->model(['appointments_model','consents_model']);
    $db=$this->db;
    $a=$db->get_where('appointments',['notes'=>'CI concurrent'])->row_array();
    assert($a && $a['id_users_provider']==$id);
    $tz=$provider['timezone'];
    $start=new DateTimeImmutable($a['start_datetime'],new DateTimeZone($tz));
    $client=(int)$a['id_users_customer'];
    $slot=static function(int $offset,int $duration,string $zone) use ($start):array {
        $at=$start->modify("$offset minutes")->setTimezone(new DateTimeZone($zone));
        return ['start_datetime'=>$at->format('Y-m-d H:i:s'),'end_datetime'=>$at->modify("+$duration minutes")->format('Y-m-d H:i:s')];
    };
    foreach ([$tz,'America/New_York','Asia/Tokyo'] as $zone) {
        foreach ([[-15,30,true],[15,30,true],[-20,75,true],[5,10,true],[30,30,false],[-30,30,false]] as [$offset,$duration,$expected])
            assert(Booking_commit::customerBusy($client,$slot($offset,$duration,$zone),$zone)===$expected);
        assert(!Booking_commit::customerBusy($client,['id'=>$a['id']]+$slot(0,30,$zone),$zone));
    }
    // The existing fixture contains exactly one internal appointment, 10:00–10:30.
    $this->load->library('availability');
    $service=$this->services_model->find($a['id_services']);
    $service['duration']=30;
    $service['attendants_number']=1;
    $date=$start->format('Y-m-d');
    $dayProvider=$provider;
    $dayProvider['settings']['working_plan']=json_encode([strtolower($start->format('l'))=>['start'=>'09:00','end'=>'16:00','breaks'=>[]]]);
    $sid=(int)$a['id_services'];
    $free=fn($policy,$exclude=null)=>$this->availability->get_available_hours($date,$service,$dayProvider,$exclude,$policy);
    $active=Rdv_plan::read($id);
    assert($active===['revision'=>'initial','policy'=>[]]);
    $plain=$free(null);
    assert(in_array('09:00',$plain,true) && in_array('10:30',$plain,true) && !in_array('10:00',$plain,true));
    foreach (['quota'=>1,'week'=>1,'minutes'=>59,'lead'=>720,'horizon'=>1] as $limit=>$value) {
        assert(!$free(['limits'=>[0=>[$limit=>$value]]]));
    }
    assert($free(['limits'=>[0=>['minutes'=>60]]])===$plain);
    assert($free(['limits'=>[$sid+500=>['quota'=>1]]])===$plain);
    assert(!$free(['limits'=>[$sid=>['quota'=>1]]]));
    assert($free(['dates'=>[$date=>false]])===[]);
    $period=['dates'=>[$date=>['start'=>'13:00','end'=>'14:00']]];
    $special=$free($period);
    assert(in_array('13:00',$special,true) && !in_array('09:00',$special,true));
    $closed=$dayProvider;
    $closed['settings']['working_plan']='{}';
    assert(!$this->availability->get_available_hours($date,$service,$closed));
    assert($this->availability->get_available_hours($date,$service,$closed,null,$period)===$special);
    $distance=$free(['limits'=>[0=>['before'=>10,'after'=>20,'gap'=>15]]]);
    assert(in_array('09:00',$distance,true) && !in_array('09:30',$distance,true)
        && !in_array('10:30',$distance,true) && in_array('11:00',$distance,true));
    assert(!in_array('11:00',$free(['limits'=>[0=>['gap'=>31]]]),true));
    assert($free(null)===$plain && $db->count_all('rdv_planning')===0);
    $zeros=array_fill_keys(array_keys(Rdv_plan::FIELDS),0);
    $zone=new DateTimeZone($tz);
    $sample=Rdv_plan::draft([],0,['quota'=>1]+$zeros,$date,$zone);
    assert(Rdv_plan::draft($sample,0,$zeros,$date,$zone)===[]);
    foreach ([['before'=>-1],['week'=>701],['quota'=>'2.2'],['exception'=>'open','opens'=>'19:00','closes'=>'09:30']] as $bad) {
        try { Rdv_plan::draft([],0,$bad+$zeros,$date,$zone); assert(false); }
        catch (InvalidArgumentException $expected) {}
    }
    Rdv_plan::save($id,$active['revision'],$sample);
    assert(!$free(null) && in_array('10:00',$free(null,(int)$a['id']),true));
    assert(Rdv_plan::conflict($a,$a)==='');
    try { Rdv_plan::save($id,'initial',[]); assert(false); } catch(RuntimeException $expected) {}
    $second=$slot(90,30,$tz)+['id_services'=>$sid,'id_users_provider'=>$id,'id_users_customer'=>$client];
    assert(str_contains(Rdv_plan::conflict($second),'Quota'));
    try {
        Booking_commit::reserve($second,false,fn()=>$id);
        assert(false);
    } catch (RuntimeException $expected) { assert($expected->getMessage()===lang('requested_hour_is_unavailable')); }
    assert($db->count_all('appointments')===1 && $db->count_all('appointment_notification_outbox')===1);
    Rdv_plan::save($id,Rdv_plan::read($id)['revision'],[]);
    assert($free(null)===$plain);
    fwrite(STDERR,"PLANNING_DEFAULTS_LIMITS_SPACING_OPEN_CLOSE_STALE_ROLLBACK_OK\n");
    $person=['first_name'=>'Synthetic','last_name'=>'Rollback','email'=>'rollback@example.org','phone_number'=>'0102030405',
        'city'=>'Bordeaux','address'=>'Test','zip_code'=>'33000','timezone'=>$tz];
    $invalid=$slot(80,30,$tz)+['id_users_provider'=>$id,'id_services'=>$a['id_services'],'color'=>'bad-color','notes'=>'Test'];
    $before=$db->count_all('users');
    $terms=setting('display_terms_and_conditions');
    setting(['display_terms_and_conditions'=>'1']);
    $consents=$db->count_all('consents');
    try {
        Booking_commit::reserve($invalid,false,fn()=>$id,$person,array_intersect_key($person,array_flip(['first_name','last_name','email']))+['ip'=>'127.0.0.1']);
        assert(false);
    } catch (InvalidArgumentException $e) { assert(str_contains($e->getMessage(),'color')); }
    assert($db->count_all('users')===$before && !$this->customers_model->exists($person));
    assert($db->count_all('consents')===$consents);
    $db->trans_begin();
    $valid=$invalid;
    unset($valid['color']);
    $consent=array_intersect_key($person,array_flip(['first_name','last_name','email']))+['ip'=>'127.0.0.1'];
    $created=Booking_commit::reserve($valid,false,fn()=>$id,$person,$consent);
    assert($created && $this->customers_model->exists($person));
    assert($db->count_all('consents')===$consents+1);
    $prior=$this->appointments_model->find($created);
    $edit=['id'=>$created]+$slot(100,30,$tz)+$valid;
    assert(Booking_commit::reserve($edit,true,fn()=>$id,$person,null,$prior)===$created);
    try {
        Booking_commit::reserve($edit,true,fn()=>$id,$person,null,$prior);
        assert(false);
    } catch (RuntimeException $e) { assert($e->getMessage()===lang('requested_hour_is_unavailable')); }
    $db->trans_rollback();
    fwrite(STDERR,"PUBLIC_SAVE_EDIT_STALE_REVISION_OK\n");
    setting(['display_terms_and_conditions'=>$terms]);
    fwrite(STDERR,"CUSTOMER_OVERLAP_ZONES_AND_ATOMIC_ROLLBACK_OK\n");
    $db->trans_begin();
    $key=['appointment_id'=>$a['id']];
    $table='appointment_notification_outbox';
    $job=fn()=>$db->get_where($table,$key)->row_array();
    $n=0;
    $send=function()use($db,$table,$key,&$n,$job) {
        ++$n;
        $lock='ea-caldav-'.substr(hash('sha256',$db->database.':'.$db->dbprefix),0,40);
        assert((int)$db->query('SELECT IS_FREE_LOCK(?) AS ok',[$lock])->row()->ok===1);
        assert($job()['state']==='sending');
        $db->update($table,['revision'=>str_repeat('c',64),'state'=>'waiting'],$key);
        return true;
    };
    $t=time();
    Appointment_notification_outbox::process($t,$send);
    assert($job()['state']==='verified' && $n===0);
    Appointment_notification_outbox::process($t+32,$send);
    assert($n===1 && $job()['state']==='waiting' && $job()['revision']===str_repeat('c',64));
    $db->update($table,['revision'=>Caldav_journal::localHash($a),'state'=>'verified','verified_at'=>gmdate('Y-m-d H:i:s',$t)],$key);
    Appointment_notification_outbox::process($t+33,static fn()=>false);
    assert($job()['state']==='uncertain');
    Appointment_notification_outbox::process($t+78,$send);
    assert($n===1);
    $db->update($table,['state'=>'verified'],$key);
    Appointment_notification_outbox::process($t+80,static fn()=>true);
    assert($job()['state']==='sent');
    $db->trans_rollback();
    fwrite(STDERR,"SMTP_UNLOCKED_NEW_REVISION_AND_NO_REPLAY_OK\n");
    return;
}
if (getenv('EA_SMS_FIXTURE')==='1') {
    if (!is_cli() || getenv('GITHUB_ACTIONS')!=='true' || Config::DB_HOST!=='127.0.0.1' || Config::DB_PASSWORD!=='fake-password-ci-only') throw new RuntimeException('Invalid fixture');
    require_once APPPATH.'libraries/Free_sms.php';
    $this->db->trans_begin();
    $a=$this->db->get_where('appointments',['notes'=>'CI concurrent'])->row_array();
    assert($a && $a['id_users_provider']==$id);
    $c=['first_name'=>'Léa','last_name'=>"Noël, Test;\r\nNOTE:fiction",'phone_number'=>'+33 6 00 00 00 00',
        'email'=>'card@example.invalid','id'=>(int)$a['id_users_customer']];
    $a['owavi_organisation']='École, A & B';
    $p=array_replace($provider,['email'=>'organizer@example.invalid']);
    $mail=new PHPMailer\PHPMailer\PHPMailer(true);
    foreach (['customer','admin','secretary'] as $role) Client_card::attach($mail,$role,$p['email'],$p,$c,$a);
    Client_card::attach($mail,'provider','other@example.invalid',$p,$c,$a);
    assert(!$mail->getAttachments());
    Client_card::attach($mail,'provider',$p['email'],$p,$c,$a);
    $attachments=$mail->getAttachments();
    assert(count($attachments)===1 && $attachments[0][1]==='Client.vcf' && $attachments[0][4]==='text/vcard');
    $card=Sabre\VObject\Reader::read($attachments[0][0]);
    assert((string)$card->CATEGORIES==='Client' && str_contains((string)$card->FN,'Léa Noël'));
    assert((string)$card->EMAIL===$c['email'] && (string)$card->TEL===$c['phone_number'] && !isset($card->NOTE));
    assert($card->ORG->getParts()[0]===$a['owavi_organisation']);
    assert(!str_contains($attachments[0][0],$a['hash']) && !str_contains($attachments[0][0],'CI concurrent'));
    $c['last_name']='Autre';
    assert((string)$card->UID===(string)Sabre\VObject\Reader::read(Client_card::build($c,$a))->UID);
    assert(Client_card::phone(['phone_number'=>'+1 (000) 000-0000'])==='');
    fwrite(STDERR,"VCARD_ORGANIZER_ONLY_ROUNDTRIP_OK\n");
    $this->db->update('users',['phone_number'=>$c['phone_number'],'email'=>$c['email']],['id'=>$c['id']]);
    $sent=[];
    $mock=function($user,$secret,$message) use (&$sent) {
        $sent[]=[$user,$secret,$message];
        return 200;
    };
    $time=new DateTimeImmutable($a['start_datetime'],new DateTimeZone($p['timezone']));
    $due=$time->getTimestamp()-3600;
    $run=static fn($ts)=>Free_sms::process($ts,$mock);
    $run($due);
    assert(!$sent);
    Free_sms::save($id,'12345678','fake+token&123',60,15,true,false);
    $run($due);
    assert(!$sent);
    assert(!str_contains(json_encode($this->db->get('rdv_sms_profiles')->result_array()),'fake+token'));
    assert(Free_sms::probe($id,$mock)==='accepted' && Free_sms::probe($id,$mock)==='wait');
    assert(count($sent)===1 && !str_contains($sent[0][2],$c['email']));
    $sent=[];
    try { Free_sms::save($id,'','',15,60,true,true); assert(false); } catch(InvalidArgumentException $e) {}
    Free_sms::save($id,'','',60,15,true,true);
    $run($due-1);
    assert(!$sent);
    $run($due);
    $run($due+20);
    assert(count($sent)===1 && $sent[0][0]==='12345678' && $sent[0][1]==='fake+token&123');
    assert(str_contains($sent[0][2],$c['email']) && str_contains($sent[0][2],$c['phone_number']) && !str_contains($sent[0][2],'CI concurrent'));
    $where=['id'=>$a['id']];
    $this->db->update('appointments',['status'=>'Annulé'],$where);
    $run($due+2700);
    $this->db->update('appointments',['status'=>'Booked','is_unavailability'=>1],$where);
    $run($due+2700);
    assert(count($sent)===1);
    $this->db->update('appointments',['is_unavailability'=>0,'start_datetime'=>$time->modify('+2 hours')->format('Y-m-d H:i:s')],$where);
    $run($due+2700);
    assert(count($sent)===1);
    Free_sms::save($id,'','',60,15,false,true);
    $run($due+7200);
    $run($due+7200+2700);
    assert(count($sent)===3 && !str_contains($sent[1][2],$c['email']) && !str_contains($sent[2][2],$c['phone_number']));
    $this->db->update('appointments',['start_datetime'=>$time->modify('+4 hours')->format('Y-m-d H:i:s')],$where);
    Free_sms::process($due+14400,static fn()=>0);
    $run($due+14410);
    $run($due+14400+2700+301);
    $history=Free_sms::status($id)['attempts'];
    assert(count($sent)===3 && $history[0]['result']==='late' && $history[1]['result']==='unknown');
    $trigger=$due+14400+3600;
    assert(Free_sms::retry($id,(int)$a['id'],$trigger,60,$mock,$trigger-300)==='accepted');
    assert(Free_sms::retry($id,(int)$a['id'],$trigger,60,$mock,$trigger-240)==='stale');
    assert(count($sent)===4);
    $this->db->update('appointments',['start_datetime'=>$time->modify('+6 hours')->format('Y-m-d H:i:s')],$where);
    assert(Free_sms::retry($id,(int)$a['id'],$trigger,15,$mock,$trigger-240)==='stale');
    $run($due+21600+720);
    assert(count($sent)===5);
    $this->db->update('appointments',['start_datetime'=>$time->modify('+8 hours')->format('Y-m-d H:i:s')],$where);
    $run($due+28800+2700);
    assert(count($sent)===6 && in_array('replaced',array_column(Free_sms::status($id)['attempts'],'result'),true));
    fwrite(STDERR,"SMS_FREE_BOUNDED_CATCHUP_MANUAL_RETRY_OK\n");
    assert(Free_sms::result(403)==='denied' && Free_sms::result(402)==='quota');
    $this->db->delete('appointments',$where);
    $run($due+14400+2700);
    assert(count($sent)===6);
    Free_sms::forget($id);
    assert(!Free_sms::status($id));
    $this->db->trans_rollback();
    fwrite(STDERR,"SMS_FREE_TEST_DELAYS_MOVE_CANCEL_PRIVACY_DEDUP_OK\n");
    return;
}
if ($scenario=getenv('EA_VISUAL_STALE')) {
    if (!is_cli() || getenv('GITHUB_ACTIONS')!=='true' || Config::DB_HOST!=='127.0.0.1' || Config::DB_PASSWORD!=='fake-password-ci-only') throw new RuntimeException('Invalid fixture');
    if (in_array($scenario,['rules','remove_rules'],true)) {
        $fake=[
            Outlook_calendar_store::class=>['https://outlook.office.com/test/fixture.ics','Congés'],
            Outlook_secondary::class=>['https://outlook.office.com/test/other.ics','Vacances'],
            Dav_secondary::class=>[json_encode(['https://calendar.example.invalid/dav/cal/','demo','fixture-password']),'RTT'],
        ];
        foreach ($fake as $store=>[$url,$term]) {
            if ($scenario==='remove_rules') { $store::disconnect($provider); continue; }
            $reader=static fn()=>[];
            $store::connect($provider,$url,$reader);
            $store::configureRules($provider,$store::ruleForm($provider)['version'],
                new Calendar_title_rules(['terms'=>[$term],'mode'=>'exact','visible'=>false]),true,$reader);
        }
    } elseif ($scenario==='age') {
        Outlook_secondary::connect($provider,'https://outlook.office.com/test/expired.ics',static fn()=>[]);
        Outlook_secondary::rename($provider,'Outlook ESTACA test');
        $this->db->update('outlook_secondary',['last_success'=>gmdate('Y-m-d H:i:s',time()-1469),'attempt_token'=>str_repeat('a',32),'last_attempt'=>gmdate('Y-m-d H:i:s')],['provider_id'=>$id]);
    } elseif ($scenario==='renew') {
        $this->db->update('outlook_secondary',['attempt_token'=>null,'last_attempt'=>gmdate('Y-m-d H:i:s',time()-301)],['provider_id'=>$id]);
        if (!Outlook_secondary::refresh($provider,false,static fn()=>[])) throw new RuntimeException('Fixture refresh failed');
    } elseif ($scenario==='clear') Outlook_secondary::disconnect($provider);
    return;
}
$zone=new DateTimeZone($provider['timezone']);
$day=new DateTimeImmutable('tomorrow',$zone);
if ($race=getenv('EA_RACE')) {
    if (!is_cli() || getenv('GITHUB_ACTIONS')!=='true' || Config::DB_HOST!=='127.0.0.1' || Config::DB_PASSWORD!=='fake-password-ci-only') throw new RuntimeException('Invalid fixture');
    require_once APPPATH.'libraries/Booking_commit.php';
    $this->load->model('appointments_model');
    $this->load->library('availability');
    $service=$this->services_model->get()[0];
    $service['attendants_number']=1;
    $service['duration']=30;
    $customer=$this->customers_model->get()[0];
    $day=$day->modify('+5 days');
    $provider['settings']['working_plan']=json_encode([strtolower($day->format('l'))=>['start'=>'09:00','end'=>'16:00','breaks'=>[]]]);
    $test=['id_users_provider'=>$id,'id_users_customer'=>$customer['id'],'id_services'=>$service['id'],
        'start_datetime'=>$day->format('Y-m-d 10:00:00'),'end_datetime'=>$day->format('Y-m-d 10:30:00'),'notes'=>'CI concurrent'];
    if (getenv('EA_QUOTA')==='1' && $race==='b') {
        $test['start_datetime']=$day->format('Y-m-d 13:00:00');
        $test['end_datetime']=$day->format('Y-m-d 13:30:00');
    }
    $ready=getenv('RUNNER_TEMP').'/rdv-race-';
    touch($ready.$race);
    for($i=0;$i<200 && (!is_file($ready.'a') || !is_file($ready.'b'));$i++) usleep(25000);
    if ($i===200) throw new RuntimeException('Barrier timed out');
    try {
        Booking_commit::reserve($test,false,function($slot)use($day,$service,$provider,$id){
            $times=$this->availability->get_available_hours($day->format('Y-m-d'),$service,$provider);
            usleep(350000);
            return in_array(substr($slot['start_datetime'],11,5),$times,true)?$id:null;
        });
        fwrite(STDERR,"ACCEPTED\n");
    } catch (RuntimeException $error) {
        if ($error->getMessage()!==lang('requested_hour_is_unavailable')) throw $error;
        fwrite(STDERR,"REJECTED\n");
    }
    return;
}

// Fully synthetic client, provider and booking. Compare the rendered artifacts, never contact SMTP.
$this->load->library('ics_file');
$this->load->library('caldav_sync');
require_once APPPATH.'libraries/Appointment_letter.php';
$organizer=array_replace($provider,['first_name'=>'Test','last_name'=>'Organizer','email'=>'scheduler@example.invalid']);
$client=['first_name'=>'Example','last_name'=>'Participant','email'=>'client@example.invalid','timezone'=>'Europe/Paris'];
$case=['id'=>501,'start_datetime'=>'2027-01-09 15:30:00','end_datetime'=>'2027-01-09 16:00:00',
    'update_datetime'=>'2027-01-02 12:00:00','id_caldav_calendar'=>'fixture-customer-uid',
    'location'=>'','notes'=>'PRIVATE-NOTE','hash'=>'PRIVATE-MANAGEMENT-TOKEN'];
$render=function($booking,$svc) use($organizer,$client) {
    $make=new ReflectionMethod($this->caldav_sync,'get_appointment_ics_file');
    $dav=Sabre\VObject\Reader::read($make->invoke($this->caldav_sync,$booking,$svc,$organizer,$client));
    $mail=Sabre\VObject\Reader::read($this->ics_file->get_stream($booking,$svc,$organizer,$client,true));
    $download=Sabre\VObject\Reader::read($this->ics_file->download_stream($booking,$svc,$organizer));
    assert((string)$mail->METHOD==='REQUEST' && isset($mail->VEVENT->ORGANIZER) && count($mail->VEVENT->select('ATTENDEE'))===2);
    foreach ([$dav,$download] as $copy) {
        assert(!isset($copy->METHOD) && !isset($copy->VEVENT->ORGANIZER) && !isset($copy->VEVENT->ATTENDEE) && !isset($copy->VEVENT->VALARM));
        assert(!str_contains($copy->serialize(),'client@example.invalid'));
    }
    foreach ([$dav,$mail,$download] as $copy) {
        assert(!str_contains($copy->serialize(),'PRIVATE-'));
        assert((string)$copy->VEVENT->UID===$booking['id_caldav_calendar']);
        foreach (['DESCRIPTION','LOCATION','URL','SEQUENCE','STATUS'] as $field)
            assert((string)($copy->VEVENT->$field??'')===(string)($mail->VEVENT->$field??''),$field);
        foreach (['DTSTART','DTEND'] as $field)
            assert($copy->VEVENT->$field->getDateTime()->getTimestamp()===$mail->VEVENT->$field->getDateTime()->getTimestamp());
    }
    assert((string)$download->VEVENT->SUMMARY===(string)$mail->VEVENT->SUMMARY);
    return [$mail->VEVENT,$dav->VEVENT];
};
$testService=['name'=>'Entretien','location'=>'','description'=>''];
Calendar_identity::saveLocal($organizer,'RDV','service','Baïkal');
[$original,$mirror]=$render($case,$testService);
assert((string)$original->SUMMARY==='Entretien' && (string)$mirror->SUMMARY==='Entretien');
assert(!isset($original->DESCRIPTION) && !isset($mirror->DESCRIPTION));
assert((string)$mirror->{'X-EA-CALENDAR'}==='RDV');
foreach (['customer','provider'] as $audience) {
    [, $body, $plain]=Appointment_letter::compose($case,$organizer,$testService,$client,[],'french',$audience,'create','Europe/Paris');
    assert(!preg_match('/<del\\b|line-through/i',$body) && !str_contains($plain,'Ancien créneau'));
    [, $changed]=Appointment_letter::compose($case,$organizer,$testService,$client,
        ['previous_slots'=>['original'=>[1799143200,1799145000]]],'french',$audience,'update','Europe/Paris');
    assert(substr_count($changed,'<del ' )===1 && str_contains($changed,'Ancien créneau'));
}
$room='https://example.invalid/meet/room?test=1&join=2';
[$online,$second]=$render(array_replace($case,['meeting_link'=>$room,'update_datetime'=>'2027-01-02 12:10:00']),
    ['name'=>'Échange, conseil ; projet','location'=>'Nantes, France']);
assert((string)$online->DESCRIPTION===$room && (string)$online->URL===$room);
assert((string)$online->SUMMARY===(string)$second->SUMMARY && (string)$online->SUMMARY==='Échange, conseil ; projet');
assert((int)(string)$online->SEQUENCE>(int)(string)$original->SEQUENCE);
[$unsafe]=$render($case+['meeting_link'=>'http://unsafe.invalid/test'],$testService);
assert(!isset($unsafe->URL) && !isset($unsafe->DESCRIPTION));
foreach (['private','prefixed','service_client','client_service'] as $mode) {
    Calendar_identity::saveLocal($organizer,'RDV',$mode,'Baïkal');
    [$invite,$special]=$render($case,$testService);
    assert((string)$invite->SUMMARY===($mode==='private'?'Rendez-vous':'Entretien'));
    assert((string)$special->SUMMARY===($mode==='private'?'Rendez-vous':
        Calendar_identity::appointmentTitle(Calendar_identity::preferences($organizer),$testService,$client)));
}
Calendar_identity::saveLocal($organizer,'RDV','service','Baïkal');
fwrite(STDERR,"THUNDERBIRD_TITLE_DESCRIPTION_RSVP_PRIVACY_RESCHEDULE_OK\n");
$inputs=[
    Outlook_calendar_store::class=>['https://outlook.office.com/test/fixture.ics',9],
    Outlook_secondary::class=>['https://outlook.office.com/test/other.ics',12],
    Dav_secondary::class=>[json_encode(['https://calendar.example.invalid/dav/cal/','demo','fixture-password']),15],
];

$ruleData=['terms'=>['Congés','RTT','[LIBRE]']];
$matcher=new Calendar_title_rules($ruleData);
assert($matcher->label('Mes CONGES personnels')==='Congés');
assert($matcher->label('Mon congéS de mai')==='Congés');
assert($matcher->label('RTT2')===null && $matcher->label('CONGESSES')===null);
assert($matcher->label('Repas [libre]')==='[LIBRE]');
assert($matcher->label('')===null);
$exact=new Calendar_title_rules($ruleData+['mode'=>'exact']);
assert($exact->label('conges')==='Congés' && $exact->label('Mes congés')===null);
foreach (['.*','<script>','%','  ',str_repeat('a',61)] as $bad) {
    try {new Calendar_title_rules(['terms'=>[$bad]]);throw new LogicException('Invalid rule');}catch(InvalidArgumentException $expected){}
}
$iso=$day->format('Ymd');
$next=$day->modify('+1 day')->format('Ymd');
$calendar=implode("\r\n",[
    'BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//CI//EN',
    'BEGIN:VEVENT','UID:leave','SUMMARY:CONGES PRIVATE_TITLE','DTSTART;VALUE=DATE:'.$iso,
    'DTEND;VALUE=DATE:'.$next,'RRULE:FREQ=DAILY;COUNT=2','END:VEVENT',
    'BEGIN:VEVENT','UID:meeting','SUMMARY:Réunion','DESCRIPTION:Congés','CATEGORIES:RTT','LOCATION:[LIBRE]',
    'DTSTART:'.$iso.'T140000','DTEND:'.$iso.'T150000','END:VEVENT',
    'BEGIN:VEVENT','UID:blank','DTSTART:'.$iso.'T160000','DTEND:'.$iso.'T170000','END:VEVENT',
    'BEGIN:VEVENT','UID:ea2-ci-owned','SUMMARY:RTT','DTSTART:'.$iso.'T180000','DTEND:'.$iso.'T190000','END:VEVENT',
    'END:VCALENDAR','']);
$readTitle=static fn($url,$a,$b,$z,$rules)=>Ics_busy_source::parse($calendar,$a,$b,$z,$rules);
$date=$day->format('Y-m-d');
$until=$day->modify('+2 days')->format('Y-m-d');
$slot=static fn($h)=>['start_datetime'=>$date." $h:00:00",'end_datetime'=>$date." $h:30:00",'id_users_provider'=>$id];
foreach ($inputs as $store=>[$url,$hour]) {
    $store::connect($provider,$url,$readTitle);
    $version=$store::ruleForm($provider)['version'];
    assert($store::blocksBooking($provider,$slot(10)));
    $preview=$store::configureRules($provider,$version,new Calendar_title_rules($ruleData),false,$readTitle);
    assert(count($preview)===2 && $store::blocksBooking($provider,$slot(10)));
    assert($store::ruleForm($provider)['policy']['terms']===[]);
    $store::configureRules($provider,$version,new Calendar_title_rules($ruleData),true,$readTitle);
    assert(!$store::blocksBooking($provider,$slot(10)) && !$store::blocksBooking($provider,$slot(15)));
    foreach ([14,16,18] as $at) assert($store::blocksBooking($provider,$slot($at)));
    assert($store::refresh($provider,true,$readTitle));
    $display=$store::displayIntervals($provider,$date,$until);
    assert(count($display['hints'])===2 && count($display['intervals'])===3);
    assert(!str_contains(json_encode($display),'PRIVATE_TITLE'));
    $version2=$store::ruleForm($provider)['version'];
    try {$store::configureRules($provider,$version2,new Calendar_title_rules(),true,static function(){throw new RuntimeException('failed');});
        throw new LogicException('Failed refresh accepted');} catch(RuntimeException $e){}
    assert($store::ruleForm($provider)['version']===$version2);
    $store::configureRules($provider,$version2,new Calendar_title_rules($ruleData+['visible'=>false]),true,$readTitle);
    assert($store::displayIntervals($provider,$date,$until)['hints']===[] && !$store::blocksBooking($provider,$slot(10)));
    $store::configureRules($provider,$store::ruleForm($provider)['version'],new Calendar_title_rules(),true,$readTitle);
    assert($store::blocksBooking($provider,$slot(10)));
    $store::disconnect($provider);
}
fwrite(STDERR,"TITLE_ONLY_OVERLAP_PRIVACY_PREVIEW_AND_THREE_SOURCES_OK\n");
foreach ($inputs as $store=>[$url,$hour]) {
    $time=$day->setTime($hour,0);
    $reader=static fn()=>[['start_utc'=>gmdate('Y-m-d\\TH:i:s\\Z',$time->getTimestamp()),'end_utc'=>gmdate('Y-m-d\\TH:i:s\\Z',$time->getTimestamp()+1800)]];
    $store::connect($provider,$url,$reader);
    $store::rename($provider,'Test '.$hour);
    assert($store::status($provider)['name']==='Test '.$hour);
    assert(!str_contains(json_encode($store::status($provider)),'fixture'));
    assert(Outlook_calendar_store::blocksRecord(['id_users_provider'=>$id,'start_datetime'=>$time->format('Y-m-d H:i:s'),'end_datetime'=>$time->modify('+10 minutes')->format('Y-m-d H:i:s')]));
}
require_once APPPATH.'libraries/Calendar_supervision.php';
$report32=Calendar_supervision::report($this->providers_model->find($id),7);
assert($report32['extra_sources']===['outlook2'=>'cached','dav2'=>'cached']);
fwrite(STDERR,"SUPERVISION_SOURCES_OK\n");
assert(Dav_secondary::sameCollection($id,'https://calendar.example.invalid/dav/cal'));
assert(count(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d')))===3);
assert(!Outlook_calendar_store::blocksBooking($provider,['start_datetime'=>$day->format('Y-m-d 09:30:00'),'end_datetime'=>$day->format('Y-m-d 10:00:00')]));
assert(Outlook_secondary::refresh($provider,true,static function(){throw new Exception('fixture');})===false);
assert(Outlook_secondary::status($provider)['last_error']==='refresh_failed');
assert(Outlook_calendar_store::status($provider)['last_error']===null);
$this->db->update('dav_secondary',['last_success'=>'2025-01-01 00:00:00'],['provider_id'=>$id]);
assert(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d'))===null);
assert(Outlook_calendar_store::unavailableSource($provider)['slot']==='dav2');
Dav_secondary::disconnect($provider);
$this->db->update('outlook_secondary',['last_success'=>gmdate('Y-m-d H:i:s',time()-1469),'last_attempt'=>gmdate('Y-m-d H:i:s',time()-302)],['provider_id'=>$id]);
$stale=Outlook_calendar_store::unavailableSource($provider);
assert($stale['slot']==='outlook2' && $stale['name']==='Test 12' && $stale['paused']);
assert(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d'))===null);
$ver=Outlook_secondary::status($provider)['policy_version'];
Outlook_secondary::setMode($provider,120,$ver);
assert(Outlook_secondary::status($provider)['usable'] && !Outlook_secondary::status($provider)['fresh']);
assert(Outlook_calendar_store::status($provider)['mode']===0);
assert(count(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d')))===2);
assert(Outlook_calendar_store::blocksBooking($provider,['start_datetime'=>$day->format('Y-m-d 12:00:00'),'end_datetime'=>$day->format('Y-m-d 12:30:00')]));
assert(!Outlook_calendar_store::blocksBooking($provider,['start_datetime'=>$day->format('Y-m-d 12:30:00'),'end_datetime'=>$day->format('Y-m-d 13:00:00')]));
assert(Outlook_calendar_store::dayIntervals($provider,$day->modify('+120 days')->format('Y-m-d'))===null);
try { Outlook_secondary::setMode($provider,360,$ver);throw new LogicException('Stale settings accepted'); }catch(RuntimeException $e){}
$this->db->update('outlook_secondary',['last_success'=>gmdate('Y-m-d H:i:s',time()-7201)],['provider_id'=>$id]);
assert(!Outlook_secondary::status($provider)['usable']);
assert(array_map([Outlook_secondary::class,'interval'],[0,1,2,3,4,8])===[300,60,120,240,480,480]);
fwrite(STDERR,"LIMITS_PER_SOURCE_AND_RETRIES_OK\n");
assert(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d'))===null);
assert(Outlook_secondary::refresh($provider,false,static fn()=>[]));
assert(Outlook_calendar_store::unavailableSource($provider)===null);
assert(Outlook_calendar_store::status($provider)['interval_count']===1);
assert(Outlook_secondary::status($provider)['last_error']===null && Outlook_secondary::status($provider)['failures']===0);
fwrite(STDERR,"STALE_OUTLOOK_RECOVERED_OK\n");
assert(count(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d')))===1);
Outlook_secondary::disconnect($provider);
assert(count(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d')))===1);
Outlook_calendar_store::disconnect($provider);
assert(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d'))===[]);
// Exercise the real read-only CalDAV transport methods against a disposable DAV response.
$this->load->library('caldav_sync');
$report=static fn($property)=>new GuzzleHttp\Psr7\Response(207,[],
    '<d:multistatus xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav"><d:response><d:href>/cal/one</d:href><d:propstat><d:prop>'.
    $property.'</d:prop><d:status>HTTP/1.1 200 OK</d:status></d:propstat></d:response></d:multistatus>');
$dt=gmdate('Ymd\THis\Z',$day->getTimestamp()+3600);
$ics="BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Test//EN\r\nBEGIN:VEVENT\r\nUID:demo\r\nSUMMARY:Secret\r\nDTSTART:$dt\r\nDURATION:PT30M\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
$mock=new GuzzleHttp\Handler\MockHandler([$report('<d:resourcetype><d:collection/><c:calendar/></d:resourcetype>'),
    $report('<c:calendar-data>'.$ics.'</c:calendar-data>')]);
$history=[]; $stack=GuzzleHttp\HandlerStack::create($mock);
$stack->push(GuzzleHttp\Middleware::history($history));
$client=new GuzzleHttp\Client(['base_uri'=>'https://calendar.example.invalid/dav/cal/','handler'=>$stack]);
$method=new ReflectionMethod($this->caldav_sync,'readBusyReport');
$busy=$method->invoke($this->caldav_sync,$client,$day,$day->modify('+1 day'),$zone);
assert(array_map(fn($r)=>$r['request']->getMethod(),$history)===['PROPFIND','REPORT']);
assert(count($busy)===1 && array_keys($busy[0])===['start_utc','end_utc']);
assert(strtotime($busy[0]['start_utc'])===$day->getTimestamp()+3600);
fwrite(STDERR,"DAV_READ_ONLY_AND_PRIVATE_OK\n");
// A real local busy row without a verified journal entry in the disposable test database.
require_once APPPATH.'libraries/Calendar_layers.php';
$slot=['id_users_provider'=>$id,'id_services'=>$this->providers_model->get_service_ids($id)[0],
    'start_datetime'=>$day->format('Y-m-d 10:00:00'),'end_datetime'=>$day->format('Y-m-d 10:30:00')];
$row=['book_datetime'=>gmdate('Y-m-d H:i:s'),'start_datetime'=>$slot['start_datetime'],
    'end_datetime'=>$day->format('Y-m-d 11:00:00'),'is_unavailability'=>1,
    'id_users_provider'=>$id,'id_caldav_calendar'=>'demo-unverified','notes'=>'NOT_PUBLIC'];
assert($this->db->insert('appointments',$row));
$row['id']=$this->db->insert_id();
$masked=Calendar_layers::decorate(['appointments'=>[], 'unavailabilities'=>[$row]],[$provider],
    $day->format('Y-m-d'),$day->modify('+1 day')->format('Y-m-d'))['unavailabilities'][0];
assert($masked['calendar_source']==='external_unknown' && str_contains($masked['calendar_source_label'],'CalDAV'));
assert(!str_contains(json_encode($masked),'NOT_PUBLIC') && !str_contains(json_encode($masked),'demo-unverified'));
assert($masked['busy_stamp'] && !$masked['released']);
$raw=fn()=>$this->db->get_where('appointments',['id'=>$row['id']])->row_array();
assert(Busy_origin::change($id,$row['id'],'bad',true)==='changed');
assert(Busy_origin::change($id,$row['id'],$masked['busy_stamp'],true)==='released');
assert(Busy_origin::change($id,$row['id'],$masked['busy_stamp'],false)==='changed');
assert(Busy_origin::released($provider,$raw()));
assert(!Busy_origin::released($provider,array_replace($raw(),['start_datetime'=>$day->format('Y-m-d 10:10:00')])));
assert(!Busy_origin::released($provider,array_replace($raw(),['is_unavailability'=>0])));
assert(!Busy_origin::released($provider,array_replace($raw(),['id_caldav_calendar'=>null])));
$this->load->library('availability');
$this->load->model('appointments_model');
$hoursProvider=$provider;
$hoursProvider['settings']['working_plan']=json_encode([strtolower($day->format('l'))=>['start'=>'09:00','end'=>'12:00','breaks'=>[]]]);
$free=function()use($hoursProvider,$day){
    $periods=$this->availability->get_available_periods($day->format('Y-m-d'),$hoursProvider);
    foreach ($periods as $period) if ($period['start']<='10:00' && $period['end']>='10:30') return true;
    return false;
};
assert($free());
assert(!$this->appointments_model->has_provider_conflict($id,$slot['start_datetime'],$slot['end_datetime']));
assert(Busy_origin::change($id,$row['id'],Busy_origin::stamp($provider,$raw()),false)==='restored');
assert(!$free());
assert($this->appointments_model->has_provider_conflict($id,$slot['start_datetime'],$slot['end_datetime']));
assert($raw()['notes']==='NOT_PUBLIC' && $raw()['id_caldav_calendar']==='demo-unverified');
assert($this->db->count_all('caldav_journal')===0);
fwrite(STDERR,"RELEASE_RESTORE_AVAILABILITY_OK\n");
$series=array_replace($row,['id_caldav_calendar'=>'demo-RECURRENCE-20270101T120000Z','notes'=>'',
    'start_datetime'=>$day->format('Y-m-d 13:00:00'),'end_datetime'=>$day->format('Y-m-d 13:30:00')]);
unset($series['id']);
assert($this->db->insert('appointments',$series));
$series['id']=$this->db->insert_id();
$live=$provider;
$live['settings']['caldav_sync']=1;
$live['settings']['caldav_username']='fixture';
$live['settings']['caldav_url']='https://example.invalid/cal/';
assert(Busy_origin::source($live,$series,null)==='external_unknown');
Caldav_journal::ackImport($live,$series,['id'=>$series['id_caldav_calendar'],'start_datetime'=>$series['start_datetime'],'end_datetime'=>$series['end_datetime']]);
$series=$this->db->get_where('appointments',['id'=>$series['id']])->row_array();
assert(Busy_origin::source($live,$series,null)==='baikal');
assert(Busy_origin::controls($live,$series,null)['busy_stamp']===null);
assert(!Busy_origin::released($live,$series));
$live['settings']['caldav_url'].='different/';
assert(Busy_origin::source($live,$series,null)==='external_unknown');
assert($this->db->delete('appointments',['id'=>$series['id']]));
fwrite(STDERR,"RECURRING_SOURCE_ONLY_AFTER_IMPORT_OK\n");
// Run against the actual provider settings and unavailability model, with the DAV boundary replaced.
$backupDav=$this->caldav_sync;
$this->caldav_sync=new class extends Caldav_sync {
    public array $events=[];
    public bool $fail=false;
    public function __construct() {}
    public function get_sync_events(array $provider,string $start_date_time,string $end_date_time):array {
        if ($this->fail) throw new RuntimeException('fixture outage');
        return $this->events;
    }
};
$identity=['id_users'=>$id];
$previous=$this->db->select('caldav_sync,caldav_url,caldav_username')->get_where('user_settings',$identity)->row_array();
assert($this->db->update('user_settings',['caldav_sync'=>1,'caldav_url'=>'https://example.invalid/cal/','caldav_username'=>'fixture'],$identity));
$primary=$this->providers_model->find($id);
$stamp=Busy_origin::stamp($primary,$raw());
$this->caldav_sync->fail=true;
try {
    Busy_origin::change($id,$row['id'],$stamp,true);
    throw new LogicException('Expected an unavailable calendar.');
} catch(RuntimeException $e) {assert($e->getMessage()==='fixture outage');}
assert($raw()['rdv_busy_mark']===null);
$this->caldav_sync->fail=false;
$this->caldav_sync->events=[['id'=>'other','status'=>'CONFIRMED','start_datetime'=>$row['start_datetime'],'end_datetime'=>$row['end_datetime']]];
assert(Busy_origin::change($id,$row['id'],$stamp,true)==='occupied');
assert($raw()['rdv_busy_mark']===null);
$this->caldav_sync->events=[];
assert(Busy_origin::change($id,$row['id'],$stamp,true)==='released');
assert(Busy_origin::released($primary,$raw()));
assert(Busy_origin::change($id,$row['id'],Busy_origin::stamp($primary,$raw()),false)==='restored');
$this->caldav_sync->events=[['id'=>$row['id_caldav_calendar'],'status'=>'CONFIRMED','start_datetime'=>$row['start_datetime'],'end_datetime'=>$row['end_datetime']]];
array_unshift($this->caldav_sync->events,['id'=>'other','status'=>'CONFIRMED','start_datetime'=>$row['start_datetime'],'end_datetime'=>$row['end_datetime']]);
assert(Busy_origin::change($id,$row['id'],$stamp,true)==='identified');
fwrite(STDERR,"OVERLAPPING_REMOTE_MATCH_OK\n");
assert(Busy_origin::source($primary,$raw(),null)==='baikal');
assert(!Busy_origin::released($primary,$raw()));
assert($this->db->update('appointments',['rdv_busy_mark'=>null],['id'=>$row['id']]));
$testSeries=['start_datetime'=>$day->format('Y-m-d 13:00:00'),'end_datetime'=>$day->format('Y-m-d 13:30:00'),
    'location'=>'','notes'=>'','id_users_provider'=>$id,'id_caldav_calendar'=>'demo-repeat-RECURRENCE-20270101T130000Z'];
$repeatId=Caldav_journal::withoutCapture(fn()=>$this->unavailabilities_model->save($testSeries));
$repeat=$this->unavailabilities_model->find($repeatId);
Caldav_journal::ackImport($primary,$repeat,['id'=>$testSeries['id_caldav_calendar']]+$testSeries);
$repeat=$this->unavailabilities_model->find($repeatId);
assert(Busy_origin::source($primary,$repeat,null)==='baikal');
assert($this->db->delete('appointments',['id'=>$repeatId]));
assert($this->db->update('user_settings',$previous,$identity));
$this->caldav_sync=$backupDav;
fwrite(STDERR,"PRIMARY_READ_OCCUPIED_OUTAGE_AND_MATCH_OK\n");
file_put_contents(FCPATH.'test-slot.json', json_encode($slot));
fwrite(STDERR,"MASKED_UNVERIFIED_BLOCK_OK\n");
fwrite(STDERR,"OUTLOOK_AND_BUSY_TESTS_OK\n");
} catch(Throwable $e) { fwrite(STDERR,get_class($e)." ".$e->getMessage()." at ".basename($e->getFile()).":".$e->getLine()."\n");exit(1); }
