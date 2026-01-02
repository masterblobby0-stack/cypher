<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Success</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(180deg, #fff 0%, #f0fdf4 100%);
            padding: 20px;
        }
        .card {
            background: white;
            border-radius: 24px;
            padding: 48px 32px;
            text-align: center;
            max-width: 380px;
            width: 100%;
            box-shadow: 0 4px 32px rgba(0,0,0,0.08);
        }
        .icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }
        .icon i { color: #16a34a; font-size: 36px; }
        h1 { color: #166534; font-size: 22px; font-weight: 700; margin-bottom: 12px; }
        p { color: #64748b; font-size: 15px; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <h1>Payment Complete!</h1>
        <p>{{ $message ?? 'The device is now connected to the internet.' }}</p>
    </div>
</body>
</html>