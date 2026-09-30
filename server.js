// Node.js handles requests. SQLite saves users and transactions in a local file.
const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const { DatabaseSync } = require('node:sqlite');

fs.mkdirSync(path.join(__dirname, 'data'), { recursive: true });
const db = new DatabaseSync(process.env.DATABASE_PATH || path.join(__dirname, 'data/finance.db'));
db.exec(`
  PRAGMA foreign_keys = ON;
  CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK(role IN ('user', 'admin'))
  );
  CREATE TABLE IF NOT EXISTS transactions (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    description TEXT NOT NULL,
    amount_cents INTEGER NOT NULL CHECK(amount_cents > 0),
    type TEXT NOT NULL CHECK(type IN ('income', 'expense')),
    category TEXT NOT NULL,
    date TEXT NOT NULL
  );
`);

// An administrator is assigned from the terminal, never from the registration form.
if (process.argv[2] === '--make-admin') {
  const email = (process.argv[3] || '').trim().toLowerCase();
  const result = db.prepare("UPDATE users SET role = 'admin' WHERE email = ?").run(email);
  console.log(result.changes ? 'Administrator role assigned.' : 'No matching registered user.');
  db.close();
  process.exit(result.changes ? 0 : 1);
}

const sessions = new Map(); // Restarting the server signs everyone out.
const categories = ['Food', 'Housing', 'Transportation', 'School', 'Entertainment', 'Paycheck', 'Other'];

function hashPassword(password, salt = crypto.randomBytes(16).toString('hex')) {
  const hash = crypto.scryptSync(password, salt, 64).toString('hex');
  return salt + ':' + hash;
}

function passwordMatches(password, stored) {
  const salt = stored.split(':')[0];
  return crypto.timingSafeEqual(Buffer.from(hashPassword(password, salt)), Buffer.from(stored));
}

function send(res, status, data) {
  res.writeHead(status, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
  res.end(JSON.stringify(data));
}

async function readBody(req) {
  // JSON-only requests and SameSite cookies protect these local demo forms from CSRF.
  if (req.headers['content-type'] !== 'application/json') throw new Error('Send JSON data.');
  let body = '';
  for await (const chunk of req) {
    body += chunk;
    if (body.length > 10000) throw new Error('Request is too large.');
  }
  const data = JSON.parse(body);
  if (!data || typeof data !== 'object' || Array.isArray(data)) throw new Error('Send a JSON object.');
  return data;
}

function getUser(req) {
  const match = (req.headers.cookie || '').match(/(?:^|;\s*)session=([a-f0-9]+)/);
  const token = match ? match[1] : '';
  const session = sessions.get(token);
  if (!session) return null;
  if (session.expires < Date.now()) {
    sessions.delete(token);
    return null;
  }
  return db.prepare('SELECT id, name, email, role FROM users WHERE id = ?').get(session.userId);
}

function validateTransaction(data) {
  const description = String(data.description || '').trim();
  const amount = String(data.amount || '');
  const date = String(data.date || '');
  if (!description || description.length > 100) throw new Error('Use a description of 1–100 characters.');
  if (!/^\d+(\.\d{1,2})?$/.test(amount)) throw new Error('Enter an amount with no more than two decimal places.');
  const cents = Math.round(Number(amount) * 100);
  if (!Number.isSafeInteger(cents) || cents <= 0 || cents > 100000000) throw new Error('Amount must be between $0.01 and $1,000,000.');
  if (!['income', 'expense'].includes(data.type)) throw new Error('Choose income or expense.');
  if (!categories.includes(data.category)) throw new Error('Choose a category.');
  if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || isNaN(Date.parse(date)) || new Date(date).toISOString().slice(0, 10) !== date) {
    throw new Error('Enter a valid date.');
  }
  return [description, cents, data.type, data.category, date];
}

const server = http.createServer(async (req, res) => {
  res.setHeader('X-Content-Type-Options', 'nosniff');
  res.setHeader('Content-Security-Policy', "default-src 'self'; style-src 'self'; script-src 'self'; frame-ancestors 'none'");
  const url = new URL(req.url, 'http://localhost');
  const route = url.pathname;
  const method = req.method;
  try {
    // Only these three public files can be served. The database is never public.
    const files = { '/': ['index.html', 'text/html'], '/style.css': ['style.css', 'text/css'], '/app.js': ['app.js', 'text/javascript'] };
    if (method === 'GET' && files[route]) {
      const [file, type] = files[route];
      res.writeHead(200, { 'Content-Type': type + '; charset=utf-8' });
      return res.end(fs.readFileSync(path.join(__dirname, 'public', file)));
    }
    if (method === 'POST' && route === '/api/register') {
      const data = await readBody(req);
      const name = String(data.name || '').trim();
      const email = String(data.email || '').trim().toLowerCase();
      const password = String(data.password || '');
      if (!name || name.length > 60) return send(res, 400, { error: 'Enter a name of 1–60 characters.' });
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 254) return send(res, 400, { error: 'Enter a valid email.' });
      if (password.length < 8 || password.length > 128) return send(res, 400, { error: 'Use a password of 8–128 characters.' });
      if (db.prepare('SELECT id FROM users WHERE email = ?').get(email)) return send(res, 409, { error: 'This email is already registered.' });
      db.prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)').run(name, email, hashPassword(password));
      return send(res, 201, { message: 'Account created. You can sign in now.' });
    }
    if (method === 'POST' && route === '/api/login') {
      const data = await readBody(req);
      const user = db.prepare('SELECT * FROM users WHERE email = ?').get(String(data.email || '').trim().toLowerCase());
      const password = String(data.password || '');
      if (!user || password.length > 128 || !passwordMatches(password, user.password_hash)) return send(res, 401, { error: 'Incorrect email or password.' });
      for (const [key, value] of sessions) if (value.expires < Date.now()) sessions.delete(key);
      const token = crypto.randomBytes(32).toString('hex');
      sessions.set(token, { userId: user.id, expires: Date.now() + 8 * 60 * 60 * 1000 });
      res.setHeader('Set-Cookie', `session=${token}; HttpOnly; SameSite=Strict; Path=/; Max-Age=28800`);
      return send(res, 200, { message: 'Signed in.' });
    }
    if (method === 'POST' && route === '/api/logout') {
      await readBody(req);
      const match = (req.headers.cookie || '').match(/(?:^|;\s*)session=([a-f0-9]+)/);
      if (match) sessions.delete(match[1]);
      res.setHeader('Set-Cookie', 'session=; HttpOnly; SameSite=Strict; Path=/; Max-Age=0');
      return send(res, 200, { message: 'Signed out.' });
    }
    const user = getUser(req);
    if (!user) return send(res, 401, { error: 'Please sign in.' });
    if (method === 'GET' && route === '/api/me') return send(res, 200, user);
    if (method === 'GET' && route === '/api/transactions') {
      const rows = db.prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC, id DESC').all(user.id);
      return send(res, 200, rows);
    }
    if (method === 'POST' && route === '/api/transactions') {
      const values = validateTransaction(await readBody(req));
      db.prepare('INSERT INTO transactions (description, amount_cents, type, category, date, user_id) VALUES (?, ?, ?, ?, ?, ?)').run(...values, user.id);
      return send(res, 201, { message: 'Transaction added.' });
    }
    const transactionRoute = route.match(/^\/api\/transactions\/(\d+)$/);
    if (transactionRoute && ['PUT', 'DELETE'].includes(method)) {
      const id = Number(transactionRoute[1]);
      if (!db.prepare('SELECT id FROM transactions WHERE id = ? AND user_id = ?').get(id, user.id)) return send(res, 404, { error: 'Transaction not found.' });
      if (method === 'PUT') {
        const values = validateTransaction(await readBody(req));
        db.prepare('UPDATE transactions SET description = ?, amount_cents = ?, type = ?, category = ?, date = ? WHERE id = ? AND user_id = ?').run(...values, id, user.id);
      } else {
        await readBody(req);
        db.prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?').run(id, user.id);
      }
      return send(res, 200, { message: 'Transaction saved.' });
    }
    if (method === 'GET' && route === '/api/admin') {
      if (user.role !== 'admin') return send(res, 403, { error: 'Administrator access required.' });
      // Admins see account information and counts, not personal transaction descriptions.
      const rows = db.prepare(`SELECT users.id, name, email, role, COUNT(transactions.id) AS transaction_count
        FROM users LEFT JOIN transactions ON users.id = transactions.user_id GROUP BY users.id`).all();
      return send(res, 200, rows);
    }
    send(res, 404, { error: 'Page not found.' });
  } catch (error) {
    if (error instanceof SyntaxError || /JSON|Request|description|amount|Amount|Choose|date/.test(error.message)) {
      send(res, 400, { error: error instanceof SyntaxError ? 'Invalid JSON.' : error.message });
    } else {
      console.error(error.message);
      send(res, 500, { error: 'Something went wrong. Please try again.' });
    }
  }
});
server.listen(Number(process.env.PORT || 3000), '127.0.0.1', () => console.log('Finance app: http://localhost:' + (process.env.PORT || 3000)));
