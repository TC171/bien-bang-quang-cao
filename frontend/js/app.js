document.addEventListener('DOMContentLoaded',function(){
  const btn=document.querySelector('.nav-toggle');
  const nav=document.querySelector('.nav');
  btn&&btn.addEventListener('click',()=>{
    if(nav.style.display==='flex')nav.style.display='none';else nav.style.display='flex';
  });

  // Auth button handling: query server for current session state (only toggle logout)
  const logoutBtn = document.querySelector('.auth-logout');

  async function fetchAuthStatus() {
    try {
      const res = await fetch('/auth_status.php', { cache: 'no-store', credentials: 'same-origin' });
      if (!res.ok) throw new Error('network');
      const data = await res.json();
      const logged = !!data.logged_in;
      if (logoutBtn) logoutBtn.style.display = logged ? 'inline-block' : 'none';
    } catch (e) {
      if (logoutBtn) logoutBtn.style.display = 'none';
    }
  }

  fetchAuthStatus();
  setTimeout(fetchAuthStatus, 800);
});
