document.addEventListener('DOMContentLoaded', () => {
    const tipoVehiculo = document.getElementById('tipo_vehiculo');
    const mismoConductor = document.getElementById('mismo_conductor');
    const wrapPropTurno = document.getElementById('wrap_prop_turno');
    const contenedor = document.getElementById('contenedor-conductores');
    const btnAgregar = document.getElementById('btn-agregar-conductor');
    const template = document.getElementById('tpl-conductor');
    let contador = 0;

    function actualizarVisibilidadTurnos() {
        const esPublico = tipoVehiculo.value === 'publico';
        document.querySelectorAll('.solo-publico').forEach((el) => {
            el.style.display = esPublico ? 'flex' : 'none';
            if (!esPublico) {
                const chk = el.querySelector('input[type="checkbox"]');
                if (chk) chk.checked = false;
            }
        });
        wrapPropTurno.style.display = (esPublico && mismoConductor.checked) ? 'flex' : 'none';
        if (!mismoConductor.checked) {
            const chkProp = wrapPropTurno.querySelector('input[type="checkbox"]');
            if (chkProp) chkProp.checked = false;
        }
    }

    function agregarBloqueConductor() {
        const clone = template.content.cloneNode(true);
        const box = clone.querySelector('.conductor-box');
        const idx = contador++;

        box.querySelectorAll('[data-name]').forEach((input) => {
            const campo = input.getAttribute('data-name');
            input.name = `conductores[${idx}][${campo}]`;
        });

        box.querySelector('.btn-remove').addEventListener('click', () => {
            box.remove();
        });

        contenedor.appendChild(box);
        actualizarVisibilidadTurnos();
    }

    // Garantizar en UI que solo 1 checkbox "En turno activo" quede marcado
    document.addEventListener('change', (e) => {
        if (e.target.classList.contains('chk-turno-unico') && e.target.checked) {
            document.querySelectorAll('.chk-turno-unico').forEach((chk) => {
                if (chk !== e.target) chk.checked = false;
            });
        }
    });

    mismoConductor.addEventListener('change', () => {
        if (!mismoConductor.checked && contenedor.children.length === 0) {
            agregarBloqueConductor();
        }
        actualizarVisibilidadTurnos();
    });

    tipoVehiculo.addEventListener('change', actualizarVisibilidadTurnos);
    btnAgregar.addEventListener('click', agregarBloqueConductor);

    // Iniciar con un bloque de conductor visible porque por defecto "mismo propietario" está desmarcado
    agregarBloqueConductor();
});
