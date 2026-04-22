<?php
// includes/layouts/footer.php
?>
<style>
    /* Custom Scrollbar for AI Chat */
    #ai-messages::-webkit-scrollbar, #ai-info-panel::-webkit-scrollbar {
        width: 8px;
        display: block !important;
    }
    #ai-messages::-webkit-scrollbar-track, #ai-info-panel::-webkit-scrollbar-track {
        background: rgba(0, 0, 0, 0.05);
        border-radius: 10px;
    }
    #ai-messages::-webkit-scrollbar-thumb, #ai-info-panel::-webkit-scrollbar-thumb {
        background: rgba(13, 110, 253, 0.2);
        border-radius: 10px;
        border: 2px solid transparent;
        background-clip: content-box;
    }
    #ai-messages::-webkit-scrollbar-thumb:hover, #ai-info-panel::-webkit-scrollbar-thumb:hover {
        background: rgba(13, 110, 253, 0.4);
        background-clip: content-box;
    }
    
    #ai-messages {
        scrollbar-width: thin;
        scrollbar-color: rgba(13, 110, 253, 0.2) rgba(0, 0, 0, 0.05);
        display: block !important;
        overflow-y: scroll !important;
        max-height: 100%;
    }
    
    .ai-message .content {
        background: #fff;
        padding: 8px 12px;
        border-radius: 15px 15px 15px 5px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        display: inline-block;
        max-width: 80%;
        font-size: 0.85rem;
        line-height: 1.4;
    }
    
    .user-message {
        text-align: right;
    }
    
    .user-message .content {
        background: #0d6efd;
        color: white;
        padding: 8px 12px;
        border-radius: 15px 15px 5px 15px;
        box-shadow: 0 1px 3px rgba(13,110,253,0.2);
        display: inline-block;
        max-width: 80%;
        font-size: 0.85rem;
        text-align: left;
    }

    .animate-fade-in {
        animation: fadeIn 0.3s ease-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
    </div> <!-- End Page Content Wrapper -->
</div> <!-- End Content -->
</div> <!-- End Wrapper -->

<!-- AI Assistant Floating Button -->
<div id="ai-assistant-wrapper" class="position-fixed bottom-0 end-0 m-4" style="z-index: 1050;">
    <button id="ai-chat-btn" class="btn btn-primary rounded-circle shadow-lg d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
        <i class="fas fa-robot fa-2x"></i>
    </button>
    
    <!-- AI Chat Window -->
    <div id="ai-chat-window" class="card shadow-lg d-none flex-column" style="width: 380px; height: 600px; border-radius: 20px; overflow: hidden; position: absolute; bottom: 70px; right: 0;">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
            <div class="d-flex align-items-center">
                <i class="fas fa-robot me-2"></i>
                <h6 class="mb-0 fw-bold">SafePath AI</h6>
            </div>
            <div class="d-flex align-items-center">
                <button type="button" id="ai-info-btn" class="btn btn-link text-white p-0 me-2" title="About this AI">
                    <i class="fas fa-info-circle"></i>
                </button>
                <select id="ai-lang-select" class="form-select form-select-sm border-0 bg-white bg-opacity-25 text-white me-2" style="font-size: 0.7rem; width: auto; cursor: pointer;">
                    <option value="auto" class="text-dark">Auto Detect</option>
                    <option value="en" class="text-dark">English</option>
                    <option value="tl" class="text-dark">Tagalog</option>
                </select>
                <button type="button" class="btn-close btn-close-white" id="close-ai-chat"></button>
            </div>
        </div>
        <div class="card-body p-0 d-flex flex-column bg-light position-relative" style="height: 538px; min-height: 0;">
            <!-- AI Info Panel (Hidden by default) -->
            <div id="ai-info-panel" class="d-none position-absolute top-0 start-0 w-100 h-100 bg-white p-4 overflow-y-auto" style="z-index: 10;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-brain me-2"></i>About SafePath AI</h6>
                    <button type="button" class="btn-close small" id="close-ai-info"></button>
                </div>
                <div class="small text-muted mb-3">
                    SafePath AI is an advanced emergency assistant designed to help you during disasters and medical situations.
                </div>
                <div class="mb-3">
                    <h7 class="fw-bold small text-uppercase text-heading d-block mb-2">Core Functions:</h7>
                    <ul class="list-unstyled small mb-0 ps-2">
                        <li class="mb-1"><i class="fas fa-location-arrow text-primary me-2"></i><strong>Navigation:</strong> Find nearest open evacuation centers with live routes.</li>
                        <li class="mb-1"><i class="fas fa-medkit text-danger me-2"></i><strong>Medical First Aid:</strong> CPR, Choking, Bleeding, Fractures, Bites, and more.</li>
                        <li class="mb-1"><i class="fas fa-shield-alt text-warning me-2"></i><strong>Disaster Protocols:</strong> Typhoons, Floods, Earthquakes, and Tsunamis.</li>
                        <li class="mb-1"><i class="fas fa-user-shield text-info me-2"></i><strong>Safety Awareness:</strong> Poisoning, Electric shock, Drowning, and Heat Stroke.</li>
                    </ul>
                </div>
                <div>
                    <h7 class="fw-bold small text-uppercase text-heading d-block mb-2">Expanded Knowledge Base:</h7>
                    <div class="d-flex flex-wrap gap-1">
                        <span class="badge bg-light text-muted border px-2 py-1">Snake/Dog Bites</span>
                        <span class="badge bg-light text-muted border px-2 py-1">Seizures</span>
                        <span class="badge bg-light text-muted border px-2 py-1">Asthma Attack</span>
                        <span class="badge bg-light text-muted border px-2 py-1">Poisoning</span>
                        <span class="badge bg-light text-muted border px-2 py-1">Eye/Head Injury</span>
                        <span class="badge bg-light text-muted border px-2 py-1">Electric Shock</span>
                        <span class="badge bg-light text-muted border px-2 py-1">Drowning</span>
                        <span class="badge bg-light text-muted border px-2 py-1">Fainting</span>
                    </div>
                </div>
            </div>

            <div id="ai-messages" class="p-3 flex-grow-1">
                <div class="message ai-message mb-2">
                    <div class="content">
                        <strong>SafePath AI:</strong> Kumusta! I'm here to assist you with emergency protocols, first aid, and finding the nearest evacuation centers. 
                        <br><br>
                        <span class="text-muted small">Tip: Click the <strong><i class="fas fa-info-circle"></i></strong> icon above to learn more about my functions.</span>
                    </div>
                </div>
            </div>
            
            <div class="p-2 bg-white border-top">
                <form id="ai-chat-form" class="input-group">
                    <input type="text" id="ai-user-input" class="form-control border-0 bg-light rounded-pill px-3 py-1 small" placeholder="Ask me anything..." required>
                    <button type="submit" class="btn btn-primary rounded-circle ms-2 d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                        <i class="fas fa-paper-plane small" style="font-size: 0.75rem;"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const aiBtn = document.getElementById('ai-chat-btn');
    const aiWindow = document.getElementById('ai-chat-window');
    const closeBtn = document.getElementById('close-ai-chat');
    const aiInfoBtn = document.getElementById('ai-info-btn');
    const aiInfoPanel = document.getElementById('ai-info-panel');
    const closeInfoBtn = document.getElementById('close-ai-info');
    const chatForm = document.getElementById('ai-chat-form');
    const messagesContainer = document.getElementById('ai-messages');
    const userInput = document.getElementById('ai-user-input');
    const langSelect = document.getElementById('ai-lang-select');
    let userCoords = null;
    let isDragging = false;
    let dragStartTime;

    // Toggle AI Info Panel
    if (aiInfoBtn) {
        aiInfoBtn.addEventListener('click', () => {
            aiInfoPanel.classList.remove('d-none');
        });
    }

    if (closeInfoBtn) {
        closeInfoBtn.addEventListener('click', () => {
            aiInfoPanel.classList.add('d-none');
        });
    }

    // Get user location on load
    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(pos => {
            userCoords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
        });
    }

    // Movable AI Assistant Logic
    const dragItem = document.getElementById("ai-assistant-wrapper");
    let active = false;
    let currentX;
    let currentY;
    let initialX;
    let initialY;
    let xOffset = 0;
    let yOffset = 0;

    aiBtn.style.cursor = 'grab';

    dragItem.addEventListener("touchstart", dragStart, { passive: false });
    document.addEventListener("touchend", dragEnd, { passive: false });
    document.addEventListener("touchmove", drag, { passive: false });

    dragItem.addEventListener("mousedown", dragStart, false);
    document.addEventListener("mouseup", dragEnd, false);
    document.addEventListener("mousemove", drag, false);

    function dragStart(e) {
        if (e.target === aiBtn || aiBtn.contains(e.target)) {
            dragStartTime = Date.now();
            isDragging = false;
            
            if (e.type === "touchstart") {
                initialX = e.touches[0].clientX - xOffset;
                initialY = e.touches[0].clientY - yOffset;
            } else {
                initialX = e.clientX - xOffset;
                initialY = e.clientY - yOffset;
            }
            active = true;
            aiBtn.style.cursor = 'grabbing';
        }
    }

    function dragEnd(e) {
        initialX = currentX;
        initialY = currentY;
        active = false;
        aiBtn.style.cursor = 'grab';
        
        // If movement was more than a few pixels or lasted longer than 200ms, mark as dragging
        if (Date.now() - dragStartTime > 200) {
            isDragging = true;
        }
    }

    function drag(e) {
        if (active) {
            e.preventDefault();
            isDragging = true;

            if (e.type === "touchmove") {
                currentX = e.touches[0].clientX - initialX;
                currentY = e.touches[0].clientY - initialY;
            } else {
                currentX = e.clientX - initialX;
                currentY = e.clientY - initialY;
            }

            xOffset = currentX;
            yOffset = currentY;
            setTranslate(currentX, currentY, dragItem);
        }
    }

    function setTranslate(xPos, yPos, el) {
        el.style.transform = "translate3d(" + xPos + "px, " + yPos + "px, 0)";
    }

    // Toggle AI Chat Window
    aiBtn.addEventListener('click', (e) => {
        // Only toggle if we weren't just dragging
        if (Date.now() - dragStartTime < 200) {
            if (aiWindow.classList.contains('d-none')) {
                aiWindow.classList.remove('d-none');
                aiWindow.classList.add('d-flex');
                userInput.focus();
            } else {
                aiWindow.classList.add('d-none');
                aiWindow.classList.remove('d-flex');
            }
        }
    });

    closeBtn.addEventListener('click', () => {
        aiWindow.classList.add('d-none');
        aiWindow.classList.remove('d-flex');
    });

    chatForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const query = userInput.value.trim();
        const selectedLang = langSelect.value;
        if (!query) return;

        // Add user message
        appendMessage('user', query);
        userInput.value = '';

        // Add loading state
        const loadingId = 'loading-' + Date.now();
        appendMessage('ai', '<i class="fas fa-spinner fa-spin"></i> Thinking...', loadingId);

        // Prepare data
        const formData = new URLSearchParams();
        formData.append('query', query);
        formData.append('lang', selectedLang);
        if (userCoords) {
            formData.append('lat', userCoords.lat);
            formData.append('lng', userCoords.lng);
        }

        try {
            const response = await fetch('<?php echo $baseUrl; ?>api/ai_assistant.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData.toString()
            });
            const result = await response.json();
            
            // Remove loading
            document.getElementById(loadingId).closest('.message').remove();

            if (result.success) {
                appendMessage('ai', result.response);
                
                // Handle navigation intent
                if (result.intent === 'navigation' && result.data && userCoords) {
                    showAiRoute(userCoords, result.data);
                }
            } else {
                appendMessage('ai', 'AI system cannot process this right now. Please report to admin.');
            }
        } catch (error) {
            console.error('AI Error:', error);
            if (document.getElementById(loadingId)) {
                document.getElementById(loadingId).closest('.message').remove();
            }
            appendMessage('ai', 'System fault: Connection failed. Please report to admin.');
        }
    });

    function appendMessage(sender, text, id = null) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `message ${sender}-message mb-2 animate-fade-in`;
        msgDiv.innerHTML = `<div class="content" ${id ? `id="${id}"` : ''}>${text}</div>`;
        messagesContainer.appendChild(msgDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
        return msgDiv;
    }

    function showAiRoute(user, target) {
        // Create a dedicated container for the map inside the chat
        const mapMsgId = 'ai-map-' + Date.now();
        const mapContainer = document.createElement('div');
        mapContainer.className = 'message ai-message mb-2 animate-fade-in w-100';
        
        // Add a Google Maps fallback link just in case
        const gMapsUrl = `https://www.google.com/maps/dir/?api=1&origin=${user.lat},${user.lng}&destination=${target.lat},${target.lng}&travelmode=driving`;
        
        mapContainer.innerHTML = `
            <div class="bg-white p-2 rounded-4 shadow-sm w-100" style="border: 1px solid #eee;">
                <div id="${mapMsgId}" style="height: 180px; width: 100%; border-radius: 12px; background: #f0f0f0;">
                    <div class="d-flex align-items-center justify-content-center h-100 text-muted small">
                        <i class="fas fa-spinner fa-spin me-2"></i> Map...
                    </div>
                </div>
                <div class="mt-2 text-center">
                    <a href="${gMapsUrl}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1" style="font-size: 0.65rem;">
                        <i class="fas fa-external-link-alt me-1"></i> Google Maps
                    </a>
                </div>
            </div>
        `;
        messagesContainer.appendChild(mapContainer);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;

        // Initialize the map in the new container with a longer delay
        setTimeout(() => {
            try {
                const mapDiv = document.getElementById(mapMsgId);
                if (!mapDiv) return;
                mapDiv.innerHTML = ''; // Clear loading spinner

                const aiLeafletMap = L.map(mapMsgId, {
                    zoomControl: false,
                    attributionControl: false
                }).setView([user.lat, user.lng], 13);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(aiLeafletMap);

                const control = L.Routing.control({
                    waypoints: [
                        L.latLng(user.lat, user.lng),
                        L.latLng(target.lat, target.lng)
                    ],
                    routeWhileDragging: false,
                    addWaypoints: false,
                    draggableWaypoints: false,
                    show: false, // Hide the instruction panel
                    collapsible: true,
                    itinerary: { show: false }, // Hide instructions
                    lineOptions: {
                        styles: [{ color: '#4361ee', weight: 6, opacity: 0.8 }]
                    },
                    createMarker: function(i, waypoint, n) {
                        const markerColor = i === 0 ? '#4361ee' : '#ef233c';
                        const icon = L.divIcon({
                            className: 'custom-div-icon',
                            html: `<div style='background-color:${markerColor}; width:12px; height:12px; border-radius:50%; border:2px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.3);'></div>`,
                            iconSize: [12, 12],
                            iconAnchor: [6, 6]
                        });
                        return L.marker(waypoint.latLng, { icon: icon });
                    }
                }).addTo(aiLeafletMap);

                // Force multiple size invalidations to ensure visibility
                setTimeout(() => aiLeafletMap.invalidateSize(), 100);
                setTimeout(() => aiLeafletMap.invalidateSize(), 500);
                setTimeout(() => aiLeafletMap.invalidateSize(), 1000);

            } catch (err) {
                console.error("Map initialization failed:", err);
                const mapDiv = document.getElementById(mapMsgId);
                if (mapDiv) {
                    mapDiv.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-danger small p-3 text-center">Sorry, the map could not be loaded. Please use the Google Maps link below.</div>';
                }
            }
        }, 500);
    }
});
</script>

<!-- JS Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.js"></script>
<script>
    // Auto-hide alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
        alerts.forEach(function(alert) {
            setTimeout(function() {
                // Use Bootstrap's alert close method if available, otherwise manual hide
                if (window.bootstrap && bootstrap.Alert) {
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                    if (bsAlert) {
                        // Add fade out animation if not present
                        if (!alert.classList.contains('fade')) {
                            alert.classList.add('fade', 'show');
                        }
                        
                        // Start fading out slightly before removing
                        setTimeout(() => {
                            alert.style.transition = 'opacity 0.5s ease';
                            alert.style.opacity = '0';
                            setTimeout(() => {
                                bsAlert.close();
                            }, 500);
                        }, 0);
                    }
                } else {
                    alert.style.transition = 'opacity 0.5s ease';
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        alert.remove();
                    }, 500);
                }
            }, 5000);
        });
    });
</script>
<?php echo $extraJs ?? ''; ?>
</body>
</html>
