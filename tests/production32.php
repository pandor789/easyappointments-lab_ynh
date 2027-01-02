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
fwrite(STDERR,"THREE_READ_ONLY_SOURCES_OK\n");
} catch(Throwable $e) { fwrite(STDERR,get_class($e)." ".$e->getMessage()." at ".basename($e->getFile()).":".$e->getLine()."\n");exit(1); }
