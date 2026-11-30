<?php
mysqli_report(MYSQLI_REPORT_ERROR) ;

$import_attempted = false;
$import_succeeded = false;
$import_error_message = "";

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $import_attempted = true;

    $con = @mysqli_connect("localhost", "OnlineRetailManager", "Passw0rd1234!", "onlineretailer");

    if (mysqli_connect_errno()) {
        $import_error_message = "Failed to connect to MySQL: "
            . mysqli_connect_error();
    } else {
        try {
            $contents = file_get_contents($_FILES["import_file"]["tmp_name"]);
            $lines = explode("\n", $contents);

            for ( $x = 1 ; $x < count( $lines ) ; $x++ )
            {
                $line = trim($lines[$x]) ;
                if ($line ===""){
                    continue;
                }
                $parsed_csv_line = str_getcsv( $line, ",", '"', "\\") ;

                $fname = trim($parsed_csv_line[0] ?? "");
                $lname = trim($parsed_csv_line[1] ?? "");
                $phone_number = trim($parsed_csv_line[2] ?? "");
                $email = trim($parsed_csv_line[3] ?? "");

                $country = trim($parsed_csv_line[4] ?? "");
                $state = trim($parsed_csv_line[5] ?? "");
                $city = trim($parsed_csv_line[6] ?? "");
                $zip_code = trim($parsed_csv_line[7] ?? "");
                $street_address = trim($parsed_csv_line[8] ?? "");

                $product_name = trim($parsed_csv_line[9] ?? "");
                $quantity = trim($parsed_csv_line[10] ?? "");
                $timestamp_added = trim($parsed_csv_line[11] ?? "");

                if ($email === ""){
                    throw new Error("Line " . ($x + 1) . " is missing a customer email");
                }

                $escaped_email = mysqli_real_escape_string($con, $email);
                $result = mysqli_query($con,
                    "SELECT CustomerID FROM customer WHERE Email = '$escaped_email' LIMIT 1"
                );
                $row = mysqli_fetch_assoc($result);
                mysqli_free_result($result);

                if ($row){
                    $customer_id = (int)$row["CustomerID"];
                } else {
                    $escaped_fname = mysqli_real_escape_string($con, $fname);
                    $escaped_lname = mysqli_real_escape_string($con, $lname);
                    $escaped_phone = ($phone_number === "")
                        ? "NULL"
                        : "'" . mysqli_real_escape_string($con, $phone_number) . "'";
                    mysqli_query($con,
                    "INSERT INTO customer (Fname, Lname, PhoneNumber, Email) VALUES ('$escaped_fname', '$escaped_lname', $escaped_phone, '$escaped_email')"
                    );
                    $customer_id = (int)mysqli_insert_id($con);
                }

                if ($street_address !== ""){
                    $escaped_street = mysqli_real_escape_string($con, $street_address);
                    $escaped_zip = mysqli_real_escape_string($con, $zip_code);
                    $result = mysqli_query($con,
                        "SELECT AddressID FROM shippingaddress
                         WHERE CustomerID = $customer_id AND StreetAddress = '$escaped_street' AND ZipCode = '$escaped_zip'
                         LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if (!$row){
                        $escaped_country = ($country === "") ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $country) . "'";
                        $escaped_state = ($state === "") ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $state) . "'";
                        $escaped_city = ($city === "") ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $city) . "'";
                        mysqli_query($con,
                        "INSERT INTO shippingaddress (CustomerID, Country, State, City, ZipCode, StreetAddress)
                        VALUES ($customer_id, $escaped_country, $escaped_state, $escaped_city, '$escaped_zip', '$escaped_street')"
                        );
                    }
                }

                if ($product_name !== ""){
                    $escaped_product_name = mysqli_real_escape_string($con, $product_name);
                    $result = mysqli_query($con,
                        "SELECT ProductID FROM product WHERE ProductName = '$escaped_product_name' LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if (!$row){
                        throw new Error("Product '" . $product_name . "' on line " . ($x + 1)
                            . " was not found in the product table");
                    }
                    $product_id = (int)$row["ProductID"];

                    $quantity_sql_val = ($quantity === "") ? 1 : (int)$quantity;
                    $timestamp_sql_val = ($timestamp_added === "")
                        ? "NOW()"
                        : "'" . date("Y-m-d H:i:s", strtotime($timestamp_added)) . "'";

                    mysqli_query($con,
                    "INSERT INTO cartitems (CustomerID, ProductID, Quantity, TimestampAdded)
                    VALUES ($customer_id, $product_id, $quantity_sql_val, $timestamp_sql_val)"
                    );
                }
            }

            $import_succeeded = true ;
        }
        catch(Error $exception)
        {
            $import_error_message = $exception->getMessage()
                . " at line " . $exception->getLine()
                . " in file " . $exception->getFile()
                . "<br/>" ;
        }
    }
}
?>
<?php include_once("header.php"); ?>
<div class="container">
    <h1>Customer Data Import</h1>

    <?php
    if($import_attempted)
    {
        if($import_succeeded)
        {
            ?>
            <h1><span class="text-success">Import Succeeded</span></h1>
            <?php
        }
        else
        {
            ?>
            <h1><span class="text-danger">Import Failed</span></h1>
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
            <input class="form-control" type="file" name="import_file" />
        </div>
        <input class="btn btn-primary" type="submit" value="Upload Data" />
    </form>
</div>
<?php include_once("footer.php"); ?>


