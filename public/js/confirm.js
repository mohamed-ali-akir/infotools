// Demande une confirmation avant d'envoyer un formulaire marqué data-confirm="message"
// (boutons Supprimer). Fichier séparé : la politique de sécurité (CSP) interdit le JavaScript
// écrit directement dans le HTML, ce qui bloque aussi les scripts injectés par un attaquant.
document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
