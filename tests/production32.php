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
    Dav_secondary::class=>[json_encode(['https://calendar.example.invalid/dav/cal/','demo','fixture-password']),15],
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
Dav_secondary::disconnect($provider);
assert(count(Outlook_calendar_store::dayIntervals($provider,$day->format('Y-m-d')))===2);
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
file_put_contents(FCPATH.'test-slot.json', json_encode($slot));
fwrite(STDERR,"MASKED_UNVERIFIED_BLOCK_OK\n");
fwrite(STDERR,"THREE_READ_ONLY_SOURCES_OK\n");
} catch(Throwable $e) { fwrite(STDERR,get_class($e)." ".$e->getMessage()." at ".basename($e->getFile()).":".$e->getLine()."\n");exit(1); }
