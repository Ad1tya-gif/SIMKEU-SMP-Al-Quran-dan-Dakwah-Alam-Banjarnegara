<?php
// File: ajax/transaksi_data.php
include '../config/koneksi.php';

// Set header untuk JSON
header('Content-Type: application/json');

// Ambil parameter
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter parameters
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Parse bulan filter
$tahun_filter = substr($bulan, 0, 4);
$bulan_filter = substr($bulan, 5, 2);

// Build WHERE clause
$where = "WHERE YEAR(t.tanggal) = $tahun_filter AND MONTH(t.tanggal) = $bulan_filter";

if ($jenis == 'pemasukan') {
    $where .= " AND t.debit > 0";
} elseif ($jenis == 'pengeluaran') {
    $where .= " AND t.kredit > 0";
}

if (!empty($search)) {
    $search = mysqli_real_escape_string($conn, $search);
    $where .= " AND (t.keterangan LIKE '%$search%' 
                OR a.nama_akun LIKE '%$search%' 
                OR a.kode_akun LIKE '%$search%')";
}

// Query untuk mengambil data transaksi
$query = "SELECT t.*, a.kode_akun, a.nama_akun, a.jenis as jenis_akun,
          s.nis, s.nama_siswa, s.kelas_saat_ini
          FROM transaksi t 
          LEFT JOIN akun a ON t.id_akun = a.id_akun 
          LEFT JOIN siswa s ON t.id_siswa = s.id_siswa
          $where 
          ORDER BY t.tanggal DESC, t.id_transaksi DESC 
          LIMIT $offset, $limit";

$result = mysqli_query($conn, $query);

if (!$result) {
    echo json_encode([
        'success' => false,
        'message' => 'Query error: ' . mysqli_error($conn)
    ]);
    exit;
}

// Hitung total untuk pagination
$count_query = "SELECT COUNT(*) as total FROM transaksi t 
                LEFT JOIN akun a ON t.id_akun = a.id_akun 
                $where";
$count_result = mysqli_query($conn, $count_query);
$total_data = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_data / $limit);

// Hitung summary
$summary_query = "SELECT 
                    COALESCE(SUM(t.debit), 0) as total_pemasukan,
                    COALESCE(SUM(t.kredit), 0) as total_pengeluaran
                  FROM transaksi t 
                  LEFT JOIN akun a ON t.id_akun = a.id_akun 
                  $where";
$summary_result = mysqli_query($conn, $summary_query);
$summary = mysqli_fetch_assoc($summary_result);
$total_pemasukan = $summary['total_pemasukan'];
$total_pengeluaran = $summary['total_pengeluaran'];
$total_saldo = $total_pemasukan - $total_pengeluaran;

// Generate HTML tabel
$html = '<table class="table table-hover">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode Akun</th>
                    <th>Nama Akun</th>
                    <th>Keterangan</th>
                    <th>Siswa</th>
                    <th class="text-end">Pemasukan</th>
                    <th class="text-end">Pengeluaran</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>';

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $siswa_text = '-';
        if ($row['id_siswa'] && $row['nama_siswa']) {
            $siswa_text = $row['nis'] . ' - ' . htmlspecialchars($row['nama_siswa']);
            if ($row['kelas_saat_ini']) {
                $siswa_text .= ' (Kelas ' . htmlspecialchars($row['kelas_saat_ini']) . ')';
            }
        }
        
        // Format nominal dengan alignment yang rapi
        // Jika nominal kosong (0), tampilkan "-" di tengah
        $pemasukan = $row['debit'] > 0 ? 'Rp ' . number_format($row['debit'], 0, ',', '.') : '-';
        $pengeluaran = $row['kredit'] > 0 ? 'Rp ' . number_format($row['kredit'], 0, ',', '.') : '-';
        
        // Menentukan class untuk kolom nominal
        $pemasukan_class = ($row['debit'] > 0) ? 'text-end text-success fw-bold font-monospace' : 'text-center text-muted';
        $pengeluaran_class = ($row['kredit'] > 0) ? 'text-end text-danger fw-bold font-monospace' : 'text-center text-muted';
        
        // Tombol aksi dibungkus dengan div class action-buttons agar sejajar
        $html .= '<tr>
                    <td>' . date('d/m/Y', strtotime($row['tanggal'])) . '</td>
                    <td>' . htmlspecialchars($row['kode_akun']) . '</td>
                    <td>' . htmlspecialchars($row['nama_akun']) . '</td>
                    <td>' . htmlspecialchars($row['keterangan']) . '</td>
                    <td>' . $siswa_text . '</td>
                    <td class="' . $pemasukan_class . '">' . $pemasukan . '</td>
                    <td class="' . $pengeluaran_class . '">' . $pengeluaran . '</td>
                    <td style="text-align: center;">
                        <div class="action-buttons">
                            <button class="btn-edit" onclick="openModalEdit(' . $row['id_transaksi'] . ')">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn-delete" onclick="hapusTransaksi(' . $row['id_transaksi'] . ')">
                                <i class="fas fa-trash"></i> Hapus
                            </button>
                        </div>
                      </td>
                  </tr>';
    }
} else {
    $html .= '<tr>
                <td colspan="8" class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                    <p class="text-muted">Tidak ada data transaksi untuk periode ini</p>
                  </td>
              </tr>';
}

$html .= '</tbody>
          </table>';

// Tambahan CSS inline untuk memastikan tombol sejajar dan nominal rapi
$html .= '<style>
    .action-buttons {
        display: flex;
        gap: 8px;
        justify-content: center;
        align-items: center;
        flex-wrap: nowrap;
    }
    
    .btn-edit {
        background: #ffc107;
        color: #000;
        border: none;
        padding: 0.3rem 0.8rem;
        border-radius: 8px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.85rem;
        transition: all 0.2s;
    }
    
    .btn-edit:hover {
        background: #e0a800;
        transform: translateY(-1px);
    }
    
    .btn-delete {
        background: #dc3545;
        color: white;
        border: none;
        padding: 0.3rem 0.8rem;
        border-radius: 8px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.85rem;
        transition: all 0.2s;
    }
    
    .btn-delete:hover {
        background: #c82333;
        transform: translateY(-1px);
    }
    
    .table tbody tr td {
        vertical-align: middle;
    }
    
    /* Style untuk kolom nominal agar rapi dan sejajar */
    .text-end {
        text-align: right !important;
    }
    
    .text-center {
        text-align: center !important;
    }
    
    .font-monospace {
        font-family: "Courier New", monospace;
        letter-spacing: 0.5px;
    }
    
    /* Membuat lebar kolom konsisten */
    .table th:nth-child(6),
    .table th:nth-child(7),
    .table td:nth-child(6),
    .table td:nth-child(7) {
        min-width: 130px;
    }
    
    /* Style khusus untuk tanda - */
    .text-muted {
        color: #6c757d !important;
        font-weight: normal;
    }
</style>';

// Generate pagination
$pagination = '';
if ($total_pages > 1) {
    $pagination = '<nav><ul class="pagination justify-content-center">';
    
    // Previous
    if ($page > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="changePage(' . ($page - 1) . ')">«</a></li>';
    }
    
    // Page numbers
    $start = max(1, $page - 2);
    $end = min($total_pages, $page + 2);
    
    if ($start > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="changePage(1)">1</a></li>';
        if ($start > 2) $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $active = ($i == $page) ? 'active' : '';
        $pagination .= '<li class="page-item ' . $active . '"><a class="page-link" href="javascript:void(0)" onclick="changePage(' . $i . ')">' . $i . '</a></li>';
    }
    
    if ($end < $total_pages) {
        if ($end < $total_pages - 1) $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        $pagination .= '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="changePage(' . $total_pages . ')">' . $total_pages . '</a></li>';
    }
    
    // Next
    if ($page < $total_pages) {
        $pagination .= '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="changePage(' . ($page + 1) . ')">»</a></li>';
    }
    
    $pagination .= '</ul></nav>';
}

// Return JSON
echo json_encode([
    'success' => true,
    'html' => $html,
    'pagination' => $pagination,
    'total_pemasukan' => $total_pemasukan,
    'total_pengeluaran' => $total_pengeluaran,
    'total_saldo' => $total_saldo,
    'total_data' => $total_data,
    'current_page' => $page,
    'total_pages' => $total_pages
]);
?>