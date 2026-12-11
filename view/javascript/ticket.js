document.addEventListener('DOMContentLoaded', () => {

    // 1. Añadir Nueva Subtarea
    const inputSubtarea = document.getElementById('inputSubtarea');
    const selResponsableSubtareaNueva = document.getElementById('selResponsableSubtareaNueva');
    const btnAgregarSubtarea = document.getElementById('btnAgregarSubtarea');

    async function crearSubtarea() {
        if (!inputSubtarea || inputSubtarea.value.trim() === '') return;

        const idTicket = inputSubtarea.getAttribute('data-ticket');
        const desc = inputSubtarea.value.trim();
        const idResp = selResponsableSubtareaNueva ? selResponsableSubtareaNueva.value : '';

        const formData = new FormData();
        formData.append('id_requerimiento', idTicket);
        formData.append('descripcion', desc);
        if (idResp) {
            formData.append('id_responsable', idResp);
        }

        if (btnAgregarSubtarea) {
            btnAgregarSubtarea.disabled = true;
            btnAgregarSubtarea.textContent = '...';
        }

        try {
            const res = await fetch('index.php?action=api_agregar_subtarea', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                window.location.reload();
            } else {
                alert('No se pudo agregar la subtarea.');
                if (btnAgregarSubtarea) {
                    btnAgregarSubtarea.disabled = false;
                    btnAgregarSubtarea.textContent = 'Añadir';
                }
            }
        } catch (error) {
            console.error('Error al agregar subtarea:', error);
            if (btnAgregarSubtarea) {
                btnAgregarSubtarea.disabled = false;
                btnAgregarSubtarea.textContent = 'Añadir';
            }
        }
    }

    if (inputSubtarea) {
        inputSubtarea.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && inputSubtarea.value.trim() !== '') {
                e.preventDefault();
                crearSubtarea();
            }
        });
    }

    if (btnAgregarSubtarea) {
        btnAgregarSubtarea.addEventListener('click', (e) => {
            e.preventDefault();
            crearSubtarea();
        });
    }

    // 2. Marcar/Desmarcar Subtarea y Asignar Responsable de Subtarea
    document.body.addEventListener('change', async (e) => {
        // 2a. Checkbox de estado de subtarea
        if (e.target.classList.contains('subtarea-check')) {
            const idSubtarea = e.target.getAttribute('data-id');
            const nuevoEstado = e.target.checked ? 'terminado' : 'pendiente';

            if (!idSubtarea) {
                alert('Refresca la página primero para sincronizar la tarea con la base de datos.');
                e.target.checked = !e.target.checked;
                return;
            }

            const formData = new FormData();
            formData.append('id_subtarea', idSubtarea);
            formData.append('estado', nuevoEstado);

            try {
                const res = await fetch('index.php?action=api_marcar_subtarea', { method: 'POST', formData, body: formData });
                const data = await res.json();

                if (data.success) {
                    const label = e.target.nextElementSibling.querySelector('label');
                    if (nuevoEstado === 'terminado') {
                        label.classList.add('line-through', 'text-slate-400');
                    } else {
                        label.classList.remove('line-through', 'text-slate-400');
                    }
                } else {
                    alert('Hubo un error al guardar en la base de datos.');
                    e.target.checked = !e.target.checked;
                }
            } catch (error) {
                console.error("Error de conexión: ", error);
                e.target.checked = !e.target.checked;
            }
        }

        // 2b. Selector de responsable de subtarea
        if (e.target.classList.contains('subtarea-responsable')) {
            const selectEl = e.target;
            const idSubtarea = selectEl.getAttribute('data-subtarea');
            const idUsuario = selectEl.value;

            const formData = new FormData();
            formData.append('id_subtarea', idSubtarea);
            formData.append('id_usuario', idUsuario);

            selectEl.disabled = true;
            try {
                const res = await fetch('index.php?action=api_asignar_subtarea', { method: 'POST', body: formData });
                const data = await res.json();
                selectEl.disabled = false;

                if (data.success) {
                    selectEl.classList.add('border-emerald-500', 'bg-emerald-50');
                    setTimeout(() => {
                        selectEl.classList.remove('border-emerald-500', 'bg-emerald-50');
                    }, 900);
                } else {
                    alert('Error al asignar responsable a la subtarea.');
                }
            } catch (error) {
                console.error('Error al asignar responsable de subtarea:', error);
                selectEl.disabled = false;
                alert('Error de conexión al asignar responsable.');
            }
        }
    });

    // 3. Añadir Comentario
    const btnComentar = document.getElementById('btnComentar');
    const txtComentario = document.getElementById('txtComentario');
    if (btnComentar && txtComentario) {
        btnComentar.addEventListener('click', async (e) => {
            e.preventDefault();
            const msg = txtComentario.value.trim();
            if (msg === '') return;

            const idTicket = btnComentar.getAttribute('data-ticket');
            const formData = new FormData();
            formData.append('id_requerimiento', idTicket);
            formData.append('mensaje', msg);

            btnComentar.disabled = true;
            btnComentar.textContent = 'Enviando...';

            const res = await fetch('index.php?action=api_agregar_comentario', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                window.location.reload();
            } else {
                btnComentar.disabled = false;
                btnComentar.textContent = 'Publicar';
            }
        });
    }

    // 4. Actualizar Estado General del Ticket
    const btnActualizarEstado = document.getElementById('btnActualizarEstado');
    if (btnActualizarEstado) {
        btnActualizarEstado.addEventListener('click', async (e) => {
            e.preventDefault();
            const idTicket = btnActualizarEstado.getAttribute('data-ticket');
            const estado = document.getElementById('selEstado').value;
            const prioridad = document.getElementById('selPrioridad').value;
            const inputFechaEntrega = document.getElementById('inputFechaEntrega');

            const formData = new FormData();
            formData.append('id_requerimiento', idTicket);
            formData.append('estado', estado);
            formData.append('prioridad', prioridad);
            if (inputFechaEntrega) {
                formData.append('fecha_entrega', inputFechaEntrega.value);
            }

            btnActualizarEstado.textContent = 'Guardando...';

            const res = await fetch('index.php?action=api_actualizar_estado', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                window.location.reload();
            } else {
                btnActualizarEstado.textContent = 'Guardar Cambios';
                alert('Error al guardar cambios');
            }
        });
    }

    // 5. Asignar Responsable General del Ticket
    const selResponsable = document.getElementById('selResponsable');
    if (selResponsable) {
        selResponsable.addEventListener('change', async (e) => {
            const idUsuario = e.target.value;
            if (!idUsuario) return;

            const idTicket = selResponsable.getAttribute('data-ticket');

            const formData = new FormData();
            formData.append('id_requerimiento', idTicket);
            formData.append('id_usuario', idUsuario);

            const res = await fetch('index.php?action=api_asignar_responsable', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                window.location.reload();
            } else {
                alert('Error al asignar responsable');
            }
        });
    }

    // Helpers SweetAlert2 para alertas y confirmaciones (con fallback nativo)
    function mostrarAlerta(titulo, texto, icono = 'warning') {
        if (typeof Swal === 'undefined') {
            alert(texto);
            return Promise.resolve();
        }
        return Swal.fire({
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

    async function confirmarAccion(titulo, texto, confirmText = 'Sí, eliminar') {
        if (typeof Swal === 'undefined') {
            return confirm(texto);
        }
        const result = await Swal.fire({
            title: titulo,
            text: texto,
            icon: 'warning',
            width: '24rem',
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            buttonsStyling: false,
            heightAuto: false,
            customClass: {
                popup: 'rounded-2xl shadow-2xl border border-slate-100 bg-white p-4',
                title: 'text-lg font-black text-slate-800 mt-2',
                htmlContainer: 'text-sm text-slate-500 mt-2',
                icon: 'text-rose-500 border-rose-500 scale-75 mt-2',
                actions: 'mt-6 w-full flex justify-center gap-3',
                confirmButton: 'bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-sm font-bold px-5 py-2.5 transition-colors shadow-sm',
                cancelButton: 'bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-bold px-5 py-2.5 transition-colors border border-slate-200'
            }
        });
        return !!result.isConfirmed;
    }

    // 6. Editar Título y Descripción del Ticket (solo técnicos)
    const btnEditarTicket = document.getElementById('btnEditarTicket');
    const ticketContenidoLectura = document.getElementById('ticketContenidoLectura');
    const formEditarTicket = document.getElementById('formEditarTicket');
    const inputEditarTitulo = document.getElementById('inputEditarTitulo');
    const inputEditarDescripcion = document.getElementById('inputEditarDescripcion');
    const btnCancelarEditarTicket = document.getElementById('btnCancelarEditarTicket');
    const btnGuardarEditarTicket = document.getElementById('btnGuardarEditarTicket');
    const errorEditarTicket = document.getElementById('errorEditarTicket');
    const ticketTituloTexto = document.getElementById('ticketTituloTexto');
    const ticketDescripcionTexto = document.getElementById('ticketDescripcionTexto');

    function mostrarErrorTicket(msg) {
        if (!errorEditarTicket) return;
        if (msg) {
            errorEditarTicket.textContent = msg;
            errorEditarTicket.classList.remove('hidden');
        } else {
            errorEditarTicket.textContent = '';
            errorEditarTicket.classList.add('hidden');
        }
    }

    if (btnEditarTicket && formEditarTicket && ticketContenidoLectura) {
        btnEditarTicket.addEventListener('click', () => {
            if (inputEditarTitulo && ticketTituloTexto) {
                inputEditarTitulo.value = ticketTituloTexto.textContent.trim();
            }
            if (inputEditarDescripcion && ticketDescripcionTexto) {
                inputEditarDescripcion.value = ticketDescripcionTexto.textContent;
            }
            mostrarErrorTicket('');
            ticketContenidoLectura.classList.add('hidden');
            formEditarTicket.classList.remove('hidden');
            btnEditarTicket.classList.remove('inline-flex');
            btnEditarTicket.classList.add('hidden');
            if (inputEditarTitulo) inputEditarTitulo.focus();
        });
    }

    if (btnCancelarEditarTicket && formEditarTicket && ticketContenidoLectura) {
        btnCancelarEditarTicket.addEventListener('click', () => {
            mostrarErrorTicket('');
            formEditarTicket.classList.add('hidden');
            ticketContenidoLectura.classList.remove('hidden');
            if (btnEditarTicket) {
                btnEditarTicket.classList.remove('hidden');
                btnEditarTicket.classList.add('inline-flex');
            }
        });
    }

    if (btnGuardarEditarTicket && formEditarTicket) {
        btnGuardarEditarTicket.addEventListener('click', async () => {
            const idTicket = formEditarTicket.getAttribute('data-ticket');
            const titulo = inputEditarTitulo ? inputEditarTitulo.value.trim() : '';
            const descripcion = inputEditarDescripcion ? inputEditarDescripcion.value.trim() : '';

            if (!titulo || !descripcion) {
                mostrarErrorTicket('El título y la descripción no pueden estar vacíos.');
                return;
            }

            mostrarErrorTicket('');
            btnGuardarEditarTicket.disabled = true;
            btnGuardarEditarTicket.textContent = 'Guardando...';

            const formData = new FormData();
            formData.append('id_requerimiento', idTicket);
            formData.append('titulo', titulo);
            formData.append('descripcion_tecnica', descripcion);

            try {
                const res = await fetch('index.php?action=api_editar_ticket', { method: 'POST', body: formData });
                const data = await res.json();

                if (data.success) {
                    if (ticketTituloTexto) ticketTituloTexto.textContent = data.titulo;
                    if (ticketDescripcionTexto) ticketDescripcionTexto.textContent = data.descripcion_tecnica;
                    formEditarTicket.classList.add('hidden');
                    ticketContenidoLectura.classList.remove('hidden');
                    if (btnEditarTicket) {
                        btnEditarTicket.classList.remove('hidden');
                        btnEditarTicket.classList.add('inline-flex');
                    }
                } else {
                    mostrarErrorTicket(data.message || 'No se pudo actualizar el ticket.');
                }
            } catch (err) {
                console.error('Error al editar ticket:', err);
                mostrarErrorTicket('Error de conexión al guardar cambios.');
            } finally {
                btnGuardarEditarTicket.disabled = false;
                btnGuardarEditarTicket.textContent = 'Guardar cambios';
            }
        });
    }

    // 7. Editar y Eliminar Subtareas (solo técnicos)
    const listaSubtareas = document.getElementById('lista-subtareas');

    function abrirEdicionSubtarea(row) {
        const label = row.querySelector('.subtarea-label');
        const box = row.querySelector('.subtarea-edit-box');
        const input = row.querySelector('.subtarea-edit-input');
        if (!label || !box || !input) return;
        input.value = label.textContent.trim();
        label.classList.add('hidden');
        box.classList.remove('hidden');
        box.classList.add('flex');
        input.focus();
        input.select();
    }

    function cerrarEdicionSubtarea(row) {
        const label = row.querySelector('.subtarea-label');
        const box = row.querySelector('.subtarea-edit-box');
        if (!label || !box) return;
        box.classList.add('hidden');
        box.classList.remove('flex');
        label.classList.remove('hidden');
    }

    async function guardarEdicionSubtarea(row, btnGuardar) {
        const idSubtarea = btnGuardar.getAttribute('data-subtarea');
        const input = row.querySelector('.subtarea-edit-input');
        const label = row.querySelector('.subtarea-label');
        if (!input || !label) return;

        const desc = input.value.trim();
        if (!desc) {
            await mostrarAlerta('Campo obligatorio', 'La descripción de la subtarea no puede estar vacía.', 'warning');
            input.focus();
            return;
        }

        btnGuardar.disabled = true;
        btnGuardar.textContent = '...';

        const formData = new FormData();
        formData.append('id_subtarea', idSubtarea);
        formData.append('descripcion', desc);

        try {
            const res = await fetch('index.php?action=api_editar_subtarea', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                label.textContent = data.descripcion;
                cerrarEdicionSubtarea(row);
            } else {
                await mostrarAlerta('Error', data.message || 'No se pudo actualizar la subtarea.', 'error');
            }
        } catch (err) {
            console.error('Error al editar subtarea:', err);
            await mostrarAlerta('Error', 'Error de conexión al actualizar la subtarea.', 'error');
        } finally {
            btnGuardar.disabled = false;
            btnGuardar.textContent = 'Guardar';
        }
    }

    if (listaSubtareas) {
        listaSubtareas.addEventListener('click', async (e) => {
            const btnEditar = e.target.closest('.btn-editar-subtarea');
            if (btnEditar) {
                const row = btnEditar.closest('[data-subtarea-row]');
                if (row) abrirEdicionSubtarea(row);
                return;
            }

            const btnCancelar = e.target.closest('.btn-cancelar-subtarea');
            if (btnCancelar) {
                const row = btnCancelar.closest('[data-subtarea-row]');
                if (row) cerrarEdicionSubtarea(row);
                return;
            }

            const btnGuardar = e.target.closest('.btn-guardar-subtarea');
            if (btnGuardar) {
                const row = btnGuardar.closest('[data-subtarea-row]');
                if (row) await guardarEdicionSubtarea(row, btnGuardar);
                return;
            }

            const btnEliminar = e.target.closest('.btn-eliminar-subtarea');
            if (btnEliminar) {
                const row = btnEliminar.closest('[data-subtarea-row]');
                const idSubtarea = btnEliminar.getAttribute('data-subtarea');
                if (!row || !idSubtarea) return;

                if (!(await confirmarAccion('¿Eliminar subtarea?', 'Esta acción no se puede deshacer.'))) return;

                btnEliminar.disabled = true;
                const formData = new FormData();
                formData.append('id_subtarea', idSubtarea);

                try {
                    const res = await fetch('index.php?action=api_eliminar_subtarea', { method: 'POST', body: formData });
                    const data = await res.json();

                    if (data.success) {
                        row.remove();
                        if (listaSubtareas.querySelectorAll('[data-subtarea-row]').length === 0) {
                            listaSubtareas.innerHTML = '<p class="text-xs text-slate-500 italic">No hay subtareas registradas.</p>';
                        }
                    } else {
                        await mostrarAlerta('Error', data.message || 'No se pudo eliminar la subtarea.', 'error');
                        btnEliminar.disabled = false;
                    }
                } catch (err) {
                    console.error('Error al eliminar subtarea:', err);
                    await mostrarAlerta('Error', 'Error de conexión al eliminar la subtarea.', 'error');
                    btnEliminar.disabled = false;
                }
            }
        });

        listaSubtareas.addEventListener('keydown', (e) => {
            if (!e.target.classList.contains('subtarea-edit-input')) return;
            const row = e.target.closest('[data-subtarea-row]');
            if (!row) return;

            if (e.key === 'Enter') {
                e.preventDefault();
                const btnGuardar = row.querySelector('.btn-guardar-subtarea');
                if (btnGuardar) btnGuardar.click();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                cerrarEdicionSubtarea(row);
            }
        });
    }

    // 8. Agregar, Cambiar y Borrar Evidencias (solo técnicos)
    const EVIDENCIA_MAX_BYTES = 5 * 1024 * 1024;
    const EVIDENCIA_MIMES_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp'];
    const EVIDENCIA_EXT_PERMITIDAS = /\.(jpe?g|png|webp)$/i;

    function esFormatoImagenValido(file) {
        const mimeOk = file.type ? EVIDENCIA_MIMES_PERMITIDOS.includes(file.type.toLowerCase()) : true;
        const extOk = EVIDENCIA_EXT_PERMITIDAS.test(file.name || '');
        return mimeOk && extOk;
    }

    const btnAgregarEvidencia = document.getElementById('btnAgregarEvidencia');
    const inputAgregarEvidencia = document.getElementById('inputAgregarEvidencia');
    const inputReemplazarEvidencia = document.getElementById('inputReemplazarEvidencia');
    let reemplazoTarget = null;

    if (btnAgregarEvidencia && inputAgregarEvidencia) {
        btnAgregarEvidencia.addEventListener('click', () => {
            if (!btnAgregarEvidencia.disabled) {
                inputAgregarEvidencia.value = '';
                inputAgregarEvidencia.click();
            }
        });

        inputAgregarEvidencia.addEventListener('change', async () => {
            const files = Array.from(inputAgregarEvidencia.files || []);
            if (files.length === 0) return;

            const idTicket = inputAgregarEvidencia.getAttribute('data-ticket');
            const existentes = parseInt(inputAgregarEvidencia.getAttribute('data-existentes') || '0', 10);
            const disponibles = Math.max(0, 3 - existentes);

            if (files.length > disponibles) {
                await mostrarAlerta('Límite de imágenes', `Solo puedes agregar ${disponibles} imagen(es) más (máximo 3 por ticket).`, 'warning');
                inputAgregarEvidencia.value = '';
                return;
            }

            for (const file of files) {
                if (!esFormatoImagenValido(file)) {
                    await mostrarAlerta('Formato no permitido', `El archivo "${file.name}" no es válido. Solo se aceptan imágenes PNG, JPG o WebP.`, 'error');
                    inputAgregarEvidencia.value = '';
                    return;
                }
                if (file.size > EVIDENCIA_MAX_BYTES) {
                    await mostrarAlerta('Imagen demasiado pesada', `La imagen "${file.name}" supera el límite de 5 MB.`, 'warning');
                    inputAgregarEvidencia.value = '';
                    return;
                }
            }

            const formData = new FormData();
            formData.append('id_requerimiento', idTicket);
            files.forEach((file) => formData.append('evidencias[]', file));

            const textoOriginal = btnAgregarEvidencia.innerHTML;
            btnAgregarEvidencia.disabled = true;
            btnAgregarEvidencia.textContent = 'Subiendo...';

            try {
                const res = await fetch('index.php?action=api_agregar_evidencia', { method: 'POST', body: formData });
                const data = await res.json();

                if (data.success) {
                    if (data.omitidas > 0 && data.message) {
                        await mostrarAlerta('Aviso', data.message, 'info');
                    }
                    window.location.reload();
                } else {
                    await mostrarAlerta('Error', data.message || 'No se pudieron subir las imágenes.', 'error');
                    btnAgregarEvidencia.disabled = false;
                    btnAgregarEvidencia.innerHTML = textoOriginal;
                    inputAgregarEvidencia.value = '';
                }
            } catch (err) {
                console.error('Error al subir evidencias:', err);
                await mostrarAlerta('Error', 'Error de conexión al subir las imágenes.', 'error');
                btnAgregarEvidencia.disabled = false;
                btnAgregarEvidencia.innerHTML = textoOriginal;
                inputAgregarEvidencia.value = '';
            }
        });
    }

    if (inputReemplazarEvidencia) {
        inputReemplazarEvidencia.addEventListener('change', async () => {
            const file = inputReemplazarEvidencia.files && inputReemplazarEvidencia.files[0];
            if (!file || !reemplazoTarget) return;

            if (!esFormatoImagenValido(file)) {
                await mostrarAlerta('Formato no permitido', `El archivo "${file.name}" no es válido. Solo se aceptan imágenes PNG, JPG o WebP.`, 'error');
                inputReemplazarEvidencia.value = '';
                reemplazoTarget = null;
                return;
            }

            if (file.size > EVIDENCIA_MAX_BYTES) {
                await mostrarAlerta('Imagen demasiado pesada', `La imagen "${file.name}" supera el límite de 5 MB.`, 'warning');
                inputReemplazarEvidencia.value = '';
                reemplazoTarget = null;
                return;
            }

            const formData = new FormData();
            formData.append('id_requerimiento', reemplazoTarget.idTicket);
            formData.append('archivo', reemplazoTarget.archivo);
            formData.append('evidencia', file);

            try {
                const res = await fetch('index.php?action=api_reemplazar_evidencia', { method: 'POST', body: formData });
                const data = await res.json();

                if (data.success) {
                    window.location.reload();
                } else {
                    await mostrarAlerta('Error', data.message || 'No se pudo reemplazar la imagen.', 'error');
                }
            } catch (err) {
                console.error('Error al reemplazar evidencia:', err);
                await mostrarAlerta('Error', 'Error de conexión al reemplazar la imagen.', 'error');
            } finally {
                inputReemplazarEvidencia.value = '';
                reemplazoTarget = null;
            }
        });
    }

    document.body.addEventListener('click', async (e) => {
        const btnCambiar = e.target.closest('.btn-cambiar-evidencia');
        if (btnCambiar && inputReemplazarEvidencia) {
            reemplazoTarget = {
                idTicket: btnCambiar.getAttribute('data-ticket'),
                archivo: btnCambiar.getAttribute('data-archivo'),
            };
            inputReemplazarEvidencia.value = '';
            inputReemplazarEvidencia.click();
            return;
        }

        const btnEliminarEv = e.target.closest('.btn-eliminar-evidencia');
        if (btnEliminarEv) {
            const idTicket = btnEliminarEv.getAttribute('data-ticket');
            const archivo = btnEliminarEv.getAttribute('data-archivo');
            if (!idTicket || !archivo) return;

            if (!(await confirmarAccion('¿Eliminar imagen?', 'Se borrará esta evidencia del ticket.'))) return;

            btnEliminarEv.disabled = true;
            const formData = new FormData();
            formData.append('id_requerimiento', idTicket);
            formData.append('archivo', archivo);

            try {
                const res = await fetch('index.php?action=api_eliminar_evidencia', { method: 'POST', body: formData });
                const data = await res.json();

                if (data.success) {
                    window.location.reload();
                } else {
                    await mostrarAlerta('Error', data.message || 'No se pudo eliminar la imagen.', 'error');
                    btnEliminarEv.disabled = false;
                }
            } catch (err) {
                console.error('Error al eliminar evidencia:', err);
                await mostrarAlerta('Error', 'Error de conexión al eliminar la imagen.', 'error');
                btnEliminarEv.disabled = false;
            }
        }
    });
});
