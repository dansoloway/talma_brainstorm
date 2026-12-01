/*
 * Part 2 shared group answers: English + Hebrew textareas with autosave.
 */
(function () {
  'use strict';

  var config = JSON.parse(document.getElementById('part2-config').textContent);
  var T = config.text;
  var DEBOUNCE_MS = 2000;
  var PING_MS = 5 * 60 * 1000;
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
    this.textarea = block.querySelector('textarea');
    this.statusEl = block.querySelector('[data-status], .status');
    this.serverText = this.textarea.value;
    this.timer = null;
    this.inflight = null;
    this.saveSeq = 0;
    this.retryDelay = 2000;
    this.retryTimer = null;
    this.failed = false;
    this.userEdited = false;
  }

  Answer.prototype.dirty = function () { return this.textarea.value !== this.serverText; };

  Answer.prototype.isVisible = function () {
    var block = this.textarea && this.textarea.closest('[data-answer-lang]');
    return !!(block && !block.hidden);
  };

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
    if (signedOut) return Promise.resolve();
    if (!self.dirty() && !opts.force) return Promise.resolve(true);
    if (self.inflight && !opts.keepalive) {
      return self.inflight.then(function () { return self.save(opts); });
    }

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
        throw new Error('signed out');
      }
      if (r.status === 419) {
        return refreshCsrf().then(function () { throw new Error('csrf'); });
      }
      if (!r.ok) throw new Error('http ' + r.status);
      return r.json();
    }).then(function (data) {
      if (seq !== self.saveSeq) return self.dirty() ? self.save() : true;
      self.failed = false;
      self.retryDelay = 2000;
      clearTimeout(self.retryTimer);
      if (data && data.applied === false && typeof data.body === 'string') {
        self.serverText = data.body;
      } else {
        self.serverText = text;
      }
      storeClearIf(self.lang, self.serverText);
      self.setStatus(self.dirty() ? null : 'saved');
      return !self.dirty();
    }).catch(function (err) {
      if (signedOut) return false;
      self.failed = true;
      self.setStatus('retrying');
      if (err && err.message === 'csrf') {
        return self.save({ force: true });
      }
      clearTimeout(self.retryTimer);
      self.retryTimer = setTimeout(function () { self.save({ force: true }); }, self.retryDelay);
      self.retryDelay = Math.min(self.retryDelay * 1.6, 30000);
      if (!opts.silent) toast(T.network);
      return false;
    });

    self.inflight = p.finally(function () { if (self.inflight === p) self.inflight = null; });
    return self.inflight;
  };

  Answer.prototype.restoreLocal = function () {
    var local = storeGet(this.lang);
    if (!local || typeof local.text !== 'string') return;
    if (local.text !== this.textarea.value) {
      this.textarea.value = local.text;
      this.userEdited = true;
      this.serverText = '';
      this.save({ force: true, silent: true });
    }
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

  function dirty(opts) {
    opts = opts || {};
    return answers.some(function (a) {
      if (opts.visibleOnly && !a.isVisible()) return false;
      return a.dirty() || a.inflight;
    });
  }

  function flushVisible(timeoutMs) {
    var saves = Promise.all(
      answers
        .filter(function (a) { return a.isVisible(); })
        .map(function (a) { return a.save({ force: a.dirty() }); })
    ).then(function () { return !dirty({ visibleOnly: true }); });

    var timeout = new Promise(function (resolve) {
      setTimeout(function () { resolve(false); }, timeoutMs || 8000);
    });

    return Promise.race([saves, timeout]);
  }

  function beaconHidden() {
    answers.forEach(function (a) {
      if (!a.isVisible() && a.dirty()) a.save({ keepalive: true, silent: true });
    });
  }

  document.querySelectorAll('[data-nav]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (navigating) return;

      // Visible language is clean: leave immediately; flush the other language in the background.
      if (!dirty({ visibleOnly: true })) {
        beaconHidden();
        return;
      }

      e.preventDefault();
      navigating = true;
      var href = el.getAttribute('href');
      beaconHidden();
      flushVisible().then(function (ok) {
        if (!ok && !confirm(T.leaveUnsaved)) {
          navigating = false;
          return;
        }
        window.location.href = href;
      }).catch(function () { navigating = false; });
    });
  });

  var doneForm = document.querySelector('[data-done]');
  if (doneForm) {
    doneForm.addEventListener('submit', function (e) {
      if (navigating) return;
      e.preventDefault();
      navigating = true;
      beaconHidden();
      flushVisible().then(function (ok) {
        if (!ok && !confirm(T.leaveUnsaved)) {
          navigating = false;
          return;
        }
        doneForm.submit();
      }).catch(function () { navigating = false; });
    });
  }

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') {
      answers.forEach(function (a) { if (a.dirty()) a.save({ keepalive: true, silent: true }); });
    }
  });
  window.addEventListener('pagehide', function () {
    answers.forEach(function (a) { if (a.dirty()) a.save({ keepalive: true, silent: true }); });
  });

  setInterval(function () { if (!signedOut) refreshCsrf().catch(function () {}); }, PING_MS);
})();
