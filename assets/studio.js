/*
 * Scripts de l'espace concepteur (Studio), sans framework.
 * Chaque comportement s'active sur les éléments qui portent son attribut data-*.
 */

// confirmation avant une action irréversible (suppression)
document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
