import pymupdf
d = pymupdf.open("_contoh/1-daftar-pendaftar-kolektif.pdf")
d[0].get_pixmap(dpi=110).save("__final1.png"); d.close()
d = pymupdf.open("_contoh/2-daftar-tiket-kolektif.pdf")
d[0].get_pixmap(dpi=110).save("__final2.png"); d.close()
print("ok")
