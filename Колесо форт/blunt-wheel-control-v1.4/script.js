document.addEventListener('DOMContentLoaded', function () {
    const emailInput = document.querySelector('input[type=email]');
    const spinBtn = document.querySelector('button.wlwl-submit');
    const fallbackBtn = document.createElement('a');
    fallbackBtn.href = "https://blunddepot.com/shop/ticket-1-spin/";
    fallbackBtn.textContent = "SHOP NOW";
    fallbackBtn.className = "button alt";
    fallbackBtn.style.marginTop = "10px";

    if (spinBtn) spinBtn.disabled = true;

    function checkEmailAccess(email) {
        fetch(BluntWheel.ajaxurl, {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: new URLSearchParams({ action: "blunt_check_ticket", email })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.can_spin) {
                spinBtn.disabled = false;
            } else {
                if (spinBtn && !document.body.contains(fallbackBtn)) {
                    spinBtn.insertAdjacentElement("afterend", fallbackBtn);
                }
            }
        });
    }

    if (emailInput) {
        emailInput.addEventListener('input', () => {
            if (spinBtn) spinBtn.disabled = true;
            document.querySelectorAll('a.button.alt').forEach(el => el.remove());
            if (emailInput.value.includes('@')) {
                checkEmailAccess(emailInput.value);
            }
        });
    }
});
