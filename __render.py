import pymupdf
for f, out in [("__pdf_daftar.pdf","__daftar.png"), ("__pdf_tiket.pdf","__tiket.png")]:
    d = pymupdf.open(f)
    p = d[0]
    pix = p.get_pixmap(dpi=110)
    pix.save(out)
    print(f, "halaman:", d.page_count, "->", out, pix.width, "x", pix.height)
    # teks
    t = p.get_text()
    for kata in ["Lihat Tiket","QRIS","Cara Pembayaran","Kode unik","Total yang harus dibayar","Rincian Tagihan","SUHO"]:
        print(f"   {kata:30s}: {'ada' if kata.lower() in t.lower() else 'TIDAK'}")
    d.close()
