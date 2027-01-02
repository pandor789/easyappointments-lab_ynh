<?php
try {
// Loaded only inside the disposable CLI test runner.
assert(is_cli());
$provider=$this->providers_model->get()[0];
$id=(int)$provider['id'];
$zone=new DateTimeZone($provider['timezone']);
$day=new DateTimeImmutable('tomorrow',$zone);
$inputs=[
    Outlook_calendar_store::class=>['https://outlook.office.com/test/fixture.ics',9],
    Outlook_secondary::class=>['https://outlook.office.com/test/other.ics',12],
];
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
assert($report32['extra_sources']===['outlook2'=>'cached']);
fwrite(STDERR,"SUPERVISION_SOURCES_OK\n");
assert(count(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d')))===2);
assert(!Outlook_calendar_store::blocksBooking($provider,['start_datetime'=>$day->format('Y-m-d 09:30:00'),'end_datetime'=>$day->format('Y-m-d 10:00:00')]));
assert(Outlook_secondary::refresh($provider,true,static function(){throw new Exception('fixture');})===false);
assert(Outlook_secondary::status($provider)['last_error']==='refresh_failed');
assert(Outlook_calendar_store::status($provider)['last_error']===null);
$this->db->update('outlook_secondary',['last_success'=>'2025-01-01 00:00:00'],['provider_id'=>$id]);
assert(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d'))===null);
Outlook_secondary::disconnect($provider);
assert(count(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d')))===1);
Outlook_calendar_store::disconnect($provider);
assert(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d'))===[]);
$this->load->library('caldav_sync');
assert(!class_exists('Dav_secondary'));
fwrite(STDERR,"TWO_OUTLOOK_NO_SECOND_DAV_OK\n");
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
