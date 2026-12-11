(function () {
  var root = document.getElementById('pc-chat');
  if (!root) return;
  var endpoint = root.dataset.endpoint, csrf = root.dataset.csrf;
  var busy = false, greeted = false;
  var START_CHIPS = ['Show available pets', 'How do I adopt?', 'Register a pet'];

  root.innerHTML =
    '<div id="pc-panel" role="dialog" aria-label="Chat with Cuddle Buddy">' +
      '<div id="pc-head"><span>🐾 Cuddle Buddy</span><button id="pc-close" type="button" aria-label="Close chat">×</button></div>' +
      '<div id="pc-log" role="log" aria-live="polite"></div>' +
      '<div id="pc-chips"></div>' +
      '<form id="pc-form" autocomplete="off">' +
        '<input id="pc-input" type="text" maxlength="500" placeholder="Ask about pets or adoption…" aria-label="Your message">' +
        '<button id="pc-send" type="submit">Send</button>' +
      '</form>' +
    '</div>' +
    '<button id="pc-toggle" type="button" aria-label="Open chat">💬</button>';

  var panel = document.getElementById('pc-panel'),
      toggle = document.getElementById('pc-toggle'),
      closeBtn = document.getElementById('pc-close'),
      log = document.getElementById('pc-log'),
      chips = document.getElementById('pc-chips'),
      form = document.getElementById('pc-form'),
      input = document.getElementById('pc-input'),
      sendBtn = document.getElementById('pc-send');

  function addMsg(text, who) {
    var d = document.createElement('div');
    d.className = 'pc-msg ' + (who === 'user' ? 'pc-user' : 'pc-bot');
    d.textContent = text;               // textContent: never interpret replies as HTML
    log.appendChild(d);
    log.scrollTop = log.scrollHeight;
    return d;
  }

  function setChips(list) {
    chips.innerHTML = '';
    (list || []).forEach(function (t) {
      var b = document.createElement('button');
      b.type = 'button'; b.textContent = t;
      b.addEventListener('click', function () { send(t); });
      chips.appendChild(b);
    });
  }

  function openChat() {
    panel.classList.add('open');
    toggle.setAttribute('aria-label', 'Close chat');
    if (!greeted) {
      greeted = true;
      addMsg("Hi! I'm Cuddle Buddy 🐾 Ask me about available pets, how adoption works, or how to register a pet.", 'bot');
      setChips(START_CHIPS);
    }
    input.focus();
  }
  function closeChat() {
    panel.classList.remove('open');
    toggle.setAttribute('aria-label', 'Open chat');
    toggle.focus();
  }

  toggle.addEventListener('click', function () { panel.classList.contains('open') ? closeChat() : openChat(); });
  closeBtn.addEventListener('click', closeChat);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && panel.classList.contains('open')) closeChat(); });

  form.addEventListener('submit', function (e) { e.preventDefault(); send(input.value); });

  async function send(text) {
    text = (text || '').trim();
    if (!text || busy) return;
    busy = true; sendBtn.disabled = true;
    addMsg(text, 'user');
    input.value = '';
    setChips([]);
    var typing = addMsg('Cuddle Buddy is typing…', 'bot');
    typing.classList.add('pc-typing');
    try {
      var r = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: text, csrf: csrf })
      });
      var d = await r.json();
      typing.remove();
      addMsg(d.reply || 'Sorry, something went wrong.', 'bot');
      setChips(d.suggestions && d.suggestions.length ? d.suggestions : (r.ok ? START_CHIPS : []));
    } catch (err) {
      typing.remove();
      addMsg('Sorry, I could not connect right now. Please try again.', 'bot');
      setChips(START_CHIPS);
    }
    busy = false; sendBtn.disabled = false;
    input.focus();
  }
})();
