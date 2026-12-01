/*
 * Part 2 shared group answers: English + Hebrew textareas with autosave.
 * Leave checks only the visible language; never blocks forever.
 */
(function () {
  'use strict';

  var config = JSON.parse(document.getElementById('part2-config').textContent);
  var T = config.text;
  var DEBOUNCE_MS = 2000;
  var PING_MS = 5 * 60 * 1000;
  var FLUSH_MS = 3000;
  var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var toastEl = document.getElementById('toast');
  var navigating = false;
  var signedOut = false;

  function storeKey(lang) {
    return 'pwa2:' + config.participantId + ':' + config.groupId + ':' + config.promptId + ':' + lang;
  }
  function storeGet(lang) {
    try { return JSON.parse(localStorage.getItem(storeKey(lang))); } catch (e) { return null; }
  }
  function storeSet(lang, text) {
    try { localStorage.setItem(storeKey(lang), JSON.stringify({ text: text, t: Date.now() })); } catch (e) {}
  }
  function storeClearIf(lang, text) {
    try {
      var cur = storeGet(lang);
      if (cur && cur.text === text) localStorage.removeItem(storeKey(lang));
    } catch (e) {}
  }

  function url(name, id) { return config.urls[name].replace('__ID__', id); }

  function request(method, href, body, opts) {
    opts = opts || {};
    return fetch(href, {
      method: method,
      credentials: 'same-origin',
      keepalive: !!opts.keepalive,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body ? JSON.stringify(body) : undefined
    });
  }

  function refreshCsrf() {
    return fetch(config.urls.ping, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) {
        if (r.status === 401) { signedOut = true; throw new Error('signed out'); }
        return r.json();
      })
      .then(function (d) { if (d && d.csrf) csrf = d.csrf; });
  }

  function toast(msg) {
    toastEl.textContent = msg;
    toastEl.hidden = false;
    clearTimeout(toast._t);
    toast._t = setTimeout(function () { toastEl.hidden = true; }, 6000);
  }

  function Answer(block) {
    this.lang = block.getAttribute('data-answer-lang') || 'en';
    this.block = block;
    this.textarea = block.querySelector('textarea');
    this.statusEl = block.querySelector('[data-status], .status');
    this.serverText = this.textarea.value;
    this.timer = null;
    this.inflight = null;
    this.saveSeq = 0;
    this.retryTimer = null;
    this.failed = false;
    this.userEdited = false;
  }

  Answer.prototype.dirty = function () { return this.textarea.value !== this.serverText; };
  Answer.prototype.isVisible = function () { return !this.block.hidden; };

  Answer.prototype.setStatus = function (key) {
    this.statusEl.textContent = key ? T[key] : '';
    this.statusEl.setAttribute('data-state', key || '');
  };

  Answer.prototype.onInput = function () {
    var self = this;
    self.userEdited = true;
    storeSet(self.lang, self.textarea.value);
    if (!self.failed) self.setStatus(null);
    clearTimeout(self.timer);
    self.timer = setTimeout(function () { self.save(); }, DEBOUNCE_MS);
  };

  Answer.prototype.save = function (opts) {
    var self = this;
    opts = opts || {};
    clearTimeout(self.timer);
    if (signedOut) return Promise.resolve(true);
    if (!self.dirty() && !opts.force) return Promise.resolve(true);
    if (self.inflight && !opts.keepalive) return self.inflight;

    var text = self.textarea.value;
    var seq = ++self.saveSeq;
    self.setStatus('saving');

    var p = request('PUT', url('save', config.promptId), {
      body: text,
      clear: text === '' && self.userEdited,
      client_seq: seq,
      language: self.lang
    }, { keepalive: !!opts.keepalive }).then(function (r) {
      if (r.status === 401) {
        signedOut = true;
        self.setStatus(null);
        toast(T.signedOut);
        return false;
      }
      if (r.status === 419) {
        return refreshCsrf().then(function () {
          // One retry only — never recurse forever.
          return request('PUT', url('save', config.promptId), {
            body: text,
            clear: text === '' && self.userEdited,
            client_seq: ++self.saveSeq,
            language: self.lang
          }, { keepalive: !!opts.keepalive }).then(function (r2) {
            if (!r2.ok) throw new Error('http ' + r2.status);
            return r2.json();
          });
        });
      }
      if (!r.ok) throw new Error('http ' + r.status);
      return r.json();
    }).then(function (data) {
      if (data === false) return false;
      if (seq !== self.saveSeq && self.dirty()) {
        // A newer edit exists; mark clean for the text we sent only if still current.
      }
      if (data && data.applied === false && typeof data.body === 'string') {
        self.serverText = data.body;
      } else {
        self.serverText = text;
      }
      storeClearIf(self.lang, self.serverText);
      self.failed = false;
      clearTimeout(self.retryTimer);
      self.setStatus(self.dirty() ? null : 'saved');
      return !self.dirty();
    }).catch(function () {
      if (signedOut) return false;
      self.failed = true;
      self.setStatus('retrying');
      clearTimeout(self.retryTimer);
      self.retryTimer = setTimeout(function () { self.save({ silent: true }); }, 4000);
      if (!opts.silent) toast(T.network);
      return false;
    });

    self.inflight = p.finally(function () { if (self.inflight === p) self.inflight = null; });
    return self.inflight;
  };

  Answer.prototype.restoreLocal = function () {
    var local = storeGet(this.lang);
    if (!local || typeof local.text !== 'string') return;
    if (local.text === this.textarea.value) return;
    this.textarea.value = local.text;
    this.userEdited = true;
    this.serverText = local.text === this.serverText ? this.serverText : '';
    if (this.dirty()) this.save({ force: true, silent: true });
  };

  var answers = [];

  document.querySelectorAll('.part2-writer .answer-block').forEach(function (block) {
    var answer = new Answer(block);
    answer.textarea.addEventListener('input', function () { answer.onInput(); });
    answer.textarea.addEventListener('blur', function () { answer.save(); });
    answer.restoreLocal();
    if (answer.serverText !== '' && !answer.dirty()) answer.setStatus('saved');
    answers.push(answer);
  });

  function visibleDirty() {
    return answers.some(function (a) { return a.isVisible() && a.dirty(); });
  }

  function beaconAll() {
    answers.forEach(function (a) {
      if (a.dirty()) a.save({ keepalive: true, silent: true });
    });
  }

  function leave(href) {
    beaconAll();
    if (!visibleDirty()) {
      window.location.href = href;
      return;
    }
    navigating = true;
    var done = false;
    function finish(ok) {
      if (done) return;
      done = true;
      if (!ok && visibleDirty() && !confirm(T.leaveUnsaved)) {
        navigating = false;
        return;
      }
      window.location.href = href;
    }
    var visible = answers.filter(function (a) { return a.isVisible(); })[0];
    var saveP = visible ? visible.save({ force: true }) : Promise.resolve(true);
    var timed = new Promise(function (resolve) { setTimeout(function () { resolve(false); }, FLUSH_MS); });
    Promise.race([saveP, timed]).then(finish).catch(function () { finish(false); });
  }

  document.querySelectorAll('[data-nav]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (navigating) return;
      if (!visibleDirty()) {
        beaconAll();
        return;
      }
      e.preventDefault();
      leave(el.getAttribute('href'));
    });
  });

  var doneForm = document.querySelector('[data-done]');
  if (doneForm) {
    doneForm.addEventListener('submit', function (e) {
      if (navigating) return;
      e.preventDefault();
      beaconAll();
      if (!visibleDirty()) {
        navigating = true;
        doneForm.submit();
        return;
      }
      navigating = true;
      var done = false;
      function finish(ok) {
        if (done) return;
        done = true;
        if (!ok && visibleDirty() && !confirm(T.leaveUnsaved)) {
          navigating = false;
          return;
        }
        doneForm.submit();
      }
      var visible = answers.filter(function (a) { return a.isVisible(); })[0];
      var saveP = visible ? visible.save({ force: true }) : Promise.resolve(true);
      var timed = new Promise(function (resolve) { setTimeout(function () { resolve(false); }, FLUSH_MS); });
      Promise.race([saveP, timed]).then(finish).catch(function () { finish(false); });
    });
  }

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') beaconAll();
  });
  window.addEventListener('pagehide', beaconAll);

  setInterval(function () { if (!signedOut) refreshCsrf().catch(function () {}); }, PING_MS);
})();
