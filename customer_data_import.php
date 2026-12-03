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
                "ENTERPASSWORDHERE",
                "onlineretailer"
        );
        $con->set_charset("utf8mb4");

        $handle = fopen($_FILES["import_file"]["tmp_name"], "r");

        if ($handle === false) {
            throw new Exception("Unable to read CSV file.");
        }

        $expected_headers = [
                "Fname", "Lname", "PhoneNumber", "Email",
                "Country", "State", "City", "ZipCode",
                "StreetAddress", "ProductName", "Quantity",
                "TimestampAdded"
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

        $customer_select = $con->prepare(
                "SELECT CustomerID FROM customer WHERE Email = ? LIMIT 1"
        );

        $customer_insert = $con->prepare(
                "INSERT INTO customer (Fname, Lname, PhoneNumber, Email)
             VALUES (?, ?, ?, ?)"
        );

        $address_select = $con->prepare(
                "SELECT AddressID FROM shippingaddress
             WHERE CustomerID = ?
             AND Country <=> ?
             AND State <=> ?
             AND City <=> ?
             AND ZipCode = ?
             AND StreetAddress = ?
             LIMIT 1"
        );

        $address_insert = $con->prepare(
                "INSERT INTO shippingaddress
             (CustomerID, Country, State, City, ZipCode, StreetAddress)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $product_select = $con->prepare(
                "SELECT ProductID FROM product WHERE ProductName = ? LIMIT 1"
        );

        $cart_insert = $con->prepare(
                "INSERT INTO cartitems
             (CustomerID, ProductID, Quantity, TimestampAdded)
             VALUES (?, ?, ?, ?)"
        );

        $customer_count = 0;
        $address_count = 0;
        $cart_count = 0;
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

            foreach (["Fname", "Lname", "Email"] as $field) {
                if ($data[$field] === "") {
                    throw new Exception("$field is missing at line $line_number.");
                }
            }

            if (!filter_var($data["Email"], FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email at line $line_number.");
            }

            $fname = $data["Fname"];
            $lname = $data["Lname"];
            $phone_number = $data["PhoneNumber"] === ""
                    ? null : $data["PhoneNumber"];
            $email = $data["Email"];

            $customer_select->bind_param("s", $email);
            $customer_select->execute();
            $customer_result = $customer_select->get_result();

            if ($customer_row = $customer_result->fetch_assoc()) {
                $customer_id = (int)$customer_row["CustomerID"];
            } else {
                $customer_insert->bind_param(
                        "ssss",
                        $fname,
                        $lname,
                        $phone_number,
                        $email
                );
                $customer_insert->execute();
                $customer_id = $con->insert_id;
                $customer_count++;
            }

            $country = $data["Country"] === "" ? null : $data["Country"];
            $state = $data["State"] === "" ? null : $data["State"];
            $city = $data["City"] === "" ? null : $data["City"];
            $zip_code = $data["ZipCode"];
            $street_address = $data["StreetAddress"];

            if ($street_address !== "") {
                if ($zip_code === "") {
                    throw new Exception("ZipCode is missing at line $line_number.");
                }

                $address_select->bind_param(
                        "isssss",
                        $customer_id,
                        $country,
                        $state,
                        $city,
                        $zip_code,
                        $street_address
                );
                $address_select->execute();
                $address_result = $address_select->get_result();

                if (!$address_result->fetch_assoc()) {
                    $address_insert->bind_param(
                            "isssss",
                            $customer_id,
                            $country,
                            $state,
                            $city,
                            $zip_code,
                            $street_address
                    );
                    $address_insert->execute();
                    $address_count++;
                }
            }

            $product_name = $data["ProductName"];

            if ($product_name !== "") {
                $product_select->bind_param("s", $product_name);
                $product_select->execute();
                $product_result = $product_select->get_result();

                if (!$product_row = $product_result->fetch_assoc()) {
                    throw new Exception(
                            "Product '$product_name' was not found at line $line_number."
                    );
                }

                $product_id = (int)$product_row["ProductID"];

                $quantity = $data["Quantity"] === ""
                        ? 1
                        : filter_var($data["Quantity"], FILTER_VALIDATE_INT);

                if ($quantity === false || $quantity < 1) {
                    throw new Exception("Invalid quantity at line $line_number.");
                }

                if ($data["TimestampAdded"] === "") {
                    $timestamp_added = date("Y-m-d H:i:s");
                } else {
                    try {
                        $timestamp = new DateTime($data["TimestampAdded"]);
                        $timestamp_added = $timestamp->format("Y-m-d H:i:s");
                    } catch (Throwable $exception) {
                        throw new Exception(
                                "Invalid timestamp at line $line_number."
                        );
                    }
                }

                $cart_insert->bind_param(
                        "iiis",
                        $customer_id,
                        $product_id,
                        $quantity,
                        $timestamp_added
                );
                $cart_insert->execute();
                $cart_count++;
            }
        }

        if ($customer_count + $address_count + $cart_count === 0) {
            throw new Exception("The CSV contains no records to import.");
        }

        $con->commit();
        $transaction_started = false;

        $import_succeeded = true;
        $import_summary =
                "$customer_count new customers, " .
                "$address_count new addresses, and " .
                "$cart_count cart items imported.";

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
        <h1>Customer Data Import</h1>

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
                   value="Upload Customer Data" />
        </form>
    </div>

<?php include_once("footer.php"); ?>