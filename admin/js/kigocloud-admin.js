/**
 * KigoCloud admin: instant tab switching + Test push.
 *
 * All tabs are pre-rendered into the DOM as <div class="kigocloud-tab-pane"
 * data-tab="...">. Tab clicks toggle which pane is visible; no fetching,
 * no page reload. URL is updated via history.pushState so deep linking
 * and Back/Forward keep working.
 *
 * The whole admin page is a single <form> posting to options.php, so
 * the bottom "Save all settings" button persists every option from
 * every tab in one go.
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('toplevel_page_kigocloud')) {
        return;
    }

    var root = document.querySelector('.kigocloud-admin');
    if (!root) {
        return;
    }

    var tabsBar = root.querySelector('.nav-tab-wrapper');
    var panes   = root.querySelectorAll('.kigocloud-tab-pane');
    if (!tabsBar || !panes.length) {
        return;
    }

    function show(slug) {
        var found = false;
        for (var i = 0; i < panes.length; i++) {
            var match = panes[i].getAttribute('data-tab') === slug;
            panes[i].style.display = match ? '' : 'none';
            if (match) { found = true; }
        }
        var tabs = tabsBar.querySelectorAll('a.nav-tab');
        for (var j = 0; j < tabs.length; j++) {
            tabs[j].classList.toggle('nav-tab-active', tabs[j].getAttribute('data-tab-target') === slug);
        }
        return found;
    }

    function slugFromHref(href) {
        if (!href) { return null; }
        var m = href.match(/[?&]tab=([a-z0-9_-]+)/i);
        return m ? m[1] : null;
    }

    tabsBar.addEventListener('click', function (e) {
        var link = e.target.closest && e.target.closest('a.nav-tab');
        if (!link) { return; }
        e.preventDefault();
        var slug = link.getAttribute('data-tab-target') || slugFromHref(link.getAttribute('href'));
        if (!slug || !show(slug)) { return; }
        if (window.history && window.history.pushState) {
            window.history.pushState({ kigocloud: true, tab: slug }, '', link.getAttribute('href'));
        }
    });

    window.addEventListener('popstate', function (e) {
        var slug = (e.state && e.state.tab) || slugFromHref(location.search) || 'connection';
        show(slug);
    });

    // Orders tab: rules of a gateway (when the order is [status] -> [document]), added and removed here,
    // saved with the form.
    var ruleTemplate = document.getElementById('kc-rule-template');
    function refreshRulesNone(cell) {
        var none = cell.querySelector('.kc-rules-none');
        if (none) { none.style.display = cell.querySelector('.kc-rule') ? 'none' : ''; }
    }
    document.querySelectorAll('.kigocloud-admin td.kc-rules').forEach(function (cell) {
        cell.addEventListener('click', function (e) {
            var target = e.target;
            if (target.classList.contains('kc-rule-remove')) {
                e.preventDefault();
                var row = target.closest('.kc-rule');
                if (row) { row.parentNode.removeChild(row); }
                refreshRulesNone(cell);
            } else if (target.classList.contains('kc-rule-add') && ruleTemplate) {
                e.preventDefault();
                var holder = document.createElement('div');
                holder.innerHTML = ruleTemplate.innerHTML.split('__NAME__').join(cell.getAttribute('data-name'));
                var row = holder.querySelector('.kc-rule');
                if (row) { cell.insertBefore(row, target); }
                refreshRulesNone(cell);
            }
        });
    });

    // "Try with the demo account" only fills in the form. Nothing is sent
    // anywhere until the admin saves, exactly as with a login typed by hand.
    var demoBtn = document.getElementById('kigocloud-use-demo');
    if (demoBtn) {
        demoBtn.addEventListener('click', function (e) {
            e.preventDefault();
            var fields = { kigocloud_username: 'username', kigocloud_password: 'password', kigocloud_pin: 'pin' };
            for (var id in fields) {
                var input = document.getElementById(id);
                if (input) { input.value = demoBtn.getAttribute('data-' + fields[id]) || ''; }
            }
            // A saved API key would win over the demo login.
            var apiKey = document.getElementById('kigocloud_api_key');
            if (apiKey) { apiKey.value = ''; }
            var removeKey = document.getElementById('kigocloud_api_key_remove');
            if (removeKey) { removeKey.checked = true; }
            // With a saved key these fields are folded away: open them so the change shows.
            var folded = document.querySelectorAll('details.kc-key-change, details.kc-legacy');
            for (var i = 0; i < folded.length; i++) { folded[i].open = true; }
            var hint = document.getElementById('kigocloud-use-demo-hint');
            if (hint) { hint.style.display = ''; }
        });
    }

    // Test-push button wiring (the button lives inside the R1 pane which
    // is always present in the DOM, so a single bind is enough).
    // The same wiring serves "Test connection" on the Connection tab.
    [['kigocloud-test-push', 'kigocloud_test_push'], ['kigocloud-check-login', 'kigocloud_check_login']].forEach(function (pair) {
    var btn = document.getElementById(pair[0]);
    if (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var resultBox = document.getElementById(pair[0] + '-result');
            var nonce = btn.dataset.nonce || '';
            btn.disabled = true;
            if (resultBox) {
                resultBox.textContent = btn.dataset.runningLabel || 'Running...';
                resultBox.className = 'kc-test-result kc-test-running';
                resultBox.style.display = '';
            }
            var fd = new FormData();
            fd.append('action', pair[1]);
            fd.append('nonce', nonce);
            fetch(window.ajaxurl, {
                method: 'POST',
                credentials: 'same-origin',
                body: fd
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    // "Test connection": the answer is the login status now, no older line next to it.
                    var status = pair[0] === 'kigocloud-check-login' ? document.getElementById('kigocloud-login-status') : null;
                    if (status) { status.style.display = 'none'; }
                    if (!resultBox) { return; }
                    if (data && data.success) {
                        resultBox.textContent = data.data && data.data.message ? data.data.message : 'OK';
                        resultBox.className = 'kc-test-result kc-test-ok';
                    } else {
                        var msg = data && data.data && data.data.message ? data.data.message : 'Test failed.';
                        resultBox.textContent = msg;
                        resultBox.className = 'kc-test-result kc-test-bad';
                    }
                })
                .catch(function (err) {
                    if (resultBox) {
                        resultBox.textContent = 'Network error: ' + err.message;
                        resultBox.className = 'kc-test-result kc-test-bad';
                    }
                })
                .then(function () { btn.disabled = false; });
        });
    }
    });
})();
