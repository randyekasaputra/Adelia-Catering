"""Validasi CSV offline; Python standard library, tanpa koneksi database."""
import csv, collections as C, pathlib, hashlib, math
from datetime import date
p=pathlib.Path(__file__).resolve().parent

def read(n):
    with (p/n).open(encoding='utf-8-sig',newline='') as f: return list(csv.DictReader(f))
M=read('01_MAPPING_MENU.csv'); H=read('02_HPP_ESTIMASI.csv'); T=read('03_HEADER_TRANSAKSI.csv'); D=read('04_DETAIL_IMPOR.csv'); W=read('06_REFERENSI_WSM.csv'); K=read('07_KALENDER_KAPASITAS.csv')
m={r['id_katalog']:r for r in M}; h={r['id_katalog']:r for r in H}; t={r['invoice_no']:r for r in T}; g=C.defaultdict(list); q=C.Counter(); f=C.defaultdict(set); day=C.Counter(); dayorders=C.Counter(); checks=[]
def check(label,ok,value=''):
    checks.append((label,str(value),'LULUS' if ok else 'GAGAL'))
check('Master: ID unik',len(m)==len(M)==213,len(m));check('Alias unik',len({r['nama_impor_unik'].strip().casefold() for r in M})==213,213)
check('HPP lengkap & estimasi',len(h)==len(H)==206 and all(int(r['total_hpp'])==sum(int(r[c]) for c in ('ingredient_cost','packaging_cost','direct_labor_cost','overhead_cost')) and r['is_actual']=='0' and 0<int(r['surplus_estimasi_rp'])<1000 and int(m[r['id_katalog']]['harga_min_rp'])-int(r['total_hpp'])-int(r['nonproduksi_estimasi_rp'])==int(r['surplus_estimasi_rp']) for r in H),len(H))
check('Header unik',len(t)==len(T)==1500,len(t));check('Distribusi tahunan',C.Counter(r['tahun_acara'] for r in T)=={'2023':450,'2024':500,'2025':550},dict(C.Counter(r['tahun_acara'] for r in T)))
check('Detail unik & FK sumber',len(D)==len({(r['invoice_no'],r['transaction_date'],r['id_katalog']) for r in D})==3198 and all(r['invoice_no'] in t and r['id_katalog'] in h for r in D),len(D))
check('Kunci nama importer unik setelah alias',len({(r['invoice_no'],r['transaction_date'],r['menu_name'].strip().casefold()) for r in D})==len(D),len(D))
ok=True
for r in D:
    i=r['id_katalog']; n=int(r['qty']); g[r['invoice_no']].append(r);q[i]+=n;f[i].add(r['invoice_no']); a=h[i];b=m[i];head=t[r['invoice_no']]
    ok &= n>0 and r['menu_name']==b['nama_impor_unik'] and r['nama_katalog']==b['nama_katalog'] and r['tanggal_pesan']==head['tanggal_pesan'] and r['tanggal_acara']==r['transaction_date']==head['transaction_date'] and int(r['unit_price'])==int(b['harga_min_rp'])==int(b['harga_max_rp']) and n*int(r['unit_price'])==int(r['subtotal']) and int(r['hpp_unit'])==int(a['total_hpp']) and n*int(r['hpp_unit'])==int(r['hpp_total']) and int(r['nonproduksi_unit'])==int(a['nonproduksi_estimasi_rp']) and n*int(r['nonproduksi_unit'])==int(r['nonproduksi_total']) and int(r['subtotal'])-int(r['hpp_total'])-int(r['nonproduksi_total'])==int(r['surplus_estimasi']) and int(r['faktor_kapasitas'])==int(b['faktor_kapasitas']) and n*int(r['faktor_kapasitas'])==int(r['beban_porsi_pcs'])
check('Detail: harga, HPP, biaya, surplus, kapasitas',ok)
check('Header = total detail',all(g[r['invoice_no']] and all(int(r[a])==sum(int(x[b]) for x in g[r['invoice_no']]) for a,b in [('total_rp','subtotal'),('hpp_total_rp','hpp_total'),('nonproduksi_total_rp','nonproduksi_total'),('surplus_estimasi_rp','surplus_estimasi'),('beban_porsi_pcs','beban_porsi_pcs')]) for r in T))
check('Tanggal & lead time',all(date(2023,1,1)<=date.fromisoformat(r['tanggal_pesan'])<=date.fromisoformat(r['tanggal_acara'])<=date(2025,12,31) and r['transaction_date']==r['tanggal_acara'] and (date.fromisoformat(r['tanggal_acara'])-date.fromisoformat(r['tanggal_pesan'])).days==int(r['lead_time_hari'])>=3 for r in T))
for r in T: day[r['tanggal_acara']]+=int(r['beban_porsi_pcs']);dayorders[r['tanggal_acara']]+=1
check('Kapasitas maksimal per tanggal acara',max(day.values())<=2500,max(day.values()))
check('Kalender 1096 hari dan rekonsiliasi',len({r['tanggal'] for r in K})==len(K)==1096 and all(day[r['tanggal']]==int(r['beban_porsi_pcs']) and dayorders[r['tanggal']]==int(r['jumlah_pesanan']) and 2500-day[r['tanggal']]==int(r['sisa_kapasitas']) and int(r['kapasitas_maks'])==2500 for r in K))
check('Semua data transaksi ditandai sintetis/test',all(r['is_test']=='1' and r['status_data']=='SINTETIS' for r in T+D))
orig=read('referensi_v3/DETAIL_TRANSAKSI.csv'); new={(r['invoice_no'],r['id_katalog']):r for r in D}
check('Detail V3 tidak berubah (kecuali alias impor)',len(orig)==len(D) and all(all(new[(r['invoice_no'],r['id_katalog'])]['nama_katalog' if key=='menu_name' else key]==v for key,v in r.items()) for r in orig))
orig=read('referensi_v3/TRANSAKSI.csv');check('Header V3 tidak berubah',len(orig)==len(T) and all(all(t[r['invoice_no']][key]==v for key,v in r.items()) for r in orig))
close=lambda a,b: math.isclose(float(a),b,rel_tol=1e-9,abs_tol=1e-9)
wok=True
for service in ['snack','nasi_box']:
    rows=[r for r in W if r['layanan']==service]; qm=max(q[r['id_katalog']] for r in rows);fm=max(len(f[r['id_katalog']]) for r in rows);profits={r['id_katalog']:int(m[r['id_katalog']]['harga_min_rp'])-int(h[r['id_katalog']]['total_hpp']) for r in rows};lo=min(profits.values());hi=max(profits.values())
    for r in rows:
        i=r['id_katalog']; np=.6*q[i]/qm+.4*len(f[i])/fm; nl=(profits[i]-lo)/(hi-lo) if hi!=lo else float(profits[i]>0)
        wok &= int(r['volume'])==q[i] and int(r['frekuensi'])==len(f[i]) and int(r['Q_max'])==qm and int(r['F_max'])==fm and int(r['laba_kotor'])==profits[i] and int(r['laba_min'])==lo and int(r['laba_max'])==hi and close(r['norm_laba'],nl)
        wok &= (r['norm_pop']==r['utilitas_0_100']=='' and r['status_data']=='no_transactions') if q[i]==0 else (close(r['norm_pop'],np) and close(r['utilitas_0_100'],100*(.55*np+.45*nl)))
check('WSM independen: volume, frekuensi, normalisasi, utilitas',wok and len(W)==182,len(W))
check('Paket sumber V1',len(read('05_PAKET_KATALOG.csv'))==34,34)
for a,b,c in checks: print(f'{c}: {a} | {b}')
print('Total pendapatan sintetis:',sum(int(r['total_rp']) for r in T));print('Beban total:',sum(day.values()));print('Hari aktif:',sum(v>0 for v in dayorders.values()));print('Menu tanpa transaksi WSM:',sum(r['volume']=='0' for r in W))
if __name__=='__main__':
    with (p/'09_VALIDASI_V4.csv').open('w',encoding='utf-8-sig',newline='') as stream:
        writer=csv.writer(stream);writer.writerow(['pengujian','hasil','status']);writer.writerows(checks)
    if any(c!='LULUS' for a,b,c in checks): raise SystemExit(1)
