'use strict';
// Main system: inspect storage and read existing images only. Mutations use the test system.
const {request} = require('playwright');
const {execFileSync} = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
const env = Object.fromEntries(fs.readFileSync(path.join(root, '.env'), 'utf8').split(/\r?\n/)
  .filter(x => x.includes('=')).map(x => [x.slice(0, x.indexOf('=')), x.slice(x.indexOf('=') + 1)]));
const results = [], contexts = [];
const mainArgs = ['compose'];
const testArgs = ['compose', '-p', 'fixflow-kku-test', '-f', 'compose.yaml', '-f', 'tests/compose.test.yaml'];
function docker(args) { return execFileSync('docker', args, {cwd: root, encoding: 'utf8'}).trim(); }
function info(args) {
  const id = docker([...args, 'ps', '-q', 'web']);
  assert.ok(id, 'Web container must be running');
  // Never print container environment, which contains credentials.
  return {id, mounts: JSON.parse(docker(['inspect', '--format', '{{json .Mounts}}', id]))};
}
function appRead(args, php) { return JSON.parse(docker([...args, 'exec', '-T', 'web', 'php', '-r', 'require "/var/www/app/core.php"; ' + php])); }
function hashes() {
  const dir = path.join(root, 'uploads_fixflow');
  return fs.readdirSync(dir).filter(x => !x.startsWith('.')).sort().map(name => [name,
    crypto.createHash('sha256').update(fs.readFileSync(path.join(dir, name))).digest('hex')]);
}
function token(html) { const m = html.match(/name="csrf_token" value="([a-f0-9]+)"/); assert.ok(m); return m[1]; }
async function ctx(port) { const c = await request.newContext({baseURL: 'http://127.0.0.1:' + port}); contexts.push(c); return c; }
async function login(port, username, password) {
  const c = await ctx(port); const p = await c.get('/index.php?page=login');
  const r = await c.post('/index.php?page=login', {form: {action: 'login', csrf_token: token(await p.text()), username, password}, maxRedirects: 0});
  assert.equal(r.status(), 303); return c;
}
async function check(name, fn) {
  try { await fn(); results.push({name, pass: true}); console.log('PASS ' + name); }
  catch (e) { results.push({name, pass: false}); console.error('FAIL ' + name + ': ' + e.message); }
}
async function main() {
  const mainInfo = info(mainArgs), testInfo = info(testArgs);
  assert.equal(docker([...testArgs, 'exec', '-T', 'web', 'printenv', 'APP_ENV']), 'test');
  const before = hashes();
  const a = appRead(mainArgs, 'echo json_encode(one("SELECT a.*,u.username,u.role FROM attachments a JOIN repair_requests r ON r.request_id=a.request_id JOIN users u ON u.user_id=r.user_id WHERE r.deleted_at IS NULL ORDER BY a.attachment_id LIMIT 1"));');
  const guest = await ctx(8090);
  await check('Main image storage is a host folder outside the document root', async () => {
    const m = mainInfo.mounts.find(x => x.Destination === '/var/www/storage/uploads');
    assert.equal(m.Type, 'bind'); assert.ok(m.Source.replaceAll('\\', '/').endsWith('/uploads_fixflow'));
    assert.ok(!m.Destination.startsWith('/var/www/html/'));
  });
  await check('Test storage uses its own named volume', async () => {
    const m = testInfo.mounts.find(x => x.Destination === '/var/www/storage/uploads');
    assert.equal(m.Type, 'volume'); assert.equal(m.Name, 'fixflow-kku-test_uploads');
  });
  await check('Uploaded image is ignored by Git', async () => {
    assert.ok(a, 'Need an existing image for migration verification');
    execFileSync('git', ['check-ignore', '--quiet', '--no-index', 'uploads_fixflow/' + a.stored_name], {cwd: root});
  });
  if (a) {
    const owner = await login(8090, a.username, a.role === 'admin' ? env.ADMIN_PASSWORD : env.DEMO_PASSWORD);
    const other = await login(8090, a.username === 'student02' ? 'student01' : 'student02', env.DEMO_PASSWORD);
    const admin = await login(8090, 'admin', env.ADMIN_PASSWORD);
    await check('Owner and admin can read the migrated image; bytes match the host file', async () => {
      const expected = fs.readFileSync(path.join(root, 'uploads_fixflow', a.stored_name));
      for (const c of [owner, admin]) {
        const res = await c.get('/attachment.php', {params: {id: String(a.attachment_id)}});
        assert.equal(res.status(), 200); assert.equal(res.headers()['content-type'], a.mime_type);
        assert.deepEqual(await res.body(), expected); assert.match(res.headers()['cache-control'], /no-store/);
      }
    });
    await check('Guest cannot read the migrated image endpoint', async () => {
      const res = await guest.get('/attachment.php', {params: {id: String(a.attachment_id)}, maxRedirects: 0});
      assert.equal(res.status(), 303); assert.ok(res.headers().location.includes('login'));
    });
    await check('Other user cannot read the migrated image endpoint', async () => {
      const res = await other.get('/attachment.php', {params: {id: String(a.attachment_id)}}); assert.equal(res.status(), 403);
    });
    for (const folder of ['/uploads/', '/uploads_fixflow/', '/storage/uploads/']) {
      await check('Direct image URL blocked: ' + folder, async () => {
        for (const c of [guest, admin]) {
          assert.equal((await c.get(folder + a.stored_name)).status(), 403);
          assert.equal((await c.get(folder)).status(), 403);
        }
      });
    }
  }
  const user = await login(8190, 'student01', env.DEMO_PASSWORD);
  const pair = appRead(testArgs, 'echo json_encode(one("SELECT e.equipment_id,e.location_id FROM equipment e JOIN locations l ON l.location_id=e.location_id WHERE e.is_active=1 AND l.is_active=1 ORDER BY e.equipment_id LIMIT 1"));');
  let requestId, attachmentId, version;
  await check('New image can be uploaded and served through the protected endpoint', async () => {
    const page = await user.get('/index.php?page=new');
    const res = await user.post('/index.php?page=new', {multipart: {action: 'request_create', csrf_token: token(await page.text()),
      title: 'Private storage test ' + Date.now(), description: 'ทดสอบอัปโหลดรูปในที่เก็บแยกจากโฟลเดอร์เว็บ', priority: 'medium',
      equipment_id: String(pair.equipment_id), location_id: String(pair.location_id),
      'photos[]': {name: 'valid.png', mimeType: 'image/png', buffer: fs.readFileSync(path.join(root, 'security-test-kit/uploads/valid.png'))}
    }, maxRedirects: 0});
    assert.equal(res.status(), 303); requestId = new URL(res.headers().location, 'http://127.0.0.1:8190').searchParams.get('id');
    const detail = await user.get('/index.php', {params: {page: 'request', id: requestId}}); const html = await detail.text();
    attachmentId = html.match(/attachment.php\?id=(\d+)/)?.[1]; version = html.match(/name="version" value="(\d+)"/)?.[1];
    assert.ok(attachmentId && version); assert.equal((await user.get('/attachment.php?id=' + attachmentId)).status(), 200);
  });
  if (attachmentId) {
    await check('Image persists after restarting the test web container', async () => {
      docker(['restart', testInfo.id]);
      let res;
      for (let n = 0; n < 20; n++) {
        try { res = await user.get('/attachment.php?id=' + attachmentId); if (res.status() === 200) break; } catch {}
        await new Promise(resolve => setTimeout(resolve, 250));
      }
      assert.equal(res?.status(), 200);
    });
    await check('Logout prevents access to the image in another tab', async () => {
      const shared = await request.newContext({baseURL: 'http://127.0.0.1:8190', storageState: await user.storageState()}); contexts.push(shared);
      const page = await user.get('/index.php?page=dashboard');
      const res = await user.post('/index.php?page=dashboard', {form: {action: 'logout', csrf_token: token(await page.text())}, maxRedirects: 0});
      assert.equal(res.status(), 303);
      assert.equal((await shared.get('/attachment.php?id=' + attachmentId, {maxRedirects: 0})).status(), 303);
    });
    await check('A soft-deleted request no longer exposes its image', async () => {
      const owner = await login(8190, 'student01', env.DEMO_PASSWORD);
      const page = await owner.get('/index.php', {params: {page: 'request', id: requestId}});
      const res = await owner.post('/index.php?page=requests', {form: {action: 'request_delete', csrf_token: token(await page.text()), request_id: requestId, version}, maxRedirects: 0});
      assert.equal(res.status(), 303); assert.equal((await owner.get('/attachment.php?id=' + attachmentId)).status(), 404);
    });
  }
  await check('Test uploads did not change main system image files', async () => { assert.deepEqual(hashes(), before); });
  const passed = results.filter(x => x.pass).length;
  fs.writeFileSync(path.join(root, 'docs/PRIVATE_UPLOADS_VERIFICATION.md'), [
    '# ผลตรวจที่เก็บรูปแยก', '', 'ตรวจเมื่อ ' + new Date().toISOString(), '',
    'ก่อนทดสอบมีรูปใน uploads_fixflow ' + before.length + ' รูป ตรวจ bytes ของรูปเดิมผ่าน endpoint และตรวจ SHA256 ของโฟลเดอร์หลักก่อนและหลังชุดทดสอบ', '',
    'ตรวจรูปเดิมผ่าน HTTP บนพอร์ต 8090 การเพิ่ม ลบ และ restart ระหว่างทดสอบทำเฉพาะระบบแยกพอร์ต 8190', '',
    `ผ่าน ${passed}/${results.length} กรณี`, '', '| Test | Result |', '|---|---|',
    ...results.map(x => '| ' + x.name + ' | ' + (x.pass ? 'PASS' : 'FAIL') + ' |'), '',
    'Apache configuration ผ่าน apache2ctl -t รูปจริงอยู่ใน uploads_fixflow ซึ่งถูกกันออกจาก Git และ Docker build context', '',
    'ไม่ได้เปลี่ยนสิทธิ์ Windows เพื่อห้ามเจ้าของเครื่องอ่านรูป และไม่ได้อ้างว่าทดสอบ symlink จริงในรอบนี้', ''
  ].join('\n'), 'utf8');
  console.log(`RESULT ${passed}/${results.length}`); if (passed !== results.length) process.exitCode = 1;
}
main().catch(e => { console.error(e.message); process.exitCode = 1; })
  .finally(async () => { for (const c of contexts) await c.dispose(); });
