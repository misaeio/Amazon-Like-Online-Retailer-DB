<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$customers = [];
$addresses = [];
$cart_items = [];
$database_error = "";

try {
    $con = mysqli_connect("localhost", "OnlineRetailManager", "Passw0rd1234!", "onlineretailer");

    // Customer query
    $result1 = mysqli_query($con, "SELECT CustomerID, Fname, Lname, PhoneNumber, Email FROM customer");
    while ($row = mysqli_fetch_assoc($result1)) {
        $customers[] = $row;
    }
    mysqli_free_result($result1);

    // Shipping Address query
    $result2 = mysqli_query($con, "SELECT AddressID, CustomerID, Country, State, City, ZipCode, StreetAddress FROM shippingaddress");
    while ($row = mysqli_fetch_assoc($result2)) {
        $addresses[] = $row;
    }
    mysqli_free_result($result2);

    // Cart Items query
    $result3 = mysqli_query($con, "SELECT CustomerID, ProductID, Quantity, TimestampAdded FROM cartitems");
    while ($row = mysqli_fetch_assoc($result3)) {
        $cart_items[] = $row;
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
        <h2>Customer Report</h2>

        <?php if ($database_error !== "") { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($database_error); ?></div>
        <?php } else { ?>


            <section id="customer_data" class="mb-5">
                <h3>Customer Data</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                        <tr>
                            <th scope="col">CustomerID</th>
                            <th scope="col">Fname</th>
                            <th scope="col">Lname</th>
                            <th scope="col">PhoneNumber</th>
                            <th scope="col">Email</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (count($customers) === 0) { ?>
                            <tr><td colspan="5">No customers have been added yet.</td></tr>
                        <?php } else { foreach ($customers as $customer) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($customer["CustomerID"]); ?></td>
                                <td><?php echo htmlspecialchars($customer["Fname"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($customer["Lname"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($customer["PhoneNumber"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($customer["Email"] ?? ""); ?></td>
                            </tr>
                        <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </section>


            <section id="shipping_address_data" class="mb-5">
                <h3>Shipping Address Data</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                        <tr>
                            <th scope="col">AddressID</th>
                            <th scope="col">CustomerID</th>
                            <th scope="col">Country</th>
                            <th scope="col">State</th>
                            <th scope="col">City</th>
                            <th scope="col">ZipCode</th>
                            <th scope="col">StreetAddress</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (count($addresses) === 0) { ?>
                            <tr><td colspan="7">No shipping addresses have been added yet.</td></tr>
                        <?php } else { foreach ($addresses as $address) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($address["AddressID"]); ?></td>
                                <td><?php echo htmlspecialchars($address["CustomerID"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($address["Country"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($address["State"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($address["City"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($address["ZipCode"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($address["StreetAddress"] ?? ""); ?></td>
                            </tr>
                        <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </section>


            <section id="cart_items_data" class="mb-5">
                <h3>Cart Items Data</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                        <tr>
                            <th scope="col">CustomerID</th>
                            <th scope="col">ProductID</th>
                            <th scope="col" class="text-end">Quantity</th>
                            <th scope="col">TimestampAdded</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (count($cart_items) === 0) { ?>
                            <tr><td colspan="4">No cart items have been added yet.</td></tr>
                        <?php } else { foreach ($cart_items as $item) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item["CustomerID"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($item["ProductID"] ?? ""); ?></td>
                                <td class="text-end"><?php echo htmlspecialchars($item["Quantity"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($item["TimestampAdded"] ?? ""); ?></td>
                            </tr>
                        <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </section>

        <?php } ?>
    </main>


<?php include_once("footer.php"); ?>
