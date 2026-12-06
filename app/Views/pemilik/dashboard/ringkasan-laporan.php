
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Pemilik - Grosir Bu Dewi</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8f5f0;
            color: #25115f;
        }

        .header {
            background: #25115f;
            color: white;
            padding: 25px 40px;
        }

        .container {
            padding: 40px;
        }

        .welcome {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 5px 20px #0000000d;
        }

        .welcome h1 {
            margin-top: 0;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 14px;
        }
    </style>
</head>
<body>

    <header class="header">
        <h2>GROSIR BU DEWI</h2>
        <p>Panel Pemilik</p>
    </header>

    <main class="container">

        <section class="welcome">
            <h1>Selamat Datang, Pemilik!</h1>
            <p>
                Selamat datang di Dashboard Pemilik
                Grosir Bu Dewi.
            </p>
        </section>

        <section class="cards">
            <div class="card">
                <h3>Data Barang</h3>
                <p>Kelola data barang toko.</p>
            </div>

            <div class="card">
                <h3>Data Karyawan</h3>
                <p>Kelola informasi karyawan.</p>
            </div>

            <div class="card">
                <h3>Laporan</h3>
                <p>Lihat laporan operasional toko.</p>
            </div>
        </section>

    </main>

</body>
</html>