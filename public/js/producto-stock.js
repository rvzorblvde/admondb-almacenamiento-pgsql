document.addEventListener('DOMContentLoaded', function () {

    // Elementos del formulario
    const idProducto = document.getElementById('id_producto');
    const nombreProducto = document.getElementById('nombre_producto');
    const stock = document.getElementById('stock');

    const btnCancelar = document.getElementById('btn-cancelar');
    const formulario = document.getElementById('form-producto-stock');

    const filas = document.querySelectorAll(
        '#tabla-productos-stock tbody tr'
    );

    // Seleccionar un producto de la tabla
    function seleccionarProducto(fila) {

        idProducto.value = fila.dataset.id;
        nombreProducto.value = fila.dataset.nombre;
        stock.value = fila.dataset.stock;

        filas.forEach(function (otraFila) {
            otraFila.classList.remove('fila-seleccionada');
        });

        fila.classList.add('fila-seleccionada');
    }

    // Eventos de selección
    filas.forEach(function (fila) {

        fila.addEventListener('click', function () {
            seleccionarProducto(fila);
        });

        fila.addEventListener('keydown', function (evento) {
            if (evento.key === 'Enter') {
                seleccionarProducto(fila);
            }
        });
    });

    // Validar que exista un producto seleccionado
    formulario.addEventListener('submit', function (evento) {

        if (idProducto.value === '') {
            evento.preventDefault();
            alert('Seleccione un producto para modificar su stock.');
        }
    });

    // Cancelar selección
    btnCancelar.addEventListener('click', function () {

        idProducto.value = '';
        nombreProducto.value = '';
        stock.value = '';

        filas.forEach(function (fila) {
            fila.classList.remove('fila-seleccionada');
        });
    });

});
