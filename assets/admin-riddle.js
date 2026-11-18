document.addEventListener('DOMContentLoaded', () => {
    const malus = document.querySelector('[data-no-penalty-types]');
    const type = document.querySelector('select[name$="[type]"]');
    if (!malus || !type) {
        return;
    }

    const noPenaltyTypes = JSON.parse(malus.dataset.noPenaltyTypes);

    const update = () => {
        if (noPenaltyTypes.includes(type.value))
        {
            malus.value = 0;
            malus.readOnly = true;
        } else {
            malus.readOnly = false;
        }
    };

    update();
    type.addEventListener('change', update);
});
