(() => {
    function mostrarSeccion(nombre) {
        const secciones = document.querySelectorAll('.seccion-admin');
        const botones = document.querySelectorAll('.menu-admin-btn');

        secciones.forEach((sec) => {
            const esObjetivo = sec.dataset.seccion === nombre;
            sec.style.setProperty('display', esObjetivo ? 'block' : 'none', 'important');
        });

        botones.forEach((btn) => {
            btn.classList.toggle('activo', btn.dataset.target === nombre);
        });
    }

    // Delegación de eventos en document: funciona aunque el DOM cambie o haya scripts cargados después
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.menu-admin-btn');
        if (!btn) return;

        e.preventDefault();
        const target = btn.dataset.target;
        if (target) {
            mostrarSeccion(target);
        }
    });

    function iniciarPanel() {
        const primeraSeccion = document.querySelector('.seccion-admin[data-seccion="producto"]')
            ? 'producto'
            : document.querySelector('.seccion-admin')?.dataset.seccion;

        if (primeraSeccion) {
            mostrarSeccion(primeraSeccion);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciarPanel);
    } else {
        iniciarPanel();
    }
})();