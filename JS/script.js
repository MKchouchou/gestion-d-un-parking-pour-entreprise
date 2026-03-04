document.addEventListener("DOMContentLoaded", function () {
    // Confirmation avant suppression
    const links = document.querySelectorAll("a.confirm-delete");
    links.forEach(function (link) {
        link.addEventListener("click", function (e) {
            if (!confirm("Voulez-vous vraiment supprimer cet élément ?")) {
                e.preventDefault();
            }
        });
    });

    // Exemple : auto focus sur le premier champ des formulaires
    const firstInput = document.querySelector("form input");
    if (firstInput) firstInput.focus();
});