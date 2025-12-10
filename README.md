# QR Code PDF Batch Generator

This PHP utility scans a folder of QR code PNG images and generates
printable A4 PDF sheets with labels. It automatically splits the images
into batches (e.g., 50 QR codes per PDF) and stores each run in a timestamped
output directory.

The system includes a **real-time progress bar**, a **loading spinner**, and
a **cancel button** to stop generation at any time.

---

## **Features**

### **QR Code Processing**
- Automatically reads QR PNG files from the `/qrcodes` directory.
- Expected file naming format:

  ```
  QR_Code_ID-QR_Name.png
  ```

  Example:

  ```
  54777468-Kit Package 1 - USP 1.png
  ```

- The text **after the first dash** is used as the label name.

---

### **PDF Generation**
- PDF layout:
  - Paper size: **A4**
  - Margins: **1 inch all around**
  - QR code size: **1" × 1"**
  - Label text above each QR
  - Cutting guide border around each QR
  - 4 labels per row (adjustable)

---

### **Batching System**
- User specifies the number of QR codes per batch (e.g., `50`).
- The system splits the QR images into batches automatically.
- Output PDFs follow the naming convention:

  ```
  QR_Code_Batch_<BatchNumber>_By_<BatchSize>.pdf
  ```

  Example:

  ```
  QR_Code_Batch_001_By_050.pdf
  QR_Code_Batch_002_By_050.pdf
  ```

---

### **Real-Time Progress UI**
- Progress bar showing percentage of batches completed.
- Loading spinner displays during:
  - Run initialization  
  - Each batch generation  
  - Cancel operation  
- Status messages updated live (Running, Completed, Cancelled).
- List of generated PDF files updated in real time.

---

### **Run Isolation**
Each run generates a unique timestamped folder, e.g.:

```
output/20251211_153012/
```

Inside each run folder:

- `QR_Code_Batch_001_By_050.pdf`
- `QR_Code_Batch_002_By_050.pdf`
- `run_state.json` (internal state tracker)

---

### **AJAX-Powered API Endpoints**

`index.php` handles all backend actions:

| Endpoint | Description |
|---------|-------------|
| `POST index.php?action=start` | Initializes a run and creates `run_state.json` |
| `POST index.php?action=step&runId=xxxx` | Processes **one batch** and updates progress |
| `POST index.php?action=cancel&runId=xxxx` | Cancels an active run |

The front-end continuously polls the `step` endpoint until all batches are processed.

---

## **Requirements**
- PHP 7.4+ (compatible with PHP 8+)
- Composer
- Any PHP-capable web server (Apache, Nginx + PHP-FPM, or PHP's built-in dev server)

---

## **Installation**

1. **Clone the repository**
   ```bash
   git clone https://github.com/your-account/qr-code-pdf-generator.git
   cd your-repo
   ```

2. **Install Composer dependencies**
   Ensure `composer.json` contains:

   ```json
   {
     "require": {
       "php": ">=7.4",
       "setasign/fpdf": "^1.8"
     }
   }
   ```

   Run:

   ```bash
   composer install
   ```

3. **Automatic directory creation**
   On the first run, the system automatically creates:

   ```
   /qrcodes/.gitkeep
   /output/.gitkeep
   ```

   No manual setup is needed.

4. **Add your QR images**
   Place properly named `.png` files into:

   ```
   qrcodes/
   ```

---

## **Running Locally**

Start a quick PHP dev server:

```bash
php -S localhost:8000
```

Open in your browser:

```
http://localhost:8000/index.php
```

---

## **Using the Interface**

1. Enter how many QR codes should be included **per PDF batch**.
2. Click **Generate PDF Batches**.
3. The UI will:
   - Show a **loading spinner**
   - Show a **progress bar** updating in real time
   - Show **status messages** (Running / Completed / Cancelled)
   - List generated PDFs as they finish

4. You can click **Cancel** at any time:
   - The spinner will appear
   - The backend marks the run as cancelled
   - Progress polling stops
   - Any already generated PDFs remain in the run folder

---

## **File Naming Format**

### Updated Format:

```php
$pdfFilename = sprintf('QR_Code_Batch_%03d_By_%03d.pdf', $current + 1, $batchSize);
```

Example output:

```
QR_Code_Batch_001_By_050.pdf
QR_Code_Batch_002_By_050.pdf
```

---

## **Customisation Options**

You may adjust layout values in `generateQrPdf()`:

- Number of labels per row  
  ```php
  $labelsPerRow = 4;
  ```
- Margins (in inches)  
  ```php
  $marginInch = 1.0;
  ```
- QR code size  
  ```php
  $imageSizeMm = 25.4; // 1 inch
  ```
- Text height / spacing  
  Modify `$textHeightMm`, `$paddingMm`, `$extraBottomMm`.

You can also modify front-end polling speed:

```js
setTimeout(stepRun, 500);
```

---

## **Version Control**

Recommended `.gitignore`:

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

## **License**
Specify your preferred license (MIT recommended).
