document.addEventListener("DOMContentLoaded", function () {
    const boton = document.getElementById("boton-entrar");
    const sonido = document.getElementById("sonido-entrar");

    boton.addEventListener("click", function (e) {
        e.preventDefault(); // Evita que redirija al instante

        sonido.currentTime = 0;
        sonido.play().catch(err => {
            console.warn("No se pudo reproducir el sonido:", err);
        });

        // Da tiempo para que el sonido empiece antes de redirigir
        setTimeout(() => {
            window.location.href = boton.href;
        }, 500); // medio segundo es suficiente para que se escuche el "clic"
    });
});