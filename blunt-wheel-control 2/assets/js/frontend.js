document.addEventListener('DOMContentLoaded', function () {
    const checkButton = document.getElementById('wlwl_chek_mail');
    const emailInput = document.getElementById('wlwl_player_mail');
    const spinBtn = document.querySelector('.wlwl_spin_button');
    const spinWrapper = spinBtn?.parentElement;
    const emailHidden = document.querySelector('#wlwl_customer_email');
    const shopNowBtn = document.createElement('button');

    if (!checkButton || !emailInput || !spinBtn || !spinWrapper) return;

    // Create "Shop Now" button
    shopNowBtn.textContent = 'Shop Now';
    shopNowBtn.className = 'blunt-shop-now-button';
    shopNowBtn.style.display = 'none';
    shopNowBtn.onclick = () => window.location.href = '/shop/';
    spinWrapper.appendChild(shopNowBtn);

    // Initial hidden state
    spinBtn.style.display = 'none';
    checkButton.style.display = 'none';
    shopNowBtn.style.display = 'none';

    // Show "Check" when input looks like an email
    emailInput.addEventListener('input', () => {
        const email = emailInput.value.trim();
        if (email.length > 5 && email.includes('@')) {
            checkButton.style.display = 'inline-block';
        } else {
            checkButton.style.display = 'none';
        }
    });

    // Check tickets
    checkButton.addEventListener('click', async () => {
        const email = emailInput.value.trim();
        if (!email || !email.includes('@')) return;

        emailHidden && (emailHidden.value = email);

        const form = new FormData();
        form.append('action', 'blunt_check_ticket');
        form.append('email', email);
        form.append('nonce', BWC_Ajax?.nonce || '');

        try {
            const res = await fetch(BWC_Ajax.ajax_url, { method: 'POST', body: form });
            const data = await res.json();
            if (data.success && data.data.remaining > 0) {
                sessionStorage.setItem('blunt_wheel_email', email);
                spinBtn.classList.add('blunt-allow-spin');
                spinBtn.style.display = 'inline-block';
                shopNowBtn.style.display = 'none';
                checkButton.style.display = 'none';
                setTimeout(() => { spinBtn.click(); }, 500);
            } else {
                spinBtn.classList.remove('blunt-allow-spin');
                spinBtn.style.display = 'none';
                shopNowBtn.style.display = 'inline-block';
                alert('No valid tickets for this email.');
            }
        } catch (e) {
            alert('Network error. Please try again.');
        }
    });

    // Guard on submit
    const formEl = spinBtn.closest('form');
    if (formEl) {
        formEl.addEventListener('submit', function (e) {
            const savedEmail = sessionStorage.getItem('blunt_wheel_email');
            if (!savedEmail || !spinBtn.classList.contains('blunt-allow-spin')) {
                e.preventDefault();
                alert('You must confirm a valid email with a ticket before spinning.');
            }
        });
    }
});
