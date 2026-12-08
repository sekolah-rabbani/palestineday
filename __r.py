import pymupdf
for f,out in [("__pdf_daftar.pdf","__pd.png"),("__pdf_tiket.pdf","__pt.png")]:
    d = pymupdf.open(f); print(f, "->", d.page_count, "halaman")
    t = d[0].get_text()
    for k in ["Rincian Tagihan","Rincian Pembayaran","Total yang harus dibayar","Total dibayar","Lihat"]:
        print(f"   {k:28s}: {'ada' if k.lower() in t.lower() else '-'}")
    d[0].get_pixmap(dpi=105).save(out); d.close()
