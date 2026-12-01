document.addEventListener('DOMContentLoaded', function () {

    const carrossel = document.querySelector('.loja-carrossel');

    if (!carrossel) {
        return;
    }

    const slides = carrossel.querySelectorAll('.carrossel-slide');
    const indicadores = carrossel.querySelectorAll('.carrossel-indicador');

    const anterior = carrossel.querySelector('.carrossel-anterior');
    const proximo = carrossel.querySelector('.carrossel-proximo');

    let slideAtual = 0;
    let intervalo;

    function mostrarSlide(indice) {

        slides[slideAtual].classList.remove('ativo');
        indicadores[slideAtual].classList.remove('ativo');
        indicadores[slideAtual].removeAttribute('aria-current');

        slideAtual = (indice + slides.length) % slides.length;

        slides[slideAtual].classList.add('ativo');
        indicadores[slideAtual].classList.add('ativo');
        indicadores[slideAtual].setAttribute('aria-current', 'true');
    }

    function passarProximo() {
        mostrarSlide(slideAtual + 1);
    }

    function passarAnterior() {
        mostrarSlide(slideAtual - 1);
    }

    function iniciarAutomatico() {

        pararAutomatico();

        intervalo = setInterval(function () {
            passarProximo();
        }, 5000);
    }

    function pararAutomatico() {
        clearInterval(intervalo);
    }

    function reiniciarAutomatico() {
        iniciarAutomatico();
    }

    proximo.addEventListener('click', function () {
        passarProximo();
        reiniciarAutomatico();
    });

    anterior.addEventListener('click', function () {
        passarAnterior();
        reiniciarAutomatico();
    });

    indicadores.forEach(function (indicador, indice) {

        indicador.addEventListener('click', function () {
            mostrarSlide(indice);
            reiniciarAutomatico();
        });

    });

    carrossel.addEventListener('mouseenter', pararAutomatico);
    carrossel.addEventListener('mouseleave', iniciarAutomatico);

    carrossel.addEventListener('focusin', pararAutomatico);
    carrossel.addEventListener('focusout', function (evento) {
        if (!carrossel.contains(evento.relatedTarget)) {
            iniciarAutomatico();
        }
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            pararAutomatico();
        } else {
            iniciarAutomatico();
        }
    });

    iniciarAutomatico();

});