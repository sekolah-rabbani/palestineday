<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Favicons -->
    <link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">
    <title>Coming Soon</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@500;700&display=swap');
        
        body {
            margin: 0;
            height: 100vh;
            background: linear-gradient(135deg, #000, #C8102E 30%, #fff 50%, #006400 70%, #000);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            max-width: 480px;
            margin: auto !important;
        }
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .glass {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.2);
            padding: 50px 60px;
            text-align: center;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            max-width: 600px;
        }
        h1 {
            font-size: 4.5rem;
            margin: 0;
            color: #fff;
            text-shadow: 0 0 20px rgba(200,16,46,0.8);
        }
        .flag { font-size: 3rem; margin: 20px 0; width: 10%}
        .countdown {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 40px 0;
        }
        .box {
            background: rgba(0,0,0,0.4);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 15px;
            min-width: 90px;
            font-size: 2.8rem;
            font-weight: 700;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .label {
            font-size: 0.9rem;
            margin-top: 8px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #C8102E;
        }
        .footer {
            font-size: 1.2rem;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="glass">
        <h1>Coming Soon</h1>
        <p>Kami sedang mempersiapkan sesuatu yang spesial</p>
        <img src="https://images.emojiterra.com/google/android-11/512px/1f1f5-1f1f8.png" class="flag" alt="Palestine flag">
        
        <div class="countdown">
            <div class="box"><span id="days">00</span><div class="label">Hari</div></div>
            <div class="box"><span id="hours">00</span><div class="label">Jam</div></div>
            <div class="box"><span id="minutes">00</span><div class="label">Menit</div></div>
            <div class="box"><span id="seconds">00</span><div class="label">Detik</div></div>
        </div>
        
        <p class="footer">From the river to the sea<br>Palestine will be free</p>
    </div>

    <script>
        const launchDate = new Date('2025-12-23T14:00:00').getTime();
        setInterval(() => {
            const distance = launchDate - new Date().getTime();
            const days = Math.floor(distance / (86400000));
            const hours = Math.floor((distance % 86400000) / 3600000);
            const minutes = Math.floor((distance % 3600000) / 60000);
            const seconds = Math.floor((distance % 60000) / 1000);
            
            document.getElementById('days').textContent = days.toString().padStart(2,'0');
            document.getElementById('hours').textContent = hours.toString().padStart(2,'0');
            document.getElementById('minutes').textContent = minutes.toString().padStart(2,'0');
            document.getElementById('seconds').textContent = seconds.toString().padStart(2,'0');
        }, 1000);
    </script>
</body>
</html>