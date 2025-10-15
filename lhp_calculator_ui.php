<?php
require_once 'lhp_calculator.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kalkulator Laporan Harian Produksi (LHP)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f5f7fa;
      font-family: 'Inter', sans-serif;
    }
    .header {
      background: linear-gradient(120deg, #0069d9, #00b4d8);
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .card {
      border: none;
      border-radius: 1rem;
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .summary-card {
      border-left: 5px solid;
      padding: 1rem;
      background: white;
      border-radius: .75rem;
    }
    .summary-card h6 {
      font-size: 0.9rem;
      color: #6c757d;
    }
    .summary-card h4 {
      font-weight: 600;
    }
    .table thead {
      background-color: #0d6efd;
      color: white;
    }
    footer {
      margin-top: 4rem;
      padding: 2rem 0;
      color: #6c757d;
      font-size: 0.9rem;
    }
  </style>
</head>
<body>

  <!-- Header -->
  <header class="header text-center">
    <div class="container">
      <h1 class="fw-bold">Kalkulator LHP Kilang Sawit</h1>
      <p class="lead">Hitung laporan harian produksi — cepat, akurat, dan terstruktur</p>
    </div>
  </header>

  <div class="container">
    <!-- Input Section -->
    <div class="card mb-4">
      <div class="card-header bg-primary text-white">
        <i class="fa-solid fa-file-import me-2"></i>Input & Proses Data
      </div>
      <div class="card-body">
        <form method="post" action="">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="inputFile" class="form-label">File Input (JSON)</label>
              <input type="text" class="form-control" name="inputFile" value="data_harian.json">
              <div class="form-text">File berisi stok awal, transaksi, dan stok fisik akhir</div>
            </div>
            <div class="col-md-6">
              <label for="outputFile" class="form-label">File Output</label>
              <input type="text" class="form-control" name="outputFile" value="laporan_output.json">
              <div class="form-text">Hasil laporan akan disimpan di sini</div>
            </div>
          </div>
          <div class="d-flex justify-content-end mt-4">
            <a href="data_harian.json" class="btn btn-outline-secondary me-2"><i class="fa-solid fa-download me-1"></i>Contoh Data</a>
            <button type="submit" name="process" class="btn btn-primary"><i class="fa-solid fa-cogs me-1"></i>Proses Laporan</button>
          </div>
        </form>
      </div>
    </div>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process'])) {
      $inputFile = $_POST['inputFile'] ?: 'data_harian.json';
      $outputFile = $_POST['outputFile'] ?: 'laporan_output.json';

      $calculator = new LHPCalculator();

      if ($calculator->loadInputData($inputFile)) {
        $calculator->processTransactions();

        if ($calculator->saveOutput($outputFile)) {
          $output = $calculator->generateOutput();
          ?>
          
          <!-- Success Alert -->
          <div class="alert alert-success mb-4 shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i>
            Laporan berhasil diproses dan disimpan ke <strong><?= htmlspecialchars($outputFile); ?></strong>
          </div>

          <!-- Summary Section -->
          <div class="row g-3 mb-4">
            <div class="col-md-2 col-6">
              <div class="summary-card border-primary">
                <h6>Tanggal</h6>
                <h4><?= htmlspecialchars($output['report_date']); ?></h4>
              </div>
            </div>
            <div class="col-md-2 col-6">
              <div class="summary-card border-info">
                <h6>CPO Diproses</h6>
                <h4><?= $output['production_summary']['cpo_processed_ton']; ?> Ton</h4>
              </div>
            </div>
            <div class="col-md-2 col-6">
              <div class="summary-card border-success">
                <h6>Olein</h6>
                <h4><?= $output['production_summary']['olein_produced_ton']; ?> Ton</h4>
              </div>
            </div>
            <div class="col-md-2 col-6">
              <div class="summary-card border-success">
                <h6>Stearin</h6>
                <h4><?= $output['production_summary']['stearin_produced_ton']; ?> Ton</h4>
              </div>
            </div>
            <div class="col-md-2 col-6">
              <div class="summary-card border-warning">
                <h6>Yield</h6>
                <h4><?= $output['production_summary']['yield_percentage']; ?>%</h4>
              </div>
            </div>
            <div class="col-md-2 col-6">
              <div class="summary-card border-danger">
                <h6>Loss/Gain</h6>
                <h4><?= number_format(array_sum(array_column($output['tank_summaries'], 'loss_gain')), 2); ?> Ton</h4>
              </div>
            </div>
          </div>

          <!-- Table Section -->
          <div class="card">
            <div class="card-header bg-secondary text-white">
              <i class="fa-solid fa-database me-2"></i>Ringkasan per Tangki
            </div>
            <div class="card-body table-responsive">
              <table class="table table-striped table-hover align-middle">
                <thead>
                  <tr>
                    <th>Tangki</th>
                    <th>Produk</th>
                    <th>Stok Awal</th>
                    <th>Masuk</th>
                    <th>Keluar</th>
                    <th>Stok Teoritis</th>
                    <th>Stok Fisik</th>
                    <th>Loss/Gain</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($output['tank_summaries'] as $tank): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($tank['tank_id']); ?></strong></td>
                    <td><?= htmlspecialchars($tank['product']); ?></td>
                    <td><?= $tank['opening_stock']; ?></td>
                    <td><?= $tank['total_in']; ?></td>
                    <td><?= $tank['total_out']; ?></td>
                    <td><?= $tank['calculated_closing_stock']; ?></td>
                    <td><?= $tank['physical_closing_stock']; ?></td>
                    <td class="<?= $tank['loss_gain'] >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold'; ?>">
                      <?= $tank['loss_gain']; ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <?php
        } else {
          echo '<div class="alert alert-danger mt-3">Gagal menyimpan laporan output!</div>';
        }
      } else {
        echo '<div class="alert alert-danger mt-3">Gagal memuat file input JSON.</div>';
      }
    }
    ?>
  </div>

  <footer class="text-center border-top mt-5">
    <p class="mb-0">© <?= date('Y'); ?> Sistem LHP Kilang Sawit — Dibuat untuk efisiensi & akurasi laporan harian</p>
  </footer>

</body>
</html>
