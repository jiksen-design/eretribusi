// Konfirmasi hapus universal
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-delete').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                e.preventDefault();
            }
        });
    });
});

// Helper inisialisasi Peta Pangkalpinang
function initPangkalpinangMap(elementId, zoom = 16) {
    const map = L.map(elementId).setView([-2.1305, 106.1160], zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 20,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    return map;
}