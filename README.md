# QR Code PDF Batch Generator

This PHP utility scans a folder of QR code PNG images and generates
printable A4 PDF sheets with labels. It can automatically split the images
into batches (e.g., 10 QR codes per PDF) and stores each run in a
timestamped folder.

It also provides a **real-time progress UI** with a progress bar and
the ability to **cancel an ongoing generation run**.

## Features

- Reads QR PNG files from `/qrcodes` folder.
- Filename format: `QR_Code_ID-QR_Name.png`  
  Example: `54777468-Kit Package 1 - USP 1.png`
- Uses everything **after** the first dash (`-`) as the label text.
- Generates A4 PDFs with:
  - 1" margins around the page.
  - Grid layout (4 labels per row).
  - Each label:
    - Label text on top.
    - 1" x 1" QR code centered.
    - Box border around the QR for cutting guides.
- Accepts **"QR codes per batch"** from a web form and:
  - Splits files into batches of that size.
  - Creates a timestamp folder, e.g. `output/20251211_153012/`.
  - Saves PDFs in that folder as `qr_batch_001.pdf`, `qr_batch_002.pdf`, etc.
- **Interactive UI with progress and cancel:**
  - Shows a progress bar updated in real time (batch by batch).
  - Displays how many batches are completed out of the total.
  - Lists the generated PDF file names.
  - Allows you to cancel the run at any time via a **Cancel** button.

---

## Requirements

- PHP 7.4+ (compatible with PHP 8+)
- Composer
- Web server capable of running PHP (Apache, Nginx + PHP-FPM, or PHP’s built-in dev server)

---

## Installation

1. **Clone the repository**

   ```bash
   git clone https://github.com/your-account/your-repo.git
   cd your-repo
   ```

2. **Install dependencies via Composer**

   Ensure `composer.json` contains:

   ```json
   {
       "require": {
           "php": ">=7.4",
           "setasign/fpdf": "^1.8"
       }
   }
   ```

   Then run:

   ```bash
   composer install
   ```

   This creates the `vendor/` directory and installs FPDF (`setasign/fpdf`).

3. **Automatic directory setup**

   You do **not** need to manually create `qrcodes` or `output` folders.
   On the first request, `index.php` will:

   - Create the directories if they do not exist.
   - Apply `0775` permissions (best effort).
   - Drop a `.gitkeep` file into each so Git can track the empty folders.

   After the first run you will have:

   ```text
   /qrcodes/.gitkeep
   /output/.gitkeep
   ```

4. **Add QR images**

   Copy your QR PNG files into the `qrcodes` folder using the naming convention:

   ```text
   54777468-Kit Package 1 - USP 1.png
   54777469-Kit Package 1 - USP 2.png
   ...
   ```

---

## Running Locally

You can use the built-in PHP dev server for quick testing:

```bash
php -S localhost:8000
```

Then open your browser:

```text
http://localhost:8000/index.php
```

---

## Using the UI (Progress + Cancel)

1. On the page, enter the number of **QR codes per PDF batch** (e.g., `10`).
2. Click **Generate PDF Batches**.
3. The application will:
   - Send a `start` request to initialize a run, compute all batches, and create a timestamped output folder (e.g., `output/20251211_153012`).
   - Store a run state file (`run_state.json`) inside that folder.
   - Begin processing batches one by one via background AJAX calls (`action=step`).

4. The **Progress** box will show:
   - A progress bar representing `processed_batches / total_batches`.
   - Text such as:

     > `Run ID: 20251211_153012 — 3 of 10 batches processed (30%).`

   - A list of generated PDF files:

     ```text
     qr_batch_001.pdf
     qr_batch_002.pdf
     ...
     ```

5. To stop the current run at any time, click **Cancel**:
   - This sends a `cancel` request (`action=cancel&runId=...`) to mark the run as `cancelled`.
   - The UI will stop polling and display that the run was cancelled.
   - Any already-generated PDFs remain in the output folder.

---

## API Endpoints (for reference)

All endpoints are handled by `index.php`:

- `GET index.php`  
  Renders the HTML UI.

- `POST index.php?action=start`  
  Body: `batch_size`  
  Initializes a new run, creates output folder and `run_state.json`.

- `POST index.php?action=step&runId={runId}`  
  Processes **one batch** of QR codes (one PDF), updates `run_state.json`, returns current progress.

- `POST index.php?action=cancel&runId={runId}`  
  Marks the run as `cancelled` in `run_state.json`.

The front-end JavaScript uses these endpoints to implement real-time progress and cancellation.

---

## Customisation

- Change labels per row by editing `$labelsPerRow` in `generateQrPdf()` (in `index.php`).
- Adjust margins or QR size in `generateQrPdf()`:
  - `$marginInch`
  - `$imageSizeMm`
  - `$textHeightMm`, `$paddingMm`, `$extraBottomMm`
- Adjust progress polling frequency by changing the `setTimeout(stepRun, 500)` interval in the JavaScript.

---

## Version Control

Use this `.gitignore` (already included):

```gitignore
/vendor/

/qrcodes/*
!/qrcodes/.gitkeep

/output/*
!/output/.gitkeep

.DS_Store
Thumbs.db
*.log

.env
.env.*
```

---

## License

Specify your chosen license here (MIT, Apache-2.0, etc.).
