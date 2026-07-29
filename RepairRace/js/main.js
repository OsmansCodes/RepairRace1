// RepairRace — shared front-end helpers (mobile nav, file previews, star picker, map)
document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initRadioCards();
    initDropzones();
    initStarPickers();
});

function initMobileNav() {
    var toggle = document.getElementById('mobileToggle');
    var menu = document.getElementById('navMenu');
    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            menu.classList.toggle('open');
        });
    }
}

// Radio-style chip groups: click a .radio-card to select its inner input and toggle `.checked`
function initRadioCards() {
    document.querySelectorAll('.radio-group').forEach(function (group) {
        var cards = group.querySelectorAll('.radio-card');
        cards.forEach(function (card) {
            card.addEventListener('click', function () {
                var input = card.querySelector('input');
                if (!input) return;
                input.checked = true;
                cards.forEach(function (c) { c.classList.remove('checked'); });
                card.classList.add('checked');
                card.dispatchEvent(new Event('radiochange', { bubbles: true }));
            });
        });
    });
}

// Dropzone file inputs: <div class="dropzone" data-preview="#previewGridId"><input type="file" ...></div>
function initDropzones() {
    document.querySelectorAll('.dropzone').forEach(function (zone) {
        var input = zone.querySelector('input[type="file"]');
        var previewSel = zone.getAttribute('data-preview');
        var preview = previewSel ? document.querySelector(previewSel) : null;
        if (!input) return;

        zone.addEventListener('click', function (e) {
            if (e.target !== input) input.click();
        });

        input.addEventListener('change', function () {
            if (!preview) return;
            preview.innerHTML = '';
            Array.from(input.files).forEach(function (file) {
                var item = document.createElement('div');
                item.className = 'preview-item';
                var url = URL.createObjectURL(file);
                if (file.type.startsWith('video/')) {
                    item.innerHTML = '<video src="' + url + '" muted></video>';
                } else {
                    item.innerHTML = '<img src="' + url + '" alt="">';
                }
                preview.appendChild(item);
            });
        });
    });
}

// Interactive star picker: <div class="star-picker" data-input="#ratingValueId">
function initStarPickers() {
    document.querySelectorAll('.star-picker').forEach(function (picker) {
        var targetSel = picker.getAttribute('data-input');
        var target = targetSel ? document.querySelector(targetSel) : null;
        var stars = picker.querySelectorAll('i');

        function setValue(v) {
            stars.forEach(function (s, i) {
                s.classList.toggle('active', i < v);
            });
            if (target) target.value = v;
        }

        stars.forEach(function (star, index) {
            star.addEventListener('mouseenter', function () { setValue(index + 1); });
            star.addEventListener('click', function () { setValue(index + 1); });
        });
        picker.addEventListener('mouseleave', function () {
            setValue(target ? parseInt(target.value || '0', 10) : 0);
        });

        var initial = target ? parseInt(target.value || '0', 10) : 0;
        setValue(initial);
    });
}

/**
 * RepairRaceMap — thin wrapper around Leaflet + OpenStreetMap (no API key required).
 */
var RepairRaceMap = {
    DEFAULT_CENTER: [23.8103, 90.4125], // Dhaka

    // Draggable-pin picker used on the "post a repair" form.
    initPicker: function (containerId, opts) {
        opts = opts || {};
        var lat = opts.lat || this.DEFAULT_CENTER[0];
        var lng = opts.lng || this.DEFAULT_CENTER[1];

        var map = L.map(containerId).setView([lat, lng], opts.zoom || 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        var marker = L.marker([lat, lng], { draggable: true }).addTo(map);

        function emit(latlng) {
            if (typeof opts.onChange === 'function') {
                opts.onChange(latlng.lat, latlng.lng);
            }
        }

        marker.on('dragend', function () { emit(marker.getLatLng()); });
        map.on('click', function (e) {
            marker.setLatLng(e.latlng);
            emit(e.latlng);
        });

        emit(marker.getLatLng());

        return {
            map: map,
            marker: marker,
            setLocation: function (la, ln) {
                var ll = L.latLng(la, ln);
                marker.setLatLng(ll);
                map.setView(ll, map.getZoom());
                emit(ll);
            },
            useMyLocation: function () {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition(function (pos) {
                    var la = pos.coords.latitude, ln = pos.coords.longitude;
                    marker.setLatLng([la, ln]);
                    map.setView([la, ln], 16);
                    emit(marker.getLatLng());
                });
            }
        };
    },

    // Read-only pin for viewing a request's location.
    initViewer: function (containerId, lat, lng, popupText) {
        var map = L.map(containerId, { zoomControl: true, scrollWheelZoom: false }).setView([lat, lng], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);
        var marker = L.marker([lat, lng]).addTo(map);
        if (popupText) marker.bindPopup(popupText).openPopup();
        return map;
    }
};
