<?php
/**
 * QR Code PDF Batch Generator with Progress & Cancel
 */

require __DIR__ . '/vendor/autoload.php';  // Composer autoload

$pdf = new FPDF('P', 'mm', 'A4');

// Directories
define('QR_DIR', __DIR__ . '/qrcodes');    // directory containing QR PNG files
define('OUTPUT_DIR', __DIR__ . '/output'); // base output directory

/**
 * Ensure required directories (and their .gitkeep files) exist.
 *
 * @param string $dirPath
 */
function ensureDirectory(string $dirPath): void
{
    if (!is_dir($dirPath)) {
        if (!mkdir($dirPath, 0775, true) && !is_dir($dirPath)) {
            die('Failed to create directory: ' . $dirPath);
        }
    }

    @chmod($dirPath, 0775);

    $gitkeep = rtrim($dirPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.gitkeep';
    if (!file_exists($gitkeep)) {
        @file_put_contents($gitkeep, '');
    }
}

// Auto-setup required folders
ensureDirectory(QR_DIR);
ensureDirectory(OUTPUT_DIR);

/**
 * Generate one PDF for a given batch of QR files.
 *
 * @param array  $files   Array of PNG file paths
 * @param string $pdfPath Output PDF full path
 */
function generateQrPdf(array $files, string $pdfPath): void
{
    if (empty($files)) {
        return;
    }

    // ---- Layout configuration ----
    $labelsPerRow = 4;            // number of QR labels per row
    $marginInch   = 1.0;          // 1 inch margin around page content
    $inchToMm     = 25.4;

    $marginMm      = $marginInch * $inchToMm;
    $imageSizeMm   = 1.0 * $inchToMm; // 1" x 1" image
    $textHeightMm  = 6;               // height reserved for label text
    $paddingMm     = 2;               // spacing between text and QR
    $extraBottomMm = 4;               // spacing below QR inside label cell

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetMargins($marginMm, $marginMm);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    $pageWidth  = $pdf->GetPageWidth();
    $pageHeight = $pdf->GetPageHeight();

    $usableWidth  = $pageWidth  - 2 * $marginMm;
    $usableHeight = $pageHeight - 2 * $marginMm;

    // Cell size (width is based on number of labels per row)
    $cellWidthMm  = $usableWidth / $labelsPerRow;
    $cellHeightMm = $textHeightMm + $paddingMm + $imageSizeMm + $extraBottomMm;

    // Rows and labels per page
    $rowsPerPage   = (int) floor($usableHeight / $cellHeightMm);
    $labelsPerPage = $rowsPerPage * $labelsPerRow;

    $pdf->SetFont('Arial', 'B', 8);

    $index = 0;
    foreach ($files as $filePath) {
        if (!file_exists($filePath)) {
            continue;
        }

        // New page when needed
        if ($index > 0 && $index % $labelsPerPage === 0) {
            $pdf->AddPage();
        }

        $positionInPage = $index % $labelsPerPage;
        $row = (int) floor($positionInPage / $labelsPerRow);
        $col = $positionInPage % $labelsPerRow;

        $x = $marginMm + $col * $cellWidthMm;
        $y = $marginMm + $row * $cellHeightMm;

        // ---------- Get QR Name from filename ----------
        // filename format: 54777468-Kit Package 1 - USP 1.png
        $baseName = basename($filePath, '.png');
        $parts    = explode('-', $baseName);

        // Use all parts after index 0 as the name (handles extra dashes)
        if (count($parts) > 1) {
            $qrName = trim(implode('-', array_slice($parts, 1)));
        } else {
            $qrName = $baseName;
        }

        // ---------- Draw outer label border ----------
        $pdf->SetLineWidth(0.1);
        $pdf->Rect($x, $y, $cellWidthMm, $cellHeightMm);

        // ---------- Label text at the top ----------
        $pdf->SetXY($x, $y);
        $pdf->Cell(
            $cellWidthMm,
            $textHeightMm,
            $qrName,
            0,
            2,
            'L'     // left-align label text
        );

        // ---------- QR image position ----------
        $imgX = $x + ($cellWidthMm - $imageSizeMm) / 2;
        $imgY = $y + $textHeightMm + $paddingMm;

        // Place QR image first
        $pdf->Image(
            $filePath,
            $imgX,
            $imgY,
            $imageSizeMm,
            $imageSizeMm
        );

        // Then draw cutting border around the QR (ensures all sides visible)
        $pdf->SetLineWidth(0.2);
        $pdf->Rect($imgX, $imgY, $imageSizeMm, $imageSizeMm);

        $index++;
    }

    // Save PDF to disk
    $pdf->Output('F', $pdfPath);
}

/**
 * Get run state file path.
 */
function getRunStatePath(string $runId): string
{
    return OUTPUT_DIR . '/' . $runId . '/run_state.json';
}

/**
 * Load run state from disk.
 */
function loadRunState(string $runId): ?array
{
    $path = getRunStatePath($runId);
    if (!file_exists($path)) {
        return null;
    }
    $json = file_get_contents($path);
    if ($json === false) {
        return null;
    }
    $data = json_decode($json, true);
    return is_array($data) ? $data : null;
}

/**
 * Save run state to disk.
 */
function saveRunState(array $state): void
{
    if (empty($state['runId'])) {
        return;
    }
    $runId = $state['runId'];
    $dir   = OUTPUT_DIR . '/' . $runId;

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $path = getRunStatePath($runId);
    file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT));
    @chmod($path, 0664);
}

/**
 * JSON response helper.
 */
function jsonResponse(array $data): void
{
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * -------- AJAX API HANDLERS --------
 * action=start   -> initialize run, create run state
 * action=step    -> process next batch, update state
 * action=cancel  -> mark run as cancelled
 */
$action = $_GET['action'] ?? null;

if ($action === 'start') {
    $batchSize = isset($_POST['batch_size']) ? (int) $_POST['batch_size'] : 0;
    if ($batchSize <= 0) {
        jsonResponse(['success' => false, 'error' => 'Invalid batch size.']);
    }

    $files = glob(QR_DIR . '/*.png');
    if (!$files) {
        jsonResponse(['success' => false, 'error' => 'No PNG QR files found in: ' . QR_DIR]);
    }

    natsort($files);
    $files = array_values($files);

    $totalFiles   = count($files);
    $totalBatches = (int) ceil($totalFiles / $batchSize);

    $runId  = date('Ymd_His');
    $runDir = OUTPUT_DIR . '/' . $runId;
    if (!mkdir($runDir, 0775, true) && !is_dir($runDir)) {
        jsonResponse(['success' => false, 'error' => 'Unable to create run directory: ' . $runDir]);
    }
    @chmod($runDir, 0775);

    $state = [
        'runId'             => $runId,
        'batchSize'         => $batchSize,
        'files'             => $files,
        'totalFiles'        => $totalFiles,
        'totalBatches'      => $totalBatches,
        'currentBatchIndex' => 0,
        'createdFiles'      => [],
        'status'            => 'running', // running|done|cancelled|error
        'errorMessage'      => null,
    ];

    saveRunState($state);

    jsonResponse([
        'success'      => true,
        'runId'        => $runId,
        'totalFiles'   => $totalFiles,
        'totalBatches' => $totalBatches,
        'status'       => 'running',
    ]);
}

if ($action === 'step') {
    $runId = $_GET['runId'] ?? '';
    if ($runId === '') {
        jsonResponse(['success' => false, 'error' => 'Missing runId.']);
    }

    $state = loadRunState($runId);
    if ($state === null) {
        jsonResponse(['success' => false, 'error' => 'Run not found.']);
    }

    if ($state['status'] === 'cancelled') {
        jsonResponse([
            'success'      => true,
            'status'       => 'cancelled',
            'runId'        => $runId,
            'currentBatch' => $state['currentBatchIndex'],
            'totalBatches' => $state['totalBatches'],
            'createdFiles' => $state['createdFiles'],
        ]);
    }

    if ($state['status'] === 'done') {
        jsonResponse([
            'success'      => true,
            'status'       => 'done',
            'runId'        => $runId,
            'currentBatch' => $state['currentBatchIndex'],
            'totalBatches' => $state['totalBatches'],
            'createdFiles' => $state['createdFiles'],
        ]);
    }

    $current = (int) $state['currentBatchIndex'];
    $total   = (int) $state['totalBatches'];

    if ($current >= $total) {
        $state['status'] = 'done';
        saveRunState($state);

        jsonResponse([
            'success'      => true,
            'status'       => 'done',
            'runId'        => $runId,
            'currentBatch' => $current,
            'totalBatches' => $total,
            'createdFiles' => $state['createdFiles'],
        ]);
    }

    // Process one batch
    $batchSize = (int) $state['batchSize'];
    $files     = $state['files'];

    $chunked    = array_chunk($files, $batchSize);
    $batchFiles = $chunked[$current] ?? [];

    $runDir      = OUTPUT_DIR . '/' . $runId;
    $pdfFilename = sprintf('QR_Code_Batch_%03d_By_%03d.pdf', $current + 1, $batchSize);
    $pdfPath     = $runDir . '/' . $pdfFilename;

    try {
        generateQrPdf($batchFiles, $pdfPath);
        $state['createdFiles'][]     = $pdfFilename;
        $state['currentBatchIndex']  = $current + 1;

        if ($state['currentBatchIndex'] >= $state['totalBatches']) {
            $state['status'] = 'done';
        }

        saveRunState($state);

        jsonResponse([
            'success'      => true,
            'status'       => $state['status'],
            'runId'        => $runId,
            'currentBatch' => $state['currentBatchIndex'],
            'totalBatches' => $state['totalBatches'],
            'createdFiles' => $state['createdFiles'],
        ]);

    } catch (Throwable $e) {
        $state['status']       = 'error';
        $state['errorMessage'] = $e->getMessage();
        saveRunState($state);

        jsonResponse([
            'success' => false,
            'status'  => 'error',
            'error'   => 'Error generating PDF: ' . $e->getMessage(),
        ]);
    }
}

if ($action === 'cancel') {
    $runId = $_GET['runId'] ?? '';
    if ($runId === '') {
        jsonResponse(['success' => false, 'error' => 'Missing runId.']);
    }

    $state = loadRunState($runId);
    if ($state === null) {
        jsonResponse(['success' => false, 'error' => 'Run not found.']);
    }

    $state['status'] = 'cancelled';
    saveRunState($state);

    jsonResponse([
        'success' => true,
        'status'  => 'cancelled',
        'runId'   => $runId,
    ]);
}

// ------------- If no action, render the HTML UI -------------
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>QR Code PDF Batch Generator</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        max-width: 900px;
        margin: 40px auto;
    }
    .box {
        border: 1px solid #ccc;
        padding: 20px;
        margin-bottom: 20px;
    }
    label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
    }
    input[type="number"] {
        width: 120px;
        padding: 5px;
        margin-bottom: 15px;
    }
    button {
        padding: 8px 18px;
        cursor: pointer;
    }
    button[disabled] {
        opacity: 0.6;
        cursor: not-allowed;
    }
    #progress-container {
        margin-top: 20px;
        display: none;
    }
    .progress-bar-wrapper {
        width: 100%;
        background: #f0f0f0;
        border: 1px solid #ccc;
        height: 24px;
        position: relative;
        border-radius: 4px;
        overflow: hidden;
    }
    .progress-bar {
        height: 100%;
        width: 0;
        background: #4caf50;
        transition: width 0.3s;
    }
    #progress-text {
        margin-top: 5px;
    }
    #status-message {
        margin-top: 10px;
        font-weight: bold;
    }
    #generated-files {
        margin-top: 10px;
    }
    #generated-files ul {
        margin-top: 5px;
    }
    .info {
        font-size: 0.9em;
        color: #666;
    }

    /* === NEW: loading spinner === */
    .loader-wrapper {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 10px;
    }
    .loader {
        width: 20px;
        height: 20px;
        border: 3px solid #ccc;
        border-top: 3px solid #4caf50;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
        display: none; /* hidden by default */
    }
    @keyframes spin {
        0%   { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>
</head>
<body>
    <h1>QR Code PDF Batch Generator</h1>

    <div class="box">
        <form id="batch-form">
            <label for="batch_size">How many QR codes per PDF batch?</label>
            <input type="number"
                   id="batch_size"
                   name="batch_size"
                   min="1"
                   required
                   value="100">
            <br>
            <button type="submit" id="start-btn">Generate PDF Batches</button>
            <button type="button" id="cancel-btn" disabled>Cancel</button>
        </form>
        <p class="info">
            The generator will process your QR codes in batches and show progress in real time.
            You can cancel the run at any time.
        </p>
    </div>

    <div class="box" id="progress-container">
        <h2>Progress</h2>
        <div class="progress-bar-wrapper">
            <div class="progress-bar" id="progress-bar"></div>
        </div>
        <div id="progress-text">Waiting to start...</div>

        <!-- NEW: loader + status text in a single row -->
        <div class="loader-wrapper">
            <div class="loader" id="loader"></div>
            <div id="status-message"></div>
        </div>

        <div id="generated-files"></div>
    </div>

    <script>
        const form          = document.getElementById('batch-form');
        const startBtn      = document.getElementById('start-btn');
        const cancelBtn     = document.getElementById('cancel-btn');
        const progressWrap  = document.getElementById('progress-container');
        const progressBar   = document.getElementById('progress-bar');
        const progressText  = document.getElementById('progress-text');
        const statusMessage = document.getElementById('status-message');
        const generatedFilesDiv = document.getElementById('generated-files');
        const loader            = document.getElementById('loader');

        let currentRunId   = null;
        let totalBatches   = 0;
        let pollTimer      = null;
        let cancelledLocally = false;

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            startRun();
        });

        cancelBtn.addEventListener('click', function () {
            if (!currentRunId) return;
            cancelledLocally = true;
            cancelRun(currentRunId);
        });

        function startRun() {
            const batchSize = document.getElementById('batch_size').value;
            if (!batchSize || batchSize <= 0) {
                alert('Please enter a valid batch size.');
                return;
            }

            startBtn.disabled = true;
            cancelBtn.disabled = true;
            progressWrap.style.display = 'block';
            statusMessage.textContent = '';
            progressBar.style.width = '0';
            progressText.textContent = 'Initializing...';
            generatedFilesDiv.innerHTML = '';
            setLoading(true);

            cancelledLocally = false;

            const formData = new FormData();
            formData.append('batch_size', batchSize);

            fetch('index.php?action=start', {
                method: 'POST',
                body: formData
            }).then(response => response.json())
              .then(data => {
                  if (!data.success) {
                      startBtn.disabled = false;
                      progressText.textContent = '';
                      statusMessage.textContent = data.error || 'Failed to start run.';
                      return;
                  }

                  currentRunId = data.runId;
                  totalBatches = data.totalBatches || 0;

                  progressText.textContent = `Run ID: ${currentRunId} — 0 of ${totalBatches} batches processed.`;
                  statusMessage.textContent = 'Running...';
                  cancelBtn.disabled = false;

                  // Start polling for steps
                  stepRun();
              })
              .catch(err => {
                  startBtn.disabled = false;
                  progressText.textContent = '';
                  statusMessage.textContent = 'Error: ' + err;
                  setLoading(false);
              });
        }

        function stepRun() {
            if (!currentRunId) return;

            setLoading(true);

            fetch('index.php?action=step&runId=' + encodeURIComponent(currentRunId), {
                method: 'POST'
            }).then(response => response.json())
              .then(data => {
                  if (!data.success && data.status !== 'done' && data.status !== 'cancelled') {
                      statusMessage.textContent = data.error || 'An error occurred.';
                      startBtn.disabled = false;
                      cancelBtn.disabled = true;
                      setLoading(false);
                      return;
                  }

                  const currentBatch = data.currentBatch || 0;
                  const total        = data.totalBatches || totalBatches || 0;
                  const status       = data.status || 'running';

                  const percent = total > 0 ? Math.round((currentBatch / total) * 100) : 0;
                  progressBar.style.width = percent + '%';
                  progressText.textContent = `Run ID: ${data.runId} — ${currentBatch} of ${total} batches processed (${percent}%).`;

                  if (data.createdFiles && data.createdFiles.length) {
                      const listItems = data.createdFiles
                          .map(f => `<li>${f}</li>`)
                          .join('');
                      generatedFilesDiv.innerHTML = `<strong>Generated PDF files:</strong><ul>${listItems}</ul>`;
                  }

                  if (status === 'done') {
                      statusMessage.textContent = 'Completed.';
                      startBtn.disabled = false;
                      cancelBtn.disabled = true;
                      currentRunId = null;
                      setLoading(false);
                      return;
                  }

                  if (status === 'cancelled') {
                      statusMessage.textContent = cancelledLocally
                          ? 'Run cancelled by user.'
                          : 'Run was cancelled.';
                      startBtn.disabled = false;
                      cancelBtn.disabled = true;
                      currentRunId = null;
                      setLoading(false);
                      return;
                  }

                  // Still running -> schedule next step
                  pollTimer = setTimeout(stepRun, 500);
              })
              .catch(err => {
                  statusMessage.textContent = 'Error: ' + err;
                  startBtn.disabled = false;
                  cancelBtn.disabled = true;
                  setLoading(false);
              });
        }

        function cancelRun(runId) {
            cancelBtn.disabled = true;
            statusMessage.textContent = 'Cancelling...';
            setLoading(true);

            fetch('index.php?action=cancel&runId=' + encodeURIComponent(runId), {
                method: 'POST'
            }).then(response => response.json())
              .then(data => {
                  if (!data.success) {
                      statusMessage.textContent = data.error || 'Failed to cancel run.';
                      cancelBtn.disabled = false;
                      setLoading(false);  
                      return;
                  }

                  statusMessage.textContent = 'Run cancelled.';
                  startBtn.disabled = false;
                  cancelBtn.disabled = true;
                  currentRunId = null;
                  if (pollTimer) {
                      clearTimeout(pollTimer);
                  }
                  setLoading(false);
              })
              .catch(err => {
                  statusMessage.textContent = 'Error while cancelling: ' + err;
                  cancelBtn.disabled = false;
                  setLoading(false);
              });
        }

        function setLoading(isLoading) {
            if (isLoading) {
                loader.style.display = 'inline-block';
            } else {
                loader.style.display = 'none';
            }
        }
    </script>
</body>
</html>
