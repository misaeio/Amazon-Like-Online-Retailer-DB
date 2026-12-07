
<?php
mysqli_report(MYSQLI_REPORT_ERROR);

$connection_error = false;
$connection_error_message = "";

$con = mysqli_connect(
    "localhost",
    "Enter_User_Name",
    "Enter_Password",
    "onlineretailer"
);

if (mysqli_connect_errno()) {
    $connection_error = true;
    $connection_error_message = "Failed to connect to MySQL: " . mysqli_connect_error();
}

function output_error($title, $error) {
    echo "<span class='text-danger'>\n";
    echo "<h2>" . htmlspecialchars($title) . "</h2>\n";
    echo "<h4>" . htmlspecialchars($error) . "</h4>\n";
    echo "</span>\n";
}

?>

<?php include_once("header.php"); ?>

<main>
    <section id="report">

        <h1>Order Data Report</h1>

        <?php
        if ($connection_error) {
            output_error("Database connection failure!", $connection_error_message);
        } else {

            function output_table_open() {
                echo "<table class='table table-striped'>\n";
                echo "<thead>\n";
                echo "<tr>\n";
                echo "<th>Order ID</th>\n";
                echo "<th>Customer</th>\n";
                echo "<th>Order Date</th>\n";
                echo "<th>Status</th>\n";
                echo "<th>Product</th>\n";
                echo "<th>Quantity</th>\n";
                echo "<th>Unit Price</th>\n";
                echo "<th>Subtotal</th>\n";
                echo "<th>Order Total</th>\n";
                echo "<th>Payment Method</th>\n";
                echo "<th>Payment Status</th>\n";
                echo "</tr>\n";
                echo "</thead>\n";
                echo "<tbody>\n";
            }

            function output_table_close() {
                echo "</tbody>\n";
                echo "</table>\n";
            }

            function output_order_row(
                $order_id,
                $customer_name,
                $order_date,
                $status,
                $product_name,
                $quantity,
                $unit_price,
                $subtotal,
                $total_price,
                $payment_method,
                $transaction_status
            ) {
                echo "<tr>\n";
                echo "<td>" . htmlspecialchars($order_id) . "</td>\n";
                echo "<td>" . htmlspecialchars($customer_name) . "</td>\n";
                echo "<td>" . htmlspecialchars($order_date) . "</td>\n";
                echo "<td>" . htmlspecialchars($status) . "</td>\n";
                echo "<td>" . htmlspecialchars($product_name) . "</td>\n";
                echo "<td>" . htmlspecialchars($quantity) . "</td>\n";
                echo "<td>$" . number_format((float)$unit_price, 2) . "</td>\n";
                echo "<td>$" . number_format((float)$subtotal, 2) . "</td>\n";
                echo "<td>$" . number_format((float)$total_price, 2) . "</td>\n";
                echo "<td>" . htmlspecialchars($payment_method ?? "N/A") . "</td>\n";
                echo "<td>" . htmlspecialchars($transaction_status ?? "N/A") . "</td>\n";
                echo "</tr>\n";
            }

            $query = "
                SELECT
                    o.OrderID,
                    CONCAT(c.Fname, ' ', c.Lname) AS CustomerName,
                    o.OrderDate,
                    o.Status,
                    p.ProductName,
                    od.Quantity,
                    od.UnitPrice,
                    od.Subtotal,
                    o.TotalPrice,
                    t.PaymentMethod,
                    t.TransactionStatus
                FROM orders o
                LEFT JOIN customer c
                    ON o.CustomerID = c.CustomerID
                LEFT JOIN orderdetails od
                    ON o.OrderID = od.OrderID
                LEFT JOIN product p
                    ON od.ProductID = p.ProductID
                LEFT JOIN transactions t
                    ON o.OrderID = t.OrderID
                ORDER BY o.OrderID, od.OrderDetailID
            ";

            $result = mysqli_query($con, $query);

            if (!$result) {
                if (mysqli_errno($con)) {
                    output_error("Data retrieval failure!", mysqli_error($con));
                } else {
                    output_error("Unknown Failure!", "No additional information");
                }
            } else {
                if ($result->num_rows < 1) {
                    echo "No Orders Found!\n";
                } else {
                    output_table_open();

                    while ($row = $result->fetch_assoc()) {
                        output_order_row(
                            $row["OrderID"],
                            $row["CustomerName"] ?? "Unknown",
                            $row["OrderDate"],
                            $row["Status"],
                            $row["ProductName"] ?? "Unknown",
                            $row["Quantity"] ?? 0,
                            $row["UnitPrice"] ?? 0,
                            $row["Subtotal"] ?? 0,
                            $row["TotalPrice"],
                            $row["PaymentMethod"],
                            $row["TransactionStatus"]
                        );
                    }

                    output_table_close();
                }

                mysqli_free_result($result);
            }
        }

        if ($con) {
            mysqli_close($con);
        }
        ?>

    </section>
</main>

<?php include_once("footer.php"); ?>

