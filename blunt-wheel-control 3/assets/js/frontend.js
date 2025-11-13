(function(){
  const $ = window.jQuery;
  if (!$) return;

  const checkBtn = document.getElementById('wlwl_chek_mail');
  const emailInput = document.getElementById('wlwl_player_mail');
  const emailHidden = document.querySelector('#wlwl_customer_email');
  const wheelContent = document.querySelector('.wlwl_lucky_wheel_content');

  if (!checkBtn || !emailInput || !wheelContent) return;

  let canSpin = false;
  let emailOK = '';
  let guardBypass = false;

  let resultBox = document.getElementById('bwc-result-box');
  if (!resultBox) {
    resultBox = document.createElement('div');
    resultBox.id = 'bwc-result-box';
    resultBox.style.marginTop = '12px';
    wheelContent.appendChild(resultBox);
  }

  let shopBtn = document.querySelector('.blunt-shop-now-button');
  if (!shopBtn) {
    shopBtn = document.createElement('button');
    shopBtn.type = 'button';
    shopBtn.className = 'blunt-shop-now-button';
    shopBtn.textContent = 'SHOP NOW';
    shopBtn.style.display = 'none';
    shopBtn.addEventListener('click', ()=> window.location.href='/shop/');
    wheelContent.appendChild(shopBtn);
  }

  function show(html){ resultBox.innerHTML = html || ''; }

  emailInput.addEventListener('input', () => {
    sessionStorage.removeItem('blunt_wheel_email');
    canSpin = false;
    emailOK = '';
    show('');
    const again = document.getElementById('bwc-again'); if (again) again.remove();
    shopBtn.style.display = 'none';
  });

  checkBtn.addEventListener('click', async (e) => {
    if (guardBypass) { guardBypass = false; return; }
    e.preventDefault();
    e.stopPropagation();

    const email = emailInput.value.trim();
    if (!email || !email.includes('@')) {
      show('<div>Enter a valid email.</div>');
      return;
    }
    emailHidden && (emailHidden.value = email);

    const form = new FormData();
    form.append('action','blunt_check_ticket');
    form.append('email', email);
    form.append('nonce', BWC_Ajax?.nonce || '');

    try{
      const res = await fetch(BWC_Ajax.ajax_url, {method:'POST', body:form});
      const data = await res.json();
      if (data?.success && data?.data?.remaining > 0) {
        sessionStorage.setItem('blunt_wheel_email', email);
        emailOK = email;
        canSpin = true;
        show(`<div>Tickets: <b>${data.data.remaining}</b></div>`);
        shopBtn.style.display = 'none';

        guardBypass = true;
        setTimeout(()=> checkBtn.click(), 0);
      } else {
        canSpin = false;
        sessionStorage.removeItem('blunt_wheel_email');
        show('<div>No valid tickets for this email.</div>');
        shopBtn.style.display = 'inline-block';
      }
    }catch(err){
      show('<div>Network error.</div>');
    }
  }, true);

  const observer = new MutationObserver((mutations)=>{
    for (const m of mutations) {
      if (m.attributeName === 'class') {
        if (wheelContent.classList.contains('wlwl-finish-spinning')) {
          const canvas = document.getElementById('wlwl_canvas');
          const style = canvas?.getAttribute('style') || '';
          const match = /rotate\(([-\d\.]+)deg\)/.exec(style);
          if (!match) return;
          const stopDeg = parseFloat(match[1]) || 0;
          const params = window._wlwl_get_email_params || {};
          const slices = params?.coupon_type?.length || 6;
          const sliceDeg = 360 / slices;
          let pos = Math.round((360 - stopDeg) / sliceDeg);
          if (pos >= slices) pos = 0;
          if (pos < 0) pos = 0;
          const index = pos % slices;

          const email = emailOK || sessionStorage.getItem('blunt_wheel_email') || emailInput.value.trim();
          if (!email) return;
          if (!canSpin) return;

          const form = new FormData();
          form.append('action','blunt_wheel_spin');
          form.append('email', email);
          form.append('index', index);
          form.append('nonce', BWC_Ajax?.nonce || '');
          fetch(BWC_Ajax.ajax_url, {method:'POST', body:form})
            .then(r=>r.json())
            .then(data=>{
              if (data?.success) {
                const remaining = data.data.remaining ?? 0;
                const sku = data.data.sku || '-';
                show(`<div><b>Prize:</b> ${sku}<br>Remaining: <b>${remaining}</b></div>`);
                let again = document.getElementById('bwc-again');
                if (!again) {
                  again = document.createElement('button');
                  again.id = 'bwc-again';
                  again.type = 'button';
                  again.style.marginTop = '8px';
                  again.textContent = 'SPIN AGAIN';
                  resultBox.appendChild(again);
                }
                again.onclick = ()=>{
                  if (remaining > 0) {
                    canSpin = true;
                    show('');
                  } else {
                    canSpin = false;
                    shopBtn.style.display = 'inline-block';
                    show('<div>No spins left.</div>');
                  }
                };
                canSpin = remaining > 0;
                if (!canSpin) shopBtn.style.display = 'inline-block';
              } else {
                const msg = data?.data?.message || 'Error';
                show(`<div>${msg}</div>`);
                canSpin = false;
                shopBtn.style.display = 'inline-block';
              }
            });
        }
      }
    }
  });
  observer.observe(wheelContent, { attributes:true });
})();