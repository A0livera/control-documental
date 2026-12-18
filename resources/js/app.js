// Mejoras de las pantallas de trabajo. Sin JavaScript, todo sigue funcionando.

// La lista se actualiza mientras se escribe, sin recargar la página.
const buscador = document.querySelector('[data-buscador]');

if (buscador) {
    let espera;
    let peticion;

    const buscar = async () => {
        clearTimeout(espera);
        peticion?.abort();
        peticion = new AbortController();

        const url = new URL(buscador.action);
        url.search = new URLSearchParams([...new FormData(buscador)].filter(([, valor]) => valor !== ''));

        try {
            const respuesta = await fetch(url, { signal: peticion.signal });
            const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const nuevos = respuesta.ok && pagina.querySelector('#resultados');

            // Sin resultados en la respuesta, la sesión terminó o hubo un error.
            if (!nuevos) {
                location.href = url;
                return;
            }

            document.querySelector('#lista').replaceWith(nuevos.querySelector('#lista'));
            document.querySelector('#total').textContent = nuevos.querySelector('#total').textContent;
            history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') location.href = url;
        }
    };

    buscador.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(buscar, 250);
    });
    buscador.addEventListener('submit', (evento) => {
        evento.preventDefault();
        buscar();
    });
}

// Zona para soltar archivos: muestra el elegido y avisa si pesa demasiado.
document.querySelectorAll('[data-zona]').forEach((zona) => {
    const campo = zona.querySelector('input');
    const texto = zona.querySelector('[data-elegido]');
    const inicial = texto.textContent;

    const mostrar = () => {
        const archivo = campo.files[0];
        const excedido = archivo && archivo.size > Number(zona.dataset.maximo) * 1024;

        campo.setCustomValidity(excedido ? 'El archivo pesa demasiado.' : '');
        texto.textContent = !archivo
            ? inicial
            : `${archivo.name} (${(archivo.size / 1048576).toLocaleString('es', { maximumFractionDigits: 2 })} MB)${excedido ? '. Pesa demasiado, elige otro.' : ''}`;
        texto.classList.toggle('text-red-700', Boolean(excedido));
    };

    campo.addEventListener('change', mostrar);
    ['dragenter', 'dragover'].forEach((tipo) => zona.addEventListener(tipo, () => zona.classList.add('encima')));
    ['dragleave', 'drop'].forEach((tipo) => zona.addEventListener(tipo, () => zona.classList.remove('encima')));
    mostrar();
});

// La hoja de muestra se va llenando con lo que se escribe en el formulario.
document.querySelectorAll('[data-refleja]').forEach((destino) => {
    const campo = document.getElementById(destino.dataset.refleja);
    const inicial = destino.textContent;

    const copiar = () => {
        const valor = campo.selectedOptions ? campo.selectedOptions[0].dataset.codigo : campo.value.trim();
        destino.textContent = valor || inicial;
    };

    campo.addEventListener('input', copiar);
    copiar();
});

// Cuentas de la demostración: un toque rellena el acceso.
document.querySelectorAll('[data-cuenta]').forEach((boton) => {
    boton.addEventListener('click', () => {
        document.getElementById('email').value = boton.dataset.cuenta;
        document.getElementById('password').value = 'password';
        document.getElementById('entrar').focus();
    });
});

// Fondo del acceso: la luz sigue el puntero.
const archivador = document.querySelector('[data-archivador]');

if (archivador) {
    addEventListener('pointermove', (evento) => {
        archivador.style.setProperty('--x', `${evento.clientX}px`);
        archivador.style.setProperty('--y', `${evento.clientY}px`);
    });
}

// Mesa de quien redacta: soltar un borrador en «En revisión» lo envía.
const destino = document.querySelector('[data-destino]');
const borradores = document.querySelectorAll('[data-arrastrable]');
let arrastrado = null;

borradores.forEach((papel) => {
    papel.draggable = true;
    papel.addEventListener('dragstart', (evento) => {
        arrastrado = papel;
        evento.dataTransfer.effectAllowed = 'move';
        evento.dataTransfer.setData('text/plain', '');
        papel.classList.add('arrastrando');
        destino.classList.add('disponible');
    });
    papel.addEventListener('dragend', () => {
        arrastrado = null;
        papel.classList.remove('arrastrando');
        destino.classList.remove('disponible', 'encima');
    });
});

if (destino) {
    destino.addEventListener('dragover', (evento) => {
        if (!arrastrado) return;
        evento.preventDefault();
        destino.classList.add('encima');
    });
    destino.addEventListener('dragleave', (evento) => {
        if (!destino.contains(evento.relatedTarget)) destino.classList.remove('encima');
    });
    destino.addEventListener('drop', (evento) => {
        if (!arrastrado) return;
        evento.preventDefault();
        const papel = arrastrado;
        destino.querySelector('ul').prepend(papel);
        papel.querySelector('form').requestSubmit();
    });
}

// Bandeja de quien aprueba: el sello cae sobre la hoja y después se envía.
document.querySelector('[data-sella]')?.addEventListener('submit', (evento) => {
    const formulario = evento.currentTarget;
    const hoja = document.querySelector('.bandeja .hoja:last-child');
    const sello = hoja.querySelector('.sello');

    evento.preventDefault();
    formulario.querySelector('button').disabled = true;
    sello.textContent = 'Vigente';
    sello.dataset.tono = 'rojo';
    sello.classList.add('sello-cae');
    setTimeout(() => hoja.classList.add('archivada'), 750);
    setTimeout(() => formulario.submit(), 1150);
});
