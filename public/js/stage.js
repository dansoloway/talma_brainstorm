/*
 * Participant stage page: selection + bilingual autosave.
 *
 * Each selected prompt has English + Hebrew answer boxes in the DOM;
 * lang-toggle.js shows the active language's answer block (and prompt text).
 */
(function () {
  'use strict';

  var config = JSON.parse(document.getElementById('stage-config').textContent);
  var T = config.text;
  var DEBOUNCE_MS = 2000;
  var PING_MS = 5 * 60 * 1000;
  var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var counterEl = document.getElementById('counter');
  var toastEl = document.getElementById('toast');
  var navigating = false;
  var signedOut = false;

  var storePrefix = 'pwa:' + config.participantId + ':';
  function storeKey(promptId, lang) { return storePrefix + promptId + ':' + lang; }
  function storeGet(promptId, lang) {
    try { return JSON.parse(localStorage.getItem(storeKey(promptId, lang))); } catch (e) { return null; }
  }
  function storeSet(promptId, lang, text) {
    try { localStorage.setItem(storeKey(promptId, lang), JSON.stringify({ text: text, t: Date.now() })); } catch (e) {}
  }
  function storeClearIf(promptId, lang, text) {
    try {
      var cur = storeGet(promptId, lang);
      if (cur && cur.text === text) localStorage.removeItem(storeKey(promptId, lang));
    } catch (e) {}
  }
  function storeKeys() {
    var ids = [];
    try {
      for (var i = 0; i < localStorage.length; i++) {
        var k = localStorage.key(i);
        if (k && k.indexOf(storePrefix) === 0) ids.push(k.slice(storePrefix.length));
      }
    } catch (e) {}
    return ids;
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

  function Answer(box, block) {
    this.box = box;
    this.block = block;
    this.lang = block.getAttribute('data-answer-lang') || 'en';
    this.textarea = block.querySelector('.answer');
    this.statusEl = block.querySelector('.status');
    this.serverText = this.textarea.value;
    this.savedAt = box.savedAt;
    this.timer = null;
    this.inflight = null;
    this.saveSeq = 0;
    this.retryDelay = 2000;
    this.retryTimer = null;
    this.failed = false;
    this.userEdited = false;
  }

  Answer.prototype.dirty = function () { return this.textarea.value !== this.serverText; };

  Answer.prototype.setStatus = function (key) {
    this.statusEl.textContent = key ? T[key] : '';
    this.statusEl.setAttribute('data-state', key || '');
  };

  Answer.prototype.onInput = function () {
    var self = this;
    self.userEdited = true;
    if (config.preview) { self.setStatus('previewNote'); return; }
    storeSet(self.box.id, self.lang, self.textarea.value);
    if (!self.failed) self.setStatus(null);
    clearTimeout(self.timer);
    self.timer = setTimeout(function () { self.save(); }, DEBOUNCE_MS);
  };

  Answer.prototype.save = function (opts) {
    var self = this;
    opts = opts || {};
    clearTimeout(self.timer);
    if (config.preview || signedOut) return Promise.resolve(!self.dirty());
    if (!self.dirty()) {
      if (self.serverText !== '' || self.savedAt) self.setStatus('saved');
      return Promise.resolve(true);
    }
    if (self.inflight && !opts.keepalive) {
      return self.inflight.then(function () { return self.save(); });
    }

    var text = self.textarea.value;
    var seq = ++self.saveSeq;
    clearTimeout(self.retryTimer);
    self.setStatus('saving');

    var p = request('PUT', url('save', self.box.id), {
      body: text,
      clear: text === '' && self.userEdited,
      client_seq: seq,
      language: self.lang
    }, opts)
      .then(function (r) {
        if (r.ok) return r.json();
        var err = new Error('HTTP ' + r.status);
        err.status = r.status;
        throw err;
      })
      .then(function (data) {
        if (seq !== self.saveSeq) {
          if (self.inflight === p) self.inflight = null;
          return self.dirty() ? self.save() : true;
        }

        if (data && data.applied === false && typeof data.body === 'string') {
          self.serverText = data.body;
        } else {
          self.serverText = text;
        }
        self.savedAt = Date.now();
        self.failed = false;
        self.retryDelay = 2000;
        storeClearIf(self.box.id, self.lang, self.serverText);
        self.inflight = null;
        if (self.dirty()) return self.save();
        self.setStatus('saved');
        return true;
      })
      .catch(function (err) {
        if (self.inflight === p) self.inflight = null;
        if (seq !== self.saveSeq) return self.dirty() ? self.save() : false;
        self.failed = true;
        if (err && err.status === 401) {
          signedOut = true;
          self.setStatus('signedOut');
          return false;
        }
        self.setStatus('retrying');
        var delay = self.retryDelay;
        self.retryDelay = Math.min(self.retryDelay * 2, 30000);
        var retry = (err && err.status === 419)
          ? function () { refreshCsrf().then(function () { self.save(); }, function () { self.scheduleRetry(); }); }
          : function () { self.save(); };
        self.retryTimer = setTimeout(retry, delay);
        return false;
      });

    self.inflight = p;
    return p;
  };

  Answer.prototype.scheduleRetry = function () {
    var self = this;
    if (signedOut) { self.setStatus('signedOut'); return; }
    self.retryTimer = setTimeout(function () { self.save(); }, self.retryDelay);
  };

  Answer.prototype.restoreLocal = function () {
    var local = storeGet(this.box.id, this.lang);
    if (!local || typeof local.text !== 'string') return;
    if (local.text === this.serverText) { storeClearIf(this.box.id, this.lang, local.text); return; }
    if (local.t > this.savedAt) {
      this.textarea.value = local.text;
      if (local.text !== '') this.userEdited = true;
      this.save();
    }
  };

  var boxes = [];

  function Box(li) {
    this.li = li;
    this.id = li.getAttribute('data-prompt-id');
    this.checkbox = li.querySelector('.pick-box');
    this.writer = li.querySelector('.writer');
    this.answersEl = li.querySelector('.answers');
    this.keptNote = li.querySelector('.kept-note');
    this.savedAt = parseInt(li.getAttribute('data-saved-at'), 10) || 0;
    this.answers = [];
    this.bindExistingAnswers();
  }

  Box.prototype.bindExistingAnswers = function () {
    var self = this;
    self.answers = [];
    self.answersEl.querySelectorAll('.answer-block').forEach(function (block) {
      self.answers.push(self.wireAnswer(block));
    });
  };

  Box.prototype.wireAnswer = function (block) {
    var answer = new Answer(this, block);
    answer.textarea.addEventListener('input', function () { answer.onInput(); autoGrow(answer.textarea); });
    answer.textarea.addEventListener('blur', function () { answer.save(); });
    autoGrow(answer.textarea);
    if (!config.preview) answer.restoreLocal();
    if (answer.serverText !== '' && !answer.dirty()) answer.setStatus('saved');
    wireAttachments(this, block);
    return answer;
  };

  function wireAttachments(box, block) {
    if (config.preview) return;
    var root = block.querySelector('[data-attachments]');
    if (!root) return;
    var lang = root.getAttribute('data-language') || 'en';
    var list = root.querySelector('.attachment-list');
    var fileInput = root.querySelector('.attachment-file');
    var linkBtn = root.querySelector('.attachment-link-btn');
    var linkForm = root.querySelector('.attachment-link-form');
    var linkCancel = root.querySelector('.attachment-link-cancel');
    var statusEl = root.querySelector('.attachment-status');

    function setStatus(msg) {
      if (statusEl) statusEl.textContent = msg || '';
    }

    function addItem(att) {
      if (!list || !att) return;
      var li = document.createElement('li');
      li.className = 'attachment-item';
      li.setAttribute('data-attachment-id', att.id);
      var a = document.createElement('a');
      a.href = att.url;
      a.textContent = att.name;
      if (att.kind === 'link') {
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
      }
      li.appendChild(a);
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'attachment-remove';
      btn.setAttribute('data-remove-attachment', '');
      btn.setAttribute('aria-label', T.remove || 'Remove');
      btn.textContent = '×';
      li.appendChild(btn);
      list.appendChild(li);
    }

    if (fileInput) {
      fileInput.addEventListener('change', function () {
        var files = Array.prototype.slice.call(fileInput.files || []);
        fileInput.value = '';
        if (!files.length) return;
        setStatus(T.uploading || 'Uploading…');
        var chain = Promise.resolve();
        files.forEach(function (file) {
          chain = chain.then(function () {
            var fd = new FormData();
            fd.append('file', file);
            fd.append('language', lang);
            return fetch(url('upload', box.id), {
              method: 'POST',
              credentials: 'same-origin',
              headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
              },
              body: fd
            }).then(function (r) {
              if (r.status === 419) return refreshCsrf().then(function () { throw new Error('csrf'); });
              if (!r.ok) throw new Error('upload');
              return r.json();
            }).then(function (data) {
              addItem(data.attachment);
            });
          });
        });
        chain.then(function () { setStatus(''); }).catch(function () {
          setStatus(T.uploadFailed || 'Upload failed');
          toast(T.uploadFailed || 'Upload failed');
        });
      });
    }

    if (linkBtn && linkForm) {
      linkBtn.addEventListener('click', function () {
        linkForm.hidden = false;
        var input = linkForm.querySelector('.attachment-link-url');
        if (input) input.focus();
      });
      if (linkCancel) {
        linkCancel.addEventListener('click', function () {
          linkForm.hidden = true;
          linkForm.reset();
        });
      }
      linkForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var urlInput = linkForm.querySelector('.attachment-link-url');
        var titleInput = linkForm.querySelector('.attachment-link-title');
        var linkUrl = urlInput ? urlInput.value.trim() : '';
        if (!linkUrl) return;
        setStatus(T.saving || 'Saving…');
        request('POST', url('link', box.id), {
          language: lang,
          url: linkUrl,
          title: titleInput ? titleInput.value.trim() : ''
        }).then(function (r) {
          if (!r.ok) throw new Error('link');
          return r.json();
        }).then(function (data) {
          addItem(data.attachment);
          linkForm.hidden = true;
          linkForm.reset();
          setStatus('');
        }).catch(function () {
          setStatus(T.linkFailed || 'Could not save the link');
          toast(T.linkFailed || 'Could not save the link');
        });
      });
    }

    root.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-remove-attachment]');
      if (!btn) return;
      var item = btn.closest('.attachment-item');
      if (!item) return;
      var id = item.getAttribute('data-attachment-id');
      if (!id) return;
      fetch(config.urls.destroyAttachment.replace('__ID__', id), {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'X-Requested-With': 'XMLHttpRequest'
        }
      }).then(function (r) {
        if (!r.ok) throw new Error('delete');
        item.remove();
      }).catch(function () {
        toast(T.network);
      });
    });
  }

  Box.prototype.selected = function () { return this.li.getAttribute('data-selected') === '1'; };

  Box.prototype.hasText = function () {
    return this.answers.some(function (a) { return a.textarea.value.trim() !== ''; });
  };

  Box.prototype.dirty = function (opts) {
    opts = opts || {};
    return this.answers.some(function (a) {
      if (opts.visibleOnly) {
        var block = a.textarea && a.textarea.closest('[data-answer-lang]');
        if (block && block.hidden) return false;
      }
      return a.dirty() || a.inflight;
    });
  };

  Box.prototype.save = function (opts) {
    return Promise.all(this.answers.map(function (a) { return a.save(opts); }))
      .then(function (r) { return r.every(Boolean); });
  };

  Box.prototype.setAnswers = function (answers) {
    var map = answers && typeof answers === 'object' ? answers : {};
    var self = this;
    this.answers.forEach(function (a) {
      var text = typeof map[a.lang] === 'string' ? map[a.lang] : '';
      a.textarea.value = text;
      a.serverText = text;
      a.userEdited = false;
      autoGrow(a.textarea);
      if (text !== '') a.setStatus('saved');
      else a.setStatus(null);
    });
  };

  Box.prototype.showWriter = function (show) {
    this.writer.hidden = !show;
    this.li.classList.toggle('is-selected', show);
    this.li.setAttribute('data-selected', show ? '1' : '0');
    this.keptNote.hidden = show || !this.hasText();
  };

  Box.prototype.toggle = function () {
    var self = this;
    var want = self.checkbox.checked;

    if (config.preview) {
      if (want && selectedCount() >= config.max) { self.checkbox.checked = false; toast(T.atMax); return; }
      self.showWriter(want);
      updateCounter();
      return;
    }

    self.checkbox.disabled = true;
    var before = want ? Promise.resolve() : self.save();

    before.then(function () {
      return request('POST', url(want ? 'select' : 'deselect', self.id));
    }).then(function (r) {
      return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; });
    }).then(function (res) {
      if (res.status === 419) { return refreshCsrf().then(function () { self.checkbox.checked = !want; self.checkbox.disabled = false; toast(T.network); }); }
      if (!res.ok) {
        self.checkbox.checked = !want;
        var msg = res.data && res.data.errors && res.data.errors.prompt ? res.data.errors.prompt[0] : T.network;
        toast(msg);
        return;
      }
      if (want && res.data && res.data.answers) {
        self.setAnswers(res.data.answers);
      }
      self.showWriter(want);
      if (want && self.answers[0]) self.answers[0].textarea.focus();
      updateCounter(res.data.selected_count);
    }).catch(function () {
      self.checkbox.checked = !want;
      toast(T.network);
    }).then(function () {
      self.checkbox.disabled = false;
      updateCounter();
    });
  };

  function selectedCount() {
    return boxes.filter(function (b) { return b.selected(); }).length;
  }

  function updateCounter() {
    var n = selectedCount();
    counterEl.textContent = n === 0 ? T.counterNone : T.counter.replace(':n', n).replace(':max', config.max);
    counterEl.classList.toggle('is-warning', n === 0);
    counterEl.classList.toggle('is-full', n >= config.max);
    boxes.forEach(function (b) {
      if (!b.selected()) {
        b.checkbox.disabled = config.preview || n >= config.max;
        b.li.classList.toggle('is-locked', !config.preview && n >= config.max);
        b.checkbox.title = (!config.preview && n >= config.max) ? T.atMax : '';
      }
    });
  }

  function anyUnsaved() {
    // Leave warnings only care about the language currently on screen.
    return boxes.some(function (b) { return b.dirty({ visibleOnly: true }); });
  }

  function flushAll(timeoutMs) {
    var all = Promise.all(boxes.map(function (b) { return b.save(); }))
      .then(function () { return !anyUnsaved(); });
    var timeout = new Promise(function (res) { setTimeout(function () { res(false); }, timeoutMs || 8000); });
    return Promise.race([all, timeout]);
  }

  function beaconAll() {
    boxes.forEach(function (b) {
      b.answers.forEach(function (a) { if (a.dirty()) a.save({ keepalive: true }); });
    });
  }

  function syncOtherLocalCopies() {
    var here = {};
    boxes.forEach(function (b) { here[b.id] = true; });
    storeKeys().forEach(function (key) {
      var parts = key.split(':');
      var id = parts[0];
      var lang = parts[1] === 'he' ? 'he' : 'en';
      if (here[id]) return;
      var local = storeGet(id, lang);
      if (!local || typeof local.text !== 'string' || local.text === '') return;
      request('PUT', url('save', id), {
        body: local.text,
        clear: false,
        client_seq: Date.now(),
        language: lang
      })
        .then(function (r) { if (r.ok) storeClearIf(id, lang, local.text); })
        .catch(function () {});
    });
  }

  document.querySelectorAll('.prompt[data-prompt-id]').forEach(function (li) {
    var b = new Box(li);
    boxes.push(b);
    b.checkbox.addEventListener('change', function () { b.toggle(); });
  });
  updateCounter();

  if (!config.preview) {
    syncOtherLocalCopies();

    document.querySelectorAll('a[data-nav]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        var href = a.href;
        flushAll().then(function (ok) {
          if (ok || window.confirm(T.leaveUnsaved)) {
            navigating = true;
            window.location.href = href;
          }
        });
      });
    });

    var doneForm = document.querySelector('form[data-done]');
    if (doneForm) {
      doneForm.addEventListener('submit', function (e) {
        e.preventDefault();
        flushAll().then(function (ok) {
          if (ok || window.confirm(T.leaveUnsaved)) {
            navigating = true;
            doneForm.querySelector('input[name="_token"]').value = csrf;
            doneForm.submit();
          }
        });
      });
    }

    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'hidden') beaconAll();
    });
    window.addEventListener('pagehide', beaconAll);
    window.addEventListener('beforeunload', function (e) {
      if (!navigating && anyUnsaved()) { e.preventDefault(); e.returnValue = ''; }
    });
    window.addEventListener('online', function () {
      boxes.forEach(function (b) {
        b.answers.forEach(function (a) { if (a.dirty()) a.save(); });
      });
    });

    setInterval(function () { refreshCsrf().catch(function () {}); }, PING_MS);
  }

  function autoGrow(el) {
    el.style.height = 'auto';
    el.style.height = Math.max(el.scrollHeight + 2, 120) + 'px';
  }
})();
