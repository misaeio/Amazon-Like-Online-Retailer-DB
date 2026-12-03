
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
                "ENTERPASSWORD",
                "onlineretailer"
        );
        $con->set_charset("utf8mb4");

        $handle = fopen($_FILES["import_file"]["tmp_name"], "r");

        if ($handle === false) {
            throw new Exception("Unable to read CSV file.");
        }

        $expected_headers = [
                "OrderID", "CustomerID", "AddressID", "OrderName",
                "OrderDate", "Status", "TotalPrice", "ProductID",
                "Quantity", "UnitPrice", "Subtotal", "PaymentPrice",
                "PaymentDate", "PaymentMethod", "TransactionStatus"
        ];

        $headers = fgetcsv($handle, 0, ",", '"', "\\");

        if ($headers === false) {
            throw new Exception("The CSV file is empty.");
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

        if ($headers !== $expected_headers) {
            throw new Exception("CSV headers do not match the expected format.");
        }

        $orders = [];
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

            foreach ($expected_headers as $field) {
                if ($data[$field] === "") {
                    throw new Exception("$field is missing at line $line_number.");
                }
            }

            $order_id = filter_var($data["OrderID"], FILTER_VALIDATE_INT);
            $customer_id = filter_var($data["CustomerID"], FILTER_VALIDATE_INT);
            $address_id = filter_var($data["AddressID"], FILTER_VALIDATE_INT);
            $product_id = filter_var($data["ProductID"], FILTER_VALIDATE_INT);
            $quantity = filter_var($data["Quantity"], FILTER_VALIDATE_INT);

            if (
                    $order_id === false || $order_id < 1 ||
                    $customer_id === false || $customer_id < 1 ||
                    $address_id === false || $address_id < 1 ||
                    $product_id === false || $product_id < 1 ||
                    $quantity === false || $quantity < 1
            ) {
                throw new Exception("Invalid ID or quantity at line $line_number.");
            }

            foreach (["TotalPrice", "UnitPrice", "Subtotal", "PaymentPrice"] as $field) {
                if (
                        !is_numeric($data[$field]) ||
                        !is_finite((float)$data[$field]) ||
                        (float)$data[$field] < 0
                ) {
                    throw new Exception("Invalid $field at line $line_number.");
                }
            }

            $total = (float)$data["TotalPrice"];
            $unit_price = (float)$data["UnitPrice"];
            $subtotal = (float)$data["Subtotal"];
            $payment = (float)$data["PaymentPrice"];

            if (round($quantity * $unit_price, 2) !== round($subtotal, 2)) {
                throw new Exception("Subtotal calculation is incorrect at line $line_number.");
            }

            if (!in_array($data["PaymentMethod"], ["Card", "PayPal"], true)) {
                throw new Exception("Invalid payment method at line $line_number.");
            }

            if (!in_array($data["TransactionStatus"], ["Paid", "Pending"], true)) {
                throw new Exception("Invalid transaction status at line $line_number.");
            }

            $order_date = DateTime::createFromFormat("!n/j/Y G:i", $data["OrderDate"]);
            $payment_date = DateTime::createFromFormat("!n/j/Y G:i", $data["PaymentDate"]);

            if (
                    !$order_date ||
                    $order_date->format("n/j/Y G:i") !== $data["OrderDate"] ||
                    !$payment_date ||
                    $payment_date->format("n/j/Y G:i") !== $data["PaymentDate"]
            ) {
                throw new Exception("Invalid date at line $line_number.");
            }

            $id = (string)$order_id;

            if (!isset($orders[$id])) {
                $orders[$id] = [
                        "CustomerID" => $customer_id,
                        "AddressID" => $address_id,
                        "OrderName" => $data["OrderName"],
                        "OrderDate" => $order_date->format("Y-m-d H:i:s"),
                        "Status" => $data["Status"],
                        "TotalPrice" => $total,
                        "PaymentPrice" => $payment,
                        "PaymentDate" => $payment_date->format("Y-m-d H:i:s"),
                        "PaymentMethod" => $data["PaymentMethod"],
                        "TransactionStatus" => $data["TransactionStatus"],
                        "details" => []
                ];
            } else {
                $existing = $orders[$id];

                if (
                        $existing["CustomerID"] !== $customer_id ||
                        $existing["AddressID"] !== $address_id ||
                        $existing["OrderName"] !== $data["OrderName"] ||
                        $existing["OrderDate"] !== $order_date->format("Y-m-d H:i:s") ||
                        $existing["Status"] !== $data["Status"] ||
                        round($existing["TotalPrice"], 2) !== round($total, 2) ||
                        round($existing["PaymentPrice"], 2) !== round($payment, 2) ||
                        $existing["PaymentDate"] !== $payment_date->format("Y-m-d H:i:s") ||
                        $existing["PaymentMethod"] !== $data["PaymentMethod"] ||
                        $existing["TransactionStatus"] !== $data["TransactionStatus"]
                ) {
                    throw new Exception(
                            "Inconsistent order information at line $line_number."
                    );
                }
            }

            $orders[$id]["details"][] = [
                    "ProductID" => $product_id,
                    "Quantity" => $quantity,
                    "UnitPrice" => $unit_price,
                    "Subtotal" => $subtotal
            ];
        }

        fclose($handle);
        $handle = null;

        if (count($orders) === 0) {
            throw new Exception("The CSV contains no order records.");
        }

        foreach ($orders as $order_id => $order) {
            $calculated_total = 0;

            foreach ($order["details"] as $detail) {
                $calculated_total += $detail["Subtotal"];
            }

            if (round($calculated_total, 2) !== round($order["TotalPrice"], 2)) {
                throw new Exception("Order $order_id has an incorrect total.");
            }
        }

        $con->begin_transaction();
        $transaction_started = true;

        $order_stmt = $con->prepare(
                "INSERT INTO orders
             (OrderID, CustomerID, AddressID, OrderName, OrderDate, Status, TotalPrice)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $detail_stmt = $con->prepare(
                "INSERT INTO orderdetails
             (OrderID, ProductID, Quantity, UnitPrice, Subtotal)
             VALUES (?, ?, ?, ?, ?)"
        );

        $transaction_stmt = $con->prepare(
                "INSERT INTO transactions
             (OrderID, PaymentPrice, PaymentDate, PaymentMethod, TransactionStatus)
             VALUES (?, ?, ?, ?, ?)"
        );

        $detail_count = 0;

        foreach ($orders as $order_id => $order) {
            $order_stmt->bind_param(
                    "iiisssd",
                    $order_id,
                    $order["CustomerID"],
                    $order["AddressID"],
                    $order["OrderName"],
                    $order["OrderDate"],
                    $order["Status"],
                    $order["TotalPrice"]
            );
            $order_stmt->execute();

            foreach ($order["details"] as $detail) {
                $detail_stmt->bind_param(
                        "iiidd",
                        $order_id,
                        $detail["ProductID"],
                        $detail["Quantity"],
                        $detail["UnitPrice"],
                        $detail["Subtotal"]
                );
                $detail_stmt->execute();
                $detail_count++;
            }

            $transaction_stmt->bind_param(
                    "idsss",
                    $order_id,
                    $order["PaymentPrice"],
                    $order["PaymentDate"],
                    $order["PaymentMethod"],
                    $order["TransactionStatus"]
            );
            $transaction_stmt->execute();
        }

        $con->commit();
        $transaction_started = false;

        $import_succeeded = true;
        $import_summary =
                count($orders) . " orders, " .
                $detail_count . " order details, and " .
                count($orders) . " transactions imported.";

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
    <h1>Order Data Import</h1>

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
               value="Upload Order Data" />
    </form>
</div>

<?php include_once("footer.php"); ?>