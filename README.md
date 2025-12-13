# QR Code PDF Batch Generator (Laragon Setup)

This PHP utility scans a folder of QR code PNG images and generates printable **A4** PDF sheets with labels. It automatically splits the images into **batches** (e.g., 50 QR codes per PDF), and stores each run in a **timestamped** output directory.

The system includes a **real-time progress bar**, a **loading spinner**, and a **Cancel** button to stop generation at any time.

---

## Features

### QR Code Processing
- Reads QR PNG files from the `/qrcodes` directory.
- Expected file naming format:

  ```
  QR_Code_ID-QR_Name.png
  ```

  Example:

  ```
  54777468-Kit Package 1 - USP 1.png
  ```

- The text **after the first dash** is used as the label name.

### PDF Output Layout
- Paper size: **A4**
- Margins: **1 inch all around**
- QR code size: **1" × 1"**
- Label text above each QR
- Cutting-guide border around each QR
- 4 labels per row (adjustable)

### Batching
- You enter the number of QR codes per batch (e.g., `50`).
- Files are split into batches automatically.
- PDFs are named using:

  ```
  QR_Code_Batch_<BatchNumber>_By_<BatchSize>.pdf
  ```

  Example:

  ```
  QR_Code_Batch_001_By_050.pdf
  QR_Code_Batch_002_By_050.pdf
  ```

### Real-Time Progress UI
- Progress bar updates as batches complete.
- Loading spinner shows during:
  - Run initialization
  - Each batch generation
  - Cancel request
- Status messages update live (Running / Completed / Cancelled).
- Generated PDF list updates in real time.

### Run Isolation
Each run creates a unique timestamped folder, for example:

```
output/20251211_153012/
```

Inside each run folder:
- `QR_Code_Batch_001_By_050.pdf`, `QR_Code_Batch_002_By_050.pdf`, ...
- `run_state.json` (internal state tracker)

### AJAX Endpoints (handled by `index.php`)
| Endpoint | Description |
|---|---|
| `POST index.php?action=start` | Initializes a run and creates `run_state.json` |
| `POST index.php?action=step&runId=xxxx` | Processes **one batch** and updates progress |
| `POST index.php?action=cancel&runId=xxxx` | Cancels an active run |

---

## Requirements

- Windows 10/11
- **Laragon** (Apache/Nginx + PHP)
- **Git** (to clone the repository)
- **Composer** (to install PHP dependencies)

> Recommended PHP: 7.4+ (works with PHP 8+)

---

## Setup Guide (Laragon + Git + Composer)

### 1) Install Laragon (Localhost Provider)

1. Download **Laragon** from the official Laragon website.
2. Install it (default path is typically fine).
3. Open Laragon, click **Start All**.
4. Confirm it works:
   - Open in browser: `http://localhost/`
   - You should see the Laragon start page.

#### Ensure PHP version is OK
In Laragon:
- **Menu → PHP → Version**
- Pick PHP **7.4+** (or PHP 8.x)

> If you need a different PHP version, Laragon supports adding versions (Menu → Tools).

---

### 2) Install Git (for cloning the repo)

1. Download **Git for Windows** from the official Git website.
2. Install it using default options (recommended).
3. Verify installation:
   - Open **Command Prompt** or **Laragon Terminal**
   - Run:

```bash
git --version
```

---

### 3) Install Composer (PHP dependency manager)

#### Option A (Recommended): Install Composer for Windows
1. Download **Composer-Setup.exe** from the official Composer website.
2. Run the installer.
3. When asked for the PHP path, point it to Laragon’s PHP executable, typically:

```text
C:\laragon\bin\php\php-<version>\php.exe
```

4. Verify installation:
```bash
composer --version
```

#### Option B: Use Composer via Laragon (if available)
Some Laragon setups already have Composer accessible in the terminal.
Open **Laragon → Terminal** and try:

```bash
composer --version
```

If it works, you can skip Option A.

---

## Project Installation (Laragon Workflow)

### 1) Put the project inside Laragon `www`

Default Laragon web root is:

```text
C:\laragon\www\
```

You have two common options:

#### Option 1: Clone directly into `www`
Open **Laragon Terminal** and run:

```bash
cd C:/laragon/www
git clone <YOUR_GIT_REPO_URL> qr-pdf-v2
cd qr-pdf-v2
composer install
```

#### Option 2: Copy the project folder into `www`
If you already have the project folder, copy it to:

```text
C:\laragon\www\qr-pdf-v2
```

Then run in that folder:

```bash
composer install
```

---

## Running the App in Laragon

1. In Laragon, click **Start All**.
2. Open the project in your browser using either:

### Method A (Standard Localhost Path)
```text
http://localhost/qr-pdf-v2/
```

### Method B (Laragon Pretty URL)
If you prefer Laragon’s auto virtual host naming:
- Right-click Laragon → **www** → click your project folder  
It often becomes something like:

```text
http://qr-pdf-v2.test/
```

(Your domain may differ depending on Laragon settings.)

---

## Using the Interface

1. Put your QR PNG files inside:

```text
qrcodes/
```

2. Open the app in browser.
3. Enter “QR codes per PDF batch” (e.g., `50`).
4. Click **Generate PDF Batches**.
5. Watch:
   - Spinner + progress bar updating
   - Generated PDF list updating
6. Click **Cancel** anytime to stop.

Outputs are stored in:

```text
output/<timestamp>/
```

---

## Automatic Directory Setup

On first run, `index.php` automatically ensures these folders exist:

```text
/qrcodes/.gitkeep
/output/.gitkeep
```

No manual `mkdir` or `touch` steps are required.

---

## File Naming Format

Current implementation:

```php
$pdfFilename = sprintf('QR_Code_Batch_%03d_By_%03d.pdf', $current + 1, $batchSize);
```

Example output:

```text
QR_Code_Batch_001_By_050.pdf
QR_Code_Batch_002_By_050.pdf
```

---

## Customization

In `generateQrPdf()` inside `index.php`, you can adjust:

- Labels per row:
  ```php
  $labelsPerRow = 4;
  ```
- Page margins:
  ```php
  $marginInch = 1.0;
  ```
- QR size:
  ```php
  $imageSizeMm = 25.4; // 1 inch
  ```
- Text height and spacing:
  - `$textHeightMm`
  - `$paddingMm`
  - `$extraBottomMm`

Polling frequency (front-end):
```js
setTimeout(stepRun, 500);
```

---

## Version Control

Recommended `.gitignore` (included in repo):

```gitignore
/vendor/

node_modules/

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

### MIT License

Copyright (c) 2025

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
