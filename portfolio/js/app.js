// Melhorias pequenas e progressivas: o site funciona sem JavaScript.

document.addEventListener('DOMContentLoaded', function () {
    var botao = document.querySelector('.menu-botao');
    var menu = document.getElementById('menu');

    if (botao && menu) {
        function fecharMenu() {
            menu.classList.remove('aberto');
            botao.setAttribute('aria-expanded', 'false');
            botao.textContent = 'Menu';
        }

        botao.addEventListener('click', function () {
            var aberto = menu.classList.toggle('aberto');
            botao.setAttribute('aria-expanded', aberto ? 'true' : 'false');
            botao.textContent = aberto ? 'Fechar' : 'Menu';
        });

        menu.addEventListener('click', function (evento) {
            if (evento.target.closest('a')) {
                fecharMenu();
            }
        });

        document.addEventListener('keydown', function (evento) {
            if (evento.key === 'Escape') {
                fecharMenu();
            }
        });
    }

    var ano = document.getElementById('ano');
    if (ano) {
        ano.textContent = String(new Date().getFullYear());
    }
});
