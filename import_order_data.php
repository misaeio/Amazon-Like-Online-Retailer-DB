<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$import_attempted = false;
$import_succeeded = false;
$import_error_message = "";
$current_line = 0;
$con = null;

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $import_attempted = true;

    // This checks the uploaded file for a bunch of different things such as
    // there being an error while uploading, only accepting .csv files,
    // and checking if there was any file at all.
    $upload = $_FILES["import_file"] ?? null;

    if ($upload === null || $upload["error"] === UPLOAD_ERR_NO_FILE) {
        $import_error_message = "Please choose a CSV file to upload.";
    } elseif ($upload["error"] !== UPLOAD_ERR_OK) {
        $import_error_message = "The file could not be uploaded (upload error code " . (int)$upload["error"] . ").";
    } elseif (strtolower(pathinfo($upload["name"], PATHINFO_EXTENSION)) !== "csv") {
        $import_error_message = "Only .csv files can be imported.";
    } else {
        try {
            $con = mysqli_connect("localhost", "OnlineRetailManager", "Passw0rd1234!", "onlineretailer");

            $contents = file_get_contents($upload["tmp_name"]);
            $lines = explode("\n", $contents);

            for ( $x = 1 ; $x < count( $lines ) ; $x++ )
            {
                $current_line = $x + 1;
                $line = trim($lines[$x]) ;
                if ($line ===""){
                    continue;
                }
                $parsed_csv_line = str_getcsv( $line, ",", '"', "\\") ;

                $email = trim($parsed_csv_line[0] ?? "");
                $order_name = trim($parsed_csv_line[1] ?? "");
                $order_date = trim($parsed_csv_line[2] ?? "");
                $order_status = trim($parsed_csv_line[3] ?? "");
                $total_price = trim($parsed_csv_line[4] ?? "");
                $street_address = trim($parsed_csv_line[5] ?? "");
                $zip_code = trim($parsed_csv_line[6] ?? "");

                $product_name = trim($parsed_csv_line[7] ?? "");
                $quantity = trim($parsed_csv_line[8] ?? "");
                $unit_price = trim($parsed_csv_line[9] ?? "");

                $payment_price = trim($parsed_csv_line[10] ?? "");
                $payment_date = trim($parsed_csv_line[11] ?? "");
                $payment_method = trim($parsed_csv_line[12] ?? "");
                $transaction_status = trim($parsed_csv_line[13] ?? "");
                $company_name = trim($parsed_csv_line[14] ?? "");

                // Customer: must already exist, found by Email
                if ($email === "" || $order_name === ""){
                    throw new Exception("Customer email and order name are required.");
                }
                $escaped_email = mysqli_real_escape_string($con, $email);
                $result = mysqli_query($con,
                        "SELECT CustomerID FROM customer WHERE Email = '$escaped_email' LIMIT 1"
                );
                $row = mysqli_fetch_assoc($result);
                mysqli_free_result($result);

                if (!$row){
                    throw new Exception("Customer '$email' was not found. Run the customer import first.");
                }
                $customer_id = (int)$row["CustomerID"];

                // Shipping address: must already exist, this is found with CustomerID + StreetAddress + ZipCode
                $address_sql_val = "NULL";
                if ($street_address !== ""){
                    $escaped_street = mysqli_real_escape_string($con, $street_address);
                    $escaped_zip = ($zip_code === "")
                            ? "NULL" : "'" . mysqli_real_escape_string($con, $zip_code) . "'";

                    $result = mysqli_query($con,
                            "SELECT AddressID FROM shippingaddress
                    WHERE CustomerID = $customer_id AND StreetAddress = '$escaped_street' AND ZipCode <=> $escaped_zip LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if (!$row){
                        throw new Exception("Shipping address '$street_address' was not found for '$email'. Run the customer import first.");
                    }
                    $address_sql_val = (int)$row["AddressID"];
                }

                // Order: natural key = CustomerID + OrderName
                $escaped_order_name = mysqli_real_escape_string($con, $order_name);
                $order_date_sql_val = ($order_date === "")
                        ? "DEFAULT" : "'" . mysqli_real_escape_string($con, $order_date) . "'";
                $escaped_order_status = ($order_status === "")
                        ? "NULL" : "'" . mysqli_real_escape_string($con, $order_status) . "'";
                $total_price_sql_val = ($total_price === "") ? "NULL" : (float)$total_price;

                $result = mysqli_query($con,
                        "SELECT OrderID FROM orders WHERE CustomerID = $customer_id AND OrderName = '$escaped_order_name' LIMIT 1"
                );
                $row = mysqli_fetch_assoc($result);
                mysqli_free_result($result);

                if ($row){
                    $order_id = (int)$row["OrderID"];
                    // This section updates the order details that were filled in
                    $order_updates = [];
                    if ($street_address !== ""){
                        $order_updates[] = "AddressID = $address_sql_val";
                    }
                    if ($order_date !== ""){
                        $order_updates[] = "OrderDate = $order_date_sql_val";
                    }
                    if ($order_status !== ""){
                        $order_updates[] = "Status = $escaped_order_status";
                    }
                    if ($total_price !== ""){
                        $order_updates[] = "TotalPrice = $total_price_sql_val";
                    }
                    if (count($order_updates) > 0){
                        mysqli_query($con,
                                "UPDATE orders SET " . implode(", ", $order_updates) . " WHERE OrderID = $order_id"
                        );
                    }
                } else {
                    mysqli_query($con,
                            "INSERT INTO orders (CustomerID, AddressID, OrderName, OrderDate, Status, TotalPrice)
                    VALUES ($customer_id, $address_sql_val, '$escaped_order_name', $order_date_sql_val, $escaped_order_status, $total_price_sql_val)"
                    );
                    $order_id = (int)mysqli_insert_id($con);
                }

                // Order detail: natural key = OrderID + ProductID
                if ($product_name !== ""){
                    $escaped_product_name = mysqli_real_escape_string($con, $product_name);
                    $company_sql_val = ($company_name === "")
                            ? "NULL" : "'" . mysqli_real_escape_string($con, $company_name) . "'";
                    $result = mysqli_query($con,
                            "SELECT p.ProductID FROM product p
                                    LEFT JOIN supplier s ON p.SupplierID = s.SupplierID
                                    WHERE p.ProductName = '$escaped_product_name' AND s.CompanyName <=> $company_sql_val LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if (!$row){
                        throw new Exception("Product '$product_name' was not found. Run the product import first.");
                    }
                    $product_id = (int)$row["ProductID"];

                    $quantity_sql_val = ($quantity === "") ? "NULL" : (int)$quantity;
                    $unit_price_sql_val = ($unit_price === "") ? "NULL" : (float)$unit_price;
                    $subtotal_sql_val = ($quantity === "" || $unit_price === "")
                            ? "NULL" : round((int)$quantity * (float)$unit_price, 2);

                    $result = mysqli_query($con,
                            "SELECT OrderDetailID FROM orderdetails WHERE OrderID = $order_id AND ProductID = $product_id LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if ($row){
                        $order_detail_id = (int)$row["OrderDetailID"];
                        mysqli_query($con,
                                "UPDATE orderdetails
                        SET Quantity = $quantity_sql_val, UnitPrice = $unit_price_sql_val, Subtotal = $subtotal_sql_val
                        WHERE OrderDetailID = $order_detail_id"
                        );
                    } else {
                        mysqli_query($con,
                                "INSERT INTO orderdetails (OrderID, ProductID, Quantity, UnitPrice, Subtotal)
                        VALUES ($order_id, $product_id, $quantity_sql_val, $unit_price_sql_val, $subtotal_sql_val)"
                        );
                    }
                }

                // Transaction: natural key = OrderID + PaymentDate
                if ($payment_price !== "" || $payment_date !== "" || $payment_method !== "" || $transaction_status !== ""){
                    if ($payment_date === ""){
                        throw new Exception("Payment date is required when a row has payment information.");
                    }
                    $escaped_payment_date = mysqli_real_escape_string($con, $payment_date);
                    $payment_price_sql_val = ($payment_price === "") ? "NULL" : (float)$payment_price;
                    $escaped_payment_method = ($payment_method === "")
                            ? "NULL" : "'" . mysqli_real_escape_string($con, $payment_method) . "'";
                    $escaped_transaction_status = ($transaction_status === "")
                            ? "NULL" : "'" . mysqli_real_escape_string($con, $transaction_status) . "'";

                    $result = mysqli_query($con,
                            "SELECT TransactionID FROM transactions WHERE OrderID = $order_id AND PaymentDate = '$escaped_payment_date' LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if ($row){
                        $transaction_id = (int)$row["TransactionID"];
                        mysqli_query($con,
                                "UPDATE transactions
                        SET PaymentPrice = $payment_price_sql_val, PaymentMethod = $escaped_payment_method,
                            TransactionStatus = $escaped_transaction_status
                        WHERE TransactionID = $transaction_id"
                        );
                    } else {
                        mysqli_query($con,
                                "INSERT INTO transactions (OrderID, PaymentPrice, PaymentDate, PaymentMethod, TransactionStatus)
                        VALUES ($order_id, $payment_price_sql_val, '$escaped_payment_date', $escaped_payment_method, $escaped_transaction_status)"
                        );
                    }
                }
            }

            $import_succeeded = true ;
        }
        catch(Throwable $exception)
        {
            $import_error_message = htmlspecialchars($exception->getMessage())
                    . ($current_line > 0 ? " (while importing CSV line " . $current_line . ")" : "")
                    . " at line " . $exception->getLine()
                    . " in file " . htmlspecialchars($exception->getFile())
                    . "<br/>" ;
        }

        if ($con) {
            mysqli_close($con);
        }
    }
}
?>
<?php include_once("header.php"); ?>
    <main>
        <section id="import">
            <h2>Order Data Import</h2>

            <?php
            if($import_attempted)
            {
                if($import_succeeded)
                {
                    ?>
                    <h3><span class="text-success">Import Succeeded</span></h3>
                    <?php
                }
                else
                {
                    ?>
                    <h3><span class="text-danger">Import Failed</span></h3>
                    <?php
                    echo $import_error_message;
                    ?>
                    <br/>
                    <?php
                }
            }
            ?>

            <form method="post" enctype="multipart/form-data" >
                <div class="input-group mb-3">
                    <span class="input-group-text">File:</span>
                    <input class="form-control" type="file" name="import_file" accept=".csv" required />
                </div>
                <input class="btn btn-primary" type="submit" value="Upload Data" />
            </form>
            <p class="mt-3"><small>CSV only. Columns, in order: customer email, order name, order date, order status,
                    total price, street address, zip code, product name, quantity, unit price, payment amount,
                    payment date, payment method, transaction status. Dates use YYYY-MM-DD HH:MM:SS, supplier company.
                    The first row is treated as a header. Re-uploading a file updates existing orders,
                    order details and transactions instead of duplicating them. Run the product and customer imports first.</small></p>
        </section>
    </main>
<?php include_once("footer.php"); ?>