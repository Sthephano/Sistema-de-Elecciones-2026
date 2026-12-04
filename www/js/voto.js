const sonidoClick = document.getElementById("click-sound");

function reproducirSonido(event) {
    sonidoClick.currentTime = 0; // Reinicia por si ya se estaba reproduciendo
    sonidoClick.play();
}

const imagenes = document.querySelectorAll(".partidos a");

imagenes.forEach(img => {
    img.addEventListener("click", reproducirSonido);
});