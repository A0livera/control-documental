// Portada: un documento de muestra que el visitante lleva de borrador a vigente.

const demo = document.querySelector('#demo');
const pila = demo.querySelector('.pila');
const delante = demo.querySelector('.hoja-delante');
const atras = demo.querySelector('.hoja-atras');
const pasos = [...demo.querySelectorAll('.paso')];
const boton = demo.querySelector('[data-avanzar]');
const explicacion = demo.querySelector('[data-explicacion]');

const etapas = [
    { sello: 'Borrador', tono: 'gris', boton: 'Enviar a revisión', texto: (v) => `La versión ${v} es un borrador. Mientras tanto, todos siguen usando la ${v - 1}.` },
    { sello: 'En revisión', tono: 'ambar', boton: 'Aprobar', texto: (v) => `Otra persona revisa la versión ${v}. Quien la escribió no puede aprobarla.` },
    { sello: 'Vigente', tono: 'rojo', boton: 'Escribir otra versión', texto: (v) => `La versión ${v} ya es la vigente. La ${v - 1} se guarda como reemplazada.` },
];

let etapa = 0;
let version = 2;

const sellar = (hoja, texto, tono, conGolpe = false) => {
    const sello = hoja.querySelector('.sello');
    sello.textContent = texto;
    sello.dataset.tono = tono;
    sello.classList.remove('sello-cae');
    void sello.offsetWidth; // Permite repetir la animación.
    sello.classList.toggle('sello-cae', conGolpe);
};

const pintar = (conGolpe = false) => {
    delante.querySelector('[data-version]').textContent = version;
    atras.querySelector('[data-version]').textContent = version - 1;
    sellar(delante, etapas[etapa].sello, etapas[etapa].tono, conGolpe);
    sellar(atras, etapa === 2 ? 'Reemplazada' : 'Vigente', etapa === 2 ? 'gris' : 'rojo');

    pasos.forEach((paso, i) => {
        paso.toggleAttribute('data-hecho', i <= etapa);
        i === etapa ? paso.setAttribute('aria-current', 'step') : paso.removeAttribute('aria-current');
    });

    boton.textContent = etapas[etapa].boton;
    explicacion.textContent = etapas[etapa].texto(version);
};

boton.addEventListener('click', () => {
    if (etapa < 2) {
        etapa += 1;
        pintar(true);
        return;
    }

    // La hoja aprobada pasa atrás y entra un borrador nuevo.
    etapa = 0;
    version += 1;
    pila.classList.add('cambia');
    pintar();
    setTimeout(() => pila.classList.remove('cambia'), 120);
});

// Las hojas se inclinan un poco hacia el puntero.
if (matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches) {
    const escena = demo.querySelector('.escena');
    escena.addEventListener('pointermove', (e) => {
        const r = escena.getBoundingClientRect();
        pila.style.setProperty('--ry', `${((e.clientX - r.left) / r.width - 0.5) * 16}deg`);
        pila.style.setProperty('--rx', `${((e.clientY - r.top) / r.height - 0.5) * -12}deg`);
    });
    escena.addEventListener('pointerleave', () => {
        pila.style.setProperty('--ry', '0deg');
        pila.style.setProperty('--rx', '0deg');
    });
}

// «¿Cuál es el bueno?»: cualquier respuesta lleva a la lista ordenada.
const nombres = document.querySelector('#nombres');
const respuesta = document.querySelector('#respuesta');

nombres.addEventListener('click', (evento) => {
    const elegido = evento.target.closest('.nombre');
    if (!elegido) return;

    document.querySelector('#elegido').textContent = elegido.textContent.trim();
    nombres.classList.add('ordenado');
    nombres.querySelectorAll('.nombre').forEach((b) => (b.disabled = true));
    document.querySelector('#pista').hidden = true;
    respuesta.hidden = false;
    respuesta.focus();
});

// Cada rol ve una lista distinta.
const roles = [...document.querySelectorAll('[data-rol]')];

const verComo = (rol) => {
    roles.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.rol === rol)));
    document.querySelectorAll('[data-para]').forEach((fila) => {
        fila.hidden = !fila.dataset.para.split(' ').includes(rol);
        fila.classList.toggle('aparece', !fila.hidden);
    });
};

roles.forEach((b) => b.addEventListener('click', () => verComo(b.dataset.rol)));
verComo('lector');
pintar();
