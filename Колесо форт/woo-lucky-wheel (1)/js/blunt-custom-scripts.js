document.addEventListener('DOMContentLoaded', function () {
    const checkForm = document.getElementById('blunt-email-check-form');
    const emailInput = document.getElementById('blunt-email');
    const resultDiv = document.getElementById('blunt-check-result');
    const buyPopup = document.getElementById('blunt-buy-popup');

    if (!checkForm || !emailInput || !resultDiv) return;

    checkForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const email = emailInput.value.trim();
        resultDiv.innerHTML = 'Checking ticket...';

        fetch(blunt_ajax_obj.ajax_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: new URLSearchParams({
                action: 'blunt_check_ticket',
                email: email
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                resultDiv.innerHTML = `You have ${data.data.tickets} ticket(s). You may spin the wheel now!`;

                // Dispatch custom event to notify wheel it can spin
                const event = new CustomEvent('blunt:allowSpin', {
                    detail: {
                        email: data.data.email,
                        tickets: data.data.tickets
                    }
                });
                document.dispatchEvent(event);
            } else {
                resultDiv.innerHTML = '';
                if (buyPopup) {
                    buyPopup.style.display = 'block';
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            resultDiv.innerHTML = 'Something went wrong. Please try again.';
        });
    });

    // Optional: Close popup
    const closeBtn = document.getElementById('blunt-buy-popup-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            buyPopup.style.display = 'none';
        });
    }
});
