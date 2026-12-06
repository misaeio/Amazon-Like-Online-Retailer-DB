
<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$products = [];
$catalog_error = "";

try {
    $con = mysqli_connect("localhost", "OnlineRetailManager", "Passw0rd1234!", "onlineretailer");

    $result = mysqli_query($con,
            "SELECT p.ProductName, c.CategoryName, p.Description, p.Price
            FROM product p
            LEFT JOIN productcategory c ON p.CategoryID = c.CategoryID
            ORDER BY c.CategoryName, p.ProductName"
    );
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    mysqli_free_result($result);
    mysqli_close($con);
}
catch (Throwable $exception) {
    $catalog_error = "The catalog could not be loaded right now.";
}
?>

<?php include_once("header.php"); ?>

    <main>
        <section id="about">
            <h2>About the Nook</h2>
            <p>Welcome to The Nanny Nook! We’re an online retailer that keeps browsing simple.
                Here you’ll find product descriptions and prices together
                so you can compare items at a glance.</p>
        </section>

        <section id="products">
            <h2>Product Catalog</h2>
            <table>
                <thead>
                <tr>
                    <th scope="col">Product</th>
                    <th scope="col">Category</th>
                    <th scope="col">Description</th>
                    <th scope="col">Price</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($catalog_error !== "") { ?>
                    <tr><td colspan="4"><?php echo $catalog_error; ?></td></tr>
                <?php } elseif (count($products) === 0) { ?>
                    <tr><td colspan="4">No products have been added yet.</td></tr>
                <?php } else { foreach ($products as $product) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product["ProductName"]); ?></td>
                        <td><?php echo htmlspecialchars($product["CategoryName"] ?? ""); ?></td>
                        <td><?php echo htmlspecialchars($product["Description"] ?? ""); ?></td>
                        <td>$<?php echo number_format((float)$product["Price"], 2); ?></td>
                    </tr>
                <?php } } ?>
                </tbody>
            </table>
        </section>
    </main>

<?php include_once("footer.php"); ?>
