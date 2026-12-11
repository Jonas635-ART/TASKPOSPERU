document.addEventListener('DOMContentLoaded', () => {

    /* --- FORMULARIO DE REQUERIMIENTOS (AJAX) --- */
    const formRequerimiento = document.getElementById('formRequerimiento');
    const alertaReq = document.getElementById('alertaReq');
    const btnReq = document.getElementById('btnReq');
    const inputEvidenciasCliente = document.getElementById('inputEvidenciasCliente');

    if (inputEvidenciasCliente) {
        const MIMES_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp'];
        const EXT_PERMITIDAS = /\.(jpe?g|png|webp)$/i;
        const MAX_BYTES = 5 * 1024 * 1024;

        function alertaArchivo(titulo, texto, icono = 'warning') {
            if (typeof Swal === 'undefined') {
                alert(texto);
                return;
            }
            Swal.fire({
                title: titulo,
                text: texto,
                icon: icono,
                width: '24rem',
                confirmButtonText: 'Entendido',
                buttonsStyling: false,
                heightAuto: false,
                customClass: {
                    popup: 'rounded-2xl shadow-2xl border border-slate-100 bg-white p-4',
                    title: 'text-lg font-black text-slate-800 mt-2',
                    htmlContainer: 'text-sm text-slate-500 mt-2',
                    actions: 'mt-5 w-full flex justify-center',
                    confirmButton: 'bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold px-5 py-2.5 transition-colors shadow-sm'
                }
            });
        }

        inputEvidenciasCliente.addEventListener('change', () => {
            const files = Array.from(inputEvidenciasCliente.files || []);
            if (files.length > 3) {
                alertaArchivo('Límite de imágenes', 'Solo puedes subir un máximo de 3 imágenes.', 'warning');
                inputEvidenciasCliente.value = '';
                return;
            }
            for (const file of files) {
                const mimeOk = file.type ? MIMES_PERMITIDOS.includes(file.type.toLowerCase()) : true;
                const extOk = EXT_PERMITIDAS.test(file.name || '');
                if (!mimeOk || !extOk) {
                    alertaArchivo('Formato no permitido', `El archivo "${file.name}" no es válido. Solo se aceptan imágenes PNG, JPG o WebP.`, 'error');
                    inputEvidenciasCliente.value = '';
                    return;
                }
                if (file.size > MAX_BYTES) {
                    alertaArchivo('Imagen demasiado pesada', `La imagen "${file.name}" supera el límite de 5 MB.`, 'warning');
                    inputEvidenciasCliente.value = '';
                    return;
                }
            }
        });
    }

    // Se evalúa con un condicional para no interrumpir el resto de scripts de la página
    if (formRequerimiento) {
        formRequerimiento.addEventListener('submit', async (e) => {
            e.preventDefault(); // Evita que la página haga un postback tradicional

            // Limpiar alertas anteriores
            if (alertaReq) {
                alertaReq.className = 'hidden px-4 py-3 rounded-lg text-sm font-semibold mb-5 flex items-center gap-2';
                alertaReq.innerHTML = '';
            }
            
            // Bloquear el botón y mostrar estado de carga
            let originalBtnHtml = '';
            if (btnReq) {
                originalBtnHtml = btnReq.innerHTML;
                btnReq.disabled = true;
                btnReq.classList.add('opacity-75', 'cursor-not-allowed');
                btnReq.innerHTML = `
                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Enviando...</span>
                `;
            }

            const formData = new FormData(formRequerimiento);

            try {
                const response = await fetch('index.php?action=api_nuevo_requerimiento', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                // Configurar diseño de alerta según la respuesta
                if (alertaReq) alertaReq.classList.remove('hidden');
                
                if (data.success) {
                    // Mensaje de Éxito (Verde)
                    if (alertaReq) {
                        alertaReq.classList.add('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
                        alertaReq.innerHTML = `
                            <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                            ${data.message}
                        `;
                    }
                    
                    formRequerimiento.reset(); // Limpiar el formulario

                    // Recargar página tras un breve retraso para actualizar la tabla
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);

                } else {
                    // Mensaje de Error (Rojo)
                    if (alertaReq) {
                        alertaReq.classList.add('bg-rose-50', 'text-rose-700', 'border', 'border-rose-200');
                        alertaReq.innerHTML = `
                            <svg class="w-5 h-5 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                            ${data.message}
                        `;
                    }
                    
                    // Restaurar botón para volver a intentar
                    if (btnReq) {
                        btnReq.disabled = false;
                        btnReq.classList.remove('opacity-75', 'cursor-not-allowed');
                        btnReq.innerHTML = originalBtnHtml;
                    }
                }
            } catch (error) {
                console.error('Error al enviar el requerimiento:', error);
                if (alertaReq) {
                    alertaReq.classList.remove('hidden');
                    alertaReq.classList.add('bg-rose-50', 'text-rose-700', 'border', 'border-rose-200');
                    alertaReq.innerHTML = `
                        <svg class="w-5 h-5 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                        Ocurrió un error al intentar conectarse al servidor.
                    `;
                }
                
                if (btnReq) {
                    btnReq.disabled = false;
                    btnReq.classList.remove('opacity-75', 'cursor-not-allowed');
                    btnReq.innerHTML = originalBtnHtml;
                }
            }
        });
    }


    /* --- MENU NOTIFICACIONES (CAMPANA) --- */
    const btnNotif = document.getElementById('btnNotificaciones');
    const menuNotif = document.getElementById('menuNotificaciones');

    if (btnNotif && menuNotif) {
        // Abrir/Cerrar al dar clic en la campana
        btnNotif.addEventListener('click', (e) => {
            e.stopPropagation(); // Evita que el clic se propague al document
            menuNotif.classList.toggle('hidden');
        });

        // Cerrar al hacer clic en cualquier parte fuera de la ventana de notificaciones
        document.addEventListener('click', (e) => {
            if (!menuNotif.contains(e.target) && !btnNotif.contains(e.target)) {
                menuNotif.classList.add('hidden');
            }
        });
    }
});
