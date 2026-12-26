(function () {
  var cfg = window.__LUMORA_CONFIG__ || {};
  var rawCfgApi = (cfg.apiUrl || window.__LUMORA_API_URL__ || '/api/v1').replace(/\/+$/, '');
  var isLocalDecoupled =
    (window.location.hostname === '127.0.0.1' || window.location.hostname === 'localhost') &&
    window.location.port === '3000' &&
    rawCfgApi === '/api/v1';
  var apiBase = isLocalDecoupled ? 'http://localhost:8000/api/v1' : rawCfgApi;
  var webOrigin = cfg.webUrl || (isLocalDecoupled ? 'http://localhost:8000' : apiBase.replace(/\/api\/v1\/?$/, ''));

  var endpointEl = document.getElementById('api-endpoint-label');
  var statusEl = document.getElementById('auth-status');
  var slaEl = document.getElementById('cluster-sla');
  var dbEl = document.getElementById('db-status');
  var rtEl = document.getElementById('realtime-status');
  var portalLoginLink = document.getElementById('portal-login-link');
  var onboardingLink = document.getElementById('onboarding-link');
  var otpResetLink = document.getElementById('otp-reset-link');
  var togglePwBtn = document.getElementById('toggle-pw-btn');
  var pwInput = document.getElementById('gateway-password');
  var form = document.getElementById('gateway-login-form');
  var feedbackEl = document.getElementById('gateway-feedback');
  var sessionPanel = document.getElementById('session-panel');
  var loginPanel = document.getElementById('login-panel');
  var signOutBtn = document.getElementById('gateway-signout-btn');
  var syncBtn = document.getElementById('gateway-sync-btn');

  if (endpointEl) endpointEl.textContent = apiBase;
  if (portalLoginLink && webOrigin) portalLoginLink.href = webOrigin + '/login';
  if (onboardingLink && webOrigin) onboardingLink.href = webOrigin + '/request-trial';
  if (otpResetLink && webOrigin) otpResetLink.href = webOrigin + '/password/reset';
  if (togglePwBtn && pwInput) {
    togglePwBtn.addEventListener('click', function () {
      var show = pwInput.type === 'password';
      pwInput.type = show ? 'text' : 'password';
      togglePwBtn.textContent = show ? 'Hide' : 'Show';
    });
  }

  function getToken() {
    return localStorage.getItem('lumora_api_token') || '';
  }

  function showFeedback(message, kind) {
    if (!feedbackEl) return;
    feedbackEl.style.display = message ? 'block' : 'none';
    feedbackEl.className = 'erp-alert' + (kind ? ' ' + kind : '');
    feedbackEl.textContent = message || '';
  }

  function headers(extra) {
    var h = { Accept: 'application/json', 'Content-Type': 'application/json' };
    var tok = getToken();
    var schoolId = localStorage.getItem('lumora_school_id');
    if (tok) h.Authorization = 'Bearer ' + tok;
    if (schoolId) h['X-School-ID'] = schoolId;
    if (extra) Object.assign(h, extra);
    return h;
  }

  function checkGateway() {
    fetch(apiBase + '/mobile/status', { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var online = Boolean(data && data.ok && data.database_connected);
        if (statusEl) statusEl.textContent = online ? 'Gateway Online' : 'Gateway Degraded';
        if (slaEl) slaEl.textContent = online ? 'Cluster Healthy' : 'Check Backend';
        if (dbEl) dbEl.textContent = online ? 'Connected' : 'Unavailable';
        if (rtEl && data && data.sync_architecture && data.sync_architecture.broadcast_driver) {
          rtEl.textContent = String(data.sync_architecture.broadcast_driver).toUpperCase();
        }
      })
      .catch(function () {
        if (statusEl) statusEl.textContent = 'Configure API URL';
        if (dbEl) dbEl.textContent = 'Offline';
      });
  }

  function loadSessionWorkspace() {
    var tok = getToken();
    if (!tok) {
      if (sessionPanel) sessionPanel.style.display = 'none';
      if (loginPanel) loginPanel.style.display = 'block';
      return;
    }

    fetch(apiBase + '/auth/me', { headers: headers() })
      .then(function (r) {
        if (!r.ok) throw new Error('Session expired');
        return r.json();
      })
      .then(function (me) {
        var u = me.user || {};
        if (loginPanel) loginPanel.style.display = 'none';
        if (sessionPanel) sessionPanel.style.display = 'block';
        document.getElementById('session-user-name').textContent = u.name || 'Signed-in User';
        document.getElementById('session-user-role').textContent = String(u.user_type || '').replace(/_/g, ' ').toUpperCase();
        return fetch(apiBase + '/mobile/sync', { headers: headers() });
      })
      .then(function (r) { return r.json(); })
      .then(function (sync) {
        var noticesEl = document.getElementById('session-notices');
        var list = (sync && sync.recent_broadcasts) || [];
        document.getElementById('session-sync-meta').textContent =
          'Session ' + (sync.current_session || '-') + ' | Rev ' + (sync.revision || 0);
        if (!noticesEl) return;
        if (!list.length) {
          noticesEl.innerHTML = '<li>No active broadcasts for this campus.</li>';
        } else {
          noticesEl.innerHTML = list.slice(0, 5).map(function (n) {
            return '<li><strong>' + escapeHtml(n.title) + '</strong><br><span style="color:#64748B;">' + escapeHtml(n.content) + '</span></li>';
          }).join('');
        }
      })
      .catch(function () {
        localStorage.removeItem('lumora_api_token');
        localStorage.removeItem('lumora_school_id');
        if (sessionPanel) sessionPanel.style.display = 'none';
        if (loginPanel) loginPanel.style.display = 'block';
      });
  }

  function escapeHtml(s) {
    return String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var loginVal = (document.getElementById('gateway-login').value || '').trim();
      var passVal = document.getElementById('gateway-password').value || '';
      if (!loginVal || !passVal) {
        showFeedback('Enter both institutional identifier and password.', 'error');
        return;
      }
      showFeedback('Signing in to campus directory...', '');
      fetch(apiBase + '/auth/login', {
        method: 'POST',
        headers: headers(),
        body: JSON.stringify({ login: loginVal, password: passVal, device_name: 'Cloudflare Edge Web Client' }),
      })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
          if (!res.ok || !res.d.token) {
            showFeedback((res.d && res.d.message) || 'Invalid credentials.', 'error');
            return;
          }
          localStorage.setItem('lumora_api_token', res.d.token);
          if (res.d.user && res.d.user.school_id) {
            localStorage.setItem('lumora_school_id', String(res.d.user.school_id));
          }
          showFeedback('Authenticated. Syncing campus workspace...', 'success');
          loadSessionWorkspace();
        })
        .catch(function () {
          showFeedback('Unable to reach backend API. Verify MIX_API_URL in deployment environment.', 'error');
        });
    });
  }

  if (signOutBtn) {
    signOutBtn.addEventListener('click', function () {
      fetch(apiBase + '/auth/logout', { method: 'POST', headers: headers() }).finally(function () {
        localStorage.removeItem('lumora_api_token');
        localStorage.removeItem('lumora_school_id');
        loadSessionWorkspace();
        showFeedback('Signed out cleanly.', '');
      });
    });
  }

  if (syncBtn) {
    syncBtn.addEventListener('click', function () {
      loadSessionWorkspace();
    });
  }

  checkGateway();
  loadSessionWorkspace();
})();
