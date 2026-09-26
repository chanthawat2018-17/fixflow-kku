/* Run against the isolated test project only. See README. */
const { request } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
const base = 'http://127.0.0.1:8190';
const compose = ['compose','-p','fixflow-kku-test','-f','compose.yaml','-f','tests/compose.test.yaml'];
const env = Object.fromEntries(fs.readFileSync(path.join(root,'.env'),'utf8').split(/\r?\n/).filter(x=>x.includes('=')).map(x=>[x.slice(0,x.indexOf('=')),x.slice(x.indexOf('=')+1)]));
const results = [];
const contexts = [];
const suffix = Date.now().toString(36);
function docker(args, options={}) { return execFileSync('docker',[...compose,...args],{cwd:root,encoding:'utf8',...options}).trim(); }
function sql(value) { return docker(['exec','-T','db','sh','-c','MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -uroot -N fixflow'],{input:value}); }
function metrics() { return JSON.parse(docker(['exec','-T','web','php','/var/www/bin/test-tools.php','metrics'])); }
function token(text) { const m=text.match(/name="csrf_token" value="([a-f0-9]+)"/); assert.ok(m,'CSRF token exists'); return m[1]; }
function version(text) { return text.match(/name="version" value="(\d+)"/)?.[1]; }
async function context() { const c=await request.newContext({baseURL:base}); contexts.push(c); return c; }
async function get(c,page,extra={}) { return c.get('/index.php',{params:{page,...extra}}); }
async function post(c,page,data={},extra={}) { return c.post('/index.php?page='+page,{form:data,maxRedirects:0,...extra}); }
async function check(name,fn) { try { await fn(); results.push({name,pass:true}); console.log('PASS '+name); } catch(e) { results.push({name,pass:false,error:e.message}); console.error('FAIL '+name+' : '+e.message); } }
async function signin(c,username,password) {
 const first=await get(c,'login'); const before=(await c.storageState()).cookies.find(x=>x.name==='FIXFLOWSESSID')?.value;
 const res=await post(c,'login',{action:'login',csrf_token:token(await first.text()),username,password});
 assert.equal(res.status(),303,await res.text()); const after=(await c.storageState()).cookies.find(x=>x.name==='FIXFLOWSESSID')?.value;
 return {before,after};
}
async function csrf(c,page='dashboard') { return token(await (await get(c,page)).text()); }
async function detail(c,id) { const res=await get(c,'request',{id}); return {res,text:await res.text()}; }
async function create(c,title,overrides={},files) {
 const data={action:'request_create',csrf_token:await csrf(c,'new'),location_id:'1',equipment_id:'1',title,description:'รายละเอียดอาการสำหรับทดสอบระบบแจ้งซ่อม',priority:'medium',...overrides};
 const options=files?{multipart:{...data,...files},maxRedirects:0}:{form:data,maxRedirects:0};
 const res=await c.post('/index.php?page=new',options); const id=new URL(res.headers().location || '/index.php',base).searchParams.get('id'); return {res,id};
}
async function main() {
 assert.equal(docker(['exec','-T','web','printenv','APP_ENV']),'test','Must use isolated test environment');
 const guest=await context(), user=await context(), other=await context(), admin=await context();
 let sid, requestId, photoId, originalVersion;
 const png=Buffer.from(docker(['exec','-T','web','php','-r',"$i=imagecreatetruecolor(120,80); imagefill($i,0,0,imagecolorallocate($i,140,60,40)); ob_start(); imagepng($i); echo base64_encode(ob_get_clean());"]),'base64');
 await check('Fresh database contains exactly six entities and seeded records',async()=>{const m=metrics(); assert.equal(m.tables.length,6); assert.ok(m.requests>=12); assert.ok(m.users>=3);});
 await check('PHP syntax is valid for all application entrypoints',async()=>{const out=docker(['exec','-T','web','sh','-c','find /var/www/app /var/www/html /var/www/bin -name "*.php" -exec php -l {} \\;']); assert.ok(!out.includes('Errors parsing'));});
 await check('Guest cannot read protected pages',async()=>{const r=await guest.get('/index.php?page=dashboard',{maxRedirects:0}); assert.equal(r.status(),303); assert.ok(r.headers().location.includes('login'));});
 await check('Registration ignores a forged admin role',async()=>{
   const username='test_'+suffix; const form={action:'register',csrf_token:await csrf(guest,'register'),username,email:username+'@example.test',display_name:'ผู้ใช้ทดสอบ',password:'TestPassword@2026',password_confirm:'TestPassword@2026',role:'admin'};
   assert.equal((await post(guest,'register',form)).status(),303); await signin(guest,username,form.password); assert.equal((await get(guest,'logs')).status(),403);
 });
 await check('Login regenerates session ID and sets secure cookie attributes',async()=>{
   sid=await signin(user,'student01',env.DEMO_PASSWORD); assert.notEqual(sid.before,sid.after);
   const cookie=(await user.storageState()).cookies.find(x=>x.name==='FIXFLOWSESSID'); assert.equal(cookie.httpOnly,true); assert.equal(cookie.sameSite,'Lax');
   await signin(other,'student02',env.DEMO_PASSWORD); await signin(admin,'admin',env.ADMIN_PASSWORD);
 });
 await check('Dashboard sends CSP, anti-framing and no-store headers',async()=>{ const r=await get(user,'dashboard'); assert.equal(r.status(),200); assert.ok(r.headers()['content-security-policy'].includes("frame-ancestors 'none'")); assert.equal(r.headers()['x-content-type-options'],'nosniff'); assert.ok(r.headers()['cache-control'].includes('no-store')); });
 await check('Create request with a real PNG and snapshot fields',async()=>{
   const v=await create(user,'ทดสอบรูปประกอบ '+suffix,{}, {'photos[]':{name:'repair.png',mimeType:'image/png',buffer:png}}); assert.equal(v.res.status(),303,await v.res.text()); requestId=v.id;
   const d=await detail(user,requestId); assert.equal(d.res.status(),200); assert.ok(d.text.includes('PRJ-001')); photoId=d.text.match(/attachment.php\?id=(\d+)/)?.[1]; assert.ok(photoId); originalVersion=version(d.text);
 });
 await check('Owner and admin can open stored image',async()=>{for(const c of [user,admin]) { const r=await c.get('/attachment.php?id='+photoId); assert.equal(r.status(),200); assert.equal(r.headers()['content-type'],'image/png'); }});
 await check('Other user cannot read, edit or download owner resources (IDOR)',async()=>{
   assert.equal((await get(other,'request',{id:requestId})).status(),403); assert.equal((await get(other,'edit',{id:requestId})).status(),403); assert.equal((await other.get('/attachment.php?id='+photoId)).status(),403);
   assert.equal((await post(other,'requests',{action:'request_delete',request_id:requestId,version:originalVersion,csrf_token:await csrf(other)})).status(),403);
   assert.equal((await detail(user,requestId)).res.status(),200);
 });
 await check('Other user list does not reveal owner request title',async()=>{ const r=await get(other,'requests',{q:suffix}); assert.ok(!(await r.text()).includes('ทดสอบรูปประกอบ '+suffix)); });
 await check('Invalid and missing CSRF tokens cannot change data',async()=>{for(const csrf_token of ['bad','']) { const r=await post(user,'requests',{action:'request_delete',request_id:requestId,version:originalVersion,csrf_token}); assert.equal(r.status(),403); } assert.equal(version((await detail(user,requestId)).text),originalVersion);});
 await check('GET requests cannot perform deletions',async()=>{await get(user,'requests',{action:'request_delete',request_id:requestId}); assert.equal((await detail(user,requestId)).res.status(),200);});
 await check('Validation rejects invalid priority, mismatched location and array input',async()=>{
   for(const overrides of [{priority:'superadmin'},{location_id:'2'},{'title[]':'invalid',title:undefined}]) { const v=await create(user,'Validation test '+suffix,overrides); assert.equal(v.res.status(),422,await v.res.text()); }
 });
 await check('Fake image, oversized image and excessive image count are rejected',async()=>{
   for(const file of [{name:'payload.png',mimeType:'image/png',buffer:Buffer.from('<?php echo "bad"; ?>')},{name:'large.png',mimeType:'image/png',buffer:Buffer.alloc(5*1024*1024+1)}]) { const v=await create(user,'Invalid upload '+suffix,{}, {'photos[]':file}); assert.equal(v.res.status(),422); }
   const form=new FormData(); const data={action:'request_create',csrf_token:await csrf(user,'new'),location_id:'1',equipment_id:'1',title:'Six images '+suffix,description:'ทดสอบจำนวนรูปประกอบเกินกำหนด',priority:'medium'};
   Object.entries(data).forEach(([k,v])=>form.append(k,v)); for(let i=0;i<6;i++) form.append('photos[]',new File([png],'a'+i+'.png',{type:'image/png'}));
   const r=await user.post('/index.php?page=new',{multipart:form,maxRedirects:0}); assert.equal(r.status(),422,await r.text());
 });
 await check('Stored XSS and reflected XSS are encoded, SQL injection is literal',async()=>{
   const payload='<script>alert("stored")</script>';
   const v=await create(user,'XSS test '+suffix,{description:payload}); assert.equal(v.res.status(),303); const text=(await detail(user,v.id)).text;
   assert.ok(text.includes('&lt;script&gt;')); assert.ok(!text.includes(payload));
   const reflected=await get(user,'requests',{q:'<script>alert(1)</script>'}); assert.ok(!(await reflected.text()).includes('<script>alert(1)</script>'));
   const injection=await get(user,'requests',{q:"' OR 1=1 --"}); assert.equal(injection.status(),200); assert.ok(!(await injection.text()).includes('class="request-link"'));
 });
 await check('Admin catalog changes preserve request snapshots',async()=>{
   const before=sql('SELECT equipment_snapshot FROM repair_requests WHERE request_id='+Number(requestId));
   const name='Changed '+suffix;
   const r=await post(admin,'equipment',{action:'equipment_save',csrf_token:await csrf(admin,'equipment'),id:'1',asset_code:'PRJ-001',name,type:'projector',location_id:'1',status:'broken',is_active:'1'}); assert.equal(r.status(),303);
   const d=await detail(user,requestId); assert.ok(d.text.includes(before)); assert.ok(!d.text.includes(name));
 });
 await check('Owner can update pending request and stale version gets 409',async()=>{
   const form={action:'request_update',csrf_token:await csrf(user),request_id:requestId,version:originalVersion,equipment_id:'1',location_id:'1',title:'Updated pending '+suffix,description:'แก้ไขรายละเอียดขณะรายการยังรอตรวจสอบ',priority:'high'};
   assert.equal((await post(user,'requests',form)).status(),303); assert.equal((await post(user,'requests',form)).status(),409);
 });
 await check('Admin accepts job; owner cannot edit or delete it afterwards',async()=>{
   const d=await detail(admin,requestId); assert.equal((await post(admin,'requests',{action:'request_status',csrf_token:await csrf(admin),request_id:requestId,version:version(d.text),status:'in_progress',repair_result:'รับเรื่องและกำลังตรวจสอบ'})).status(),303);
   assert.equal((await get(user,'edit',{id:requestId})).status(),403);
   assert.equal((await post(user,'requests',{action:'request_delete',csrf_token:await csrf(user),request_id:requestId,version:'3'})).status(),403);
 });
 await check('Resolving requires repair notes; invalid transitions rejected',async()=>{
   let d=await detail(admin,requestId); const form={action:'request_status',csrf_token:await csrf(admin),request_id:requestId,version:version(d.text),status:'resolved',repair_result:''};
   assert.equal((await post(admin,'requests',form)).status(),422); assert.equal((await post(admin,'requests',{...form,repair_result:'เปลี่ยนสายสัญญาณและทดสอบแล้วใช้งานได้'})).status(),303);
   d=await detail(admin,requestId); assert.ok(d.text.includes('ซ่อมเรียบร้อย')); assert.equal((await post(admin,'requests',{...form,version:'4',status:'pending'})).status(),409);
 });
 await check('Owner soft deletion hides request and its images while preserving rows',async()=>{
   const v=await create(user,'Delete test '+suffix,{}, {'photos[]':{name:'test.png',mimeType:'image/png',buffer:png}}); const d=await detail(user,v.id); const aid=d.text.match(/attachment.php\?id=(\d+)/)[1]; const before=metrics();
   assert.equal((await post(user,'requests',{action:'request_delete',csrf_token:await csrf(user),request_id:v.id,version:version(d.text)})).status(),303);
   assert.equal((await detail(user,v.id)).res.status(),404); assert.equal((await admin.get('/attachment.php?id='+aid)).status(),404); assert.equal(metrics().requests,before.requests);
 });
 await check('Concurrent owner edit and admin acceptance do not both commit',async()=>{
   const v=await create(user,'Concurrency '+suffix); const t1=await csrf(user),t2=await csrf(admin);
   const results=await Promise.all([post(user,'requests',{action:'request_update',csrf_token:t1,request_id:v.id,version:'1',location_id:'1',equipment_id:'1',title:'Concurrent edit '+suffix,description:'แก้ไขพร้อมกับผู้ดูแลกำลังรับรายการ',priority:'low'}),post(admin,'requests',{action:'request_status',csrf_token:t2,request_id:v.id,version:'1',status:'in_progress',repair_result:'รับงานพร้อมกับการแก้ไข'})]);
   const codes=results.map(x=>x.status()); assert.equal(codes.filter(x=>x===303).length,1); assert.ok(codes.some(x=>[403,409].includes(x)));
 });
 await check('Runtime DB user cannot create tables, modify logs or elevate roles',async()=>{ assert.ok(docker(['exec','-T','web','php','/var/www/bin/test-tools.php','privileges']).startsWith('PASS')); });
 await check('Admin creates locations/equipment and inactive catalog rejects new requests',async()=>{
   const t=await csrf(admin);const building='Test building '+suffix;
   assert.equal((await post(admin,'locations',{action:'location_save',csrf_token:t,id:'',building,floor:'1',room:'101',description:'ห้องทดสอบ',is_active:'1'})).status(),303);
   const lid=sql("SELECT location_id FROM locations WHERE building='"+building+"'");
   const equipment={action:'equipment_save',csrf_token:t,id:'',asset_code:'TEST-'+suffix,name:'Test equipment',type:'other',location_id:lid,status:'working',is_active:'1'};
   assert.equal((await post(admin,'equipment',equipment)).status(),303);
   const eid=sql("SELECT equipment_id FROM equipment WHERE asset_code='TEST-"+suffix+"'");
   assert.equal((await create(user,'Active equipment '+suffix,{location_id:lid,equipment_id:eid})).res.status(),303);
   assert.equal((await post(admin,'equipment',{...equipment,id:eid,is_active:'0'})).status(),303);
   assert.equal((await create(user,'Inactive equipment '+suffix,{location_id:lid,equipment_id:eid})).res.status(),422);
   assert.equal((await post(user,'locations',{action:'location_save',csrf_token:await csrf(user),id:'',building:'forged',floor:'1',room:'x',is_active:'1'})).status(),403);
 });
 await check('JPEG and WebP uploads are decoded, re-encoded and served with correct MIME',async()=>{
   for(const [type,fn,ext] of [['image/jpeg','imagejpeg','jpg'],['image/webp','imagewebp','webp']]){
     const buffer=Buffer.from(docker(['exec','-T','web','php','-r',`$i=imagecreatetruecolor(100,60); ob_start(); ${fn}($i); echo base64_encode(ob_get_clean());`]),'base64');
     const v=await create(user,'Image format '+ext+' '+suffix,{}, {'photos[]':{name:'image.'+ext,mimeType:type,buffer}});assert.equal(v.res.status(),303);
     const aid=(await detail(user,v.id)).text.match(/attachment.php\?id=(\d+)/)[1];assert.equal((await user.get('/attachment.php?id='+aid)).headers()['content-type'],type);
   }
 });
 await check('Pending owner can remove a photo and file is cleaned after commit',async()=>{
   const v=await create(user,'Remove photo '+suffix,{}, {'photos[]':{name:'remove.png',mimeType:'image/png',buffer:png}});const d=await detail(user,v.id);const aid=d.text.match(/attachment.php\?id=(\d+)/)[1];const before=metrics();
   const form=new URLSearchParams({action:'request_update',csrf_token:await csrf(user),request_id:v.id,version:version(d.text),location_id:'1',equipment_id:'1',title:'Removed photo '+suffix,description:'แก้ไขและลบรูปประกอบที่ไม่ได้ใช้งานแล้ว',priority:'medium'});form.append('remove_photos[]',aid);
   const response=await user.post('/index.php?page=requests',{data:form.toString(),headers:{'content-type':'application/x-www-form-urlencoded'},maxRedirects:0});assert.equal(response.status(),303);
   assert.equal((await user.get('/attachment.php?id='+aid)).status(),404);assert.equal(metrics().files,before.files-1);assert.equal(metrics().attachments,before.attachments-1);
 });
 await check('Cancellation requires reason and becomes terminal',async()=>{
   const v=await create(user,'Cancellation '+suffix);const form={action:'request_status',csrf_token:await csrf(admin),request_id:v.id,version:'1',status:'cancelled',repair_result:''};
   assert.equal((await post(admin,'requests',form)).status(),422);assert.equal((await post(admin,'requests',{...form,repair_result:'รายการซ้ำกับรายการแจ้งซ่อมก่อนหน้า'})).status(),303);
   assert.equal((await post(admin,'requests',{...form,version:'2',status:'in_progress'})).status(),409);
 });
 await check('Malformed GET input and unknown methods return correct error status',async()=>{
   assert.equal((await user.get('/index.php?page=requests&q[]=bad')).status(),400);
   assert.equal((await user.get('/index.php?page=missing')).status(),404);
   assert.equal((await user.fetch('/index.php?page=requests',{method:'PUT'})).status(),405);
 });
 await check('Audit write failure rolls back request and uploaded file atomically',async()=>{
   const before=metrics(); const tokenValue=await csrf(user,'new');
   sql("REVOKE INSERT ON fixflow.activity_logs FROM 'fixflow_app'@'%';");
   try { const res=await user.post('/index.php?page=new',{multipart:{action:'request_create',csrf_token:tokenValue,title:'Fault injection '+suffix,description:'ทดสอบการย้อนคืนเมื่อเขียน log ไม่สำเร็จ',priority:'medium',equipment_id:'1',location_id:'1','photos[]':{name:'test.png',mimeType:'image/png',buffer:png}},maxRedirects:0}); assert.equal(res.status(),500); const text=await res.text(); assert.ok(!text.includes('mysqli_sql_exception')); assert.deepEqual(metrics(),before); }
   finally { sql("GRANT INSERT ON fixflow.activity_logs TO 'fixflow_app'@'%';"); }
 });
 await check('Five failed logins lock the username/IP pair for a full five minutes',async()=>{
   const c=await context(); const username='lock_'+suffix; const register={action:'register',csrf_token:await csrf(c,'register'),username,email:username+'@example.test',display_name:'ทดสอบจำกัดการเข้าสู่ระบบ',password:'TestPassword@2026',password_confirm:'TestPassword@2026'};
   assert.equal((await post(c,'register',register)).status(),303);
   for(let i=0;i<5;i++) assert.equal((await post(c,'login',{action:'login',csrf_token:await csrf(c,'login'),username,password:'wrong'})).status(),422);
   assert.equal((await post(c,'login',{action:'login',csrf_token:await csrf(c,'login'),username,password:register.password})).status(),429);
   sql("UPDATE activity_logs SET created_at=DATE_SUB(NOW(), INTERVAL 6 MINUTE) WHERE username_attempt='"+username+"';");
   await signin(c,username,register.password);
 });
 await check('Idle timeout invalidates authenticated session',async()=>{const c=await context(); const s=await signin(c,'student02',env.DEMO_PASSWORD); docker(['exec','-T','web','php','/var/www/bin/test-tools.php','expire',s.after,'idle']); const r=await c.get('/index.php?page=dashboard',{maxRedirects:0}); assert.equal(r.status(),303); assert.ok(r.headers().location.includes('login'));});
 await check('Absolute timeout invalidates active authenticated session',async()=>{const c=await context(); const s=await signin(c,'student02',env.DEMO_PASSWORD); docker(['exec','-T','web','php','/var/www/bin/test-tools.php','expire',s.after,'absolute']); const r=await c.get('/index.php?page=dashboard',{maxRedirects:0}); assert.equal(r.status(),303);});
 await check('Logout invalidates the same session in another tab/context',async()=>{
   const copied=await request.newContext({baseURL:base,storageState:await other.storageState()}); contexts.push(copied);
   assert.equal((await post(other,'dashboard',{action:'logout',csrf_token:await csrf(other)})).status(),303);
   const r=await copied.get('/index.php?page=dashboard',{maxRedirects:0}); assert.equal(r.status(),303);
 });
 await check('Private config, storage and SQL files are not publicly accessible',async()=>{for(const p of ['/.env','/app/core.php','/database/01-schema.sql','/storage/uploads/test.png','/bin/test-tools.php']) { const r=await guest.get(p); assert.ok([403,404].includes(r.status()),p+' '+r.status()); }});
 await check('Database and attachments survive container restart',async()=>{
   const before=metrics(); docker(['restart','web','db']);
   for(let i=0;i<30;i++){try{if((await guest.get('/index.php?page=login')).status()===200)break;}catch{} await new Promise(r=>setTimeout(r,500));}
   assert.deepEqual(metrics(),before);
 });
 fs.mkdirSync(path.join(__dirname,'results'),{recursive:true});
 fs.writeFileSync(path.join(__dirname,'results','integration.json'),JSON.stringify({timestamp:new Date().toISOString(),passed:results.filter(x=>x.pass).length,total:results.length,results},null,2));
 for(const c of contexts) await c.dispose();
 console.log(`\n${results.filter(x=>x.pass).length}/${results.length} checks passed`);
 if(results.some(x=>!x.pass)) process.exitCode=1;
}
main().catch(e=>{console.error(e);process.exitCode=1;});
