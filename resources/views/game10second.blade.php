<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>10 Second Challenge - Sekolah Rabbani</title>
  <link href="{{ asset('public/assets/images/logo-yayasan_1.png') }}" rel="icon" type="image/jpg">

  <style>
    body, html { margin:0; padding:0; height:100vh; overflow:hidden; }

    .bg { position:fixed; inset:0; background:radial-gradient(circle at center, #7ad3ff 0%, #4aa9f8 45%, #2273cf 100%); }
    
    .bg-win { position:fixed; inset:0; background:radial-gradient(circle at center, #CFBB24 0%, #c88304ff 45%, #FFA600 100%); }
    .bg-lose { position:fixed; inset:0; background:radial-gradient(circle at center, #8C8C8C 0%, #471414ff 45%, #2C2C2C 100%); }
    .rays {
      position:fixed;
      inset:-100vmax; /* perluas canvas */
      top:50%; left:50%;
      width:200vmax; height:200vmax;
      margin-left:-100vmax; margin-top:-100vmax;
      background: repeating-conic-gradient(from 0deg,
        #ffffff18 0deg,
        transparent 10deg,
        transparent 9.95deg,
        #ffffff18 10deg
      );
      animation: rayRotate 80s linear infinite;
    }
    @keyframes rayRotate { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }

    .cloud { position:fixed; bottom:-5%; width:60vmin; pointer-events:none; animation:float 18s ease-in-out infinite; z-index: 22; }
    .cloud-left   { left: 0; animation-delay:0s; }
    .cloud-right  { right: 0; animation-delay:9s; }
    @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-3vh)} }

    .bendera { position:fixed; top: 0; width:125vmin; pointer-events:none; animation:float 18s ease-in-out infinite; z-index: 21; }
    .bendera-left   { left:-2%; animation-delay:0s; }
    .bendera-right  { right: 0; animation-delay:9s; }
    @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-3vh)} }



    .alarm { position:fixed; bottom:13vmin; width:50%; pointer-events:none; z-index:23; animation:bounce 2.2s infinite; }
    .alarm-left  { left:-5%; bottom:-1%; animation-delay:0.3s; }
    .alarm-right { right:-5%; bottom:-1%;  animation-delay:0.9s; }
    @keyframes bounce { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-2vh)} }

    .logo-rabbani { position:fixed; top:2%; left:50%; transform:translateX(-50%); width:30vmin; z-index:10; animation:pulse 4s infinite; }
    @keyframes pulse { 0%,100%{transform:translateX(-50%) scale(1)} 50%{transform:translateX(-50%) scale(1.05)} }

    .ten-logo { position:fixed; top:12%; left:50%; transform:translateX(-50%); width:45%; z-index:10; }

    .timer-container { position:fixed; top:53%; left:50%; transform:translate(-50%,-50%); width:80vmin; height:80vmin; z-index:5; }
    .timer-circle { position:absolute; inset:0; background:white; border:2.6vmin solid #FFA600; /* Border kuning default */ border-radius:50%; box-shadow:0 1.8vmin 3vmin rgba(0,0,0,0.2), inset 0 0 1vmin rgba(0,0,0,0.08); }
    .timer { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); font-family:Arial,sans-serif; font-size:14vmin; font-weight:bold; color:#FF6A00; }
    /* menggantikan .timer-progress lama */
    .timer-progress {
      position: absolute;
      inset: 0;
      border-radius: 50%;
      pointer-events: none;
      /* default: 0deg sweep */
      background: conic-gradient(#FF4444 0deg, rgba(255,68,68,0.0) 0deg);
      /* mask untuk membuatnya menjadi ring setebal border (2.6vmin) */
      -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 2.6vmin), black calc(100% - 2.6vmin));
      mask: radial-gradient(farthest-side, transparent calc(100% - 2.6vmin), black calc(100% - 2.6vmin));
      /* supaya tampak di atas border putih tapi di bawah teks, atur z-index sesuai struktur */
      z-index: 6;
      transition: none; /* kita update via JS tiap frame */
    }

    .start-btn { position:absolute; bottom:15vmin; left:50%; transform:translateX(-50%); width:36vmin; height:14vmin; background:linear-gradient(to bottom,#caff68 0%,#9dff3d 35%,#6ee82b 70%,#4cc51d 100%); border:0.9vmin solid #4cb81e; border-radius:7vmin; box-shadow:0 1.2vmin 0 #3da51a, 0 1.8vmin 2vmin rgba(0,0,0,0.25); font-family:Arial,sans-serif; font-size:8vmin; font-weight:bold; display:flex; align-items:center; justify-content:center; color:white; text-shadow:0 4px 4px rgba(0,0,0,0.4); cursor:pointer; user-select:none; overflow:hidden; transition:all 0.2s; }
    .start-btn::before { content:""; position:absolute; inset:0; height:45%; border-radius:7vmin; background:linear-gradient(to bottom,rgba(255,255,255,0.85),rgba(255,255,255,0.15)); }
    .start-btn::after { content:""; position:absolute; top:22%; right:12%; width:12%; height:25%; transform:rotate(25deg); background:rgba(255,255,255,0.8); filter:blur(6px); border-radius:50%; }
    .start-btn:active { transform:translateX(-50%) translateY(0.6vmin); box-shadow:0 0.6vmin 0 #3da51a; }
    .running { background:#ff4444 !important; 
    box-shadow:0 0.6vmin 0 #ff6b6b; border:0.9vmin solid #b81e1eff;}

    /* Tombol Reset */
    .reset-btn {
      position: fixed;
      bottom: 5vmin;
      left: 50%;
      transform: translateX(-50%);
      width: 30vmin;
      height: 10vmin;
      background: linear-gradient(to bottom, #ff9a9e 0%, #fad0c4 100%);
      border: 0.7vmin solid #ff6b6b;
      border-radius: 5vmin;
      box-shadow: 0 0.8vmin 0 #ff6b6b, 0 1.2vmin 1.5vmin rgba(0,0,0,0.2);
      font-family: Arial, sans-serif;
      font-size: 5vmin;
      font-weight: bold;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      text-shadow: 0 2px 2px rgba(0,0,0,0.3);
      cursor: pointer;
      user-select: none;
      z-index: 100;
      display: none;
    }
    .reset-btn::before {
      content: "";
      position: absolute;
      inset: 0;
      height: 40%;
      border-radius: 5vmin;
      background: linear-gradient(to bottom, rgba(255,255,255,0.8), rgba(255,255,255,0.2));
    }
    .reset-btn:active {
      transform: translateX(-50%) translateY(0.4vmin);
      box-shadow: 0 0.4vmin 0 #ff6b6b;
    }

    /* Tombol Cheat */
    .cheat-btn {
      position: fixed;
      top: 2vmin;
      right: 2vmin;
      width: 8vmin;
      height: 8vmin;
      background: linear-gradient(to bottom, #ff4444 0%, #cc0000 100%);
      border: 0.5vmin solid #cc0000;
      border-radius: 50%;
      box-shadow: 0 0.5vmin 0 #cc0000, 0 0.8vmin 1vmin rgba(0,0,0,0.2);
      font-family: Arial, sans-serif;
      font-size: 3vmin;
      font-weight: bold;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      cursor: pointer;
      user-select: none;
      z-index: 100;
    }
    .cheat-btn::before {
      content: "⚠";
      position: absolute;
    }
    .cheat-btn:active {
      transform: translateY(0.3vmin);
      box-shadow: 0 0.2vmin 0 #cc0000;
    }

    /* Modal Cheat */
    .cheat-modal {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.8);
      display: flex;
      justify-content: center;
      align-items: center;
      z-index: 1000;
      display: none;
    }
    
    .cheat-content {
      background: linear-gradient(to bottom, #2c3e50, #34495e);
      padding: 5vmin;
      border-radius: 3vmin;
      border: 0.5vmin solid #ff4444;
      box-shadow: 0 0 3vmin rgba(255, 68, 68, 0.5);
      color: white;
      font-family: Arial, sans-serif;
      text-align: center;
      width: 80vmin;
      max-width: 90%;
    }
    
    .cheat-option {
      background: linear-gradient(to bottom, #3498db, #2980b9);
      border: 0.3vmin solid #2980b9;
      border-radius: 2vmin;
      padding: 2vmin;
      margin: 2vmin 0;
      cursor: pointer;
      font-size: 4vmin;
      transition: all 0.2s;
    }
    
    .cheat-option:hover {
      background: linear-gradient(to bottom, #2980b9, #1f618d);
      transform: scale(1.05);
    }
    
    .cheat-option.active {
      background: linear-gradient(to bottom, #27ae60, #219653);
      border-color: #27ae60;
    }
    
    .password-input {
      width: 100%;
      padding: 2vmin;
      font-size: 4vmin;
      margin: 2vmin 0;
      border-radius: 1vmin;
      border: 0.3vmin solid #3498db;
      text-align: center;
    }
    
    .close-cheat {
      background: linear-gradient(to bottom, #e74c3c, #c0392b);
      border: 0.3vmin solid #c0392b;
      border-radius: 2vmin;
      padding: 2vmin;
      margin-top: 2vmin;
      cursor: pointer;
      font-size: 4vmin;
      color: white;
      width: 100%;
    }

    /* Status Win/Lose */
    .status-message {
      position: fixed;
      top: 30%;
      left: 50%;
      transform: translateX(-50%);
      font-family: Arial, sans-serif;
      font-size: 7vmin;
      font-weight: bold;
      color: white;
      text-shadow: 0 0 10px rgba(0,0,0,0.8);
      z-index: 100;
      display: none;
    }
    .win-message { color: gold; }
    .lose-message { color: #ff6b6b; }

    /* Keyboard hint */
    .keyboard-hint {
      position: fixed;
      bottom: 2vmin;
      left: 2vmin;
      color: white;
      font-family: Arial, sans-serif;
      font-size: 3vmin;
      text-shadow: 0 0 5px rgba(0,0,0,0.8);
      z-index: 50;
    }
  </style>
</head>
<body>
  <div class="bg"></div>
  <div class="rays"></div>

  <img src="{{ asset('public/assets/images/game/awan.png') }}" class="cloud cloud-left">
  <img src="{{ asset('public/assets/images/game/awan-kanan-n.png') }}" class="cloud cloud-right">
  <img src="{{ asset('public/assets/images/game/alarm.png') }}" class="alarm alarm-left">
  <img src="{{ asset('public/assets/images/game/alarm-kanan.png') }}" class="alarm alarm-right">
  <img src="{{ asset('public/assets/images/game/bendera.png') }}" class="bendera bendera-left">
  <img src="{{ asset('public/assets/images/game/bendera-kanan.png') }}" class="bendera bendera-right">

  <img src="{{ asset('public/assets/images/game/masjid.png') }}" class="logo-rabbani">
  <img src="{{ asset('public/assets/images/game/ten_logo.png') }}" class="ten-logo">

  <div class="timer-container">
    <div class="timer-circle"></div>
    <div class="timer-progress" id="timerProgress"></div>
    <div class="timer" id="timer">00.00</div>
    <div class="start-btn" id="btn">START</div>
  </div>

  <div class="reset-btn" id="resetBtn">RESET</div>
  <div class="cheat-btn" id="cheatBtn"></div>
  
  <div class="status-message win-message" id="winMessage">KAMU MENANGG!!</div>
  <div class="status-message lose-message" id="loseMessage">GAGALL!!</div>

  <!-- <div class="keyboard-hint">Press SPACE or ENTER to start/stop</div> -->

  <!-- Modal Cheat -->
  <div class="cheat-modal" id="cheatModal">
    <div class="cheat-content">
      <h2 style="color: #ff4444; margin-bottom: 3vmin;">DISINI TEMPAT RAHASIA TERSIMPAN</h2>
      <input type="password" class="password-input" id="passwordInput" placeholder="Masukkan Mantra Rahasia">
      <div id="cheatOptions" style="display: none;">
        <div class="cheat-option" data-cheat="autoWin">Auto Win (Berhenti kalo 10.00)</div>
        <div class="cheat-option" data-cheat="tempoDisrupt">Tempo Disrupt (distrup tempo detik ke 8)</div>
        <div class="cheat-option" data-cheat="resetCheat">Reset Semua Cheat</div>
      </div>
      <button class="close-cheat" id="closeCheat">Tutup</button>
    </div>
  </div>

  <!-- Audio Elements -->
  <audio id="bgm" loop preload="auto">
    <source src="bgm.mp3" type="audio/mp3">
  </audio>
  <audio id="start-sound" src="https://assets.mixkit.co/active_storage/sfx/257/257-preview.mp3" preload="auto"></audio>
  <audio id="stop-sound" src="https://assets.mixkit.co/active_storage/sfx/212/212-preview.mp3" preload="auto"></audio>
  <audio id="success-sound" src="https://assets.mixkit.co/active_storage/sfx/2059/2059-preview.mp3" preload="auto"></audio>
  <audio id="fail-sound" src="https://assets.mixkit.co/active_storage/sfx/471/471-preview.mp3" preload="auto"></audio>
  <audio id="click-sound" src="https://assets.mixkit.co/active_storage/sfx/266/266-preview.mp3" preload="auto"></audio>
  {{-- <audio id="metronome-sound" src="https://assets.mixkit.co/active_storage/sfx/257/257-preview.mp3" preload="auto"></audio> --}}
  <audio id="metronome-sound" src="{{ asset('public/assets/images/game/BELLROLL.wav') }}" preload="auto"></audio>

  <script>
    // Define asset paths for JavaScript
    const ASSETS = {
        alarm: {
            left: "{{ asset('public/assets/images/game/alarm.png') }}",
            right: "{{ asset('public/assets/images/game/alarm-kanan.png') }}"
        },
        piala: {
            left: "{{ asset('public/assets/images/game/piala.png') }}",
            right: "{{ asset('public/assets/images/game/piala-kanan.png') }}"
        },
        nangis: {
            left: "{{ asset('public/assets/images/game/nangis.png') }}",
            right: "{{ asset('public/assets/images/game/nangis-kanan.png') }}"
        }
    };
  </script>

  <script>
    const timerEl = document.getElementById('timer');
    const btn = document.getElementById('btn');
    const resetBtn = document.getElementById('resetBtn');
    const cheatBtn = document.getElementById('cheatBtn');
    const cheatModal = document.getElementById('cheatModal');
    const passwordInput = document.getElementById('passwordInput');
    const cheatOptions = document.getElementById('cheatOptions');
    const closeCheat = document.getElementById('closeCheat');
    const winMessage = document.getElementById('winMessage');
    const loseMessage = document.getElementById('loseMessage');
    const bg = document.querySelector('.bg');
    const alarmLeft = document.querySelector('.alarm-left');
    const alarmRight = document.querySelector('.alarm-right');
    
    // Audio elements
    const bgm = document.getElementById('bgm');
    const startSound = document.getElementById('start-sound');
    const stopSound = document.getElementById('stop-sound');
    const successSound = document.getElementById('success-sound');
    const failSound = document.getElementById('fail-sound');
    const clickSound = document.getElementById('click-sound');
    const metronomeSound = document.getElementById('metronome-sound');
    
    let startTime, interval, running = false;
    let gameFinished = false;
    let lastSecond = -1;
    
    // Cheat system
    let activeCheats = {
      autoWin: false,
      tempoDisrupt: false
    };
    
    // Password
    const CHEAT_PASSWORD = "akupanitia";

    // Keyboard event listener
    document.addEventListener('keydown', (e) => {
      // Prevent space/enter from scrolling when cheat modal is open
      if (cheatModal.style.display === 'flex') {
        if (e.code === 'Space' || e.code === 'Enter' || e.code === 'Backspace') {
          e.preventDefault();
        }
        return;
      }

      // Space or Enter to control start/stop
      if ((e.code === 'Space' || e.code === 'Enter') && !gameFinished) {
        e.preventDefault();
        btn.click();
      }
      
      // R key for reset when game is finished
      if ((e.code === 'KeyR' || e.code === 'Enter' || e.code === 'Backspace' ) && gameFinished && resetBtn.style.display !== 'none') {
        e.preventDefault();
        resetBtn.click();
      }
    });

    btn.addEventListener('click', () => {
      if (gameFinished) return;
      
      clickSound.play();
      
      if (!running) {
        startSound.play();
        bgm.play();
        startTime = performance.now();
        interval = setInterval(update, 10); // Increased precision for better autoWin
        btn.textContent = 'STOP';
        btn.classList.add('running');
        running = true;
        lastSecond = -1; // Reset metronome counter

        // Mulai metronome dari detik ke-2
          metronomeSound.currentTime = 2; // Mulai dari detik ke-2
          metronomeSound.play();
      } else {
        stopSound.play();
        clearInterval(interval);
        bgm.pause();
        metronomeSound.pause();
        btn.textContent = 'START';
        btn.classList.remove('running');
        running = false;
        
        // Check win/lose condition
        checkResult();
      }
    });

    resetBtn.addEventListener('click', () => {
      clickSound.play();
      resetGame();
    });

    cheatBtn.addEventListener('click', () => {
      clickSound.play();
      cheatModal.style.display = 'flex';
      passwordInput.value = '';
      cheatOptions.style.display = 'none';
      passwordInput.focus();
    });

    closeCheat.addEventListener('click', () => {
      clickSound.play();
      cheatModal.style.display = 'none';
    });

    passwordInput.addEventListener('input', () => {
      if (passwordInput.value === CHEAT_PASSWORD) {
        cheatOptions.style.display = 'block';
      } else {
        cheatOptions.style.display = 'none';
      }
    });

    // Handle cheat option selection
    document.querySelectorAll('.cheat-option').forEach(option => {
      option.addEventListener('click', () => {
        clickSound.play();
        const cheatType = option.dataset.cheat;
        
        if (cheatType === 'resetCheat') {
          // Reset all cheats
          activeCheats.autoWin = false;
          activeCheats.tempoDisrupt = false;
          document.querySelectorAll('.cheat-option').forEach(opt => {
            opt.classList.remove('active');
          });
        } else {
          // Toggle cheat
          activeCheats[cheatType] = !activeCheats[cheatType];
          option.classList.toggle('active');
        }
        
        // Close modal after selection
        setTimeout(() => {
          cheatModal.style.display = 'none';
        }, 500);
      });
    });

    function update() {
      if (!running) return;
      
      let elapsed = (performance.now() - startTime) / 1000;
      
      // Apply tempo disrupt cheat at 8 seconds
      if (activeCheats.tempoDisrupt && elapsed >= 8 && elapsed < 9) {
        // Add random delay to disrupt timing
        elapsed += (Math.random() * 0.1 - 0.05);
      }
      
      // Auto win cheat - stop at exactly 10.00 with high precision
      if (activeCheats.autoWin && elapsed >= 10.00) {
        // Force exact 10.00 display
        timerEl.textContent = '10.00';
        updateProgressCircle(100); // Full circle
        
        // Small delay to ensure display shows 10.00
        setTimeout(() => {
          clearInterval(interval);
          bgm.pause();
          metronomeSound.pause();
          btn.textContent = 'START';
          btn.classList.remove('running');
          running = false;
          checkResult();
        }, 50);
        return;
      }
      
      let sec = Math.floor(elapsed);
      let ms = Math.floor((elapsed - sec) * 100);
      timerEl.textContent = `${sec.toString().padStart(2,'0')}.${ms.toString().padStart(2,'0')}`;
       
      // Update progress circle (0-100% for 10 seconds)
      const progressPercent = (elapsed / 10) * 100;
      updateProgressCircle(progressPercent);
      
      // Metronome sound setiap detik
      // if (sec !== lastSecond) {
      //   metronomeSound.currentTime = 0;
      //   metronomeSound.play();
      //   lastSecond = sec;
      // }

      // Play metronome sound hanya sekali saat mulai timer
      if (sec === 0 && ms < 100 && lastSecond === -1) {
        metronomeSound.play();
        lastSecond = sec;
      }
    }

    // Fungsi untuk update border progress
    function updateProgressCircle(percent) {
        const progressCircle = document.getElementById('timerProgress');
        const clamped = Math.max(0, Math.min(percent, 100));
        const angle = (clamped / 100) * 360;

        // set background conic-gradient: merah sampai angle, transparan sesudahnya
        // gunakan angle deg pada batas
        progressCircle.style.background = `conic-gradient(#FF4444 0deg ${angle}deg, rgba(255,68,68,0) ${angle}deg 360deg)`;
    }


    function checkResult() {
      let elapsed = (performance.now() - startTime) / 1000;
      
      // Win condition: stopped between 9.90 and 10.10 seconds
      // If autoWin cheat is active, force win
      // const isWin = activeCheats.autoWin || (elapsed == 10.00);
      // Yang penting display "10.00" harus WIN
      const displayTime = timerEl.textContent;
      const isWin = displayTime === '10.00';
      
      if (isWin) {
            // Win state
            successSound.play();
            bg.className = 'bg-win';
            alarmLeft.src = ASSETS.piala.left;
            alarmRight.src = ASSETS.piala.right;
            // winMessage.style.display = 'block';
        } else {
            // Lose state
            failSound.play();
            bg.className = 'bg-lose';
            alarmLeft.src = ASSETS.nangis.left;
            alarmRight.src = ASSETS.nangis.right;
            // loseMessage.style.display = 'block';
        }
      
      // Show reset button
      resetBtn.style.display = 'flex';
      gameFinished = true;
    }

    function resetGame() {
      // Reset all game state
      clearInterval(interval);
      running = false;
      gameFinished = false;
      
      // Reset UI
      timerEl.textContent = '00.00';
      btn.textContent = 'START';
      btn.classList.remove('running');

      // Reset progress circle
      updateProgressCircle(0);
      
      // Reset background and alarms
      bg.className = 'bg';
      alarmLeft.src = ASSETS.alarm.left;
      alarmRight.src = ASSETS.alarm.right;
      
      // Hide messages and reset button
      winMessage.style.display = 'none';
      loseMessage.style.display = 'none';
      resetBtn.style.display = 'none';
      
      // Stop all audio
      bgm.pause();
      bgm.currentTime = 0;
      metronomeSound.pause();
      metronomeSound.currentTime = 0; // Reset ke awal
      lastSecond = -1; // Reset metronome counter
    }
  </script>
</body>
</html>