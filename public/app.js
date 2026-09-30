// The browser sends requests to server.js and displays the results.
const $ = (id) => document.getElementById(id);
let registering = false;
let transactions = [];
let editingId = null;

function showMessage(text, isError = false) {
  $('message').textContent = text;
  $('message').classList.toggle('error', isError);
}

async function api(url, method = 'GET', data) {
  const options = { method, headers: { 'Content-Type': 'application/json' } };
  if (data !== undefined) options.body = JSON.stringify(data);
  const response = await fetch(url, options);
  const result = await response.json();
  if (!response.ok) throw new Error(result.error || 'Request failed.');
  return result;
}

function money(cents) {
  return (cents / 100).toLocaleString('en-US', { style: 'currency', currency: 'USD' });
}

function today() {
  const date = new Date();
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

$('toggle-auth').addEventListener('click', () => {
  registering = !registering;
  $('name-field').hidden = !registering;
  $('name').required = registering;
  $('auth-title').textContent = registering ? 'Create your account' : 'Welcome back';
  $('auth-help').textContent = registering ? 'Use at least 8 characters for your password.' : 'Sign in to see your transactions.';
  $('auth-submit').textContent = registering ? 'Create account' : 'Sign in';
  $('toggle-auth').textContent = registering ? 'Already have an account? Sign in' : 'Create an account';
  $('password').autocomplete = registering ? 'new-password' : 'current-password';
  showMessage('');
});

$('auth-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  $('auth-submit').disabled = true;
  try {
    const data = { name: $('name').value, email: $('email').value, password: $('password').value };
    if (registering) {
      const result = await api('/api/register', 'POST', data);
      $('toggle-auth').click();
      showMessage(result.message);
    } else {
      await api('/api/login', 'POST', data);
      await openDashboard();
      showMessage('');
    }
    $('password').value = '';
  } catch (error) { showMessage(error.message, true); }
  $('auth-submit').disabled = false;
});

async function openDashboard() {
  const user = await api('/api/me');
  $('auth-view').hidden = true;
  $('dashboard').hidden = false;
  $('logout').hidden = false;
  $('greeting').textContent = 'WELCOME, ' + user.name;
  $('admin-section').hidden = user.role !== 'admin';
  await loadTransactions();
}

$('logout').addEventListener('click', async () => {
  try {
    await api('/api/logout', 'POST', {});
    transactions = [];
    resetForm();
    $('dashboard').hidden = true;
    $('auth-view').hidden = false;
    $('logout').hidden = true;
    $('transaction-list').replaceChildren();
    $('users').replaceChildren();
    showMessage('Signed out.');
  } catch (error) { showMessage(error.message, true); }
});

async function loadTransactions() {
  transactions = await api('/api/transactions');
  renderTransactions();
  if (!$('admin-section').hidden) await loadAdmin();
}

function renderTransactions() {
  let income = 0;
  let expenses = 0;
  const totals = {};
  const monthRows = transactions.filter((item) => item.date.slice(0, 7) === $('month').value);
  for (const item of monthRows) {
    if (item.type === 'income') income += item.amount_cents;
    else {
      expenses += item.amount_cents;
      totals[item.category] = (totals[item.category] || 0) + item.amount_cents;
    }
  }
  $('income').textContent = money(income);
  $('expenses').textContent = money(expenses);
  $('balance').textContent = money(income - expenses);
  $('category-totals').replaceChildren();
  for (const [category, total] of Object.entries(totals)) {
    const item = document.createElement('li');
    item.textContent = category;
    const amount = document.createElement('strong');
    amount.textContent = money(total);
    item.append(amount);
    $('category-totals').append(item);
  }
  if (expenses === 0) $('category-totals').textContent = 'No expenses this month.';
  const shown = monthRows.filter((item) => $('filter').value === 'all' || item.category === $('filter').value);
  $('transaction-list').replaceChildren();
  $('empty').hidden = shown.length > 0;
  $('empty').textContent = 'No transactions for this month and category.';
  for (const item of shown) {
    const row = document.createElement('tr');
    const description = document.createElement('td');
    description.textContent = item.description; // textContent prevents user input from becoming HTML.
    const date = document.createElement('small');
    date.textContent = item.date;
    description.append(date);
    row.append(description);
    addCell(row, item.category);
    addCell(row, (item.type === 'income' ? '+' : '−') + money(item.amount_cents));
    const actions = document.createElement('td');
    const edit = document.createElement('button');
    edit.textContent = 'Edit';
    edit.className = 'secondary';
    edit.setAttribute('aria-label', 'Edit ' + item.description);
    edit.addEventListener('click', () => editTransaction(item));
    const remove = document.createElement('button');
    remove.textContent = 'Delete';
    remove.className = 'delete';
    remove.setAttribute('aria-label', 'Delete ' + item.description);
    remove.addEventListener('click', () => deleteTransaction(item));
    actions.append(edit, remove);
    row.append(actions);
    $('transaction-list').append(row);
  }
}

function addCell(row, text) {
  const cell = document.createElement('td');
  cell.textContent = text;
  row.append(cell);
}

function resetForm() {
  editingId = null;
  $('transaction-form').reset();
  $('date').value = today();
  $('form-title').textContent = 'Add a transaction';
  $('save').textContent = 'Add transaction';
  $('cancel-edit').hidden = true;
}

function editTransaction(item) {
  editingId = item.id;
  for (const field of ['description', 'type', 'category', 'date']) $(field).value = item[field];
  $('amount').value = (item.amount_cents / 100).toFixed(2);
  $('form-title').textContent = 'Edit transaction';
  $('save').textContent = 'Save changes';
  $('cancel-edit').hidden = false;
  $('description').focus();
}

$('transaction-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  $('save').disabled = true;
  try {
    const data = {};
    for (const field of ['description', 'amount', 'type', 'category', 'date']) data[field] = $(field).value;
    const url = editingId ? '/api/transactions/' + editingId : '/api/transactions';
    await api(url, editingId ? 'PUT' : 'POST', data);
    $('month').value = data.date.slice(0, 7);
    resetForm();
    await loadTransactions();
    showMessage('Transaction saved.');
  } catch (error) { showMessage(error.message, true); }
  $('save').disabled = false;
});

async function deleteTransaction(item) {
  if (!confirm('Delete ' + item.description + '?')) return;
  try {
    await api('/api/transactions/' + item.id, 'DELETE', {});
    if (editingId === item.id) resetForm();
    await loadTransactions();
    showMessage('Transaction deleted.');
  } catch (error) { showMessage(error.message, true); }
}

async function loadAdmin() {
  const users = await api('/api/admin');
  $('users').replaceChildren();
  for (const user of users) {
    const row = document.createElement('tr');
    for (const value of [user.name, user.email, user.role, user.transaction_count]) addCell(row, value);
    $('users').append(row);
  }
}

$('month').value = today().slice(0, 7);
$('month').addEventListener('change', renderTransactions);
$('filter').addEventListener('change', renderTransactions);
$('cancel-edit').addEventListener('click', resetForm);
resetForm();
// A 401 on first visit is expected: the visitor has not signed in yet.
openDashboard().catch((error) => {
  if (error.message !== 'Please sign in.') showMessage(error.message, true);
});
