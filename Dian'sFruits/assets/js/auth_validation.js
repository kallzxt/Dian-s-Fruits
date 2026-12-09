document.addEventListener('DOMContentLoaded', function() {
    // Email Validation
    const emailInput = document.getElementById('email');
    if (emailInput) {
        emailInput.addEventListener('input', function() {
            const email = this.value;
            const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const msg = this.nextElementSibling; // Assuming small.validation-msg is next
            
            if (regex.test(email)) {
                this.style.borderColor = 'var(--success)';
                if(msg) msg.style.display = 'none';
            } else {
                this.style.borderColor = 'var(--error)';
                // msg.innerText = "Format email tidak valid"; // Optional: set text if empty
                // msg.classList.add('error'); // Optional styling logic
            }
        });
    }

    // Password Strength
    const passInput = document.getElementById('password');
    if (passInput) {
        passInput.addEventListener('input', function() {
            const pass = this.value;
            const msg = document.getElementById('pass-strength');
            
            if (pass.length < 6) {
                this.style.borderColor = 'var(--error)';
                if(msg) {
                    msg.innerText = "Password terlalu pendek (min 6 karakter)";
                    msg.className = "validation-msg error";
                }
            } else {
                this.style.borderColor = 'var(--success)';
                if(msg) {
                    msg.innerText = "Password cukup kuat";
                    msg.className = "validation-msg success";
                }
            }
        });
    }

    // Confirm Password Match
    const confirmInput = document.getElementById('confirm_password');
    if (confirmInput) {
        confirmInput.addEventListener('input', function() {
            const pass = document.getElementById('password').value;
            const confirm = this.value;
            const msg = document.getElementById('pass-match');

            if (pass === confirm && pass !== '') {
                this.style.borderColor = 'var(--success)';
                if(msg) {
                    msg.innerText = "Password cocok";
                    msg.className = "validation-msg success";
                }
            } else {
                this.style.borderColor = 'var(--error)';
                if(msg) {
                    msg.innerText = "Password tidak cocok";
                    msg.className = "validation-msg error";
                }
            }
        });
    }

    // Terms Validation (Visual only, required attribute handles submission)
    const termsInput = document.getElementById('terms');
    if(termsInput) {
        termsInput.addEventListener('change', function() {
            if(this.checked) {
                this.nextElementSibling.style.color = 'var(--text-dark)';
            }
        });
    }
});
