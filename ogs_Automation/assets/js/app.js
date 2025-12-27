// app.js
document.addEventListener('DOMContentLoaded', function(){
  // small convenience: prevent form double submit
  document.querySelectorAll('form').forEach(f=>{
    f.addEventListener('submit', e=>{
      const btn = f.querySelector('button[type=submit]');
      if (btn) btn.disabled = true;
      setTimeout(()=>{ if (btn) btn.disabled=false; }, 3000);
    });
  });
});
