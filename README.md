# Kalkulator Laporan Harian Produksi (LHP) - Kilang Minyak Sawit

Sistem ini adalah aplikasi web sederhana untuk menghitung laporan harian produksi kilang minyak sawit tanpa memerlukan login/otentikasi.

## 📋 Fitur Utama

- **Perhitungan Stok Teoritis**: Menghitung stok akhir berdasarkan transaksi harian
- **Analisis Loss/Gain**: Membandingkan stok teoritis dengan stok fisik
- **Perhitungan Yield Produksi**: Menghitung efisiensi produksi (Olein + Stearin / CPO diproses)
- **Berbagai Jenis Transaksi**: Mendukung RECEIVE, PROCESS_OUT, PROCESS_IN, SELL, dan TRANSFER
- **Antarmuka Web Sederhana**: Tidak memerlukan login, langsung dapat digunakan
- **Output JSON**: Laporan dalam format JSON yang mudah diproses
- **Kode Modular**: Struktur kode yang terorganisasi dengan fungsi-fungsi terpisah untuk kemudahan pengembangan

## 📂 Struktur File

```
/
├── index.php                 # File utama (langsung redirect ke UI)
├── lhp_calculator.php        # Class utama kalkulator LHP
├── lhp_functions.php         # Fungsi-fungsi terpisah untuk modularitas
├── lhp_calculator_ui.php     # Antarmuka web untuk kalkulator
├── data_harian.json          # Contoh input data
└── README.md                 # Dokumentasi
```

## 🚀 Cara Menggunakan

1. **Buka Web Interface**: Akses `lhp_calculator_ui.php` di browser Anda
2. **Upload File Data**: Gunakan format `data_harian.json` sebagai contoh
3. **Proses Laporan**: Klik tombol "Proses Laporan" untuk menghitung
4. **Lihat Hasil**: Tabel dan ringkasan akan ditampilkan langsung

## 🧪 Format File Input

File input berupa JSON dengan struktur berikut:

```json
{
  "report_date": "2025-10-10",
  "initial_stock": {
    "T01": {
      "product": "CPO",
      "stock": 1500.0
    }
  },
  "final_physical_stock": {
    "T01": {
      "stock": 2049.5
    }
  },
  "transactions": [
    {
      "type": "RECEIVE",
      "tank_id": "T01", 
      "quantity": 500.0,
      "product": "CPO"
    }
  ]
}
```

### Tipe Transaksi
- `RECEIVE`: Penerimaan bahan baku ke tangki
- `PROCESS_OUT`: Pengolahan keluar (CPO diproses menjadi produk lain)
- `PROCESS_IN`: Hasil pengolahan masuk (Olein/Stearin hasil produksi)
- `SELL`: Penjualan produk dari tangki
- `TRANSFER`: Transfer antar tangki

## 📈 Output

Sistem menghasilkan laporan lengkap dengan:
- Ringkasan per tangki (stok awal, masuk/keluar, stok akhir teoritis vs fisik, loss/gain)
- Ringkasan produksi (CPO diproses, olein/stearin dihasilkan, yield)
- Ringkasan transaksi (total diterima/dijual)

## 🧾 Contoh Output JSON

```json
{
  "report_date": "2025-10-10",
  "tank_summaries": [
    {
      "tank_id": "T01",
      "product": "CPO",
      "opening_stock": 1500.0,
      "total_in": 550.0,
      "total_out": 100.0,
      "calculated_closing_stock": 1950.0,
      "physical_closing_stock": 2049.5,
      "loss_gain": 99.5
    }
  ],
  "production_summary": {
    "cpo_processed_ton": 1000.0,
    "olein_produced_ton": 592.0,
    "stearin_produced_ton": 198.0,
    "total_product_produced_ton": 790.0,
    "yield_percentage": 79.0
  },
  "transaction_summary": {
    "total_received_ton": 550.0,
    "total_sold_ton": 200.0
  }
}
```

## 🛠️ Technology Stack

Sistem ini dikembangkan menggunakan:
- **Backend**: PHP native (tanpa framework)
- **Frontend**: HTML, CSS, JavaScript (Bootstrap)
- **Format Data**: JSON untuk input dan output
- **Struktur**: Object-oriented programming dengan class dan fungsi terpisah

## 📋 Batasan Sistem

Sistem ini fokus pada logika perhitungan laporan harian. Tidak mencakup fitur otentikasi, manajemen master data (produk, tangki), dan validasi stok historis. Sistem dirancang untuk proses perhitungan yang akurat dan efisien sesuai kebutuhan produksi kilang minyak sawit.

## 🔧 Penggunaan Programatik

Untuk menggunakan kalkulator secara programatik:

```php
<?php
require_once 'lhp_calculator.php';

$calculator = new LHPCalculator();
if ($calculator->loadInputData('data_harian.json')) {
    $calculator->processTransactions();
    $output = $calculator->generateOutput();
    print_r($output);
}
?>
```

## ✅ Keunggulan Sistem Ini

- **Tanpa Login**: Akses langsung tanpa perlu otentikasi
- **Sederhana dan Cepat**: Siap digunakan tanpa konfigurasi kompleks
- **Akurat**: Perhitungan matematis presisi sesuai kebutuhan industri
- **Web Interface**: Tampilan yang mudah digunakan
- **Format JSON**: Cocok untuk integrasi sistem lain
- **Modular Code**: Struktur kode yang terorganisasi dengan fungsi-fungsi terpisah untuk maintainability
- **Production Ready**: Kode siap digunakan dengan dokumentasi komentar yang jelas dalam bahasa Indonesia