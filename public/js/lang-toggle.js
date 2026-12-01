/*
 * Language toggle: show one prompt/answer language at a time.
 * Saves preference to session + localStorage. No auto-reload (avoids hang loops).
 * Full UI chrome/RTL refresh happens on the next normal page navigation.
 */
(function () {
  'use strict';

  function readConfig() {
    var ids = ['stage-config', 'part2-config', 'lang-toggle-config'];
    for (var i = 0; i < ids.length; i++) {
      var el = document.getElementById(ids[i]);
      if (el) {
        try { return JSON.parse(el.textContent); } catch (e) {}
      }
    }
    return null;
  }

  var config = readConfig();
  if (!config || !config.urls || !config.urls.writingLanguage) return;

  var STORE_KEY = 'pwa:writing-lang';
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var current = config.writingLang || 'en';

  try {
    var stored = localStorage.getItem(STORE_KEY);
    if (stored === 'en' || stored === 'he') current = stored;
  } catch (e) {}

  function setPanels(lang) {
    document.querySelectorAll('[data-lang-panel]').forEach(function (el) {
      el.hidden = el.getAttribute('data-lang-panel') !== lang;
    });
    document.querySelectorAll('[data-answer-lang]').forEach(function (el) {
      el.hidden = el.getAttribute('data-answer-lang') !== lang;
    });
    document.querySelectorAll('[data-lang-toggle]').forEach(function (group) {
      group.querySelectorAll('.lang-btn').forEach(function (btn) {
        var active = btn.getAttribute('data-lang') === lang;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    });
    document.documentElement.setAttribute('lang', lang);
    document.documentElement.setAttribute('dir', lang === 'he' ? 'rtl' : 'ltr');
  }

  function persist(lang) {
    current = lang;
    try { localStorage.setItem(STORE_KEY, lang); } catch (e) {}
    fetch(config.urls.writingLanguage, {
      method: 'PUT',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({ language: lang })
    }).catch(function () {});
  }

  document.querySelectorAll('[data-lang-toggle]').forEach(function (group) {
    group.addEventListener('click', function (e) {
      var btn = e.target.closest('.lang-btn');
      if (!btn) return;
      var lang = btn.getAttribute('data-lang');
      if (lang !== 'en' && lang !== 'he') return;
      if (lang === current) return;
      setPanels(lang);
      persist(lang);
    });
  });

  setPanels(current);
  if (current !== config.writingLang) persist(current);
})();
