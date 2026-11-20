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

// QCM : ajouter et retirer des propositions, une seule cochée « correct »
document.querySelectorAll('[data-choices]').forEach((fieldset) => {
    const list = fieldset.querySelector('[data-choices-list]');
    let nextIndex = Number(fieldset.dataset.nextIndex);

    fieldset.querySelector('[data-choices-add]').addEventListener('click', () => {
        const template = document.createElement('template');
        template.innerHTML = fieldset.dataset.prototype.replace(/__name__/g, String(nextIndex++)).trim();
        const row = template.content.firstElementChild;
        list.append(row);
        row.querySelector('input[type="text"]').focus();
    });

    fieldset.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-choices-remove]');
        if (remove) {
            remove.closest('[data-choice-row]').remove();
        }
    });

    fieldset.addEventListener('change', (event) => {
        if (event.target.matches('[data-correct]') && event.target.checked) {
            fieldset.querySelectorAll('[data-correct]').forEach((box) => {
                box.checked = box === event.target;
            });
        }
    });
});

// QR code : aperçu mis à jour pendant la saisie du code attendu (généré par le serveur, rien n'est enregistré)
document.querySelectorAll('[data-qr-preview]').forEach((preview) => {
    const input = document.querySelector(preview.dataset.source);
    const image = preview.querySelector('img');
    const empty = preview.querySelector('[data-qr-preview-empty]');
    let timer = null;

    const refresh = () => {
        const text = input.value.trim();
        image.hidden = text === '';
        empty.hidden = text !== '';
        if (text !== '') {
            image.src = `${preview.dataset.url}?text=${encodeURIComponent(text)}`;
        }
    };

    // attend une courte pause dans la frappe pour ne pas générer un QR code à chaque touche
    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(refresh, 300);
    });
    refresh();
});

// GPS : un clic sur la carte place le point de validation et remplit les coordonnées
const mapElement = document.querySelector('[data-map]');
if (mapElement) {
    const L = await import('leaflet');
    const latInput = document.querySelector(mapElement.dataset.lat);
    const lngInput = document.querySelector(mapElement.dataset.lng);

    // par défaut : le campus Moulin de la Housse de l'URCA
    const current = () => {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        return Number.isFinite(lat) && Number.isFinite(lng) ? [lat, lng] : null;
    };

    const map = L.map(mapElement).setView(current() ?? [49.2443, 4.0628], current() ? 18 : 16);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    // l'icône par défaut cherche ses images à côté du script : la page donne l'adresse du fichier servi
    const icon = L.icon({
        iconUrl: mapElement.dataset.marker,
        iconSize: [25, 41],
        iconAnchor: [12, 41],
    });
    let marker = current() ? L.marker(current(), { icon }).addTo(map) : null;
    const circle = () => current() && L.circle(current(), { radius: 30, color: '#d4a72c', weight: 1 });
    let zone = circle()?.addTo(map) ?? null;

    const place = (latlng) => {
        if (marker) {
            marker.setLatLng(latlng);
        } else {
            marker = L.marker(latlng, { icon }).addTo(map);
        }
        zone?.remove();
        zone = L.circle(latlng, { radius: 30, color: '#d4a72c', weight: 1 }).addTo(map);
    };

    map.on('click', (event) => {
        latInput.value = event.latlng.lat.toFixed(6);
        lngInput.value = event.latlng.lng.toFixed(6);
        place(event.latlng);
    });

    [latInput, lngInput].forEach((input) => input.addEventListener('change', () => {
        const position = current();
        if (position) {
            place(position);
            map.panTo(position);
        }
    }));
}
