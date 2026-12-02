<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Silly Nannies Database</title>
    <link href="css/bootstrap.minsolar.css" rel="stylesheet" />
    <script src="js/bootstrap.bundle.js"></script>
    <style>
        body {
            max-width: 1300px;
            margin: 24px auto;
            padding: 0 16px;
            background-color: #fff8ea;
            color: #193d34;
            font-family: Arial, sans-serif;
            line-height: 1.5;
        }

        header {
            background-color: #193d34;
            color: #fff8ea;
            padding: 22px 24px;
            border-bottom: 5px double #cfdebc;
            text-align: center;
        }
        header h1 { margin: 0; }
        header .tagline {
            margin: 4px 0 0;
            font-family: Georgia, serif;
            font-style: italic;
            color: #cfdebc;
        }

        h1, h2, h3 { font-family: Georgia, serif; }
        h1 {
            font-size: clamp(34px, 7vw, 54px);
            font-weight: normal;
            line-height: 1.15;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 4px 8px;
            padding: 12px 0;
            border-bottom: 1px solid #9da99a;
        }
        nav a, nav a.nav-link {
            color: #193d34;
            padding: 6px 14px;
            border-radius: 999px;
            text-decoration: none;
            transition: background-color 0.2s ease;
        }
        nav a:hover, nav a:focus-visible,
        nav a.nav-link:hover, nav a.nav-link:focus-visible {
            background-color: #cfdebc;
            color: #193d34;
        }

        section { margin: 24px 0; }

        footer {
            margin-top: 40px;
            padding: 16px 0;
            border-top: 5px double #cfdebc;
            text-align: center;
            color: #193d34;
        }
        footer p { margin: 4px 0; }
        footer a { color: #193d34; }

        /* Tables (catalog, reports) */
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 8px; border: 1px solid #9da99a; text-align: left; }
        th { background-color: #cfdebc; }
        @media (max-width: 560px) {
            th, td { padding: 4px; overflow-wrap: anywhere; }
        }

        /* Bootstrap form pieces recolored to the Nanny Nook palette (import pages) */
        .input-group-text {
            background-color: #cfdebc;
            border-color: #9da99a;
            color: #193d34;
        }
        .form-control { border-color: #9da99a; }
        .btn-primary {
            --bs-btn-bg: #193d34;
            --bs-btn-border-color: #193d34;
            --bs-btn-color: #fff8ea;
            --bs-btn-hover-bg: #cfdebc;
            --bs-btn-hover-border-color: #193d34;
            --bs-btn-hover-color: #193d34;
            --bs-btn-active-bg: #cfdebc;
            --bs-btn-active-border-color: #193d34;
            --bs-btn-active-color: #193d34;
            background-color: #193d34;
            border-color: #193d34;
            color: #fff8ea;
        }
        .btn-primary:hover, .btn-primary:focus-visible, .btn-primary:active {
            background-color: #cfdebc;
            border-color: #193d34;
            color: #193d34;
        }
    </style>
</head>
<body>

<header>
    <h1>The Nanny Nook</h1>
    <p class="tagline">Cozy finds for little ones</p>
</header>

<nav aria-label="Main navigation">
    <a href="#about">About us</a>
    <a href="#products">Catalog</a>
    <a class="nav-link" href="index.php">Homepage</a>

    <a class="nav-link" href="product_import_data.php">Import Product Data</a>
    <a class="nav-link" href="import_order_data.php">Import Order Data</a>
    <a class="nav-link" href="import.php">Import Customer Data</a>

    <a class="nav-link" href="product_data_report.php">Product Report</a>
    <a class="nav-link" href="order_data_report.php">Order Report</a>
    <a class="nav-link" href="customer_data_report.php">Customer Report</a>
</nav>