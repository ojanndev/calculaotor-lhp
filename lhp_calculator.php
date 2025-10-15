<?php
/**
 * Class LHPCalculator
 * 
 * Program Kalkulator LHP adalah solusi PHP untuk memproses laporan harian produksi kilang minyak sawit.
 * Program ini menghitung stok teoritis, loss/gain, dan yield produksi berdasarkan transaksi harian.
 */
class LHPCalculator {
    private $initialStock;
    private $transactions;
    private $finalPhysicalStock;
    private $reportDate;
    private $tankStocks = [];
    
    // Pelacakan produksi
    private $cpoProcessed = 0;
    private $oleinProduced = 0;
    private $stearinProduced = 0;
    private $totalReceived = 0;
    private $totalSold = 0;
    
    /**
     * Konstruktor LHPCalculator
     */
    public function __construct() {
        // Inisialisasi dengan nilai kosong
        $this->initialStock = [];
        $this->transactions = [];
        $this->finalPhysicalStock = [];
    }
    
    /**
     * Memuat data input dari file JSON
     * 
     * @param string $inputFile Path ke file JSON input
     * @return bool True jika data berhasil dimuat, false jika gagal
     */
    public function loadInputData($inputFile = 'data_harian.json') {
        if (!file_exists($inputFile)) {
            error_log("File input tidak ditemukan: $inputFile");
            return false;
        }
        
        $jsonData = file_get_contents($inputFile);
        if ($jsonData === false) {
            error_log("Gagal membaca file input: $inputFile");
            return false;
        }
        
        $data = json_decode($jsonData, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("JSON tidak valid di file input: " . json_last_error_msg());
            return false;
        }
        
        // Validasi field yang wajib ada
        if (!isset($data['report_date']) || !isset($data['initial_stock']) || !isset($data['transactions'])) {
            error_log("Field wajib tidak ditemukan dalam data input");
            return false;
        }
        
        $this->reportDate = $data['report_date'];
        $this->initialStock = $data['initial_stock'];
        $this->transactions = $data['transactions'];
        $this->finalPhysicalStock = $data['final_physical_stock'] ?? [];
        
        // Inisialisasi stok tangki dengan nilai awal menggunakan array asosiatif
        $this->initializeTankStocks();
        
        return true;
    }
    
    /**
     * Menginisialisasi stok tangki dengan nilai pembukaan
     */
    public function initializeTankStocks() {
        // Loop melalui setiap item stok awal untuk menyiapkan struktur array asosiatif tangki
        foreach ($this->initialStock as $tankId => $stockInfo) {
            // Buat struktur array asosiatif tangki dengan nilai awal
            $this->tankStocks[$tankId] = [
                'product' => $stockInfo['product'],
                'opening_stock' => $stockInfo['stock'],
                'total_in' => 0,
                'total_out' => 0,
                'calculated_closing_stock' => $stockInfo['stock'],
                'physical_closing_stock' => $this->finalPhysicalStock[$tankId]['stock'] ?? $stockInfo['stock'],
                'transactions' => []
            ];
        }
    }
    
    /**
     * Memproses semua transaksi untuk memperbarui stok tangki
     */
    public function processTransactions() {
        // Proses setiap transaksi dalam file data
        foreach ($this->transactions as $transaction) {
            $type = $transaction['type'];
            $quantity = $transaction['quantity'];
            $product = $transaction['product'] ?? null;
            
            switch ($type) {
                case 'RECEIVE':
                    $tankId = $transaction['tank_id'];
                    $this->handleReceive($tankId, $quantity);
                    break;
                case 'PROCESS_OUT':
                    $tankId = $transaction['tank_id'];
                    $this->handleProcessOut($tankId, $quantity);
                    break;
                case 'PROCESS_IN':
                    $tankId = $transaction['tank_id'];
                    $this->handleProcessIn($tankId, $quantity, $product);
                    break;
                case 'SELL':
                    $tankId = $transaction['tank_id'];
                    $this->handleSell($tankId, $quantity);
                    break;
                case 'TRANSFER':
                    $fromTankId = $transaction['from_tank_id'];
                    $toTankId = $transaction['to_tank_id'];
                    $this->handleTransfer($fromTankId, $toTankId, $quantity, $product);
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
    private function handleReceive($tankId, $quantity) {
        // Proses material masuk ke tangki yang ditentukan
        if (isset($this->tankStocks[$tankId])) {
            // Perbarui total masuk untuk tangki ini
            $this->tankStocks[$tankId]['total_in'] += $quantity;
            // Perbarui stok akhir teoritis (tambahkan jumlah yang masuk)
            $this->tankStocks[$tankId]['calculated_closing_stock'] += $quantity;
            // Perbarui penghitung total penerimaan
            $this->totalReceived += $quantity;
        }
    }
    
    /**
     * Menangani transaksi PROCESS_OUT (pengeluaran untuk proses)
     */
    private function handleProcessOut($tankId, $quantity) {
        if (isset($this->tankStocks[$tankId])) {
            // Tentukan apakah yang diproses adalah CPO berdasarkan produk di tangki
            $product = $this->tankStocks[$tankId]['product'];
            
            // Lacak jumlah CPO yang diproses untuk perhitungan yield
            if (strtoupper($product) === 'CPO') {
                $this->cpoProcessed += $quantity;
            }
            
            // Perbarui total keluar untuk tangki ini
            $this->tankStocks[$tankId]['total_out'] += $quantity;
            // Perbarui stok akhir teoritis (kurangi jumlah yang keluar)
            $this->tankStocks[$tankId]['calculated_closing_stock'] -= $quantity;
        }
    }
    
    /**
     * Menangani transaksi PROCESS_IN (hasil proses masuk ke tangki)
     */
    private function handleProcessIn($tankId, $quantity, $product = null) {
        if (isset($this->tankStocks[$tankId])) {
            // Perbarui total masuk untuk tangki ini
            $this->tankStocks[$tankId]['total_in'] += $quantity;
            // Perbarui stok akhir teoritis (tambahkan jumlah yang masuk)
            $this->tankStocks[$tankId]['calculated_closing_stock'] += $quantity;
            
            // Perbarui jenis produk jika ditentukan dalam transaksi
            if ($product !== null) {
                $this->tankStocks[$tankId]['product'] = $product;
            }
            
            // Lacak produk tertentu untuk perhitungan yield
            if (strtoupper($product) === 'OLEIN') {
                $this->oleinProduced += $quantity;
            } elseif (strtoupper($product) === 'STEARIN') {
                $this->stearinProduced += $quantity;
            }
        }
    }
    
    /**
     * Menangani transaksi SELL (penjualan produk jadi)
     */
    private function handleSell($tankId, $quantity) {
        if (isset($this->tankStocks[$tankId])) {
            // Perbarui total keluar untuk tangki ini (penjualan mengurangi stok)
            $this->tankStocks[$tankId]['total_out'] += $quantity;
            // Perbarui stok akhir teoritis (kurangi jumlah yang terjual)
            $this->tankStocks[$tankId]['calculated_closing_stock'] -= $quantity;
            // Perbarui penghitung total penjualan
            $this->totalSold += $quantity;
        }
    }
    
    /**
     * Menangani transaksi TRANSFER (pemindahan antar tangki)
     */
    private function handleTransfer($fromTankId, $toTankId, $quantity, $product = null) {
        // Proses tangki sumber (keluar)
        if (isset($this->tankStocks[$fromTankId])) {
            // Perbarui total keluar untuk tangki sumber
            $this->tankStocks[$fromTankId]['total_out'] += $quantity;
            // Perbarui stok akhir teoritis tangki sumber (kurangi jumlah yang dipindahkan)
            $this->tankStocks[$fromTankId]['calculated_closing_stock'] -= $quantity;
        }
        
        // Proses tangki tujuan (masuk)
        if (isset($this->tankStocks[$toTankId])) {
            // Perbarui total masuk untuk tangki tujuan
            $this->tankStocks[$toTankId]['total_in'] += $quantity;
            // Perbarui stok akhir teoritis tangki tujuan (tambahkan jumlah yang dipindahkan)
            $this->tankStocks[$toTankId]['calculated_closing_stock'] += $quantity;
            
            // Perbarui jenis produk jika ditentukan dalam transaksi (misalnya downgrade kualitas)
            if ($product !== null) {
                $this->tankStocks[$toTankId]['product'] = $product;
            }
        }
    }
    
    /**
     * Menghitung ringkasan untuk setiap tangki
     */
    public function calculateTankSummaries() {
        $tankSummaries = [];
        
        // Loop melalui setiap tangki untuk menghitung ringkasan individual
        foreach ($this->tankStocks as $tankId => $tankData) {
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
    public function calculateProductionSummary() {
        // Hitung total produk jadi (olein + stearin)
        $totalProduct = $this->oleinProduced + $this->stearinProduced;
        // Hitung yield produksi dalam persen
        $yield = ($this->cpoProcessed > 0) ? ($totalProduct / $this->cpoProcessed) * 100 : 0;
        
        return [
            'cpo_processed_ton' => round($this->cpoProcessed, 2),
            'olein_produced_ton' => round($this->oleinProduced, 2),
            'stearin_produced_ton' => round($this->stearinProduced, 2),
            'total_product_produced_ton' => round($totalProduct, 2),
            'yield_percentage' => round($yield, 2)
        ];
    }
    
    /**
     * Menghasilkan laporan output
     */
    public function generateOutput() {
        // Hasilkan ringkasan tangki dan ringkasan produksi
        $tankSummaries = $this->calculateTankSummaries();
        $productionSummary = $this->calculateProductionSummary();
        
        // Format laporan output lengkap
        $output = [
            'report_date' => $this->reportDate,
            'tank_summaries' => $tankSummaries,
            'production_summary' => $productionSummary,
            'transaction_summary' => [
                'total_received_ton' => round($this->totalReceived, 2),
                'total_sold_ton' => round($this->totalSold, 2)
            ]
        ];
        
        return $output;
    }
    
    /**
     * Menyimpan output ke file JSON
     * 
     * @param string $outputFile Path ke file JSON output
     * @return bool True jika berhasil disimpan, false jika gagal
     */
    public function saveOutput($outputFile = 'laporan_output.json') {
        // Hasilkan data output lengkap
        $output = $this->generateOutput();
        // Encode ke JSON dengan format rapi
        $jsonOutput = json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        
        if ($jsonOutput === false) {
            error_log("Gagal mengonversi output ke JSON: " . json_last_error_msg());
            return false;
        }
        
        // Tulis JSON yang telah diformat ke file output
        $result = file_put_contents($outputFile, $jsonOutput);
        return $result !== false;
    }
    
    /**
     * Menggunakan fungsi terpisah untuk modularitas
     * Ini menunjukkan pemisahan tanggung jawab seperti yang diminta
     */
    public function processUsingSeparatedFunctions() {
        // Muat fungsi terpisah
        require_once 'lhp_functions.php';
        
        // Proses semua transaksi menggunakan fungsi terpisah
        $production = [
            'cpoProcessed' => 0,
            'oleinProduced' => 0,
            'stearinProduced' => 0,
            'totalReceived' => 0,
            'totalSold' => 0
        ];
        
        processTransactions($this->transactions, $this->tankStocks, $production);
        
        // Perbarui variabel kelas dengan hasilnya
        $this->cpoProcessed = $production['cpoProcessed'];
        $this->oleinProduced = $production['oleinProduced'];
        $this->stearinProduced = $production['stearinProduced'];
        $this->totalReceived = $production['totalReceived'];
        $this->totalSold = $production['totalSold'];
    }
    
    /**
     * Menghitung persentase yield menggunakan fungsi terpisah
     * 
     * @return float Persentase yield
     */
    public function calculateYieldSeparate() {
        require_once 'lhp_functions.php';
        
        $production = [
            'cpoProcessed' => $this->cpoProcessed,
            'oleinProduced' => $this->oleinProduced,
            'stearinProduced' => $this->stearinProduced
        ];
        
        return calculateYield($production);
    }
    
    /**
     * Menulis ringkasan ke file output menggunakan fungsi terpisah
     * 
     * @param array $summary Array berisi data ringkasan
     * @param string $outputFile Path ke file output
     * @return bool True jika berhasil ditulis, false jika gagal
     */
    public function writeOutputFileSeparate($summary, $outputFile = 'laporan_output.json') {
        require_once 'lhp_functions.php';
        return writeOutputFile($summary, $outputFile);
    }
    
    /**
     * Mendapatkan array transaksi
     * 
     * @return array Array transaksi
     */
    public function getTransactions() {
        return $this->transactions;
    }
    
    /**
     * Mendapatkan array stok tangki
     * 
     * @return array Array asosiatif stok tangki
     */
    public function getTankStocks() {
        return $this->tankStocks;
    }
    
    /**
     * Menghitung persentase yield berdasarkan CPO yang diproses dan produk yang dihasilkan
     * 
     * @param array $data Array berisi data produksi
     * @return float Persentase yield
     */
    public function calculateYield($data) {
        // Data sudah tersedia sebagai properti kelas
        $totalProduct = $this->oleinProduced + $this->stearinProduced;
        $yield = ($this->cpoProcessed > 0) ? ($totalProduct / $this->cpoProcessed) * 100 : 0;
        return $yield;
    }
    
    /**
     * Menulis ringkasan ke file output
     * 
     * @param array $summary Array berisi data ringkasan
     * @param string $outputFile Path ke file output
     * @return bool True jika berhasil ditulis, false jika gagal
     */
    public function writeOutputFile($summary, $outputFile = 'laporan_output.json') {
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
}