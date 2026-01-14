(function(){
  const root = document.documentElement;
  const toggleBtnId = 'theme-toggle';
  const ABSTRACT_ID = 'site-abstract';

  function ensureToggleMarkup(){
    const btn = document.getElementById(toggleBtnId);
    if (!btn) return null;
    // If not already populated, create structured markup
    if (!btn.querySelector('.toggle-track')){
      btn.setAttribute('aria-label', 'Toggle dark / light theme');
      btn.setAttribute('role', 'switch');
      btn.innerHTML = `
        <div class="toggle-track" aria-hidden="true">
          <div class="toggle-knob">
            <span class="icon-sun" aria-hidden="true">☀️</span>
            <span class="icon-moon" aria-hidden="true">🌙</span>
          </div>
        </div>
      `;
    }
    return btn;
  }

  function ensureAbstract(){
    let el = document.getElementById(ABSTRACT_ID);
    if (!el){
      el = document.createElement('div');
      el.id = ABSTRACT_ID;
      el.className = 'site-abstract';
      document.body.appendChild(el);
      // Do not forcibly remove body background here — theme will control whether an image shows.
    }
    return el;
  }

  function applyTheme(theme){
    root.classList.remove('theme-light','theme-dark');
    root.classList.add(theme === 'dark' ? 'theme-dark' : 'theme-light');

    // Update toggle state
    const btn = ensureToggleMarkup();
    if (btn){
      btn.setAttribute('aria-pressed', theme === 'dark');
      if (theme === 'dark') btn.classList.add('is-dark'); else btn.classList.remove('is-dark');
    }

    // Ensure abstract art element is present
    const art = ensureAbstract();
    if (art){
      art.style.opacity = theme === 'dark' ? '0.95' : '0.98';
      art.setAttribute('data-theme', theme);
    }

    // For pages that had explicit inline backgrounds (e.g., index.php), ensure text color contrast
    const portal = !!document.querySelector('.portal-card');
    if (portal){
      document.body.style.color = theme === 'dark' ? '#e6eef8' : '';
      if (theme === 'dark') {
        // Use a dark gradient for clarity and remove any background photo
        document.body.style.background = 'linear-gradient(135deg,#071226 0%, #0b2a3b 100%)';
        document.body.style.backgroundImage = 'none';
        document.body.style.backgroundSize = '';
        document.body.style.backgroundPosition = '';
        document.body.style.backgroundRepeat = '';
        document.body.style.backgroundAttachment = 'fixed';
      } else {
        // Explicitly set the bluish photo + gradient overlay for the login portal so it displays reliably
        document.body.style.background = "linear-gradient(135deg,#e6f3fb 0%, #cfe8fb 100%), url('img/bg.jpg')";
        document.body.style.backgroundSize = 'cover';
        document.body.style.backgroundPosition = 'center';
        document.body.style.backgroundRepeat = 'no-repeat';
        document.body.style.backgroundBlendMode = 'overlay';
        document.body.style.backgroundAttachment = 'fixed';
      }
    }
  }

  function toggleTheme(){
    const cur = localStorage.getItem('theme') || 'light';
    const next = cur === 'dark' ? 'light' : 'dark';
    localStorage.setItem('theme', next);
    applyTheme(next);
  }

  document.addEventListener('DOMContentLoaded', () => {
    const btn = ensureToggleMarkup();
    if (btn) btn.addEventListener('click', () => { toggleTheme(); btn.blur(); });
    const initial = localStorage.getItem('theme') || 'light';
    // small delay to allow CSS to load so transitions are smooth
    setTimeout(()=> applyTheme(initial), 60);

    // add keyboard shortcut: Shift+T toggles theme (accessibility)
    document.addEventListener('keydown', (e) => {
      if (e.shiftKey && (e.key === 'T' || e.key === 't')){
        toggleTheme();
      }
    });
  });
})();