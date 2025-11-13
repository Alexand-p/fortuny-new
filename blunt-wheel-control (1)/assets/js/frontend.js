/* Blunt Wheel Control v2.0 frontend
 * Goals:
 * - Check ticket before starting real wheel
 * - Do NOT block spin if allowed; block only when no tickets
 * - After real spin ends, read actual sector index and send to our backend to record prize + decrement
 * - Move result box under the description so it's always visible
 */
(function(){
  function onReady(fn){ if(document.readyState!=='loading'){fn()} else document.addEventListener('DOMContentLoaded',fn) }

  onReady(function(){
    const emailInput = document.getElementById('wlwl_player_mail');
    const checkBtn   = document.getElementById('wlwl_chek_mail');
    const spinBtn    = document.querySelector('.wlwl_spin_button');
    const wheelRoot  = document.querySelector('.wlwl_lucky_wheel_content');

    if (!wheelRoot || !spinBtn || !emailInput) return;

    // Create/locate result box and position it below description via DOM move
    let resultBox = document.getElementById('bwc-result-box');
    if (!resultBox) {
      resultBox = document.createElement('div');
      resultBox.id = 'bwc-result-box';
      resultBox.style.marginTop = '12px';
      resultBox.style.display = 'none';
      const desc = wheelRoot.querySelector('.wlwl-hide-after-spin, .wlwl-content-text');
      if (desc && desc.parentNode) {
        desc.parentNode.insertBefore(resultBox, desc.nextSibling);
      } else {
        spinBtn.parentElement && spinBtn.parentElement.appendChild(resultBox);
      }
    }

    function show(html){
      resultBox.innerHTML = html;
      resultBox.style.display = 'block';
    }
    function clearBox(){ resultBox.innerHTML=''; resultBox.style.display='none'; }

    // state
    let allowSpin = false;
    let currentEmail = '';

    // Reset state when email changes
    emailInput.addEventListener('input', function(){
      allowSpin = false;
      currentEmail = '';
      sessionStorage.removeItem('blunt_wheel_email');
      clearBox();
    });

    // Helper: check tickets for email
    async function checkTickets(email){
      const form = new FormData();
      form.append('action', 'blunt_check_ticket');
      form.append('email', email);
      form.append('nonce', (window.BWC_Ajax && BWC_Ajax.nonce) ? BWC_Ajax.nonce : '');
      const res = await fetch(BWC_Ajax.ajax_url, { method:'POST', body: form });
      const data = await res.json();
      return data;
    }

    if (checkBtn) {
      checkBtn.addEventListener('click', async function(e){
        try {
          const email = (emailInput.value || '').trim();
          if (!email || email.indexOf('@')===-1) return;
          const out = await checkTickets(email);
          if (out && out.success && out.data.remaining > 0) {
            allowSpin = true;
            currentEmail = email;
            sessionStorage.setItem('blunt_wheel_email', email);
            show('<div>Tickets available: <b>'+out.data.remaining+'</b></div>');
          } else {
            allowSpin = false;
            currentEmail = '';
            show('<div>No valid tickets for this email.</div>');
          }
        } catch(err){
          show('<div>Network error. Try again.</div>');
        }
      });
    }

    // Intercept spin click ONLY if not allowed
    spinBtn.addEventListener('click', function(e){
      if (!allowSpin) {
        e.preventDefault();
        e.stopPropagation();
        const email = (emailInput.value || '').trim();
        if (!email || email.indexOf('@')===-1){
          show('<div>Enter a valid email first.</div>');
          return;
        }
        // Quick check and then allow re-click
        checkTickets(email).then(out => {
          if (out && out.success && out.data.remaining > 0){
            allowSpin = true;
            currentEmail = email;
            sessionStorage.setItem('blunt_wheel_email', email);
            show('<div>Tickets available: <b>'+out.data.remaining+'</b></div>');
          } else {
            show('<div>No valid tickets for this email.</div>');
          }
        }).catch(()=>{ show('<div>Network error. Try again.</div>'); });
      }
      // else: do nothing; let wheel plugin run normally
    }, true); // use capture to ensure our guard runs first

    // Observe finish spinning and send result
    const observer = new MutationObserver(function(mutations){
      for (const m of mutations) {
        if (m.type === 'attributes' && m.attributeName === 'class') {
          const el = m.target;
          if (el.classList.contains('wlwl-finish-spinning')) {
            // finished spin
            const email = currentEmail || sessionStorage.getItem('blunt_wheel_email') || (emailInput.value||'').trim();
            if (!email) return;

            // Calculate index from canvas rotation
            const canvas = wheelRoot.querySelector('#wlwl_canvas');
            if (!canvas) return;

            let deg = 0;
            const st = window.getComputedStyle(canvas).transform;
            if (st && st !== 'none') {
              // matrix(a,b,c,d,tx,ty) -> angle = atan2(b,a)
              const mtx = st.match(/matrix\(([^)]+)\)/);
              if (mtx && mtx[1]) {
                const vals = mtx[1].split(',').map(parseFloat);
                if (vals.length >= 2) {
                  const a = vals[0], b = vals[1];
                  deg = Math.round(Math.atan2(b, a) * (180/Math.PI));
                }
              }
            } else {
              // fallback for rotate(angledeg) notation
              const tr = st || canvas.style.transform || '';
              const m2 = tr.match(/rotate\(([-\d.]+)deg\)/i);
              if (m2) { deg = parseFloat(m2[1]) || 0; }
            }

            deg = ((deg % 360) + 360) % 360; // normalize 0..359
            // Convert to stop_position like plugin (pointer at top)
            const slicesEls = wheelRoot.querySelectorAll('.wlwl_wheel li, .wheel_canvas li'); // various selectors
            const slices = slicesEls.length ? slicesEls.length : 6;
            const sliceDeg = 360 / slices;
            // plugin often rotates canvas, pointer at top; calculate index by reversing direction
            let idx = Math.round((360 - deg) / sliceDeg) % slices;
            // send to backend
            const form = new FormData();
            form.append('action', 'blunt_wheel_spin');
            form.append('email', email);
            form.append('index', idx);
            form.append('nonce', (window.BWC_Ajax && BWC_Ajax.nonce) ? BWC_Ajax.nonce : '');

            fetch(BWC_Ajax.ajax_url, { method:'POST', body: form })
              .then(r => r.json())
              .then(data => {
                if (data && data.success) {
                  const remaining = data.data.remaining ?? 0;
                  const sku = data.data.sku || '-';
                  show('<div><b>Prize:</b> '+sku+'<br>Remaining: <b>'+remaining+'</b></div>');

                  // Inject Spin Again button that just clicks the native spin
                  let again = document.getElementById('bwc-again');
                  if (!again) {
                    again = document.createElement('button');
                    again.id = 'bwc-again';
                    again.type = 'button';
                    again.style.marginTop = '8px';
                    again.textContent = 'SPIN AGAIN';
                    resultBox.appendChild(again);
                  }
                  again.onclick = function(){
                    if (remaining > 0) {
                      allowSpin = true;
                      // Trigger actual wheel button
                      spinBtn.click();
                    } else {
                      allowSpin = false;
                      show('<div>No spins left.</div>');
                    }
                  };
                } else {
                  const msg = data?.data?.message || 'Error';
                  show('<div>'+msg+'</div>');
                }
              })
              .catch(()=> show('<div>Network error.</div>'));
          }
        }
      }
    });

    observer.observe(wheelRoot, { attributes:true, attributeFilter:['class'], subtree:false });

  });
})();
