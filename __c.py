import pymupdf
for f in ["_contoh/1-daftar-pendaftar-kolektif.pdf","_contoh/2-daftar-tiket-kolektif.pdf"]:
    d = pymupdf.open(f)
    print(f.split("/")[-1], "->", d.page_count, "halaman")
    for i in range(d.page_count):
        t = d[i].get_text()
        print(f"   hal{i+1}: ttd={'ya' if 'Tri Apriliyani' in t else '-'} qris={'ya' if 'QRIS' in t else '-'}")
    d.close()
