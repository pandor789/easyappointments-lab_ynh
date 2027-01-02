const {chromium}=require('playwright-core'), assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME,headless:true});
 const page=await browser.newPage({viewport:{width:1440,height:910}});
 const errors=[];
 page.setDefaultTimeout(7500);
 page.on('pageerror',e=>{errors.push(e.message);console.log(String(e.stack).slice(0,320))});
 page.on('response',r=>{if(r.status()>=400)console.log(r.status(),new URL(r.url()).pathname)});
 const base='http://127.0.0.1:8082/index.php/';
 try{
  await page.goto(base+'calendar');await page.fill('#username','administrator');await page.fill('#password','administrator');
  await Promise.all([page.waitForURL(/calendar/),page.click('#login')]);
  await page.evaluate(()=>{
    localStorage.setItem('EasyAppointments.SelectFilterItem','all');
    localStorage.setItem('EasyAppointments.CalendarLayers.v1',JSON.stringify({easyappointments:false,baikal:false,outlook:false,dav2:true}));
    localStorage.removeItem('rdv.filter.v2');
  });
  await page.goto(base+'calendar');
  await page.waitForSelector('.fc-dayGridMonth-view');
  await page.waitForSelector('#trigger-sync');
  await page.click('.fc-rdvTwoMonths-button');
  await page.waitForSelector('.fc-layer-baikal');
  assert.equal(await page.locator('#rdv-unverified').isVisible(),false);
  assert(await page.isChecked('#calendar-layer-baikal'));
  const [sync]=await Promise.all([page.waitForResponse(r=>r.url().includes('caldav/sync')),page.click('#trigger-sync')]);
  assert.equal((await sync.json()).success,true);
  await page.waitForSelector('.fc-layer-baikal');
  assert.equal(await page.locator('#rdv-calendar-loading').count(),0);
  await page.goto(base+'caldav_settings');
  await page.waitForSelector('#baikal-worker');
  assert.match(await page.innerText('#baikal-worker'),/activée|enabled/);
  assert.notEqual(await page.innerText('#baikal-last-success'),'—');
  assert.notEqual(await page.innerText('#baikal-tick'),'');
  assert.deepEqual(errors,[]);
  console.log('CONNECTED_VIEW_AND_SYNC_BUTTON_OK');
 }catch(e){console.error(e.message.slice(0,400),page.url(),(await page.locator('body').innerText()).slice(0,610));process.exitCode=1}
 finally{await browser.close()}
})();
