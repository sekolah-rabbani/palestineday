import smtplib, ssl
from email.message import EmailMessage
msg = EmailMessage()
msg["Subject"] = "[TES] Cek kuota SMTP Palestine Day 2026"
msg["From"] = "PALESTINE DAY 2026 <palestinedayevent@rabbani.sch.id>"
msg["To"] = "palestineday2024@gmail.com"
msg.set_content("Uji otomatis status kuota email.")
try:
    s = smtplib.SMTP("smtp.gmail.com", 587, timeout=40)
    s.ehlo(); s.starttls(context=ssl.create_default_context()); s.ehlo()
    s.login("palestineday2024@gmail.com", "uguolfhpqgglvnkz")
    s.send_message(msg)
    print("HASIL: SEND OK - kuota masih tersedia")
    s.quit()
except smtplib.SMTPDataError as e:
    print("HASIL: KUOTA HABIS ->", e.smtp_code, e.smtp_error.decode("utf-8","ignore")[:120])
except Exception as e:
    print("HASIL: ERROR LAIN ->", type(e).__name__, str(e)[:160])
