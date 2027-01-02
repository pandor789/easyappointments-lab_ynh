<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * CLI-only acceptance harness copied into application/controllers by the CI workflow.
 * Real EA models, synchronization controller, MySQL and Baikal HTTP. No mocks.
 */
use GuzzleHttp\Client;
use Sabre\VObject\Reader;

require_once APPPATH . 'controllers/Caldav.php';
require_once APPPATH . 'libraries/Caldav_held_review.php';
require_once APPPATH . 'libraries/Calendar_supervision.php';

class Baikal_acceptance extends EA_Controller
{
    private const URL = 'http://127.0.0.1:8100/dav.php/calendars/ea-ci/default/';
    private const USER = 'ea-ci';
    private const PASSWORD = 'ea-ci-disposable-password';

    private Client $remote;
    private ?Closure $webPost = null;
    private ?Closure $guardedPost = null;
    private ?Closure $webGet = null;
    private DateTimeImmutable $today;
    private array $provider;

    public function __construct()
    {
        if (!is_cli() || getenv('EA_BAIKAL_FIXTURE') !== '1' || getenv('GITHUB_ACTIONS') !== 'true' || Config::DB_NAME !== 'owavirdv' || Config::DB_PASSWORD !== 'fake-password-ci-only' ||
            Config::DB_HOST !== '127.0.0.1' || Config::DB_USERNAME !== 'owavirdv') {
            exit(1);
        }

        parent::__construct();
        $this->load->model('providers_model');
        $this->load->model('appointments_model');
        $this->load->model('unavailabilities_model');
        $this->load->model('services_model');
        $this->load->model('customers_model');
        $this->load->library('caldav_sync');
        $this->load->library('synchronization');
    }

    private function verify(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function passed(string $name): void
    {
        fwrite(STDERR, "PASS: $name\n");
    }

    private function day(int $days, string $time = '00:00:00'): string
    {
        return $this->today->modify(sprintf('%+d days', $days))->format('Y-m-d') . ' ' . $time;
    }

    private function utc(string $local): string
    {
        return (new DateTimeImmutable($local, $this->today->getTimezone()))
            ->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }

    private function sync(bool $success = true, ?string $expectedMessage = null): void
    {
        $this->output->set_output('');
        Caldav::sync((string) $this->provider['id']);
        $result = json_decode($this->output->get_output(), true, 512, JSON_THROW_ON_ERROR);
        $this->verify(is_array($result) && ($result['success'] ?? null) === $success,
            'Unexpected controller response: ' . json_encode($result) . ' Journal: ' .
            json_encode(array_map(fn($r) => array_intersect_key($r, array_flip(['appointment_id','state','action','reason','attempts'])),
                Caldav_journal::entries($this->provider))));
        if ($expectedMessage !== null) {
            $this->verify(str_contains($result['message'] ?? '', $expectedMessage), 'Missing review message.');
        }
    }

    private function configure(string $url = self::URL, string $password = self::PASSWORD): void
    {
        $this->provider = $this->providers_model->find($this->provider['id']);
        unset($this->provider['settings']['password']);
        $this->provider['settings'] = array_replace($this->provider['settings'], [
            'caldav_sync' => true, 'caldav_url' => $url, 'caldav_username' => self::USER,
            'caldav_password' => $password, 'google_sync' => false,
            'sync_past_days' => 3, 'sync_future_days' => 40,
        ]);
        $this->provider['timezone'] = 'Europe/Paris';
        $this->providers_model->save($this->provider);
    }

    private function events(): array
    {
        $provider = $this->providers_model->find($this->provider['id']);
        return $this->caldav_sync->get_sync_events($provider, $this->day(0), $this->day(39));
    }

    private function busy(string $uid): array
    {
        return $this->unavailabilities_model->get([
            'id_caldav_calendar' => $uid, 'id_users_provider' => $this->provider['id'],
        ]);
    }

    private function checkBusy(string $uid, string $start, string $end): array
    {
        $rows = $this->busy($uid);
        $this->verify(count($rows) === 1, "Expected exactly one busy record for $uid.");
        $this->verify($rows[0]['start_datetime'] === $start && $rows[0]['end_datetime'] === $end,
            "Incorrect busy projection for $uid: " . json_encode($rows));
        $this->verify($this->appointments_model->has_provider_conflict($this->provider['id'], $start, $end),
            'Imported interval does not register as a provider conflict.');
        return $rows[0];
    }

    private function calendar(string $uid, string $start, string $end, array $extras = []): string
    {
        return implode("\r\n", [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//EA CI//Baikal Test//EN', 'BEGIN:VEVENT',
            'UID:' . $uid, 'DTSTAMP:' . gmdate('Ymd\THis\Z'), 'SUMMARY:CI busy interval',
            'DTSTART:' . $this->utc($start), 'DTEND:' . $this->utc($end),
            ...$extras, 'END:VEVENT', 'END:VCALENDAR', '',
        ]);
    }

    private function put(string $href, string $ics, ?string $etag = null): void
    {
        $headers = ['Content-Type' => 'text/calendar'];
        $headers[$etag === null ? 'If-None-Match' : 'If-Match'] = $etag ?? '*';
        $response = $this->remote->put($href, ['headers' => $headers, 'body' => $ics]);
        $this->verify(in_array($response->getStatusCode(), [201, 204], true), 'Remote PUT failed.');
    }

    private function move(string $href, string $start, string $end): void
    {
        $response = $this->remote->get($href);
        $calendar = Reader::read((string) $response->getBody());
        $calendar->VEVENT->DTSTART->setDateTime((new DateTimeImmutable($start, $this->today->getTimezone()))->setTimezone(new DateTimeZone('UTC')));
        $calendar->VEVENT->DTEND->setDateTime((new DateTimeImmutable($end, $this->today->getTimezone()))->setTimezone(new DateTimeZone('UTC')));
        $calendar->VEVENT->SEQUENCE = ((int) (string) ($calendar->VEVENT->SEQUENCE ?? '0')) + 1;
        $this->put($href, $calendar->serialize(), $response->getHeaderLine('ETag'));
    }

    private function remove(string $href): void
    {
        $etag = $this->remote->get($href)->getHeaderLine('ETag');
        $this->verify($etag !== '', 'Missing Baikal ETag.');
        $this->remote->delete($href, ['headers' => ['If-Match' => $etag]]);
    }

    public function run(): void
    {
        try {
            $this->exercise();
            fwrite(STDERR, "BAIKAL ACCEPTANCE PASSED\n");
            exit(0);
        } catch (Throwable $e) {
            fwrite(STDERR, "BAIKAL ACCEPTANCE FAILED: " . $e . "\n");
            exit(1);
        }
    }

    /** Exercise the exact HTTP endpoints used by the new administrative page. */
    private function exercise(): void
    {
        $this->today = new DateTimeImmutable('today', new DateTimeZone('Europe/Paris'));
        $this->remote = new Client([
            'base_uri' => self::URL, 'auth' => [self::USER, self::PASSWORD, strtolower(getenv('EA_BAIKAL_AUTH_TYPE') ?: 'Basic')],
            'connect_timeout' => 5, 'timeout' => 15, 'allow_redirects' => false,
        ]);

        $providers = $this->providers_model->get();
        $customers = $this->customers_model->get();
        $services = $this->services_model->get();
        $this->verify(count($providers) === 1 && count($customers) === 1 && count($services) === 1,
            'Expected the isolated seeded EA database.');
        $this->provider = $providers[0];
        $customer = $customers[0];
        $service = $services[0];
        setting(['caldav_allowed_hosts' => '127.0.0.1']);
        $this->verify($this->db->delete('appointments',['is_unavailability'=>1,'id_caldav_calendar'=>'demo-unverified','notes'=>'NOT_PUBLIC']), 'Seed cleanup');
        $this->configure();
        $this->provider=$this->providers_model->find($this->provider['id']);
        $this->caldav_sync->test_connection(self::URL, self::USER, self::PASSWORD);
        $this->verify($this->events() === [], 'Fixture calendar is not empty.');
        $this->passed('Authenticated PROPFIND and REPORT on real Baikal');
        // EA -> Baikal: cron reconciles a local record without an external UID.
        $id = $this->appointments_model->save([
            'start_datetime' => $this->day(2, '10:00:00'), 'end_datetime' => $this->day(2, '10:30:00'),
            'id_users_provider' => $this->provider['id'], 'id_users_customer' => $customer['id'],
            'id_services' => $service['id'], 'notes' => 'CI appointment',
        ]);
        $this->sync();
        $appointment = $this->appointments_model->find($id);
        $uid = $appointment['id_caldav_calendar'];
        $this->verify(is_string($uid) && $uid !== '', 'EA did not persist the remote UID.');
        $href = rawurlencode($uid) . '.ics';
        $record = $this->remote->get($href);
        $event = Reader::read((string) $record->getBody())->VEVENT;
        $invitation=Reader::read($this->ics_file->get_stream($appointment,$service,$this->provider,$customer,true))->VEVENT;
        $download=Reader::read($this->ics_file->download_stream($appointment,$service,$this->provider))->VEVENT;
        foreach ([$invitation,$download] as $copy) {
            foreach (['UID','SUMMARY','DESCRIPTION','LOCATION','URL'] as $field) {
                $this->verify((string)($copy->$field??'')===(string)($event->$field??''),'Mismatched calendar field '.$field);
            }
        }
        $this->verify(!isset($event->DESCRIPTION) && !isset($event->VALARM) && !isset($event->ATTENDEE) &&
            !str_contains((string)$event->SUMMARY,'!GestionnaireRDV!'),'Baikal mirror has redundant text or invitation data');
        $this->passed('BAIKAL_THUNDERBIRD_INITIAL_INVITATION_PARITY_OK');
        $instance=Caldav_journal::instanceId();
        $this->verify(preg_match('/^ea2-[0-9a-f]{24}-[0-9a-f]{32}$/D',$uid)===1 &&
            (string)$event->{'X-EA-INSTANCE'}===$instance && (string)$event->{'X-EA-ORIGIN'}==='EasyAppointments' &&
            Caldav_journal::identityKind($uid,$id,$instance)==='instance' &&
            Caldav_journal::identityKind($uid,$id,str_repeat('0',24))===null &&
            $uid===Caldav_journal::eventUid($id) && $uid!==Caldav_journal::eventUid($id+1),
            'Missing or unstable instance-specific event UID.');
        $this->passed('Per-installation UID and DAV calendar metadata round trip, separate namespace rejected');
        $this->verify((string) $event->UID === $uid && $event->DTSTART->getDateTime()->format('U') ===
            (new DateTimeImmutable($appointment['start_datetime'], $this->today->getTimezone()))->format('U'),
            'Remote UID or start time is wrong.');
        $this->sync();
        $this->verify(count($this->events()) === 1 && count($this->appointments_model->get()) === 1,
            'Repeat sync created a duplicate.');
        $this->passed('EA appointment creation and repeated sync without duplicates');

        // Exercise the real application save hook, not just the raw DAV client.
        $appointment['start_datetime'] = $this->day(2, '11:00:00');
        $appointment['end_datetime'] = $this->day(2, '11:30:00');
        $this->appointments_model->save($appointment);
        $appointment = $this->appointments_model->find($id);
        $this->synchronization->sync_appointment_saved($appointment, $service, $this->provider, $customer, []);
        $this->verify($this->caldav_sync->get_event($this->provider, $uid)['start_datetime'] === $appointment['start_datetime'],
            'Local reschedule was not written to Baikal.');
        $this->passed('EA reschedule uses application save hook and updates the same remote resource');

        // Retry create against the same real event, simulating a lost mapping acknowledgement.
        $retry = $this->appointments_model->find($id);
        $retry['id_caldav_calendar'] = null;
        $this->verify($this->caldav_sync->save_appointment($retry, $service, $this->provider, $customer) === $uid &&
            count($this->events()) === 1, 'Idempotent create retry failed.');
        $this->passed('Lost create acknowledgement recovered against real Baikal');

        // Baikal -> EA: change the actual resource through a separate authenticated client.
        $this->move($href, $this->day(3, '13:00:00'), $this->day(3, '13:30:00'));
        // A separate DAV client moved the resource. Do not remind for the stale local start.
        require_once APPPATH.'libraries/Free_sms.php';
        $pid=(int)$this->provider['id'];
        $sent=[];
        $send=static function($user,$secret,$message) use (&$sent) { $sent[]=$message; return 200; };
        Free_sms::save($pid,'12345678','fake-ci-only',60,null,false,true);
        $trigger=fn($item)=>(new DateTimeImmutable($item['start_datetime'],new DateTimeZone($this->provider['timezone'])))->getTimestamp()-3600;
        Free_sms::process($trigger($appointment),$send);
        $this->verify(!$sent,'Stale SMS sent before remote move was imported');
        $this->sync();
        $appointment = $this->appointments_model->find($id);
        $this->verify($appointment['start_datetime'] === $this->day(3, '13:00:00') &&
            $appointment['end_datetime'] === $this->day(3, '13:30:00') &&
            $appointment['id_users_customer'] === $customer['id'], 'Remote move did not preserve the customer appointment.');
        $this->passed('Baikal reschedule updates EA start/end and preserves the customer');
        Free_sms::process($trigger($appointment),$send);
        Free_sms::process($trigger($appointment)+20,$send);
        $this->verify(count($sent)===1 && str_contains($sent[0],'13:00'),'Expected one SMS for the verified new slot');
        Free_sms::forget($pid);
        $this->db->delete('rdv_sms_attempts',['provider_id'=>$pid]);
        $this->passed('REAL_BAIKAL_SMS_MOVE_AND_DEDUP_OK');

        $this->load->library('ics_file');
        require_once APPPATH.'libraries/Appointment_letter.php';
        $ics=Reader::read($this->ics_file->get_stream($appointment,$service,$this->provider,$customer,true))->VEVENT;
        $afterMove=Reader::read((string)$this->remote->get($href)->getBody())->VEVENT;
        $this->verify((string)$ics->SUMMARY===(string)$afterMove->SUMMARY &&
            (string)($ics->DESCRIPTION??'')===(string)($afterMove->DESCRIPTION??''),'Title or description differs after remote move');
        $this->verify((string)$ics->UID===$uid,'Mail UID differs from the original Baikal UID.');
        foreach(['DTSTART'=>'start_datetime','DTEND'=>'end_datetime'] as $field=>$column) {
            $this->verify($ics->$field->getDateTime()->getTimestamp()===(new DateTimeImmutable($appointment[$column],$this->today->getTimezone()))->getTimestamp(),'Mail invitation time mismatch');
        }
        foreach(['customer','provider'] as $audience) {
            [$subject,$html,$plain]=Appointment_letter::compose($appointment,$this->provider,$service,$customer,[],'french',$audience,'update','Europe/Paris');
            $this->verify(str_contains($html,'13:00') && str_contains($plain,'13:30'),'Wrong mail times');
        }
        $this->passed('MAIL_TEXT_HTML_ICS_BAIKAL_MATCH_OK');
        // Arbitrary remote href, independent UID and transparent toggling.
        $busyHref = 'calendar-client-random-href.ics';
        $busyUid = 'remote-busy-ci';
        $this->put($busyHref, $this->calendar($busyUid, $this->day(4, '09:00:00'), $this->day(4, '10:00:00')));
        $this->sync();
        $busy = $this->checkBusy($busyUid, $this->day(4, '09:00:00'), $this->day(4, '10:00:00'));
        $this->move($busyHref, $this->day(4, '14:00:00'), $this->day(4, '15:00:00'));
        $this->sync();
        $moved = $this->checkBusy($busyUid, $this->day(4, '14:00:00'), $this->day(4, '15:00:00'));
        $this->verify($busy['id'] === $moved['id'], 'Remote move replaced rather than updated the busy record.');
        $this->passed('External busy event created and moved in EA by UID despite different href');
        // Recurring series (EXDATE), multi-day and all-day projections.
        $this->put('series.ics', $this->calendar('series-ci', $this->day(6, '09:00:00'), $this->day(6, '10:00:00'),
            ['RRULE:FREQ=DAILY;COUNT=3', 'EXDATE:' . $this->utc($this->day(7, '09:00:00'))]));
        $this->put('multiday.ics', $this->calendar('multiday-ci', $this->day(10, '12:00:00'), $this->day(12, '12:00:00')));
        $this->put('allday.ics', implode("\r\n", [
            'BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//EA CI//EN','BEGIN:VEVENT','UID:allday-ci',
            'DTSTAMP:' . gmdate('Ymd\THis\Z'), 'SUMMARY:All day', 'DTSTART;VALUE=DATE:' .
                $this->today->modify('+14 days')->format('Ymd'),
            'DTEND;VALUE=DATE:' . $this->today->modify('+15 days')->format('Ymd'),
            'END:VEVENT','END:VCALENDAR','',
        ]));
        $this->put('freeday.ics', implode("\r\n", [
            'BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//EA CI//EN','BEGIN:VEVENT','UID:freeday-ci',
            'DTSTAMP:' . gmdate('Ymd\THis\Z'), 'SUMMARY:Reminder','TRANSP:TRANSPARENT', 'DTSTART;VALUE=DATE:' .
                $this->today->modify('+16 days')->format('Ymd'),
            'DTEND;VALUE=DATE:' . $this->today->modify('+17 days')->format('Ymd'),
            'END:VEVENT','END:VCALENDAR','',
        ]));
        $this->sync();
        $this->sync();
        $series = array_values(array_filter($this->unavailabilities_model->get(),
            fn(array $r) => str_starts_with((string) $r['id_caldav_calendar'], 'series-ci-RECURRENCE-')));
        $starts = array_column($series, 'start_datetime');
        sort($starts);
        $this->verify($starts === [$this->day(6, '09:00:00'), $this->day(8, '09:00:00')], 'Wrong recurrence projection.');
        $this->checkBusy('multiday-ci', $this->day(10, '12:00:00'), $this->day(12, '12:00:00'));
        $this->checkBusy('allday-ci', $this->day(14), $this->day(15));
        $this->verify(!$this->busy('freeday-ci'),'Transparent reminder blocked a day.');
        $this->verify(!Caldav_journal::remoteOverlap($this->provider,['start_datetime'=>$this->day(16,'09:00:00'),'end_datetime'=>$this->day(16,'10:00:00')]),'Free reminder blocked live check');
        $this->verify(Caldav_journal::remoteOverlap($this->provider,['start_datetime'=>$this->day(14,'09:00:00'),'end_datetime'=>$this->day(14,'10:00:00')]),'Missing all-day block');
        $this->verify(!Caldav_journal::remoteOverlap($this->provider,['start_datetime'=>$this->day(4,'15:00:00'),'end_datetime'=>$this->day(4,'15:30:00')]),'Hourly event expanded to entire day');
        $this->passed('FREE_REMINDER_BUSY_DAY_HOURLY_BOUNDARY_OK');
        $this->passed('Recurring event with exclusion, multi-day and all-day event projection');


        require_once APPPATH.'libraries/Calendar_layers.php';
        $p=$this->providers_model->find($this->provider['id']);
        $view=Calendar_layers::decorate(['appointments'=>[], 'unavailabilities'=>$this->unavailabilities_model->get()],[$p],$this->day(0),$this->day(38));
        $this->verify(count($view['unavailabilities'])>=5,'Expected recurring, single and multi-day busy events.');
        foreach($view['unavailabilities'] as $item) {
            $this->verify($item['calendar_source']==='baikal' && $item['notes']==='' && !$item['id_caldav_calendar'],'Unexpected external content or source.');
        }
        $this->verify(!empty($view['calendar_layers']['providers'][0]['baikal_last_success']),'Missing successful cycle time');
        $this->passed('BAIKAL_RECURRENCE_AND_PRIMARY_CALENDAR_OK');
        $busy=$this->caldav_sync->read_busy_only(self::URL,self::USER,self::PASSWORD,$this->today,$this->today->modify('+38 days'),$this->today->getTimezone());
        $this->verify(count($busy)>0 && array_keys($busy[0])===['start_utc','end_utc'],'Missing read-only intervals.');
        $this->passed('REAL_BAIKAL_READ_ONLY_OK');

        $this->put('keyword.ics',str_replace('CI busy interval','Congés PRIVATE_TITLE',
            $this->calendar('leave-ci',$this->day(3),$this->day(5))));
        // Before opt-in the day-3 appointment is genuinely overlapped by this two-day leave.
        $this->sync(false);
        $this->verify(Caldav_journal::row($p,$id)['reason']==='external_overlap','Expected overlap before opt-in');
        $new=new Calendar_title_rules(['terms'=>['Conges']]);
        $free=['start_datetime'=>$this->day(4,'10:00:00'),'end_datetime'=>$this->day(4,'10:30:00')];
        $busySlot=['start_datetime'=>$this->day(4,'14:00:00'),'end_datetime'=>$this->day(4,'14:30:00')];
        $collision=fn($slot)=>$this->appointments_model->has_provider_conflict((int)$p['id'],$slot['start_datetime'],$slot['end_datetime']);
        $this->verify($collision($free) && Caldav_journal::remoteOverlap($p,$free),'Missing initial block');
        $version=Main_title_rules::form($p)['version'];
        $preview=Main_title_rules::configure($p,$version,$new,false);
        $this->verify(count($preview)===1 && $collision($free),'Preview changed reservations');
        Main_title_rules::configure($p,$version,$new,true);
        $this->sync();
        $this->verify(!$collision($free) && !Caldav_journal::blocksBooking($p,$free),'Keyword blocked local or live booking');
        $this->verify($collision($busySlot) && Caldav_journal::remoteOverlap($p,$busySlot),'Lost overlapping busy event');
        $this->verify(Busy_origin::blocking($p,[$this->busy('leave-ci')[0]])===[],'Busy projection not filtered');
        $layer=Calendar_layers::decorate(['appointments'=>[], 'unavailabilities'=>$this->unavailabilities_model->get()],[$p],
            substr($this->day(0),0,10),substr($this->day(38),0,10));
        $this->verify(count($layer['calendar_layers']['nonblocking'])===1 && !str_contains(json_encode($layer),'PRIVATE_TITLE'),'Hint privacy');
        $davRule=new Calendar_title_rules(['terms'=>['Conges']]);
        $this->caldav_sync->read_busy_only(self::URL,self::USER,self::PASSWORD,$this->today,$this->today->modify('+38 days'),$this->today->getTimezone(),$davRule);
        $this->verify(count($davRule->matches())===1,'Missing secondary keyword');
        $before=$this->remote->get('keyword.ics');
        $this->put('keyword.ics',$this->calendar('leave-ci',$this->day(3),$this->day(5),['DESCRIPTION:Congés']),$before->getHeaderLine('ETag'));
        $this->verify(Caldav_journal::remoteOverlap($p,$free),'New title ignored by live check');
        $this->sync(false);
        $this->verify(Caldav_journal::row($p,$id)['reason']==='external_overlap','Renamed meeting must restore appointment conflict');
        $this->verify($collision($free),'Stale keyword after rename');
        $this->put('keyword.ics',str_replace('CI busy interval','Congés PRIVATE_TITLE',$this->calendar('leave-ci',$this->day(3),$this->day(5))),
            $this->remote->get('keyword.ics')->getHeaderLine('ETag'));
        $this->sync();
        $this->verify(!$collision($free),'Rule not restored');
        $this->verify(Caldav_journal::row($p,$id)['state']==='clean' &&
            $collision(['start_datetime'=>$this->day(3,'13:00:00'),'end_datetime'=>$this->day(3,'13:30:00')]),
            'Original booking no longer protected');
        $this->load->library('availability');
        $testProvider=$p;
        $date=substr($this->day(4),0,10);
        $testProvider['settings']['working_plan']=json_encode([strtolower(date('l',strtotime($date)))=>
            ['start'=>'09:00','end'=>'17:00','breaks'=>[]]]);
        $service['duration']=30;
        $service['attendants_number']=1;
        $hours=$this->availability->get_available_hours($date,$service,$testProvider);
        $this->verify(in_array('10:00',$hours,true) && !in_array('14:00',$hours,true) && in_array('15:00',$hours,true),
            'Wrong customer availability during leave: '.json_encode($hours));
        require_once APPPATH.'libraries/Rdv_diagnostic.php';
        $beforeDiag=[$this->db->count_all('appointments'),$this->db->count_all('caldav_journal'),$this->db->count_all('appointment_notification_outbox')];
        $good=Rdv_diagnostic::inspect($testProvider,$service,$date,'10:00');
        $bad=Rdv_diagnostic::inspect($testProvider,$service,$date,'14:00');
        $this->verify($good['state']==='ok' && $bad['state']==='busy' && count($good['days'])===7 &&
            count($good['suggestions'])===3 && !str_contains(json_encode($good),'PRIVATE_TITLE'),'Board coverage, privacy or availability failed');
        $window=Rdv_diagnostic::window($testProvider,$service,$date,62);
        $this->verify(count($window)===62 && $window[$date]['state']==='ok' &&
            $window[$date]['times']===$good['days'][0]['times'] && !str_contains(json_encode($window),'PRIVATE_TITLE') &&
            !in_array('14:00',$window[$date]['times'],true) && in_array('15:00',$window[$date]['times'],true),
            'Calendar overlay diverges from live diagnosis');
        foreach ([['2027-02-31',1],[$date,63],[$date,0]] as [$input,$span]) {
            $invalid=false;
            try { Rdv_diagnostic::window($testProvider,$service,$input,$span); }
            catch (InvalidArgumentException $e) { $invalid=true; }
            $this->verify($invalid,'Bad calendar range accepted');
        }
        $this->passed('SMART_CALENDAR_62_DAYS_LIVE_PARITY_PRIVACY_OK');
        $day3=substr($this->day(3),0,10);
        $testProvider['settings']['working_plan']=json_encode([strtolower(date('l',strtotime($day3)))=>
            ['start'=>'09:00','end'=>'17:00','breaks'=>[]]]);
        $plan=Rdv_diagnostic::inspect($testProvider,$service,$day3,'10:00',['quota'=>1]);
        $this->verify(count($plan['days'][0]['times'])>0 && !$plan['days'][0]['kept'],'Daily quota failed');
        $gap=Rdv_diagnostic::inspect($testProvider,$service,$day3,'12:30',['before'=>30,'after'=>30]);
        $this->verify(count($gap['days'][0]['times'])>count($gap['days'][0]['kept']) &&
            $gap['days'][0]['times']===$plan['days'][0]['times'],'Margins or read-only planning failed');
        $this->verify($beforeDiag===[$this->db->count_all('appointments'),$this->db->count_all('caldav_journal'),
            $this->db->count_all('appointment_notification_outbox')],'Board changed business data');
        $this->passed('DASHBOARD_LIVE_DIAGNOSTIC_QUOTA_MARGINS_PRIVACY_OK');
        $this->passed('BAIKAL_TITLE_ONLY_LIVE_RENAME_PROJECTION_OVERLAP_OK');
        $this->db->where('id',1)->update('rdv_operations',['sync'=>1]);
    }
}
