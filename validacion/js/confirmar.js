var rutaScrollGuardada = sessionStorage.getItem('confirmar-scroll-ruta');
var posicionScrollGuardada = sessionStorage.getItem('confirmar-scroll-y');
sessionStorage.removeItem('confirmar-scroll-ruta');
sessionStorage.removeItem('confirmar-scroll-y');

if (rutaScrollGuardada === window.location.pathname && posicionScrollGuardada !== null) {
    var posicionScroll = Number(posicionScrollGuardada);
    if (isFinite(posicionScroll)) {
        window.requestAnimationFrame(function () {
            window.scrollTo(0, posicionScroll);
        });
    }
}

function guardarPosicionScroll() {
    sessionStorage.setItem('confirmar-scroll-ruta', window.location.pathname);
    sessionStorage.setItem('confirmar-scroll-y', String(window.scrollY));
}

document.querySelectorAll('form[data-confirm]').forEach(function (formulario) {
    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (!window.Swal) {
            if (window.confirm(formulario.dataset.confirm)) {
                guardarPosicionScroll();
                formulario.submit();
            }
            return;
        }
        Swal.fire({
            title: 'Confirmar cambio',
            text: formulario.dataset.confirm,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Confirmar',
            cancelButtonText: 'Cancelar',
            showClass: { popup: '' },
            hideClass: { popup: '' },
            buttonsStyling: false,
            customClass: {
                popup: 'alerta-cutre',
                title: 'alerta-cutre-titulo',
                htmlContainer: 'alerta-cutre-texto',
                confirmButton: 'alerta-cutre-confirmar',
                cancelButton: 'alerta-cutre-cancelar'
            }
        }).then(function (resultado) {
            if (resultado.isConfirmed) {
                guardarPosicionScroll();
                formulario.submit();
            }
        });
    });
});