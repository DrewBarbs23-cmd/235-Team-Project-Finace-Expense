// These integration tests use a temporary database, never your real data.
const { test, before, after } = require('node:test');
const assert = require('node:assert/strict');
const { spawn, execFileSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'finance-test-'));
const env = { ...process.env, PORT: '3107', DATABASE_PATH: path.join(directory, 'test.db') };
let server;
let cookie = '';
let otherCookie = '';
let id;
async function request(route, method = 'GET', body, session = cookie) {
  const response = await fetch('http://127.0.0.1:3107' + route, {
    method, headers: { 'Content-Type': 'application/json', Cookie: session },
    body: body === undefined ? undefined : JSON.stringify(body)
  });
  return { status: response.status, data: await response.json(), cookie: response.headers.get('set-cookie') };
}
before(async () => {
  server = spawn(process.execPath, ['server.js'], { cwd: path.join(__dirname, '..'), env });
  await new Promise((resolve, reject) => {
    server.stdout.once('data', resolve);
    server.once('error', reject);
    server.once('exit', (code) => reject(new Error('Server exited: ' + code)));
  });
});
after(() => { server.kill(); fs.rmSync(directory, { recursive: true, force: true }); });

test('registration, login, and unauthorized access', async () => {
  assert.equal((await request('/api/transactions')).status, 401);
  assert.equal((await request('/api/register', 'POST', {name: 'Drew', email: 'drew@example.com', password: 'sample-pass'})).status, 201);
  assert.equal((await request('/api/register', 'POST', {name: 'Drew', email: 'drew@example.com', password: 'sample-pass'})).status, 409);
  assert.equal((await request('/api/login', 'POST', {email: 'drew@example.com', password: 'wrong-pass'})).status, 401);
  const login = await request('/api/login', 'POST', {email: 'drew@example.com', password: 'sample-pass'});
  assert.equal(login.status, 200);
  cookie = login.cookie.split(';')[0];
  assert.equal((await request('/api/me')).data.name, 'Drew');
  assert.equal((await request('/api/admin')).status, 403);
});

test('create, validate, and edit a transaction', async () => {
  const transaction = { description: 'Lunch', amount: '12.34', type: 'expense', category: 'Food', date: '2026-09-30' };
  assert.equal((await request('/api/transactions', 'POST', transaction)).status, 201);
  const rows = (await request('/api/transactions')).data;
  assert.equal(rows[0].amount_cents, 1234);
  id = rows[0].id;
  for (const invalid of [{amount: '-1'}, {amount: '1.234'}, {date: '2026-02-30'}, {type: 'invalid'}, {category: 'invalid'}, {description: ' '}]) {
    assert.equal((await request('/api/transactions', 'POST', {...transaction, ...invalid})).status, 400);
  }
  assert.equal((await request('/api/transactions/' + id, 'PUT', {...transaction, amount: '10.10'})).status, 200);
  assert.equal((await request('/api/transactions')).data[0].amount_cents, 1010);
});

test('a second account cannot read, edit, or delete the first account’s data', async () => {
  await request('/api/register', 'POST', {name: 'Other', email: 'other@example.com', password: 'sample-pass'});
  const login = await request('/api/login', 'POST', {email: 'other@example.com', password: 'sample-pass'});
  otherCookie = login.cookie.split(';')[0];
  assert.deepEqual((await request('/api/transactions', 'GET', undefined, otherCookie)).data, []);
  assert.equal((await request('/api/transactions/' + id, 'DELETE', {}, otherCookie)).status, 404);
  assert.equal((await request('/api/transactions/' + id, 'PUT', {}, otherCookie)).status, 404);
});

test('admin role is assigned only from the terminal and exposes no passwords', async () => {
  execFileSync(process.execPath, ['server.js', '--make-admin', 'drew@example.com'], {cwd: path.join(__dirname, '..'), env});
  const result = await request('/api/admin');
  assert.equal(result.status, 200);
  assert.equal(result.data.length, 2);
  assert.equal(result.data[0].password_hash, undefined);
});

test('delete and logout invalidate access', async () => {
  assert.equal((await request('/api/transactions/' + id, 'DELETE', {})).status, 200);
  assert.deepEqual((await request('/api/transactions')).data, []);
  await request('/api/logout', 'POST', {});
  assert.equal((await request('/api/me')).status, 401);
});
