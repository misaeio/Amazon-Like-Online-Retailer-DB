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

                $fname = trim($parsed_csv_line[0] ?? "");
                $lname = trim($parsed_csv_line[1] ?? "");
                $email = trim($parsed_csv_line[2] ?? "");
                $phone_number = trim($parsed_csv_line[3] ?? "");

                $street_address = trim($parsed_csv_line[4] ?? "");
                $city = trim($parsed_csv_line[5] ?? "");
                $state = trim($parsed_csv_line[6] ?? "");
                $zip_code = trim($parsed_csv_line[7] ?? "");
                $country = trim($parsed_csv_line[8] ?? "");

                $product_name = trim($parsed_csv_line[9] ?? "");
                $quantity = trim($parsed_csv_line[10] ?? "");
                $time_added = trim($parsed_csv_line[11] ?? "");
                $company_name = trim($parsed_csv_line[12] ?? "");

                // Customer: natural key = Email
                if ($email === ""){
                    throw new Exception("Customer email is required.");
                }
                $escaped_email = mysqli_real_escape_string($con, $email);
                $escaped_fname = ($fname === "")
                        ? "NULL" : "'" . mysqli_real_escape_string($con, $fname) . "'";
                $escaped_lname = ($lname === "")
                        ? "NULL" : "'" . mysqli_real_escape_string($con, $lname) . "'";
                $escaped_phone = ($phone_number === "")
                        ? "NULL" : "'" . mysqli_real_escape_string($con, $phone_number) . "'";

                $result = mysqli_query($con,
                        "SELECT CustomerID FROM customer WHERE Email = '$escaped_email' LIMIT 1"
                );
                $row = mysqli_fetch_assoc($result);
                mysqli_free_result($result);

                if ($row){
                    $customer_id = (int)$row["CustomerID"];
                    // This section updates the customer details
                    $customer_updates = [];
                    if ($fname !== ""){
                        $customer_updates[] = "Fname = $escaped_fname";
                    }
                    if ($lname !== ""){
                        $customer_updates[] = "Lname = $escaped_lname";
                    }
                    if ($phone_number !== ""){
                        $customer_updates[] = "PhoneNumber = $escaped_phone";
                    }
                    if (count($customer_updates) > 0){
                        mysqli_query($con,
                                "UPDATE customer SET " . implode(", ", $customer_updates) . " WHERE CustomerID = $customer_id"
                        );
                    }
                } else {
                    mysqli_query($con,
                            "INSERT INTO customer (Fname, Lname, PhoneNumber, Email) VALUES ($escaped_fname, $escaped_lname, $escaped_phone, '$escaped_email')"
                    );
                    $customer_id = (int)mysqli_insert_id($con);
                }

                // Shipping address: natural key = CustomerID + StreetAddress + ZipCode
                if ($street_address !== ""){
                    $escaped_street = mysqli_real_escape_string($con, $street_address);
                    $escaped_zip = ($zip_code === "")
                            ? "NULL" : "'" . mysqli_real_escape_string($con, $zip_code) . "'";
                    $escaped_city = ($city === "")
                            ? "NULL" : "'" . mysqli_real_escape_string($con, $city) . "'";
                    $escaped_state = ($state === "")
                            ? "NULL" : "'" . mysqli_real_escape_string($con, $state) . "'";
                    $escaped_country = ($country === "")
                            ? "NULL" : "'" . mysqli_real_escape_string($con, $country) . "'";

                    // <=> is used so that a blank zip code still matches a NULL zip code
                    $result = mysqli_query($con,
                            "SELECT AddressID FROM shippingaddress
                    WHERE CustomerID = $customer_id AND StreetAddress = '$escaped_street' AND ZipCode <=> $escaped_zip LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if ($row){
                        $address_id = (int)$row["AddressID"];
                        // This section updates the rest of the address
                        $address_updates = [];
                        if ($city !== ""){
                            $address_updates[] = "City = $escaped_city";
                        }
                        if ($state !== ""){
                            $address_updates[] = "State = $escaped_state";
                        }
                        if ($country !== ""){
                            $address_updates[] = "Country = $escaped_country";
                        }
                        if (count($address_updates) > 0){
                            mysqli_query($con,
                                    "UPDATE shippingaddress SET " . implode(", ", $address_updates) . " WHERE AddressID = $address_id"
                            );
                        }
                    } else {
                        mysqli_query($con,
                                "INSERT INTO shippingaddress (CustomerID, Country, State, City, ZipCode, StreetAddress)
                        VALUES ($customer_id, $escaped_country, $escaped_state, $escaped_city, $escaped_zip, '$escaped_street')"
                        );
                    }
                }

                // Cart item: natural key = CustomerID + ProductID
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
                    $time_added_sql_val = ($time_added === "")
                            ? "DEFAULT" : "'" . mysqli_real_escape_string($con, $time_added) . "'";

                    $result = mysqli_query($con,
                            "SELECT CartItemID FROM cartitems WHERE CustomerID = $customer_id AND ProductID = $product_id LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if ($row){
                        $cart_item_id = (int)$row["CartItemID"];
                        $cart_updates = ["Quantity = $quantity_sql_val"];
                        if ($time_added !== ""){
                            $cart_updates[] = "TimestampAdded = $time_added_sql_val";
                        }
                        mysqli_query($con,
                                "UPDATE cartitems SET " . implode(", ", $cart_updates) . " WHERE CartItemID = $cart_item_id"
                        );
                    } else {
                        mysqli_query($con,
                                "INSERT INTO cartitems (CustomerID, ProductID, Quantity, TimestampAdded)
                        VALUES ($customer_id, $product_id, $quantity_sql_val, $time_added_sql_val)"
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
            <h2>Customer Data Import</h2>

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
            <p class="mt-3"><small>CSV only. Columns, in order: first name, last name, email, phone, street address,
                    city, state, zip code, country, product name, quantity, date added (YYYY-MM-DD HH:MM:SS), supplier company.
                    The first row is treated as a header. Re-uploading a file updates existing customers,
                    addresses and cart items instead of duplicating them. Run the product import first.</small></p>
        </section>
    </main>
<?php include_once("footer.php"); ?>