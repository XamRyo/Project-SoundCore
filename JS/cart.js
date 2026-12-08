/* Carrito de demostración: almacena cesta y cantidades en localStorage. */
'use strict';

// Convierte datos nuevos y antiguos al formato común del carrito.
function leerCesta() {
    const demo = {
        '1': { name: 'Studio Reference', price: 129, image: '../ImagesWeb/producto1.png' },
        '2': { name: 'Monitor One', price: 189, image: '../ImagesWeb/producto1.png' },
        '3': { name: 'Creator System', price: 249, image: '../ImagesWeb/producto1.png' }
    };
    try {
        const guardado = JSON.parse(localStorage.getItem('coresound-carrito') || '{}');
        if (!guardado || typeof guardado !== 'object' || Array.isArray(guardado)) return {};
        return Object.fromEntries(Object.entries(guardado).map(([id, dato]) => {
            const producto = typeof dato === 'object' && dato !== null ? dato : demo[id];
            if (!producto || !Number.isFinite(Number(producto.price))) return [id, null];
            return [id, {
                name: String(producto.name || producto.nombre || demo[id]?.name || 'Producto'),
                price: Number(producto.price || producto.precio),
                image: String(producto.image || demo[id]?.image || '../ImagesWeb/producto1.png'),
                quantity: Math.max(1, Math.min(99, Number(producto.quantity || dato) || 1))
            }];
        }).filter(([, producto]) => producto));
    } catch {
        return {};
    }
}

// Guarda cesta y muestra el número de unidades en los indicadores.
function guardarCesta(cesta) {
    localStorage.setItem('coresound-carrito', JSON.stringify(cesta));
    const unidades = Object.values(cesta).reduce((suma, producto) => suma + producto.quantity, 0);
    document.querySelectorAll('[data-cart-count]').forEach((elemento) => { elemento.textContent = unidades; });
}

// Formatea una cantidad como euros según la configuración española.
function formatoEuro(importe) {
    return new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' }).format(importe);
}

// Añade al carrito tanto botones estáticos como tarjetas cargadas desde la API.
document.addEventListener('click', (evento) => {
    const boton = evento.target.closest('[data-add-to-cart]');
    if (!boton) return;
    evento.preventDefault();
    const cesta = leerCesta();
    const id = String(boton.dataset.productId || '1');
    const anterior = cesta[id];
    const precio = Number(boton.dataset.productPrice) || ({ '1': 129, '2': 189, '3': 249 }[id] || 0);
    cesta[id] = {
        name: boton.dataset.productName || anterior?.name || 'Producto',
        price: precio || anterior?.price || 0,
        image: boton.dataset.productImage || anterior?.image || '../ImagesWeb/producto1.png',
        quantity: Math.min(99, (anterior?.quantity || 0) + 1)
    };
    guardarCesta(cesta);
    location.href = 'cart.html';
});

// Dibuja el contenido del carrito desde los datos guardados en el navegador.
const contenedor = document.querySelector('.cart-items');
if (contenedor) {
    const cesta = leerCesta();
    const lista = document.createElement('div');
    lista.className = 'cart-items-list';
    Object.entries(cesta).forEach(([id, producto]) => {
        const fila = document.createElement('article');
        fila.className = 'cart-item';
        const enlace = document.createElement('a');
        enlace.className = 'cart-product-image';
        enlace.href = `product-description.html?id=${encodeURIComponent(id)}`;
        const imagen = document.createElement('img');
        imagen.src = producto.image;
        imagen.alt = producto.name;
        enlace.append(imagen);
        const info = document.createElement('div');
        info.className = 'cart-product-info';
        const titulo = document.createElement('h2');
        titulo.textContent = producto.name;
        const etiqueta = document.createElement('label');
        etiqueta.htmlFor = `cantidad-${id}`;
        etiqueta.textContent = 'Cantidad';
        const campo = document.createElement('input');
        campo.id = `cantidad-${id}`;
        campo.type = 'number';
        campo.min = '1';
        campo.max = '99';
        campo.value = String(producto.quantity);
        campo.dataset.quantity = id;
        info.append(titulo, etiqueta, campo);
        const subtotal = document.createElement('strong');
        subtotal.className = 'cart-price';
        subtotal.dataset.subtotal = id;
        fila.append(enlace, info, subtotal);
        lista.append(fila);
    });
    const existente = contenedor.querySelector('.cart-item');
    if (existente) existente.replaceWith(lista);
    else contenedor.prepend(lista);

    // Recalcula precios al cambiar cantidades y persiste el resultado.
    const actualizar = () => {
        let total = 0;
        Object.entries(cesta).forEach(([id, producto]) => {
            const campo = lista.querySelector(`[data-quantity="${id}"]`);
            const cantidad = Math.max(1, Math.min(99, Number(campo.value) || 1));
            campo.value = String(cantidad);
            producto.quantity = cantidad;
            const parcial = cantidad * producto.price;
            total += parcial;
            lista.querySelector(`[data-subtotal="${id}"]`).textContent = formatoEuro(parcial);
        });
        const subtotal = document.querySelector('.order-summary > p:first-of-type span:last-child');
        const totalElemento = document.querySelector('.summary-total span:last-child');
        if (subtotal) subtotal.textContent = formatoEuro(total);
        if (totalElemento) totalElemento.textContent = formatoEuro(total);
        guardarCesta(cesta);
    };
    lista.addEventListener('input', (evento) => {
        if (evento.target.matches('[data-quantity]')) actualizar();
    });
    if (!Object.keys(cesta).length) {
        const vacio = document.createElement('p');
        vacio.textContent = 'Tu carrito está vacío. Añade productos desde el catálogo.';
        lista.append(vacio);
    }
    actualizar();
}

