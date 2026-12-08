import pymupdf, subprocess, os
# pakai playwright? tidak ada. Cek apakah ada chrome headless
for p in [r"C:\Program Files\Google\Chrome\Application\chrome.exe",
          r"C:\Program Files (x86)\Google\Chrome\Application\chrome.exe",
          r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe",
          r"C:\Program Files\Microsoft\Edge\Application\msedge.exe"]:
    print(("ADA  " if os.path.exists(p) else "tidak"), p)
