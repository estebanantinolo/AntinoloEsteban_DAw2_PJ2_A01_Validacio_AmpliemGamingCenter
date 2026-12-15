document.querySelectorAll('.form-usuario').forEach(function (formulario) {
    formulario.addEventListener('submit', function (evento) {
        if (!formulario.checkValidity()) {
            evento.preventDefault();
            if (window.Swal) {
                Swal.fire({
                    title: 'Revisa el formulario',
                    text: 'Completa los campos necesarios y usa una contraseña de al menos 8 caracteres.',
                    icon: 'warning',
                    showClass: { popup: '' },
                    hideClass: { popup: '' },
                    buttonsStyling: false,
                    customClass: {
                        popup: 'alerta-cutre',
                        title: 'alerta-cutre-titulo',
                        htmlContainer: 'alerta-cutre-texto',
                        confirmButton: 'alerta-cutre-confirmar'
                    }
                });
            } else {
                window.alert('Revisa los campos obligatorios y la contraseña');
            }
        }
    });
});