import smtplib, ssl, socket
from email.message import EmailMessage
HOST="smtp.gmail.com"; PORT=587
USER="palestineday2024@gmail.com"; PWD="uguolfhpqgglvnkz"
FROM="palestinedayevent@rabbani.sch.id"
TO="palestineday2024@gmail.com"
msg=EmailMessage()
msg["Subject"]="[TES] Cek status kuota SMTP Palestine Day 2026"
msg["From"]="PALESTINE DAY 2026 <%s>" % FROM
msg["To"]=TO
msg.set_content("Email uji otomatis untuk memeriksa apakah SMTP Gmail menerima pengiriman saat ini.")
try:
    s=smtplib.SMTP(HOST,PORT,timeout=30)
    s.ehlo()
    s.starttls(context=ssl.create_default_context())
    s.ehlo()
    s.login(USER,PWD)
    print("LOGIN OK")
    s.send_message(msg)
    print("SEND OK: server menerima email uji")
    s.quit()
except smtplib.SMTPAuthenticationError as e:
    print("AUTH ERROR:", e.smtp_code, e.smtp_error)
except smtplib.SMTPDataError as e:
    print("DATA ERROR:", e.smtp_code, e.smtp_error)
except smtplib.SMTPRecipientsRefused as e:
    print("RECIPIENT REFUSED:", e.recipients)
except Exception as e:
    print("ERROR:", type(e).__name__, e)
