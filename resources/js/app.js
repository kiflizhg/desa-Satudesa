import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

const showAlert = Swal.mixin({
    buttonsStyling: false,
    customClass: {
        popup: 'rounded-3xl border border-slate-100 px-6 pb-6 pt-7 shadow-2xl',
        title: 'text-xl font-extrabold text-forest-900',
        htmlContainer: 'text-sm leading-6 text-slate-600',
        confirmButton: 'min-h-12 rounded-xl bg-forest-700 px-5 text-sm font-bold text-white hover:bg-forest-800',
        cancelButton: 'min-h-12 rounded-xl border border-slate-200 bg-white px-5 text-sm font-bold text-slate-700 hover:bg-slate-50',
        actions: 'gap-2',
    },
});

document.querySelectorAll('[data-swal-confirm]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!form.reportValidity()) return;

        const result = await showAlert.fire({
            title: form.dataset.swalConfirmTitle ?? 'Konfirmasi tindakan',
            text: form.dataset.swalConfirmText ?? 'Lanjutkan tindakan ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: form.dataset.swalConfirmButton ?? 'Ya, lanjutkan',
            cancelButtonText: 'Kembali',
            reverseButtons: true,
        });

        if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(form);
        }
    });
});

const successMessage = document.querySelector('[data-swal-success]');
if (successMessage) {
    showAlert.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: successMessage.textContent.trim(),
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const passwordInput = document.getElementById(button.dataset.passwordToggle);
    if (!(passwordInput instanceof HTMLInputElement)) return;

    button.addEventListener('click', () => {
        const shouldReveal = passwordInput.type === 'password';
        passwordInput.type = shouldReveal ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(shouldReveal));
        button.setAttribute('aria-label', shouldReveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        button.querySelector('[data-password-eye-visible]')?.classList.toggle('hidden', shouldReveal);
        button.querySelector('[data-password-eye-hidden]')?.classList.toggle('hidden', !shouldReveal);
    });
});

const menuButton = document.querySelector('[data-menu-button]');
const mobileMenu = document.querySelector('[data-mobile-menu]');
const menuOpenIcon = document.querySelector('[data-menu-open-icon]');
const menuCloseIcon = document.querySelector('[data-menu-close-icon]');
const setMenuOpen = (isOpen) => {
    mobileMenu?.classList.toggle('hidden', !isOpen);
    menuButton?.setAttribute('aria-expanded', String(isOpen));
    menuButton?.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    menuOpenIcon?.classList.toggle('hidden', isOpen);
    menuCloseIcon?.classList.toggle('hidden', !isOpen);
};
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menuButton?.getAttribute('aria-expanded') === 'true') {
        setMenuOpen(false);
        menuButton.focus();
    }
});
window.matchMedia('(min-width: 1024px)').addEventListener('change', () => {
    setMenuOpen(false);
});

document.querySelectorAll('select[name="role"]').forEach((roleSelect) => {
    const departmentSelect = roleSelect.form?.querySelector('select[name="department_id"]');
    if (!departmentSelect) return;

    const syncDepartmentRequirement = () => {
        departmentSelect.required = !['warga', 'kepala_desa'].includes(roleSelect.value);
    };

    roleSelect.addEventListener('change', syncDepartmentRequirement);
    syncDepartmentRequirement();
});

menuButton?.addEventListener('click', () => {
    const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
    setMenuOpen(!isOpen);
});

mobileMenu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
        setMenuOpen(false);
    });
});

const revealItems = document.querySelectorAll('[data-reveal]');
if ('IntersectionObserver' in window) {
    document.documentElement.classList.add('reveal-ready');
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08 });
    revealItems.forEach((item) => revealObserver.observe(item));
} else {
    revealItems.forEach((item) => item.classList.add('is-visible'));
}

if (window.matchMedia('(hover: hover) and (pointer: fine)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('[data-depth-card]').forEach((card) => {
        card.addEventListener('pointermove', (event) => {
            const bounds = card.getBoundingClientRect();
            const x = (event.clientX - bounds.left) / bounds.width - 0.5;
            const y = (event.clientY - bounds.top) / bounds.height - 0.5;
            card.style.transform = `perspective(1000px) rotateX(${y * -3}deg) rotateY(${x * 3}deg) translateY(-2px)`;
        });
        card.addEventListener('pointerleave', () => {
            card.style.transform = '';
        });
    });
}
