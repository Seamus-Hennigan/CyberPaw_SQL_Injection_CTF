// app/assets/auth.js -- password show/hide + profile modal (shared by pages).
document.addEventListener('DOMContentLoaded', function () {
    // password show/hide (login page)
    var toggle = document.getElementById('passwordToggle');
    var pw = document.getElementById('password');
    if (toggle && pw) {
        toggle.addEventListener('click', function () {
            pw.type = (pw.type === 'password') ? 'text' : 'password';
        });
    }

    // profile modal (dashboard + log viewer)
    var openBtn  = document.getElementById('profileBtn');
    var modal    = document.getElementById('profileModal');
    var closeBtn = document.getElementById('profileClose');
    function closeModal() { if (modal) modal.hidden = true; }
    if (openBtn && modal) {
        openBtn.addEventListener('click', function () { modal.hidden = false; });
        modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
    }
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
});
