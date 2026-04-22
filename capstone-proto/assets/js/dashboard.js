// dashboard.js - Map and UI logic

document.addEventListener('DOMContentLoaded', function() {
    // --- 1. CLOCK & DATE LOGIC (Moved to top for immediate execution) ---
    function updateClock() {
        const now = new Date();
        const timeEl = document.getElementById('current-time');
        const dateEl = document.getElementById('current-date');
        
        if (timeEl) {
            timeEl.innerText = now.toLocaleTimeString('en-US', { 
                hour12: true, 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit' 
            });
        }
        if (dateEl) {
            dateEl.innerText = now.toLocaleDateString('en-US', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
        }
    }
    
    // Run immediately and then every second
    updateClock();
    setInterval(updateClock, 1000);

    // --- 2. THEME & MAP HELPERS ---
    const getTileUrl = () => {
        return 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    };

    // --- 3. INITIALIZE MAIN MAP ---
    const mapElement = document.getElementById('map');
    let map;
    if (mapElement) {
        map = L.map('map').setView([14.5995, 120.9842], 12);
        L.tileLayer(getTileUrl(), {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
    }

    // --- 4. INCIDENT REPORT MODAL & MAP PICKER ---
    let reportPickerMap;
    let reportMarker;
    const reportModal = document.getElementById('reportModal');
    
    if (reportModal) {
        reportModal.addEventListener('shown.bs.modal', function () {
            if (!reportPickerMap) {
                reportPickerMap = L.map('report-picker-map').setView([14.5995, 120.9842], 13);
                L.tileLayer(getTileUrl()).addTo(reportPickerMap);

                reportPickerMap.on('click', function(e) {
                    setReportLocation(e.latlng.lat, e.latlng.lng, true);
                });
            }
            reportPickerMap.invalidateSize();
        });
    }

    const useLocationBtn = document.getElementById('use-my-location');
    if (useLocationBtn) {
        useLocationBtn.addEventListener('click', function() {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Getting Location...';

            if ("geolocation" in navigator) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    if (reportPickerMap) {
                        reportPickerMap.setView([lat, lng], 15);
                        setReportLocation(lat, lng, true);
                    }
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-location-arrow me-1"></i> Use My Current Location';
                }, function(error) {
                    alert("Error getting location: " + error.message);
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-location-arrow me-1"></i> Use My Current Location';
                });
            }
        });
    }

    function setReportLocation(lat, lng, reverseGeocode = false) {
        if (reportMarker) {
            reportMarker.setLatLng([lat, lng]);
        } else if (reportPickerMap) {
            reportMarker = L.marker([lat, lng]).addTo(reportPickerMap);
        }
        
        const latInput = document.getElementById('report-lat');
        const lngInput = document.getElementById('report-lng');
        if (latInput) latInput.value = lat;
        if (lngInput) lngInput.value = lng;
        
        if (reverseGeocode) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(res => res.json())
                .then(data => {
                    const addrInput = document.getElementById('report-address');
                    if (data.display_name && addrInput) {
                        addrInput.value = data.display_name;
                    }
                });
        }
    }

    // --- 5. WEATHER LOGIC ---
    async function fetchWeather(lat = null, lng = null) {
        try {
            const tempEl = document.getElementById('temp');
            const descEl = document.getElementById('weather-desc');
            const iconEl = document.getElementById('weather-icon');
            const locEl = document.getElementById('location');

            if (!tempEl || !descEl) return;

            if (lat && lng && locEl) {
                try {
                    const geoRes = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`);
                    const geoData = await geoRes.json();
                    if (geoData.address) {
                        const city = geoData.address.city || geoData.address.town || geoData.address.village || geoData.address.suburb || "PH";
                        const province = geoData.address.province || geoData.address.state || "Philippines";
                        locEl.innerHTML = `<i class="fas fa-location-dot me-1"></i> ${city}, ${province}`;
                    }
                } catch (e) {}
            }

            let query = "Manila";
            if (lat && lng) query = `${lat},${lng}`;

            const response = await fetch(`https://wttr.in/${query}?format=j1`);
            const data = await response.json();
            
            if (data && data.current_condition && data.current_condition[0]) {
                const condition = data.current_condition[0];
                tempEl.innerText = `${condition.temp_C}°C`;
                descEl.innerText = condition.weatherDesc[0].value;

                if (iconEl) {
                    const code = parseInt(condition.weatherCode);
                    let iconClass = 'fa-cloud-sun';
                    if (code === 113) iconClass = 'fa-sun';
                    else if (code <= 122) iconClass = 'fa-cloud';
                    else if (code <= 308) iconClass = 'fa-cloud-showers-heavy';
                    else if (code <= 395) iconClass = 'fa-bolt';
                    iconEl.className = `fas ${iconClass} fa-4x opacity-50`;
                }
            }
        } catch (error) { console.error('Weather error:', error); }
    }

    // Initial Weather Fetch
    fetchWeather();

    // --- 6. GEOLOCATION FOR MAP & WEATHER ---
    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            if (map) {
                L.marker([lat, lng]).addTo(map).bindPopup('<b>You are here</b>').openPopup();
                map.setView([lat, lng], 14);
            }
            fetchWeather(lat, lng);
        }, function() {
            fetchWeather(); // Fallback
        });
    }

    // --- 7. LOAD DATA (EVAC CENTERS & REPORTS) ---
    async function loadEvacuationCenters() {
        if (!map) return;
        try {
            const res = await fetch('../api/get_evacuation_centers.php');
            const result = await res.json();
            if (result.success) {
                result.data.forEach(center => {
                    const icon = L.divIcon({
                        className: 'custom-div-icon',
                        html: "<div style='background-color:#198754; width:30px; height:30px; border-radius:50%; border:2px solid white; display:flex; align-items:center; justify-content:center; color:white;'><i class='fas fa-hotel'></i></div>",
                        iconSize: [30, 30],
                        iconAnchor: [15, 15]
                    });
                    L.marker([center.latitude, center.longitude], {icon: icon})
                        .addTo(map)
                        .bindPopup(`<b>${center.name}</b><br>${center.address}<br>Status: ${center.status}`);
                });
            }
        } catch (e) {}
    }
    loadEvacuationCenters();

    async function loadReports() {
        const reportsList = document.getElementById('reports-list');
        try {
            const res = await fetch('../api/get_reports.php');
            const result = await res.json();
            if (result.success) {
                if (reportsList) reportsList.innerHTML = '';
                result.data.forEach(report => {
                    if (reportsList) {
                        const div = document.createElement('div');
                        const sev = report.severity === 'Critical' || report.severity === 'High' ? 'danger' : 'warning';
                        div.className = `p-4 border-0 border-bottom animate-fade-in`;
                        div.innerHTML = `
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold mb-0">${report.type}</h6>
                                <span class="badge bg-${sev}-soft text-${sev} rounded-pill px-2" style="font-size:0.65rem;">${report.severity}</span>
                            </div>
                            <p class="small mb-2 text-muted text-truncate">${report.description}</p>
                        `;
                        reportsList.appendChild(div);
                    }
                    if (map) L.marker([report.latitude, report.longitude]).addTo(map).bindPopup(`<b>${report.type}</b>`);
                });
            }
        } catch (e) {}
    }
    loadReports();

    // --- 8. INCIDENT FORM HANDLING ---
    const incidentForm = document.getElementById('incidentForm');
    if (incidentForm) {
        incidentForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const lat = document.getElementById('report-lat').value;
            const lng = document.getElementById('report-lng').value;
            if (!lat || !lng) {
                alert("Please select a location on the map.");
                return;
            }

            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Submitting...';

            try {
                const response = await fetch('../api/report_incident.php', { method: 'POST', body: new FormData(this) });
                const result = await response.json();
                if (result.success) {
                    alert('Report submitted successfully!');
                    location.reload();
                } else {
                    alert(result.message);
                }
            } catch (error) {
                alert('Failed to send report.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Submit Emergency Report';
            }
        });
    }
});
