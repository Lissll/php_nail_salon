document.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('map');
    if (!mapElement || typeof ymaps === 'undefined') return;

    ymaps.ready(function () {
        const coords = [55.7602, 37.6127];
        const map = new ymaps.Map('map', {
            center: coords,
            zoom: 16,
            controls: ['zoomControl', 'fullscreenControl']
        });
        const placemark = new ymaps.Placemark(coords, {
            hintContent: 'Rose Nails',
            balloonContent: '<strong>Rose Nails</strong><br>' + mapElement.dataset.address
        }, { preset: 'islands#pinkDotIcon' });
        map.geoObjects.add(placemark);
    });
});