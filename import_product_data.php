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

                $product_name = trim($parsed_csv_line[0] ?? "");
                $weight = trim($parsed_csv_line[1] ?? "");
                $price = trim($parsed_csv_line[2] ?? "");
                $product_desc = trim($parsed_csv_line[3] ?? "");

                $category_name = trim($parsed_csv_line[4] ?? "");
                $category_desc = trim($parsed_csv_line[5] ?? "");

                $company_name = trim($parsed_csv_line[6] ?? "");
                $contact_email = trim($parsed_csv_line[7] ?? "");
                $phone_number = trim($parsed_csv_line[8] ?? "");

                // Category: natural key = CategoryName
                $category_sql_val = "NULL";
                if ($category_name !== ""){
                    $escaped_category_name = mysqli_real_escape_string($con, $category_name);
                    $escaped_category_desc = ($category_desc === "") ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $category_desc) . "'";

                    $result = mysqli_query($con,
                            "SELECT CategoryID FROM productcategory WHERE CategoryName = '$escaped_category_name' LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if ($row){
                        $category_sql_val = (int)$row["CategoryID"];
                        // This section updates the description if a new one is set.
                        if ($category_desc !== ""){
                            mysqli_query($con,
                                    "UPDATE productcategory SET Description = $escaped_category_desc WHERE CategoryID = $category_sql_val"
                            );
                        }
                    } else {
                        mysqli_query($con,
                                "INSERT INTO productcategory (CategoryName, Description) VALUES ('$escaped_category_name', $escaped_category_desc)"
                        );
                        $category_sql_val = (int)mysqli_insert_id($con);
                    }
                }

                // Supplier: natural key = CompanyName
                $supplier_sql_val = "NULL";
                if ($company_name !== ""){
                    $escaped_company_name = mysqli_real_escape_string($con, $company_name);
                    $escaped_email = ($contact_email === "")
                            ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $contact_email) . "'";
                    $escaped_phone = ($phone_number === "")
                            ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $phone_number) . "'";

                    $result = mysqli_query($con,
                            "SELECT SupplierID FROM supplier WHERE CompanyName = '$escaped_company_name' LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if ($row){
                        $supplier_sql_val = (int)$row["SupplierID"];
                        // This section updates the contact details
                        $supplier_updates = [];
                        if ($contact_email !== ""){
                            $supplier_updates[] = "ContactEmail = $escaped_email";
                        }
                        if ($phone_number !== ""){
                            $supplier_updates[] = "PhoneNumber = $escaped_phone";
                        }
                        if (count($supplier_updates) > 0){
                            mysqli_query($con,
                                    "UPDATE supplier SET " . implode(", ", $supplier_updates) . " WHERE SupplierID = $supplier_sql_val"
                            );
                        }
                    } else {
                        mysqli_query($con,
                                "INSERT INTO supplier (CompanyName, ContactEmail, PhoneNumber) VALUES ('$escaped_company_name', $escaped_email, $escaped_phone)"
                        );
                        $supplier_sql_val = (int)mysqli_insert_id($con);
                    }
                }

                // Product: natural key = ProductName + SupplierID
                $escaped_product_name = mysqli_real_escape_string($con, $product_name);
                $escaped_product_desc = ($product_desc === "")
                        ? "NULL" : "'" . mysqli_real_escape_string($con, $product_desc) . "'";
                $weight_sql_val = ($weight === "") ? "NULL" : (float)$weight;
                $price_sql_val = (float)$price;

                $result = mysqli_query($con,
                        "SELECT ProductID FROM product 
                                WHERE ProductName = '$escaped_product_name' AND SupplierID <=> $supplier_sql_val LIMIT 1"
                );
                $row = mysqli_fetch_assoc($result);
                mysqli_free_result($result);

                if ($row){
                    // This section updates the stuff for product that isnt a key
                    $product_id = (int)$row["ProductID"];
                    mysqli_query($con,
                            "UPDATE product
                    SET SupplierID = $supplier_sql_val, CategoryID = $category_sql_val, Weight = $weight_sql_val,
                        Price = $price_sql_val, Description = $escaped_product_desc
                    WHERE ProductID = $product_id"
                    );
                } else {
                    mysqli_query($con,
                            "INSERT INTO product (SupplierID, CategoryID, ProductName, Weight, Price, Description)
                    VALUES ($supplier_sql_val, $category_sql_val, '$escaped_product_name', $weight_sql_val, $price_sql_val, $escaped_product_desc)"
                    );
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
            <h2>Product Data Import</h2>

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
            <p class="mt-3"><small>CSV only. Columns, in order: product name, weight, price, product description,
                    category name, category description, supplier company, supplier email, supplier phone.
                    The first row is treated as a header. Re-uploading a file updates existing products,
                    categories and suppliers instead of duplicating them.</small></p>
        </section>
    </main>
<?php include_once("footer.php"); ?>