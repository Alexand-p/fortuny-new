document.addEventListener('DOMContentLoaded', function () {
    const checkButton = document.getElementById('wlwl_chek_mail');
    const emailInput = document.getElementById('wlwl_player_mail');
    let spinBtn = document.querySelector('.wlwl_spin_button');
    const emailHidden = document.querySelector('#wlwl_customer_email');
    const shopNowBtn = document.createElement('button');

    if (!checkButton || !emailInput || !spinBtn) return;

    // Кнопка SHOP NOW
    shopNowBtn.textContent = 'Shop Now';
    shopNowBtn.className = 'blunt-shop-now-button';
    shopNowBtn.style.display = 'none';
    shopNowBtn.onclick = () => window.location.href = '/shop/';
    spinBtn.parentElement?.appendChild(shopNowBtn);

    // Изначально скрыть
    spinBtn.style.display = 'none';
    checkButton.style.display = 'none';
    shopNowBtn.style.display = 'none';

    // Показываем кнопку Check Email при вводе email
    emailInput.addEventListener('input', () => {
        const email = emailInput.value.trim();
        if (email.length > 5 && email.includes('@')) {
            checkButton.style.display = 'inline-block';
        } else {
            checkButton.style.display = 'none';
            spinBtn.style.display = 'none';
            shopNowBtn.style.display = 'none';
        }
    });

    checkButton.addEventListener('click', async () => {
        const email = emailInput.value.trim();
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            alert('Please enter a valid email address.');
            return;
        }

        checkButton.disabled = true;
        checkButton.textContent = 'Checking...';

        try {
            const res = await fetch(blunt_wheel_control.ajax_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'blunt_check_ticket',
                    email: email
                })
            });

            const data = await res.json();
            console.log('✅ Ticket check response:', data);

            // Если есть билеты
            if (data.success && data.remaining > 0) {
                sessionStorage.setItem('blunt_wheel_email', email);
                if (emailHidden) emailHidden.value = email;

                spinBtn = document.querySelector('.wlwl_spin_button'); // пересборка кнопки, если она изменилась
                spinBtn.disabled = false;
                spinBtn.style.display = 'inline-block';
                spinBtn.classList.add('blunt-allow-spin');

                shopNowBtn.style.display = 'none';
                alert(`You have ${data.remaining} ticket(s) available.`);

                // Событие для плагина
                const evt = new CustomEvent('blunt_wheel_ready', { detail: { email } });
                document.dispatchEvent(evt);
            } else {
                sessionStorage.removeItem('blunt_wheel_email');
                spinBtn.classList.remove('blunt-allow-spin');
                spinBtn.disabled = true;
                spinBtn.style.display = 'none';

                shopNowBtn.style.display = 'inline-block';
                alert('No valid tickets or all spins used.');
            }
        } catch (error) {
            console.error('❌ Ticket check error:', error);
            alert('Ticket verification error. Please try again later.');
        }

        checkButton.disabled = false;
        checkButton.textContent = 'Check Email';
    });

    // Блокировка на клик
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('wlwl_spin_button')) {
            const savedEmail = sessionStorage.getItem('blunt_wheel_email');

            if (!e.target.classList.contains('blunt-allow-spin') || !savedEmail) {
                e.preventDefault();
                alert('You must confirm your email and ticket first.');
                return false;
            }

            if (emailHidden && emailHidden.value.trim() === '') {
                emailHidden.value = savedEmail;
            }

            console.log('🎯 Spin click passed for:', savedEmail);
        }
    });
});
