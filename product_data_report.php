<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$products = [];
$categories = [];
$suppliers = [];
$database_error = "";

try {
    $con = mysqli_connect("localhost", "OnlineRetailManager", "Passw0rd1234!", "onlineretailer");

    // Product query
    $result1 = mysqli_query($con, "SELECT * FROM product");
    while ($row = mysqli_fetch_assoc($result1)) {
        $products[] = $row;
    }
    mysqli_free_result($result1);

    // Product Category query
    $result2 = mysqli_query($con, "SELECT * FROM productcategory");
    while ($row = mysqli_fetch_assoc($result2)) {
        $categories[] = $row;
    }
    mysqli_free_result($result2);

    // Supplier query
    $result3 = mysqli_query($con, "SELECT * FROM supplier");
    while ($row = mysqli_fetch_assoc($result3)) {
        $suppliers[] = $row;
    }
    mysqli_free_result($result3);

    mysqli_close($con);
}
catch (Throwable $exception) {
    error_log($exception->getMessage());
    $database_error = "Unable to connect to database for information: " . $exception->getMessage();
}
?>

<?php include_once("header.php"); ?>


    <main class="container my-4">
        <h2>Product Report</h2>

        <?php if ($database_error !== "") { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($database_error); ?></div>
        <?php } else { ?>


            <section id="product_data" class="mb-5">
                <h3>Product Data</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                        <tr>
                            <th scope="col">ProductID</th>
                            <th scope="col">SupplierID</th>
                            <th scope="col">CategoryID</th>
                            <th scope="col">ProductName</th>
                            <th scope="col" class="text-end">Weight</th>
                            <th scope="col" class="text-end">Price</th>
                            <th scope="col">Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (count($products) === 0) { ?>
                            <tr><td colspan="7">No products have been added yet.</td></tr>
                        <?php } else { foreach ($products as $product) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product["ProductID"]); ?></td>
                                <td><?php echo htmlspecialchars($product["SupplierID"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($product["CategoryID"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($product["ProductName"] ?? ""); ?></td>
                                <td class="text-end"><?php echo $product["Weight"] !== null ? number_format((float)$product["Weight"], 2) : "&mdash;"; ?></td>
                                <td class="text-end">$<?php echo number_format((float)$product["Price"], 2); ?></td>
                                <td><?php echo htmlspecialchars($product["Description"] ?? ""); ?></td>
                            </tr>
                        <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </section>


            <section id="product_category_data" class="mb-5">
                <h3>Product Category Data</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                        <tr>
                            <th scope="col">CategoryID</th>
                            <th scope="col">CategoryName</th>
                            <th scope="col">Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (count($categories) === 0) { ?>
                            <tr><td colspan="3">No product categories have been added yet.</td></tr>
                        <?php } else { foreach ($categories as $category) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($category["CategoryID"]); ?></td>
                                <td><?php echo htmlspecialchars($category["CategoryName"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($category["Description"] ?? ""); ?></td>
                            </tr>
                        <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </section>

            
            <section id="supplier_data" class="mb-5">
                <h3>Supplier Data</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                        <tr>
                            <th scope="col">SupplierID</th>
                            <th scope="col">CompanyName</th>
                            <th scope="col">ContactEmail</th>
                            <th scope="col">PhoneNumber</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (count($suppliers) === 0) { ?>
                            <tr><td colspan="4">No suppliers have been added yet.</td></tr>
                        <?php } else { foreach ($suppliers as $supplier) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($supplier["SupplierID"]); ?></td>
                                <td><?php echo htmlspecialchars($supplier["CompanyName"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($supplier["ContactEmail"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($supplier["PhoneNumber"] ?? ""); ?></td>
                            </tr>
                        <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </section>

        <?php } ?>
    </main>


<?php include_once("footer.php"); ?>