(function () {
    'use strict';

    // Selector de entregas: al elegir una se recarga la página con sus productos
    const formSeleccion = document.getElementById('form-seleccion');
    if (formSeleccion) {
        formSeleccion.elements['id_entrega'].addEventListener('change', function () {
            formSeleccion.submit();
        });
    }

    // El formulario solo existe si hay una entrega seleccionada y está pendiente
    const form = document.getElementById('form-detalle');
    if (!form) return;

    const campoOriginal = form.elements['id_producto_original'];
    const campoProducto = form.elements['id_producto'];
    const campoCantidad = form.elements['cantidad_entregada'];
    const campoEstado = form.elements['estado_producto'];

    const titulo = document.getElementById('titulo-formulario');
    const contenedorEstado = document.getElementById('contenedor-estado');
    const textoStock = document.getElementById('stock-disponible');
    const btnGuardar = document.getElementById('btn-guardar');
    const btnEliminar = document.getElementById('btn-eliminar');
    const btnCancelar = document.getElementById('btn-cancelar');

    const filas = document.querySelectorAll('#tabla-detalles tbody tr[data-id]');

    // Stock disponible del producto elegido. Si es el mismo producto del renglón
    // en edición, su cantidad actual regresa al stock antes de descontar la nueva.
    function actualizarStock() {
        const opcion = campoProducto.selectedOptions[0];

        if (!opcion || opcion.value === '') {
            textoStock.textContent = '';
            campoCantidad.removeAttribute('max');
            return;
        }

        let disponible = parseInt(opcion.dataset.stock, 10) || 0;

        if (campoOriginal.value !== '' && campoOriginal.value === opcion.value) {
            const fila = document.querySelector('#tabla-detalles tbody tr[data-id="' + campoOriginal.value + '"]');
            if (fila) disponible += parseInt(fila.dataset.cantidad, 10) || 0;
        }

        textoStock.textContent = 'Stock disponible: ' + disponible;
        campoCantidad.max = disponible;
    }

    // Cambiar entre el modo de registro y modificación.
    function actualizarModo() {
        const esEdicion = campoOriginal.value !== '';

        titulo.textContent = esEdicion ? 'Editar producto' : 'Agregar producto';
        btnGuardar.textContent = esEdicion ? 'Guardar cambios' : 'Registrar';

        btnEliminar.hidden = !esEdicion;
        btnCancelar.hidden = !esEdicion;

        contenedorEstado.hidden = !esEdicion;
        campoEstado.disabled = !esEdicion;

        filas.forEach(function (fila) {
            fila.classList.toggle('fila-seleccionada', esEdicion && fila.dataset.id === campoOriginal.value);
        });

        actualizarStock();
    }

    // Eliminar mensajes de validación anteriores.
    function limpiarErrores() {
        document.querySelectorAll('.panel-formulario .texto-error, .panel-formulario .mensaje-error')
            .forEach(function (el) { el.remove(); });
    }

    // Colocar en el formulario los datos del renglón seleccionado.
    function cargarFila(fila) {
        campoOriginal.value = fila.dataset.id;
        campoProducto.value = fila.dataset.id;
        campoCantidad.value = fila.dataset.cantidad;
        campoEstado.value = fila.dataset.estado;

        limpiarErrores();
        actualizarModo();
        campoProducto.focus();
    }

    // Regresar al formulario para agregar un producto nuevo.
    function limpiarFormulario() {
        campoOriginal.value = '';
        campoProducto.value = '';
        campoCantidad.value = '1';
        campoEstado.value = 'Pendiente';

        limpiarErrores();
        actualizarModo();
        campoProducto.focus();
    }

    // Seleccionar o deseleccionar una fila.
    function seleccionarFila(fila) {
        if (campoOriginal.value === fila.dataset.id)
            limpiarFormulario();
        else
            cargarFila(fila);
    }

    // Activar selección con clic o teclado.
    filas.forEach(function (fila) {
        fila.addEventListener('click', function () { seleccionarFila(fila); });

        fila.addEventListener('keydown', function (evento) {
            if (evento.key === 'Enter' || evento.key === ' ') {
                evento.preventDefault();
                seleccionarFila(fila);
            }
        });
    });

    campoProducto.addEventListener('change', actualizarStock);

    // Cancelar la edición sin guardar.
    btnCancelar.addEventListener('click', limpiarFormulario);

    // Solicitar confirmación antes de eliminar.
    btnEliminar.addEventListener('click', function (evento) {
        if (campoOriginal.value === '') {
            evento.preventDefault();
            return;
        }

        if (!window.confirm('¿Quitar este producto de la entrega? Su cantidad regresará al stock.'))
            evento.preventDefault();
    });

    actualizarModo();
})();
