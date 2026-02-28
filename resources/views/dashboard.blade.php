<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Device Dashboard (Live Monitoring)
        </h2>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 w-full">

        <!-- ===================== -->
        <!-- TOP STATUS ROW (3 COL) -->
        <!-- ===================== -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">

            <!-- Helmet Status -->
            <div id="helmet-box"
                 class="p-6 rounded-xl shadow-lg text-center font-bold text-white text-2xl flex items-center justify-center bg-gray-400 transition-all duration-300">
                Loading...
            </div>

            <!-- Current Time -->
            <div class="p-6 rounded-xl shadow-lg text-center bg-white flex items-center justify-center">
                <div>
                    <div class="text-gray-500 text-sm">Current Time</div>
                    <div id="current-time" class="text-3xl font-bold text-gray-800">
                        --:--:--
                    </div>
                </div>
            </div>

            <!-- Average Speed -->
            <div class="p-6 rounded-xl shadow-lg text-center bg-white flex items-center justify-center">
                <div>
                    <div class="text-gray-500 text-sm">Average Speed</div>
                    <div id="avg-speed" class="text-3xl font-bold text-blue-600">
                        0 km/h
                    </div>
                </div>
            </div>

        </div>
<!-- ================= TELEGRAM SETTINGS ================= -->
<div class="bg-white p-6 rounded-xl shadow mb-8">

    <h3 class="text-lg font-bold mb-4">Telegram Recipients</h3>

    <form method="POST" action="{{ route('telegram.store') }}" class="flex gap-4 mb-6">
        @csrf
        <input type="text" name="name"
               placeholder="Recipient Name"
               class="border p-2 rounded w-1/3" required>

        <input type="text" name="chat_id"
               placeholder="Telegram Chat ID"
               class="border p-2 rounded w-1/3" required>

        <button class="bg-blue-500 text-white px-4 py-2 rounded">
            Add
        </button>
    </form>

    @foreach($recipients as $recipient)
        <div class="flex justify-between items-center border p-3 mb-2 rounded">
            <div>
                <strong>{{ $recipient->name }}</strong>
                <div class="text-sm text-gray-500">
                    Chat ID: {{ $recipient->chat_id }}
                </div>
            </div>

            <form method="POST"
                  action="{{ route('telegram.delete', $recipient->id) }}">
                @csrf
                @method('DELETE')
                <button class="bg-red-500 text-white px-3 py-1 rounded">
                    Delete
                </button>
            </form>
        </div>
    @endforeach

</div> 

<div class="bg-white p-6 rounded-xl shadow mb-8">
    <h3 class="text-lg font-bold mb-4">Manual Telegram Control</h3>

    <div class="flex gap-4">

        <!-- Send Last Info -->
        <button onclick="sendLastInfo()"
                class="bg-blue-600 text-white px-4 py-2 rounded">
            1️⃣ Send Last Info
        </button>

        <!-- Send Current Info -->
        <button onclick="sendCurrentInfo()"
                class="bg-green-600 text-white px-4 py-2 rounded">
            2️⃣ Send Current Info
        </button>

    </div>
</div>
        <!-- ===================== -->
        <!-- GOOGLE MAP -->
        <!-- ===================== -->
        <div class="rounded-xl overflow-hidden shadow-lg" style="width: 100%; height: 500px;">
            @php
                $centerLat = $devices->first()->lat ?? 14.333;
                $centerLng = $devices->first()->lng ?? 121.0;
            @endphp

            <iframe
                id="map-iframe"
                width="100%"
                height="100%"
                frameborder="0"
                style="border:0"
                src="https://maps.google.com/maps?q={{ $centerLat }},{{ $centerLng }}&z=15&output=embed"
                allowfullscreen>
            </iframe>
        </div>

    </div>

    <!-- Axios -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

    <script>
        // =========================
        // LIVE CLOCK
        // =========================
        function updateClock() {
            const now = new Date();
            document.getElementById('current-time').innerText =
                now.toLocaleTimeString();
        }

        setInterval(updateClock, 1000);
        updateClock();
function sendLastInfo() {
    axios.post("{{ route('telegram.sendLast') }}")
        .then(response => {
            alert("✅ Last info sent to Telegram!");
        })
        .catch(error => {
            alert("❌ Failed to send.");
        });
}

function sendCurrentInfo() {
    axios.post("{{ route('telegram.sendCurrent') }}")
        .then(response => {

            if (response.data.helmet_off) {
                alert("⚠️ Helmet is OFF. Cannot send current info.");
                return;
            }

            alert("✅ Current info sent to Telegram!");

        })
        .catch(error => {
            alert("❌ Failed to send.");
        });
}

        // =========================
        // UPDATE HELMET + SPEED
        // =========================
        function updateHelmetStatus() {
            axios.get("{{ route('device.latest-status') }}")
                .then(function(response) {

                    const equipped = response.data.equipped;
                    const avgSpeed = response.data.avg_speed ?? 0;

                    const box = document.getElementById('helmet-box');
                    const speedEl = document.getElementById('avg-speed');

                    // Helmet UI
                    if (equipped) {
                        box.textContent = "🪖 Helmet On";
                        box.classList.remove('bg-red-500', 'bg-gray-400');
                        box.classList.add('bg-green-500');
                    } else {
                        box.textContent = "⚠️ Helmet Off";
                        box.classList.remove('bg-green-500', 'bg-gray-400');
                        box.classList.add('bg-red-500');
                    }

                    // Speed UI
                    speedEl.textContent = avgSpeed + " km/h";

                })
                .catch(function(error) {
                    console.error("Error fetching status:", error);
                });
        }

        // Initial load
        updateHelmetStatus();

        // Refresh every 5 seconds
        setInterval(updateHelmetStatus, 5000);


        // =========================
        // UPDATE MAP LOCATION
        // =========================
        function updateMapLocation() {
            axios.get("{{ route('device.latest-status') }}")
                .then(function(response) {

                    const lat = response.data.lat ?? 14.333;
                    const lng = response.data.lng ?? 121.0;

                    const iframe = document.getElementById('map-iframe');
                    iframe.src =
                        `https://maps.google.com/maps?q=${lat},${lng}&z=15&output=embed`;
                });
        }

        setInterval(updateMapLocation, 10000);

    </script>
</x-app-layout>