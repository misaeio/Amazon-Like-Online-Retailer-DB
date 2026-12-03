<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$import_attempted = false;
$import_succeeded = false;
$import_error_message = "";
$import_summary = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $import_attempted = true;
    $con = null;
    $handle = null;
    $transaction_started = false;

    try {
        if (
                !isset($_FILES["import_file"]) ||
                $_FILES["import_file"]["error"] !== UPLOAD_ERR_OK
        ) {
            throw new Exception("Please upload a valid CSV file.");
        }

        $con = new mysqli(
                "localhost",
                "root",
                "ENTERPASSWORDHEREs",
                "onlineretailer"
        );
        $con->set_charset("utf8mb4");

        $handle = fopen($_FILES["import_file"]["tmp_name"], "r");

        if ($handle === false) {
            throw new Exception("Unable to read CSV file.");
        }

        $expected_headers = [
                "ProductName", "Weight", "Price", "Description",
                "CategoryName", "CategoryDescription",
                "CompanyName", "ContactEmail", "PhoneNumber"
        ];

        $headers = fgetcsv($handle, 0, ",", '"', "\\");

        if ($headers === false) {
            throw new Exception("The CSV file is empty.");
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

        if ($headers !== $expected_headers) {
            throw new Exception("CSV headers do not match the expected format.");
        }

        $con->begin_transaction();
        $transaction_started = true;

        $category_select = $con->prepare(
                "SELECT CategoryID FROM productcategory WHERE CategoryName = ? LIMIT 1"
        );
        $category_insert = $con->prepare(
                "INSERT INTO productcategory (CategoryName, Description) VALUES (?, ?)"
        );

        $supplier_select = $con->prepare(
                "SELECT SupplierID FROM supplier WHERE CompanyName = ? LIMIT 1"
        );
        $supplier_insert = $con->prepare(
                "INSERT INTO supplier (CompanyName, ContactEmail, PhoneNumber)
             VALUES (?, ?, ?)"
        );

        $product_check = $con->prepare(
                "SELECT ProductID FROM product WHERE ProductName = ? LIMIT 1"
        );
        $product_insert = $con->prepare(
                "INSERT INTO product
             (SupplierID, CategoryID, ProductName, Weight, Price, Description)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $product_count = 0;
        $line_number = 1;

        while (($row = fgetcsv($handle, 0, ",", '"', "\\")) !== false) {
            $line_number++;

            if ($row === [null] || $row === []) {
                continue;
            }

            if (count($row) !== count($expected_headers)) {
                throw new Exception("Invalid number of columns at line $line_number.");
            }

            $data = array_combine($expected_headers, $row);

            foreach ($data as $key => $value) {
                $data[$key] = trim($value ?? "");
            }

            foreach ([
                             "ProductName", "Weight", "Price", "CategoryName",
                             "CategoryDescription", "CompanyName", "ContactEmail"
                     ] as $field) {
                if ($data[$field] === "") {
                    throw new Exception("$field is missing at line $line_number.");
                }
            }

            if (
                    !is_numeric($data["Weight"]) ||
                    !is_numeric($data["Price"]) ||
                    !is_finite((float)$data["Weight"]) ||
                    !is_finite((float)$data["Price"]) ||
                    (float)$data["Weight"] < 0 ||
                    (float)$data["Price"] < 0
            ) {
                throw new Exception("Invalid weight or price at line $line_number.");
            }

            $product_name = $data["ProductName"];
            $weight = (float)$data["Weight"];
            $price = (float)$data["Price"];
            $description = $data["Description"];
            $category_name = $data["CategoryName"];
            $category_description = $data["CategoryDescription"];
            $company_name = $data["CompanyName"];
            $contact_email = $data["ContactEmail"];
            $phone_number = $data["PhoneNumber"];

            $product_check->bind_param("s", $product_name);
            $product_check->execute();

            if ($product_check->get_result()->num_rows > 0) {
                throw new Exception("Product '$product_name' already exists.");
            }

            $category_select->bind_param("s", $category_name);
            $category_select->execute();
            $category_result = $category_select->get_result();

            if ($category_row = $category_result->fetch_assoc()) {
                $category_id = (int)$category_row["CategoryID"];
            } else {
                $category_insert->bind_param(
                        "ss",
                        $category_name,
                        $category_description
                );
                $category_insert->execute();
                $category_id = $con->insert_id;
            }

            $supplier_select->bind_param("s", $company_name);
            $supplier_select->execute();
            $supplier_result = $supplier_select->get_result();

            if ($supplier_row = $supplier_result->fetch_assoc()) {
                $supplier_id = (int)$supplier_row["SupplierID"];
            } else {
                $supplier_insert->bind_param(
                        "sss",
                        $company_name,
                        $contact_email,
                        $phone_number
                );
                $supplier_insert->execute();
                $supplier_id = $con->insert_id;
            }

            $product_insert->bind_param(
                    "iisdds",
                    $supplier_id,
                    $category_id,
                    $product_name,
                    $weight,
                    $price,
                    $description
            );
            $product_insert->execute();

            $product_count++;
        }

        if ($product_count === 0) {
            throw new Exception("The CSV contains no product records.");
        }

        $con->commit();
        $transaction_started = false;

        $import_succeeded = true;
        $import_summary = "$product_count products imported successfully.";

    } catch (Throwable $exception) {
        if ($transaction_started && $con instanceof mysqli) {
            $con->rollback();
        }

        $import_error_message = $exception->getMessage();

    } finally {
        if ($handle !== null && is_resource($handle)) {
            fclose($handle);
        }

        if ($con instanceof mysqli) {
            $con->close();
        }
    }
}
?>

<?php include_once("header.php"); ?>

    <div class="container">
        <h1>Product Data Import</h1>

        <?php if ($import_attempted): ?>
            <?php if ($import_succeeded): ?>
                <h2 class="text-success">Import Succeeded</h2>
                <p><?php echo htmlspecialchars($import_summary); ?></p>
            <?php else: ?>
                <h2 class="text-danger">Import Failed</h2>
                <p><?php echo htmlspecialchars($import_error_message); ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <div class="input-group mb-3">
                <span class="input-group-text">File:</span>
                <input class="form-control" type="file"
                       name="import_file" accept=".csv" required />
            </div>

            <input class="btn btn-primary" type="submit"
                   value="Upload Product Data" />
        </form>
    </div>

<?php include_once("footer.php"); ?>