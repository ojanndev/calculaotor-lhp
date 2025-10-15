<?php
// lhp_functions.php - Fungsi terpisah untuk Kalkulator LHP

/**
 * Memproses transaksi dalam fungsi terpisah untuk modularitas
 * 
 * @param array $transactions Array berisi data transaksi
 * @param array &$tanks Referensi ke array asosiatif tangki
 * @param array &$production Variabel pelacak untuk produksi
 */
function processTransactions($transactions, &$tanks, &$production) {
    foreach ($transactions as $transaction) {
        $type = $transaction['type'];
        $quantity = $transaction['quantity'];
        $product = $transaction['product'] ?? null;
        
        switch ($type) {
            case 'RECEIVE':
                $tankId = $transaction['tank_id'];
                handleReceive($tankId, $quantity, $tanks, $production);
                break;
            case 'PROCESS_OUT':
                $tankId = $transaction['tank_id'];
                handleProcessOut($tankId, $quantity, $tanks, $production);
                break;
            case 'PROCESS_IN':
                $tankId = $transaction['tank_id'];
                handleProcessIn($tankId, $quantity, $product, $tanks, $production);
                break;
            case 'SELL':
                $tankId = $transaction['tank_id'];
                handleSell($tankId, $quantity, $tanks, $production);
                break;
            case 'TRANSFER':
                $fromTankId = $transaction['from_tank_id'];
                $toTankId = $transaction['to_tank_id'];
                handleTransfer($fromTankId, $toTankId, $quantity, $product, $tanks);
                break;
            default:
                error_log("Jenis transaksi tidak dikenal: $type");
                break;
        }
    }
}

/**
 * Menangani transaksi RECEIVE (penerimaan bahan baku)
 */
function handleReceive($tankId, $quantity, &$tanks, &$production) {
    // Proses material masuk ke tangki yang ditentukan
    if (isset($tanks[$tankId])) {
        // Tambahkan jumlah masuk untuk tangki ini
        $tanks[$tankId]['total_in'] += $quantity;
        // Perbarui stok akhir teoritis (tambahkan jumlah yang masuk)
        $tanks[$tankId]['calculated_closing_stock'] += $quantity;
        // Tambahkan ke total penerimaan
        $production['totalReceived'] += $quantity;
    }
}

/**
 * Menangani transaksi PROCESS_OUT (pengeluaran untuk proses)
 */
function handleProcessOut($tankId, $quantity, &$tanks, &$production) {
    if (isset($tanks[$tankId])) {
        // Tentukan apakah yang diproses adalah CPO berdasarkan produk di tangki
        $product = $tanks[$tankId]['product'];
        
        // Lacak jumlah CPO yang diproses untuk perhitungan yield
        if (strtoupper($product) === 'CPO') {
            $production['cpoProcessed'] += $quantity;
        }
        
        // Tambahkan jumlah keluar untuk tangki ini
        $tanks[$tankId]['total_out'] += $quantity;
        // Perbarui stok akhir teoritis (kurangi jumlah yang keluar)
        $tanks[$tankId]['calculated_closing_stock'] -= $quantity;
    }
}

/**
 * Menangani transaksi PROCESS_IN (hasil proses masuk ke tangki)
 */
function handleProcessIn($tankId, $quantity, $product, &$tanks, &$production) {
    if (isset($tanks[$tankId])) {
        // Tambahkan jumlah masuk untuk tangki ini
        $tanks[$tankId]['total_in'] += $quantity;
        // Perbarui stok akhir teoritis (tambahkan jumlah yang masuk)
        $tanks[$tankId]['calculated_closing_stock'] += $quantity;
        
        // Perbarui jenis produk jika ditentukan dalam transaksi
        if ($product !== null) {
            $tanks[$tankId]['product'] = $product;
        }
        
        // Lacak produk tertentu untuk perhitungan yield
        if (strtoupper($product) === 'OLEIN') {
            $production['oleinProduced'] += $quantity;
        } elseif (strtoupper($product) === 'STEARIN') {
            $production['stearinProduced'] += $quantity;
        }
    }
}

/**
 * Menangani transaksi SELL (penjualan produk jadi)
 */
function handleSell($tankId, $quantity, &$tanks, &$production) {
    if (isset($tanks[$tankId])) {
        // Tambahkan jumlah keluar untuk tangki ini (penjualan mengurangi stok)
        $tanks[$tankId]['total_out'] += $quantity;
        // Perbarui stok akhir teoritis (kurangi jumlah yang terjual)
        $tanks[$tankId]['calculated_closing_stock'] -= $quantity;
        // Tambahkan ke total penjualan
        $production['totalSold'] += $quantity;
    }
}

/**
 * Menangani transaksi TRANSFER (pemindahan antar tangki)
 */
function handleTransfer($fromTankId, $toTankId, $quantity, $product, &$tanks) {
    // Proses tangki sumber (keluar)
    if (isset($tanks[$fromTankId])) {
        // Tambahkan jumlah keluar untuk tangki sumber
        $tanks[$fromTankId]['total_out'] += $quantity;
        // Perbarui stok akhir teoritis tangki sumber (kurangi jumlah yang dipindahkan)
        $tanks[$fromTankId]['calculated_closing_stock'] -= $quantity;
    }
    
    // Proses tangki tujuan (masuk)
    if (isset($tanks[$toTankId])) {
        // Tambahkan jumlah masuk untuk tangki tujuan
        $tanks[$toTankId]['total_in'] += $quantity;
        // Perbarui stok akhir teoritis tangki tujuan (tambahkan jumlah yang dipindahkan)
        $tanks[$toTankId]['calculated_closing_stock'] += $quantity;
        
        // Perbarui jenis produk jika ditentukan dalam transaksi (misalnya downgrade kualitas)
        if ($product !== null) {
            $tanks[$toTankId]['product'] = $product;
        }
    }
}

/**
 * Menghitung ringkasan untuk setiap tangki
 */
function calculateTankSummaries($tankStocks) {
    $tankSummaries = [];
    
    // Loop melalui setiap tangki untuk menghitung ringkasan individual
    foreach ($tankStocks as $tankId => $tankData) {
        // Hitung stok akhir teoritis tiap tangki
        $calculatedClosing = $tankData['opening_stock'] + $tankData['total_in'] - $tankData['total_out'];
        // Ambil stok akhir fisik dari data
        $physicalClosing = $tankData['physical_closing_stock'];
        // Hitung loss/gain (selisih antara stok fisik dan stok teoritis)
        $lossGain = $physicalClosing - $calculatedClosing;
        
        // Format data ringkasan tangki
        $tankSummaries[] = [
            'tank_id' => $tankId,
            'product' => $tankData['product'],
            'opening_stock' => round($tankData['opening_stock'], 2),
            'total_in' => round($tankData['total_in'], 2),
            'total_out' => round($tankData['total_out'], 2),
            'calculated_closing_stock' => round($calculatedClosing, 2),
            'physical_closing_stock' => round($physicalClosing, 2),
            'loss_gain' => round($lossGain, 2)
        ];
    }
    
    return $tankSummaries;
}

/**
 * Menghitung ringkasan produksi
 */
function calculateProductionSummary($production) {
    // Hitung total produk jadi (olein + stearin)
    $totalProduct = $production['oleinProduced'] + $production['stearinProduced'];
    // Hitung yield produksi dalam persen
    $yield = ($production['cpoProcessed'] > 0) ? ($totalProduct / $production['cpoProcessed']) * 100 : 0;
    
    return [
        'cpo_processed_ton' => round($production['cpoProcessed'], 2),
        'olein_produced_ton' => round($production['oleinProduced'], 2),
        'stearin_produced_ton' => round($production['stearinProduced'], 2),
        'total_product_produced_ton' => round($totalProduct, 2),
        'yield_percentage' => round($yield, 2)
    ];
}

/**
 * Menghitung persentase yield berdasarkan CPO yang diproses dan produk yang dihasilkan
 * 
 * @param array $production Array berisi data produksi
 * @return float Persentase yield
 */
function calculateYield($production) {
    $totalProduct = $production['oleinProduced'] + $production['stearinProduced'];
    $yield = ($production['cpoProcessed'] > 0) ? ($totalProduct / $production['cpoProcessed']) * 100 : 0;
    return $yield;
}

/**
 * Menulis ringkasan ke file output
 * 
 * @param array $summary Array berisi data ringkasan
 * @param string $outputFile Path ke file output
 * @return bool True jika berhasil ditulis, false jika gagal
 */
function writeOutputFile($summary, $outputFile = 'laporan_output.json') {
    // Encode ke JSON dengan format rapi
    $jsonOutput = json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    
    if ($jsonOutput === false) {
        error_log("Gagal mengonversi ringkasan ke JSON: " . json_last_error_msg());
        return false;
    }
    
    // Tulis JSON yang telah diformat ke file output
    $result = file_put_contents($outputFile, $jsonOutput);
    return $result !== false;
}