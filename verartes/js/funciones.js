let carrito = [];

function agregarAlCarrito(id, nombre, precio) {
    carrito.push({ id, nombre, precio });
    mostrarCarrito();
}

function mostrarCarrito() {
    const carritoDiv = document.getElementById("carrito");
    if (!carritoDiv) return;
    carritoDiv.innerHTML = "<ul>" + carrito.map(p => `<li>${p.nombre} - ${p.precio} $</li>`).join('') + "</ul>";
    const inputHidden = document.getElementById("productosHidden");
    if (inputHidden) inputHidden.value = JSON.stringify(carrito);
}

