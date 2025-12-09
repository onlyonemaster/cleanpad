let map;
let markers = [];
let currentCCTVs = [];
let allCCTVs = [];
let currentFilter = 'all';

const categoryIcons = {
    'city': '🏙️', 'nature': '🏔️', 'beach': '🏖️',
    'animal': '🐼', 'traffic': '🚗'
};

const categoryNames = {
    'city': '도시', 'nature': '자연', 'beach': '해변',
    'animal': '동물', 'traffic': '교통'
};

document.addEventListener('DOMContentLoaded', () => {
    initMap();
    loadCCTVs();
    setupEventListeners();
});

function initMap() {
    map = L.map('map').setView([37.5, 126.98], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
}

async function loadCCTVs() {
    try {
        const response = await fetch('/api/cctvs');
        const data = await response.json();
        allCCTVs = data;
        currentCCTVs = data;
        displayCCTVs(data);
        displayMarkers(data);
    } catch (error) {
        console.error('데이터 로드 실패:', error);
        alert('CCTV 데이터를 불러올 수 없습니다.');
    }
}

function displayMarkers(cctvs) {
    markers.forEach(marker => map.removeLayer(marker));
    markers = [];

    cctvs.forEach((cctv, index) => {
        const customIcon = L.divIcon({
            html: '<div class="custom-marker" onclick="event.stopPropagation(); showCCTVDetail(' + cctv.id + ')">' + (index + 1) + '</div>',
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -15]
        });

        const marker = L.marker([cctv.lat, cctv.lng], { icon: customIcon })
            .bindPopup('<b>' + cctv.name + '</b><br>' + cctv.description)
            .addTo(map);

        marker.cctv = cctv;
        markers.push(marker);
        marker.on('click', function() { showCCTVDetail(cctv.id); });
    });
}

function displayCCTVs(cctvs) {
    const cctvList = document.getElementById('cctvList');
    const cctvCount = document.getElementById('cctvCount');
    cctvCount.textContent = cctvs.length;

    if (cctvs.length === 0) {
        cctvList.innerHTML = '<div class="p-3 text-center text-muted"><p class="mt-2">CCTV를 찾을 수 없습니다</p></div>';
        return;
    }

    cctvList.innerHTML = cctvs.map(cctv => {
        return '<div class="cctv-item" onclick="showCCTVDetail(' + cctv.id + '); selectListItem(' + cctv.id + ')">' +
            '<div class="cctv-item-title">' + (categoryIcons[cctv.category] || '📹') + ' ' + cctv.name + '</div>' +
            '<div class="cctv-item-desc">' + cctv.description + '</div>' +
            '<div class="cctv-item-badge badge-' + cctv.category + '">' + (categoryNames[cctv.category] || cctv.category) + '</div>' +
            '</div>';
    }).join('');
}

async function showCCTVDetail(id) {
    try {
        const response = await fetch('/api/cctv/' + id);
        const cctv = await response.json();
        document.getElementById('modalTitle').textContent = cctv.name;
        document.getElementById('viewLink').href = cctv.url;

        const modalContent = document.getElementById('modalContent');
        modalContent.innerHTML = 
            '<img src="' + cctv.thumbnail + '" alt="' + cctv.name + '" class="cctv-detail-image">' +
            '<div class="cctv-detail-description">' +
            '<strong>설명:</strong><br>' + cctv.description +
            '</div>' +
            '<div class="cctv-detail-info" style="margin-top: 20px;">' +
            '<div class="detail-item">' +
            '<div class="detail-label">위치</div>' +
            '<div class="detail-value">' + cctv.lat.toFixed(4) + ', ' + cctv.lng.toFixed(4) + '</div>' +
            '</div>' +
            '<div class="detail-item">' +
            '<div class="detail-label">카테고리</div>' +
            '<div class="detail-value">' + (categoryNames[cctv.category] || cctv.category) + '</div>' +
            '</div>' +
            '</div>';

        const modal = new bootstrap.Modal(document.getElementById('cctvModal'));
        modal.show();
        map.setView([cctv.lat, cctv.lng], 12);
    } catch (error) {
        console.error('실패:', error);
        alert('정보를 불러올 수 없습니다.');
    }
}

function selectListItem(id) {
    document.querySelectorAll('.cctv-item').forEach(item => item.classList.remove('active'));
    const items = document.querySelectorAll('.cctv-item');
    const index = currentCCTVs.findIndex(c => c.id === id);
    if (index !== -1) items[index].classList.add('active');
}

function toggleCategories() {
    document.getElementById('filterSection').classList.toggle('d-none');
}

function filterByCategory(category) {
    currentFilter = category;
    if (category === 'all') {
        currentCCTVs = allCCTVs;
    } else {
        currentCCTVs = allCCTVs.filter(c => c.category === category);
    }
    displayCCTVs(currentCCTVs);
    displayMarkers(currentCCTVs);
}

function setupEventListeners() {
    const searchInput = document.getElementById('searchInput');
    searchInput.addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        if (!query) {
            filterByCategory(currentFilter);
            return;
        }
        const results = allCCTVs.filter(cctv =>
            cctv.name.toLowerCase().includes(query) ||
            cctv.description.toLowerCase().includes(query)
        );
        currentCCTVs = results;
        displayCCTVs(results);
        displayMarkers(results);
    });
}
