async function fetchDevices() {
    try {
        const res = await fetch("api_devices.php");
        const devices = await res.json();
        renderDevices(devices);
        document.getElementById("lastUpdate").textContent =
            "Last checked: " + new Date().toLocaleTimeString();
    } catch (err) {
        console.error("Fetch error:", err);
    }
}

function getBatteryColor(level) {
    if (level === null || level === undefined) return "#888";
    if (level > 75) return "#4caf50";
    if (level > 50) return "#8bc34a";
    if (level > 25) return "#ff9800";
    if (level > 10) return "#f44336";
    return "#b71c1c";
}

function renderDevices(devices) {
    const grid = document.getElementById("deviceGrid");
    const loading = document.getElementById("loading");
    loading.style.display = "none";

    if (devices.length === 0) {
        grid.innerHTML = '<div class="empty">No devices registered yet.</div>';
        return;
    }

    grid.innerHTML = devices.map(d => {
        const level = Number(d.BatteryLevel);
        const temperature = d.Temperature;
        const pct = !isNaN(level) ? level.toFixed(0) + "%" : "N/A";
        const color = getBatteryColor(isNaN(level) ? null : level);
        const updated = d.LastUpdated
            ? d.LastUpdated
            : "Unknown";

        const chargingIcon = d.Charging == 1
            ? '<span class="charging-badge">⚡ Charging</span>'
            : '';
        
        // <span class="device-type">${escapeHtml(d.DeviceType || "Unknown")}</span>
        
        
        if (d.Charging == 1) {
            return  `
                <div class="card">
                    <div class="card-header">
                        <span class="device-name">${escapeHtml(d.DeviceName)}</span>
                        
                    </div>
                    <div class="battery-section">
                        <div class="battery-label">${pct} ${chargingIcon}</div>
                    <div class="battery-outer">
                        <div class="battery-inner" style="width:${Math.min(Math.max(level || 0, 0), 100)}%;background:${color}"></div>
                    </div>
                    </div>
                    <div class="card-footer">Last seen: ${updated} <br>Temperature: ${temperature}</div>
                </div>
            `;
        } else return `
                <div class="card">
                    <div class="card-header">
                        <span class="device-name">${escapeHtml(d.DeviceName)}</span>
                        
                    </div>
                    <div class="battery-section">
                        <div class="battery-label">${pct}</div>
                    <div class="battery-outer">
                        <div class="battery-inner" style="width:${Math.min(Math.max(level || 0, 0), 100)}%;background:${color}"></div>
                        <div class="battery-tip"></div>
                    </div>
                    </div>
                    <div class="card-footer">Last seen: ${updated} <br>Temperature: ${temperature}</div>
                </div>
        `;

    }).join("");
}

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}

fetchDevices();
setInterval(fetchDevices, 3000);
