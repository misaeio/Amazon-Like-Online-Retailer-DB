<?php
mysqli_report(MYSQLI_REPORT_ERROR) ;

$import_attempted = false;
$import_succeeded = false;
$import_error_message = "";

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $import_attempted = true;

    $con = @mysqli_connect("localhost", "OnlineRetailManager", "Passw0rd1234!", "onlineretailer");
    //TODO: Put the correct info above^^^^^^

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

                $product_name = trim($parsed_csv_line[0] ?? "");
                $weight = trim($parsed_csv_line[1] ?? "");
                $price = trim($parsed_csv_line[2] ?? "");
                $product_desc = trim($parsed_csv_line[3] ?? "");

                $category_name = trim($parsed_csv_line[4] ?? "");
                $category_desc = trim($parsed_csv_line[5] ?? "");

                $company_name = trim($parsed_csv_line[6] ?? "");
                $contact_email = trim($parsed_csv_line[7] ?? "");
                $phone_number = trim($parsed_csv_line[8] ?? "");

                $category_sql_val = "NULL";
                if ($category_name !== ""){
                    $escaped_category_name = mysqli_real_escape_string($con, $category_name);
                    $result = mysqli_query($con,
                        "SELECT CategoryID FROM productcategory WHERE CategoryName = '$escaped_category_name' LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if ($row){
                        $category_sql_val = (int)$row["CategoryID"];
                    } else {
                        $escaped_category_desc = ($category_desc === "") ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $category_desc) . "'";
                        mysqli_query($con,
                        "INSERT INTO productcategory (CategoryName, Description) VALUES ('$escaped_category_name', $escaped_category_desc)"
                        );
                        $category_sql_val = (int)mysqli_insert_id($con);
                    }
                }

                $supplier_sql_val = "NULL";
                if ($company_name !== ""){
                    $escaped_company_name = mysqli_real_escape_string($con, $company_name);
                    $result = mysqli_query($con,
                    "SELECT SupplierID FROM supplier WHERE CompanyName = '$escaped_company_name' LIMIT 1"
                    );
                    $row = mysqli_fetch_assoc($result);
                    mysqli_free_result($result);

                    if ($row){
                        $supplier_sql_val = (int)$row["SupplierID"];
                    } else {
                        $escaped_email = ($contact_email === "")
                            ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $contact_email) . "'";
                        $escaped_phone = ($phone_number === "")
                            ? "NULL"
                            : "'" . mysqli_real_escape_string($con, $phone_number) . "'";
                        mysqli_query($con,
                        "INSERT INTO supplier (CompanyName, ContactEmail, PhoneNumber) VALUES ('$escaped_company_name', $escaped_email, $escaped_phone)"
                        );
                        $supplier_sql_val = (int)mysqli_insert_id($con);
                    }
                }

                $escaped_product_name = mysqli_real_escape_string($con, $product_name);
                $escaped_product_desc = ($product_desc === "")
                        ? "NULL" : "'" . mysqli_real_escape_string($con, $product_desc) . "'";
                $weight_sql_val = ($weight === "") ? "NULL" : (float)$weight;
                $price_sql_val = (float)$price;

                mysqli_query($con,
                "INSERT INTO product (SupplierID, CategoryID, ProductName, Weight, Price, Description)
                VALUES ($supplier_sql_val, $category_sql_val, '$escaped_product_name', $weight_sql_val, $price_sql_val, $escaped_product_desc)"
                );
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
<div class="containter">
    <h1>Product Data Import</h1>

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
            <h1><span class="text-danger"">Import Failed</span></h1>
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
