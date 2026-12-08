const assert = require('node:assert/strict');
const { test } = require('node:test');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { runInNewContext } = require('node:vm');

test('el cierre único notifica otras pestañas incluso si localStorage está bloqueado', async () => {
  let click, posted, channel, stopped;
  const messages = [], redirects = [], notices = [];
  const document = { addEventListener() {} };
  function $(target) { return { on(event, selector, fn) { if (event === 'click') { assert.equal(selector, '[data-gf-logout]'); click = fn; } }, first() { return { length: 1, serialize: () => 'csrfToken=test' }; } }; }
  $.post = (url, data, callback) => { posted = { url, data }; callback({ status: 'success' }); return { fail() {} }; };
  function BroadcastChannel() { channel = this; this.postMessage = message => messages.push(message); }
  const window = {
    site_url: 'https://example.test/app/', is_protected: true, BroadcastChannel,
    location: { origin: 'https://example.test', href: 'https://example.test/app/admin?page=2', assign: target => redirects.push(target) },
    addEventListener() {}, swalAlert: options => { notices.push(options); return Promise.resolve({ isConfirmed: true }); },
    GFHeartbeat: { stop: reason => { stopped = reason; }, triggerNow() {} }
  };
  runInNewContext(readFileSync(join(__dirname, '../../resources/modules/heartbeat-client/public/session.js'), 'utf8'), {
    jQuery: $, window, document, BroadcastChannel, encodeURIComponent,
    localStorage: { setItem() { throw new Error('blocked'); } }
  });
  click({ preventDefault() {} });
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(posted.url, 'https://example.test/app/ajax/logout');
  assert.equal(posted.data, 'csrfToken=test');
  assert.equal(messages[0].type, 'logout');
  assert.equal(stopped, 'logout');
  assert.deepEqual(redirects, ['https://example.test/app/login']);
  assert.equal(typeof channel.onmessage, 'function');
  assert.equal(notices.length, 1);
  // No acoplamos el test al texto del título (es copy variable); basta con que
  // se muestre un aviso con un título no vacío.
  assert.equal(typeof notices[0].title, 'string');
  assert.ok(notices[0].title.length > 0);
});

for (const reason of ['logout', 'expired']) {
test(`${reason} de otra pestaña conserva el aviso y el destino correcto`, async () => {
  let channel;
  const notices = [], redirects = [];
  function $(target) { return { on() {} }; }
  function BroadcastChannel() { channel = this; this.postMessage = () => {}; }
  const window = {
    site_url: 'https://example.test/app/', is_protected: true, BroadcastChannel,
    location: { origin: 'https://example.test', href: 'https://example.test/app/admin?page=2#items', assign: target => redirects.push(target) },
    addEventListener() {}, swalAlert: options => { notices.push(options); return Promise.resolve({ isConfirmed: true }); },
    GFHeartbeat: { stop() {}, triggerNow() {} }
  };
  runInNewContext(readFileSync(join(__dirname, '../../resources/modules/heartbeat-client/public/session.js'), 'utf8'), {
    jQuery: $, window, document: { addEventListener() {} }, BroadcastChannel, encodeURIComponent,
    localStorage: { setItem() {} }
  });
  channel.onmessage({ data: { type: reason } });
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(notices.length, 1);
  assert.equal(typeof notices[0].title, 'string');
  assert.ok(notices[0].title.length > 0);
  assert.deepEqual(redirects, ['https://example.test/app/login/resume?rd=admin%3Fpage%3D2%23items']);
});
}

test('un acceso exitoso se anuncia por ambos canales y solo recarga avisos anteriores', () => {
  const source = readFileSync(join(__dirname, '../../resources/modules/heartbeat-client/public/session.js'), 'utf8');
  function tab(protectedPage) {
    const handlers = {}, messages = [], stored = [];
    let reloads = 0, channel;
    function BroadcastChannel() { channel = this; this.postMessage = message => messages.push(message); }
    const window = {
      site_url: 'https://example.test/app/', is_protected: protectedPage, BroadcastChannel,
      location: { reload() { reloads++; } },
      addEventListener(type, handler) { handlers[type] = handler; },
      swalAlert: () => new Promise(() => {})
    };
    runInNewContext(source, {
      jQuery: () => ({ on(type, handler) { handlers[type] = handler; } }), window,
      document: { addEventListener() {} }, BroadcastChannel,
      localStorage: { setItem: (key, newValue) => stored.push({key, newValue}) }
    });
    return { handlers, channel, messages, stored, reloads: () => reloads };
  }

  const login = tab(false);
  const request = {url: 'https://example.test/app/ajax/login'};
  login.handlers.ajaxSuccess({}, {responseJSON: {status: 'error'}}, request);
  assert.equal(login.messages.length, 0);
  login.handlers.ajaxSuccess({}, {responseJSON: {status: 'success'}}, request);
  assert.equal(login.messages.length, 1);
  const [restored] = login.messages;
  assert.equal(restored.type, 'restored');
  assert.deepEqual(login.stored, [{key: 'session_restored_example_test_app', newValue: String(restored.timestamp)}]);

  const active = tab(true);
  active.channel.onmessage({data: restored});
  assert.equal(active.reloads(), 0);

  const expired = tab(true);
  expired.channel.onmessage({data: {type: 'expired', timestamp: restored.timestamp - 1}});
  expired.channel.onmessage({data: {type: 'restored', timestamp: restored.timestamp - 2}});
  assert.equal(expired.reloads(), 0);
  expired.handlers.storage(login.stored[0]);
  expired.channel.onmessage({data: restored});
  assert.equal(expired.reloads(), 1);
});
