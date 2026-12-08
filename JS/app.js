/* Validación del cliente y conexión con servicios PHP. */
'use strict';

// Muestra mensajes como texto seguro para evitar interpretar etiquetas HTML.
function mostrarAviso(mensaje, tipo = 'info') {
    if (!mensaje) return;
    let aviso = document.querySelector('[data-app-notice]');
    if (!aviso) {
        aviso = document.createElement('p');
        aviso.dataset.appNotice = '';
        aviso.setAttribute('role', 'status');
        aviso.setAttribute('aria-live', 'polite');
        document.querySelector('main')?.prepend(aviso);
    }
    if (aviso) {
        aviso.className = `app-notice app-notice--${tipo}`;
        aviso.textContent = mensaje;
    }
}

// Añade clases de Bootstrap a los campos y botones sin eliminar las propias.
document.querySelectorAll('input:not([type="checkbox"]):not([type="hidden"]), textarea, select').forEach((campo) => campo.classList.add('form-control'));
document.querySelectorAll('.store-button').forEach((boton) => boton.classList.add('btn'));

// Valida formularios y establece una longitud mínima de 12 caracteres para claves.
document.querySelectorAll('form').forEach((formulario) => {
    formulario.addEventListener('submit', (evento) => {
        const clave = formulario.querySelector('input[type="password"]');
        if (clave) clave.setCustomValidity(clave.value.length < 12 ? 'Usa al menos 12 caracteres en la contraseña.' : '');
        if (!formulario.checkValidity()) {
            evento.preventDefault();
            formulario.reportValidity();
        }
    });
});

// Ajusta endpoints si el perfil se está sirviendo desde PHP/account.php.
const rutaPHP = location.pathname.includes('/PHP/') ? './' : '../PHP/';

// Pide un token CSRF al servidor para cada formulario que lo necesite.
const formulariosCSRF = document.querySelectorAll('form[data-csrf]');
if (formulariosCSRF.length) {
    formulariosCSRF.forEach((formulario) => {
        formulario.querySelectorAll('[type="submit"]').forEach((boton) => { boton.disabled = true; });
    });
    fetch(`${rutaPHP}csrf.php`, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then((respuesta) => respuesta.ok ? respuesta.json() : Promise.reject())
        .then(({ token }) => formulariosCSRF.forEach((formulario) => {
            const campo = formulario.querySelector('[name="csrf_token"]');
            if (campo) campo.value = token;
            formulario.querySelectorAll('[type="submit"]').forEach((boton) => { boton.disabled = false; });
        }))
        .catch(() => mostrarAviso('No conecta con PHP. Abre el sitio desde Apache.', 'error'));
}

// Recupera y muestra mensajes temporales guardados por PHP en la sesión.
if (new URLSearchParams(location.search).has('estado')) {
    fetch(`${rutaPHP}flash.php${location.search}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then((respuesta) => respuesta.ok ? respuesta.json() : null)
        .then((datos) => {
            if (datos?.mensaje) mostrarAviso(datos.mensaje, datos.tipo);
            history.replaceState(null, '', location.pathname);
        }).catch(() => {});
}

// Relaciona cada tarjeta estática con el identificador de su producto.
function enlazarDetalleProductos(contenedor) {
    contenedor.querySelectorAll('.catalog-card').forEach((tarjeta, indice) => {
        const id = tarjeta.dataset.productId || String(indice + 1);
        tarjeta.dataset.productId = id;
        tarjeta.querySelectorAll('a.catalog-image, .catalog-bottom a').forEach((enlace) => {
            enlace.href = `product-description.html?id=${encodeURIComponent(id)}`;
        });
    });
}
const catalogoInicial = document.querySelector('.catalog-grid');
if (catalogoInicial) enlazarDetalleProductos(catalogoInicial);

// Sustituye el catálogo estático por datos de MySQL si la API responde.
if (catalogoInicial) {
    fetch(`${rutaPHP}api/products.php`, { headers: { Accept: 'application/json' } })
        .then((respuesta) => respuesta.ok ? respuesta.json() : Promise.reject())
        .then((productos) => {
            if (!Array.isArray(productos) || !productos.length) return;
            const tarjetas = productos.map((producto) => {
                const tarjeta = document.createElement('article');
                tarjeta.className = 'catalog-card';
                tarjeta.dataset.productId = producto.id;
                const enlace = document.createElement('a');
                enlace.className = 'catalog-image';
                enlace.href = `product-description.html?id=${encodeURIComponent(producto.id)}`;
                const imagen = document.createElement('img');
                imagen.src = producto.image_path;
                imagen.alt = producto.name;
                enlace.append(imagen);
                const datos = document.createElement('div');
                datos.className = 'catalog-info';
                const titulo = document.createElement('h2');
                titulo.textContent = producto.name;
                const descripcion = document.createElement('p');
                descripcion.textContent = producto.description;
                const pie = document.createElement('div');
                pie.className = 'catalog-bottom';
                const precio = document.createElement('span');
                precio.textContent = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' }).format(Number(producto.price));
                const detalle = document.createElement('a');
                detalle.className = 'store-button btn';
                detalle.href = enlace.href;
                detalle.textContent = 'Ver detalles';
                const agregar = document.createElement('button');
                agregar.className = 'store-button btn';
                agregar.type = 'button';
                agregar.dataset.addToCart = '';
                agregar.dataset.productId = producto.id;
                agregar.dataset.productName = producto.name;
                agregar.dataset.productPrice = producto.price;
                agregar.dataset.productImage = producto.image_path;
                agregar.textContent = 'Añadir al carrito';
                pie.append(precio, detalle, agregar);
                datos.append(titulo, descripcion, pie);
                tarjeta.append(enlace, datos);
                return tarjeta;
            });
            catalogoInicial.replaceChildren(...tarjetas);
            enlazarDetalleProductos(catalogoInicial);
        })
        .catch(() => {});
}

// Carga los datos del artículo seleccionado en la ficha de producto.
const idDetalle = new URLSearchParams(location.search).get('id');
if (document.body.classList.contains('detail-page') && idDetalle && /^\d+$/.test(idDetalle)) {
    fetch(`${rutaPHP}api/products.php?id=${encodeURIComponent(idDetalle)}`, { headers: { Accept: 'application/json' } })
        .then((respuesta) => respuesta.ok ? respuesta.json() : Promise.reject())
        .then((producto) => {
            const titulo = document.querySelector('.detail-copy h1');
            const descripcion = document.querySelector('.detail-copy .detail-lead');
            const precio = document.querySelector('.detail-price');
            const imagen = document.querySelector('.detail-image img');
            const boton = document.querySelector('.detail-copy [data-add-to-cart]');
            if (titulo) titulo.textContent = producto.name;
            if (descripcion) descripcion.textContent = producto.description;
            if (precio) precio.textContent = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' }).format(Number(producto.price));
            if (imagen) { imagen.src = producto.image_path; imagen.alt = producto.name; }
            if (boton) {
                boton.dataset.productId = producto.id;
                boton.dataset.productName = producto.name;
                boton.dataset.productPrice = producto.price;
                boton.dataset.productImage = producto.image_path;
            }
        }).catch(() => {});
}

// Actualiza el número del carrito en los elementos que tengan el atributo correspondiente.
try {
    const carrito = JSON.parse(localStorage.getItem('coresound-carrito') || '{}');
    const total = Object.values(carrito).reduce((suma, dato) => {
        const unidades = dato && typeof dato === 'object' ? dato.quantity : dato;
        return suma + Number(unidades || 0);
    }, 0);
    document.querySelectorAll('[data-cart-count]').forEach((elemento) => { elemento.textContent = total; });
} catch {
    localStorage.removeItem('coresound-carrito');
}
