/*
 * Part 2 group answers — keep this small and non-blocking.
 * Autosave in the background; never trap navigation behind a save promise.
 */
(function () {
  'use strict';

  var config = JSON.parse(document.getElementById('part2-config').textContent);
  var T = config.text;
  var DEBOUNCE_MS = 1500;
  var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var toastEl = document.getElementById('toast');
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
  function storeClear(lang) {
    try { localStorage.removeItem(storeKey(lang)); } catch (e) {}
  }

  function saveUrl() {
    return config.urls.save.replace('__ID__', config.promptId);
  }

  function toast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.hidden = false;
    clearTimeout(toast._t);
    toast._t = setTimeout(function () { toastEl.hidden = true; }, 5000);
  }

  function Answer(block) {
    this.lang = block.getAttribute('data-answer-lang') || 'en';
    this.block = block;
    this.textarea = block.querySelector('textarea');
    this.statusEl = block.querySelector('[data-status], .status');
    this.serverText = this.textarea.value;
    this.timer = null;
    this.seq = 0;
    this.userEdited = false;
  }

  Answer.prototype.setStatus = function (key) {
    if (!this.statusEl) return;
    this.statusEl.textContent = key ? (T[key] || '') : '';
  };

  Answer.prototype.dirty = function () {
    return this.textarea.value !== this.serverText;
  };

  Answer.prototype.save = function (keepalive) {
    var self = this;
    if (signedOut || !self.dirty()) {
      if (!self.dirty() && self.serverText !== '') self.setStatus('saved');
      return;
    }

    var text = self.textarea.value;
    var seq = ++self.seq;
    self.setStatus('saving');

    fetch(saveUrl(), {
      method: 'PUT',
      credentials: 'same-origin',
      keepalive: !!keepalive,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({
        body: text,
        clear: text === '' && self.userEdited,
        client_seq: seq,
        language: self.lang
      })
    }).then(function (r) {
      if (r.status === 401) {
        signedOut = true;
        self.setStatus(null);
        toast(T.signedOut);
        return null;
      }
      if (!r.ok) throw new Error('save failed');
      return r.json();
    }).then(function (data) {
      if (!data || seq !== self.seq) return;
      if (typeof data.body === 'string' && data.applied === false) {
        self.serverText = data.body;
      } else {
        self.serverText = text;
      }
      if (self.textarea.value === self.serverText) {
        storeClear(self.lang);
        self.setStatus('saved');
      } else {
        self.setStatus(null);
      }
    }).catch(function () {
      if (!signedOut) {
        self.setStatus('retrying');
        toast(T.network);
      }
    });
  };

  Answer.prototype.scheduleSave = function () {
    var self = this;
    clearTimeout(self.timer);
    self.timer = setTimeout(function () { self.save(false); }, DEBOUNCE_MS);
  };

  var answers = [];

  document.querySelectorAll('.part2-writer .answer-block').forEach(function (block) {
    var answer = new Answer(block);

    var local = storeGet(answer.lang);
    if (local && typeof local.text === 'string' && local.text !== answer.textarea.value) {
      answer.textarea.value = local.text;
      answer.userEdited = true;
    }

    answer.textarea.addEventListener('input', function () {
      answer.userEdited = true;
      storeSet(answer.lang, answer.textarea.value);
      answer.setStatus(null);
      answer.scheduleSave();
    });
    answer.textarea.addEventListener('blur', function () { answer.save(false); });

    if (answer.dirty()) {
      answer.save(false);
    } else if (answer.serverText !== '') {
      answer.setStatus('saved');
    }

    answers.push(answer);
  });

  function flushKeepalive() {
    answers.forEach(function (a) {
      clearTimeout(a.timer);
      if (a.dirty()) a.save(true);
    });
  }

  // Never block Next / Back / dots — just fire keepalive saves and let the browser navigate.
  document.querySelectorAll('[data-nav]').forEach(function (el) {
    el.addEventListener('click', function () { flushKeepalive(); });
  });

  var doneForm = document.querySelector('[data-done]');
  if (doneForm) {
    doneForm.addEventListener('submit', function () { flushKeepalive(); });
  }

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') flushKeepalive();
  });
  window.addEventListener('pagehide', flushKeepalive);
})();
