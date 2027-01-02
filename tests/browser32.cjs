const {chromium}=require('playwright-core'), assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME,headless:true});
 const context=await browser.newContext({viewport:{width:1440,height:910}});
 const page=await context.newPage();
 const errors=[];
 page.setDefaultTimeout(7500);
 page.on('pageerror',e=>{errors.push(e.message);console.log(String(e.stack).slice(0,320))});
 page.on('response',r=>{if(r.status()>=400)console.log(r.status(),new URL(r.url()).pathname)});
 page.on("response",async r=>{if(r.url().includes("check_provider_conflict")) console.log("SLOTS_CHECK", (await r.text()).slice(0,420))});
 const base='http://127.0.0.1:8082/index.php/';
 try{
  await page.goto(base+'calendar');await page.fill('#username','administrator');await page.fill('#password','administrator');
  await Promise.all([page.waitForURL(/calendar/),page.click('#login')]);
  for(const w of [1440,820,390]){
   // Respect the application limit of 100 controller requests per 120 s.
   // Preserve the actual middleware and test the mobile flow in the next window.
   if(w===390) await new Promise(resolve=>setTimeout(resolve,121000));
   await page.setViewportSize({width:w,height:900});
   await page.goto(base+'calendar');
   await page.waitForSelector('.fc-dayGridMonth-view');
   const {slot,reply}=await page.evaluate(async()=>{
    const slot=await (await fetch('/test-slot.json')).json();
    const reply=await new Promise((ok,fail)=>App.Http.Calendar.checkProviderConflict(slot,ok,fail));
    return {slot,reply};
   });
   assert(reply.conflict && reply.suggestions.length===3);
   assert(reply.suggestions[0].start>=slot.start_datetime.slice(0,10)+' 11:00:00');
   assert(reply.suggestions.every(s=>Date.parse(s.end.replace(' ','T')+'Z')-Date.parse(s.start.replace(' ','T')+'Z')===1800000));
   console.log('BUSY_ALTERNATIVES_OK',w);
   if(new Date(slot.start_datetime.slice(0,10)+'T12:00:00').getMonth()!==new Date().getMonth()) await page.click('.fc-next-button');
   await page.click('#rdv-unverified summary');
   const busy=page.locator('#rdv-unverified li button').first();
   assert.equal(await busy.innerText(),'Libérer');
   await busy.click();
   await page.waitForSelector('#rdv-unverified li button:has-text("Rétablir")');
   const getConflict=()=>page.evaluate(slot=>new Promise((ok,fail)=>App.Http.Calendar.checkProviderConflict(slot,ok,fail)),slot);
   assert.equal((await getConflict()).conflict,false);
   await busy.click();
   await page.waitForSelector('#rdv-unverified li button:has-text("Libérer")');
   assert.equal((await getConflict()).conflict,true);
   assert(!(await page.locator('#rdv-unverified').innerText()).includes('NOT_PUBLIC'));
   console.log('ONE_CLICK_RELEASE_RESTORE_OK',w);
   await page.evaluate(()=>$('#appointments-modal').on('shown.bs.modal',function(){this.dataset.ready='yes';})
      .on('hide.bs.modal',function(){delete this.dataset.ready;}));
   const inMonth=page.locator('.fc-dayGridMonth-view td.fc-daygrid-day[data-date]:not(.fc-day-other)').nth(12);
   const date=await inMonth.getAttribute('data-date');
   const [dayClick]=await Promise.all([page.waitForResponse(r=>r.url().includes('check_provider_conflict')),inMonth.locator('.fc-daygrid-day-frame').click({position:{x:5,y:5}})]);
   assert.equal(new URLSearchParams(dayClick.request().postData()).get('start_datetime').slice(0,10),date);
   await page.waitForSelector('#appointments-modal.show[data-ready=yes]');
   assert(await page.isVisible('.fc-dayGridMonth-view'));
   await page.click('#appointments-modal .btn-close');
   await page.waitForSelector('#appointments-modal',{state:'hidden'});
   console.log('MONTH_DIRECT_BOOKING_OK',w);
   await page.click('.fc-rdvTwoMonths-button');
   await page.waitForSelector('.fc-multimonth-month');
   assert.equal(await page.locator('.fc-multimonth-month').count(),2);
   const scenario=state=>require('node:child_process').execFileSync('php',['index.php','console','test32'],{
      cwd:process.env.EA_TEST_ROOT,env:{...process.env,EA_VISUAL_STALE:state}});
   if(w===1440) scenario('age');
   const cell=page.locator('.fc-multimonth-month').nth(1).locator('td.fc-daygrid-day[data-date]:not(.fc-day-other)').nth(8);
   const target=await cell.getAttribute('data-date');
   const [suggest]=await Promise.all([page.waitForResponse(r=>r.url().includes('check_provider_conflict')),cell.locator('.fc-daygrid-day-frame').click({position:{x:6,y:6}})]);
   assert.equal(new URLSearchParams(suggest.request().postData()).get('whole_day'),'1');
   assert.equal(new URLSearchParams(suggest.request().postData()).get('start_datetime').slice(0,10),target);
   await page.waitForSelector('#appointments-modal.show[data-ready=yes]');
   if(w===1440) {
     const issue=await suggest.json();
     assert(issue.unverified && issue.paused && issue.refresh_slot==='outlook2');
     await page.waitForSelector('#rdv-slots button');
     const diagnostic=await page.innerText('#rdv-slots');
     assert(diagnostic.includes('Outlook ESTACA test') && !diagnostic.includes('31 jours'));
     await page.fill('#first-name','Essai');
     scenario('renew');
     const [updated]=await Promise.all([page.waitForResponse(r=>r.url().includes('check_provider_conflict')),page.click('#rdv-slots button')]);
     assert.equal((await updated.json()).suggestions.length,3);
     assert.equal(await page.inputValue('#first-name'),'Essai');
     scenario('clear');
     console.log('STALE_MESSAGE_AND_RETRY_KEEP_FORM_OK');
   }
   await page.waitForSelector('#rdv-slots button');
   assert.equal(await page.locator('.fc-multimonth-month').count(),2);
   await page.click('#appointments-modal .btn-close');
   await page.waitForSelector('#appointments-modal',{state:'hidden'});
   assert.equal(await cell.getAttribute('data-date'),target);
   console.log('TWO_MONTH_BOOKING_OK',w);
   for(const view of ['timeGridWeek','timeGridDay']){
     await Promise.all([page.waitForResponse(r=>r.url().includes('get_calendar_appointments')),page.click('.fc-'+view+'-button')]);
     await page.waitForSelector('#calendar-layers-status .rdv-source-line');
     await page.waitForSelector('.fc-'+view+'-view');
     const lane=page.locator('.fc-timegrid-slot-lane[data-time="10:00:00"]').first();
     await lane.evaluate(el=>el.scrollIntoView({block:'center',behavior:'instant'}));
     await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(()=>requestAnimationFrame(()=>resolve())))));
     await lane.scrollIntoViewIfNeeded();
     const rect=await lane.boundingBox();
     console.log('GRID_HIT',view,w,await page.evaluate(r=>document.elementFromPoint(r.x+r.width*.67,r.y+r.height*.22)?.className,rect));
     const [hourClick]=await Promise.all([page.waitForResponse(r=>r.url().includes('check_provider_conflict')),page.mouse.click(rect.x+rect.width*.67,rect.y+rect.height*.22)]);
     const selected=new URLSearchParams(hourClick.request().postData());
     console.log('CLICK_TIME',view,w,selected.get('start_datetime'),rect.height);
     assert.equal(selected.get('start_datetime').slice(11,16),'10:00');
     assert.equal(selected.get('whole_day'),'0');
     await page.waitForSelector('#appointments-modal.show[data-ready=yes]');
     assert(!await page.isVisible('#message-modal'));
     await page.click('#appointments-modal .btn-close');
     await page.waitForSelector('#appointments-modal',{state:'hidden'});
     assert(await page.isVisible('.fc-'+view+'-view'));
   }
   console.log('WEEK_AND_DAY_DIRECT_BOOKING_OK',w);
   await page.waitForSelector('.fc-timegrid-slot');
   assert.equal(await page.locator('.fc-timegrid-slot-label').first().innerText(),'00:00');
   await page.evaluate(()=>document.querySelector('#insert-appointment').click());
   await page.waitForSelector('#rdv-find');
   await page.click('#rdv-find');
   await page.waitForFunction(()=>document.querySelector('#rdv-slots button')!==null);
   assert.equal(await page.locator('#rdv-slots button').count(),3);
   await page.locator('#rdv-slots button').first().click();console.log('CHOSEN',await page.inputValue('#start-datetime'));
   assert(!/am|pm/i.test(await page.inputValue('#start-datetime')));
   console.log('CALENDAR_SLOTS_OK',w);
   await page.goto(base+'providers');
   assert(!await page.isVisible('#filter-providers .key'));
   await page.locator('#filter-providers .results .provider-row').first().click();
   await page.click('[href="#working-plan"]');
   await page.waitForSelector('.working-plan tr:has(input:checked) .work-start:enabled');
   const field=page.locator('.working-plan tr:has(input:checked) .work-start:enabled').first();
   assert(!/am|pm/i.test(await field.inputValue()));
   await field.click();
   await page.waitForSelector('body>.flatpickr-calendar.open');
   assert(await page.evaluate(()=>{const t=document.querySelector('.working-plan').parentElement,r=document.querySelector('body>.flatpickr-calendar.open').getBoundingClientRect();return t.scrollWidth<=t.clientWidth+1&&r.left>=-1&&r.right<=innerWidth+1}));
   console.log('PLAN_OK',w);
   await page.goto(base+'booking_settings');
   assert(!await page.locator('#rdv-custom-fields').evaluate(e=>e.open));
   await page.click('#rdv-custom-fields summary');
   await page.waitForSelector('#custom-field-1');
   await page.check('#display-custom-field-1');
   await page.fill('#custom-field-1','Organisation');
   await page.click('#rdv-custom-fields summary');
   assert((await page.innerText('#rdv-field-names')).includes('Organisation'));
   assert(!/^0 /.test(await page.innerText('#rdv-field-count')));
   console.log('FIELD_SUMMARY_OK',w);
   await page.goto(base+'caldav_settings');await page.waitForSelector('#baikal-provider');
   await page.waitForSelector('#rdv-dav2');
   await page.waitForSelector('#baikal-worker');
   assert.match(await page.innerText('#baikal-worker'),/en pause|paused/);
   await page.click('#rdv-dav2');
   await page.waitForSelector('#dav-collection');
   assert.equal(await page.locator('#outlook-ics-url').count(),0);
   assert.equal(await page.locator('a[href*="outlook_settings"]').count(),0);
   await page.goto(base+'outlook_settings');await page.waitForSelector('#outlook-ics-url');
   assert.equal(await page.locator('[href*="slot=dav2"]').count(),0);
   await page.goto(base+'outlook_settings?slot=outlook2');await page.waitForSelector('#outlook-ics-url');
   assert.equal(await page.locator('#dav-collection').count(),0);
   await page.waitForSelector('#outlook-worker');
   await page.goto(base+'integrations');
   assert.equal(await page.locator('#baikal-integration a[href*="baikal_readonly"]').count(),1);
   console.log('SOURCE_FORMS_OK',w);
   scenario('age');
   await page.goto(base+'calendar_health');
   await page.waitForSelector('#rdv-alert');
   const policy=page.locator('#rdv-health select[name="minutes"]').first();
   assert.equal(await policy.inputValue(),'0');
   await policy.selectOption('120');
   await page.click('#rdv-health form button');
   await page.waitForSelector('#rdv-health [role="status"]');
   assert.equal(await policy.inputValue(),'120');
   const rules=page.locator('article[id$="-outlook2"] .rdv-keywords');
   await rules.locator('summary').click();
   await rules.locator('textarea').fill('Congés\nRTT');
   assert(await rules.locator('button[value=preview]').isVisible());
   assert(await rules.evaluate(el=>el.scrollWidth<=el.clientWidth+1));
   console.log('RULE_FORM_LAYOUT_OK',w);
   assert(await page.evaluate(()=>document.querySelector('#rdv-health').scrollWidth<=innerWidth+1));
   assert(!(await page.innerText('#rdv-health')).includes('expired.ics'));
   scenario('clear');
   console.log('HEALTH_WARNING_AND_POLICY_OK',w);
   await page.goto(base+'legal_settings');
   await page.waitForSelector('#save-settings:enabled');
   const contents=page.locator('.legal-sheet .trumbowyg-editor');
   assert.equal(await contents.count(),3);
   assert(await page.evaluate(()=>[...document.querySelectorAll('.legal-sections section')].every(sheet=>{
     const edit=sheet.querySelector('.trumbowyg-editor').getBoundingClientRect();
     const label=sheet.querySelector('.form-label').getBoundingClientRect();
     return label.bottom<=edit.top && edit.width>sheet.clientWidth*.75 && edit.left>=0 && edit.right<=innerWidth+1;
   })));
   if(w===1440){
     await contents.first().click();
     await page.keyboard.press('Control+a');
     await page.keyboard.type('Essai technique 34');
     await contents.first().blur();
     await page.check('#display-cookie-notice');
     const [answer]=await Promise.all([page.waitForResponse(r=>r.url().includes('legal_settings/save')),page.click('#save-settings')]);
     assert(answer.ok());
     const sent=new URLSearchParams(answer.request().postData());
     assert(sent.get('legal_settings[1][value]').includes('Essai technique 34'));
     await page.reload();
   }
   await page.waitForSelector('#save-settings:enabled');
   assert((await contents.first().innerText()).includes('Essai technique 34'));
   assert(await page.isChecked('#display-cookie-notice'));
   console.log('LEGAL_EDITOR_OK',w);
   if(w===390) {
     scenario('rules');
     await page.goto(base+'integrations');
     assert.equal(await page.locator('.rdv-rules-link').count(),2);
     await page.click('#outlook-integration .rdv-rules-link');
     const panel=page.locator('#availability-rules');
     for(const [route,slot,term] of [['','outlook','Congés'],['outlook_settings?slot=outlook2','outlook2','Vacances'],['baikal_readonly','dav2','RTT']]){
       if(route) await page.goto(base+route);
       assert.equal(await panel.getAttribute('data-slot'),slot);
       assert(await panel.locator('textarea').isVisible());
       assert.equal(await panel.locator('textarea').inputValue(),term);
       assert.equal(await panel.locator('[name=mode]').inputValue(),'exact');
       assert(!await panel.locator('[name=visible]').isChecked());
       assert.equal(await panel.locator('form form').count(),0);
       assert(!/fixture-password|fixture\.ics|other\.ics/.test(await panel.innerHTML()));
       for(const width of [1440,820,390]){
         await page.setViewportSize({width,height:900});
         assert(await panel.evaluate(el=>el.scrollWidth<=el.clientWidth+1),slot+' width '+width);
       }
       if(slot==='outlook2') {
         await panel.locator('select[name=minutes]').selectOption('120');
         await panel.locator('form[action*="calendar_health/save"] button').click();
         await page.waitForSelector('#availability-rules [role=status]:has-text("Mode enregistré")');
         assert.match(page.url(),/outlook_settings.*slot=outlook2#availability-rules/);
       }
       await panel.locator('a[href*="calendar_health"]').click();
       const card=page.locator('article[id$="-'+slot+'"]');
       assert(await card.locator('textarea').isVisible());
       assert.equal(await card.locator('textarea').inputValue(),term);
       assert.equal(await card.locator('[name=minutes]').inputValue(),slot==='outlook2'?'120':'0');
       assert.equal(await card.locator('.rdv-term-list b').innerText(),term);
     }
     scenario('remove_rules');
     console.log('RULES_OUTLOOK_BOTH_AND_SECONDARY_DAV_SCOPE_MOBILE_OK');
   }
  }
  assert.deepEqual(errors,[]);
  const broken=await page.context().newPage();
  await broken.route('**/assets/js/utils/calendar_default_view.js*',r=>r.abort());
  await broken.goto(base+'calendar');
  await broken.waitForSelector('#rdv-calendar-loading a[href*="caldav_settings"]',{timeout:4500});
  assert.equal(await broken.locator('.fc-dayGridMonth-view').count(),0);
  await broken.click('#rdv-calendar-loading a[href*="view=list"]');
  await broken.waitForSelector('#rdv-list',{timeout:4500});
  console.log('CALENDAR_SCRIPT_FAILURE_FALLBACK_OK');
 }catch(e){console.error(e.message.slice(0,420),page.url(),await page.locator('#rdv-slots').allTextContents(),(await page.locator('body').innerText()).slice(0,540));process.exitCode=1}
 finally{await browser.close()}
})();
