<?php
include '../config/database.php';
check_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Bus Tracking - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        #map { height: 500px; width: 100%; margin-bottom: 20px; border-radius: 8px; }
        .bus-marker-popup { text-align: center; }
        .bus-marker-popup h4 { margin: 5px 0; color: #333; }
        .bus-marker-popup p { margin: 3px 0; color: #666; }
        .badge-success { background-color: #28a745; color: white; padding: 3px 8px; border-radius: 4px; }
        .badge-danger { background-color: #dc3545; color: white; padding: 3px 8px; border-radius: 4px; }
        .badge-warning { background-color: #ffc107; color: black; padding: 3px 8px; border-radius: 4px; }
        .stats-container {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .stat-box {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            flex: 1;
            min-width: 150px;
        }
        .stat-box h4 {
            margin: 0 0 10px 0;
            color: #666;
        }
        .stat-box .number {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        .debug-info {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            font-family: monospace;
            font-size: 12px;
            max-height: 100px;
            overflow: auto;
            display: none;
        }
    </style>
</head>
<body class="dashboard">
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <h1>🚌 Admin Panel</h1>
            </div>
            <ul class="nav-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="manage_buses.php">Buses</a></li>
                <li><a href="manage_routes.php">Routes</a></li>
                <li><a href="manage_drivers.php">Drivers</a></li>
                <li><a href="manage_users.php">Users</a></li>
                <li><a href="live_tracking.php">Live Tracking</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-content">
        <div class="container">
            <h2>Live Bus Tracking</h2>
            
            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-box">
                    <h4>Total Buses</h4>
                    <div class="number" id="totalBuses">0</div>
                </div>
                <div class="stat-box">
                    <h4>Active on Map</h4>
                    <div class="number" id="activeOnMap">0</div>
                </div>
                <div class="stat-box">
                    <h4>Without Location</h4>
                    <div class="number" id="withoutLocation">0</div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Real-Time Bus Locations</h3>
                    <div>
                        <button onclick="toggleDebug()" class="btn btn-sm btn-secondary">Toggle Debug</button>
                        <button onclick="loadBusesAdmin()" class="btn btn-sm btn-primary">Refresh</button>
                        <label style="margin-left: 1rem;">
                            <input type="checkbox" id="autoRefresh" checked> Auto-refresh (10s)
                        </label>
                    </div>
                </div>
                <div id="map"></div>
                <div id="debugInfo" class="debug-info"></div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Buses</h3>
                    <input type="text" id="searchInput" placeholder="Search bus..." onkeyup="searchBuses()" style="padding: 0.5rem; border: 1px solid var(--border-color); border-radius: 5px;">
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Bus Number</th>
                                <th>Bus Name</th>
                                <th>Route</th>
                                <th>Status</th>
                                <th>Location</th>
                                <th>Map Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="busTableBody">
                            <tr><td colspan="7" style="text-align: center;">Loading buses...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let map;
        let markers = {};
        let busData = [];
        
        // Initialize map when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initMap(12.9716, 77.5946, 12);
            loadBusesAdmin();
            
            // Auto-refresh setup
            let refreshInterval = setInterval(loadBusesAdmin, 10000);
            
            document.getElementById('autoRefresh').addEventListener('change', function() {
                if (this.checked) {
                    refreshInterval = setInterval(loadBusesAdmin, 10000);
                } else {
                    clearInterval(refreshInterval);
                }
            });
        });

        // Toggle debug info
        function toggleDebug() {
            const debugDiv = document.getElementById('debugInfo');
            debugDiv.style.display = debugDiv.style.display === 'none' ? 'block' : 'none';
        }

        // Initialize map function
        function initMap(lat, lng, zoom) {
            map = L.map('map').setView([lat, lng], zoom);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);
        }

        // Clear all markers from map
        function clearAllMarkers() {
            Object.values(markers).forEach(marker => {
                map.removeLayer(marker);
            });
            markers = {};
        }

        // Add bus marker to map
        function addBusMarker(busId, lat, lng, busNumber, busName, status) {
            if (!map) return;
            
            // Create custom icon based on status
            const icon = L.divIcon({
                className: 'custom-bus-icon',
                html: `<div style="background-color: ${status === 'active' ? '#28a745' : '#dc3545'}; 
                              width: 30px; height: 30px; border-radius: 50%; 
                              display: flex; align-items: center; justify-content: center;
                              border: 2px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);">
                        🚌
                       </div>`,
                iconSize: [30, 30],
                iconAnchor: [15, 15],
                popupAnchor: [0, -15]
            });

            // Create marker
            const marker = L.marker([lat, lng], { icon }).addTo(map);
            
            // Add popup
            marker.bindPopup(`
                <div class="bus-marker-popup">
                    <h4>${busName}</h4>
                    <p><strong>Bus No:</strong> ${busNumber}</p>
                    <p><strong>Status:</strong> <span style="color: ${status === 'active' ? '#28a745' : '#dc3545'}">${status || 'N/A'}</span></p>
                    <p><strong>Location:</strong> ${lat.toFixed(4)}, ${lng.toFixed(4)}</p>
                    <p><strong>Last Updated:</strong> ${new Date().toLocaleTimeString()}</p>
                </div>
            `);

            // Store marker
            markers[busId] = marker;
        }

        // Load buses from API
        async function loadBusesAdmin() {
            try {
                const response = await fetch('../api/get_live_buses.php');
                const data = await response.json();
                
                // Debug: Log raw API response
                console.log('API Response:', data);
                
                const debugDiv = document.getElementById('debugInfo');
                debugDiv.innerHTML = `<strong>API Response:</strong><br>${JSON.stringify(data, null, 2)}`;
                
                if (data.status === 'success' && Array.isArray(data.data)) {
                    clearAllMarkers();
                    busData = data.data;
                    
                    // Update statistics
                    updateStatistics(data.data);
                    
                    // Filter buses with valid coordinates
                    const validBuses = data.data.filter(bus => {
                        const hasValidCoords = bus.latitude && bus.longitude && 
                                              !isNaN(parseFloat(bus.latitude)) && 
                                              !isNaN(parseFloat(bus.longitude)) &&
                                              parseFloat(bus.latitude) !== 0 &&
                                              parseFloat(bus.longitude) !== 0;
                        
                        if (!hasValidCoords) {
                            console.log('Bus without valid coordinates:', bus);
                        }
                        return hasValidCoords;
                    });
                    
                    console.log(`Total buses: ${data.data.length}, Valid for map: ${validBuses.length}`);
                    
                    // Add markers for valid buses
                    validBuses.forEach(bus => {
                        addBusMarker(
                            bus.bus_id,
                            parseFloat(bus.latitude),
                            parseFloat(bus.longitude),
                            bus.bus_number,
                            bus.bus_name,
                            bus.status || 'active'
                        );
                    });
                    
                    // Update table
                    updateBusTableAdmin(data.data);
                    
                    // If no buses on map, show message
                    if (validBuses.length === 0) {
                        console.log('No active buses with location data');
                        // Add a default marker to show map is working
                        L.marker([12.9716, 77.5946]).addTo(map)
                            .bindPopup('Default Location - No buses with coordinates');
                    } else {
                        // Fit map to show all markers
                        fitMapToMarkers();
                    }
                } else {
                    console.error('No bus data available');
                    document.getElementById('busTableBody').innerHTML = 
                        '<tr><td colspan="7" style="text-align: center;">No buses found</td></tr>';
                }
            } catch (error) {
                console.error('Error loading buses:', error);
                document.getElementById('busTableBody').innerHTML = 
                    '<tr><td colspan="7" style="text-align: center; color: red;">Error loading bus data</td></tr>';
                document.getElementById('debugInfo').innerHTML = `<strong>Error:</strong><br>${error.message}`;
            }
        }

        // Update statistics
        function updateStatistics(buses) {
            const totalBuses = buses.length;
            const validBuses = buses.filter(bus => 
                bus.latitude && bus.longitude && 
                !isNaN(parseFloat(bus.latitude)) && 
                !isNaN(parseFloat(bus.longitude)) &&
                parseFloat(bus.latitude) !== 0 &&
                parseFloat(bus.longitude) !== 0
            ).length;
            const withoutLocation = totalBuses - validBuses;
            
            document.getElementById('totalBuses').textContent = totalBuses;
            document.getElementById('activeOnMap').textContent = validBuses;
            document.getElementById('withoutLocation').textContent = withoutLocation;
        }

        // Fit map to show all markers
        function fitMapToMarkers() {
            if (!map) return;
            
            const markerValues = Object.values(markers);
            if (markerValues.length === 0) return;
            
            const group = L.featureGroup(markerValues);
            map.fitBounds(group.getBounds(), { padding: [50, 50] });
        }

        // Update bus table
        function updateBusTableAdmin(buses) {
            const tableBody = document.getElementById('busTableBody');
            if (!tableBody) return;
            
            if (buses.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="7" style="text-align: center;">No buses available</td></tr>';
                return;
            }
            
            tableBody.innerHTML = '';
            
            buses.forEach(bus => {
                const row = document.createElement('tr');
                const hasValidCoords = bus.latitude && bus.longitude && 
                                      !isNaN(parseFloat(bus.latitude)) && 
                                      !isNaN(parseFloat(bus.longitude)) &&
                                      parseFloat(bus.latitude) !== 0 &&
                                      parseFloat(bus.longitude) !== 0;
                
                const location = hasValidCoords 
                    ? `${parseFloat(bus.latitude).toFixed(4)}, ${parseFloat(bus.longitude).toFixed(4)}`
                    : 'Not Available';
                
                const mapStatus = hasValidCoords 
                    ? '<span class="badge badge-success">On Map</span>'
                    : '<span class="badge badge-warning">No Location</span>';
                
                row.innerHTML = `
                    <td>${bus.bus_number || 'N/A'}</td>
                    <td>${bus.bus_name || 'N/A'}</td>
                    <td>${bus.route || 'N/A'}</td>
                    <td><span class="badge ${bus.status === 'active' ? 'badge-success' : 'badge-danger'}">${bus.status || 'N/A'}</span></td>
                    <td>${location}</td>
                    <td>${mapStatus}</td>
                    <td>
                        ${hasValidCoords ? 
                            `<button onclick="focusBusAdmin(${bus.bus_id})" class="btn btn-sm btn-primary">View on Map</button>` : 
                            '<button disabled class="btn btn-sm btn-secondary">No Location</button>'}
                    </td>
                `;
                tableBody.appendChild(row);
            });
        }

        // Focus on specific bus
        function focusBusAdmin(busId) {
            const bus = busData.find(b => b.bus_id == busId);
            if (bus && bus.latitude && bus.longitude) {
                map.setView([parseFloat(bus.latitude), parseFloat(bus.longitude)], 16);
                if (markers[busId]) {
                    markers[busId].openPopup();
                }
            }
        }

        // Search buses function
        function searchBuses() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const filteredBuses = busData.filter(bus => 
                (bus.bus_number && bus.bus_number.toLowerCase().includes(searchTerm)) ||
                (bus.bus_name && bus.bus_name.toLowerCase().includes(searchTerm)) ||
                (bus.route && bus.route.toLowerCase().includes(searchTerm))
            );
            updateBusTableAdmin(filteredBuses);
        }
    </script>
</body>
</html>