<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Reminders stopped · {{ config('app.name') }}</title>
    <style>
        body { margin: 0; font-family: Inter, system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f6f8fc; color: #0f172a; }
        main { max-width: 28rem; margin: 12vh auto; padding: 2rem; background: #fff; border-radius: 1rem; box-shadow: 0 10px 30px rgba(15, 23, 42, .08); text-align: center; }
        img { height: 3rem; }
        h1 { font-size: 1.35rem; margin: 1.25rem 0 .5rem; }
        p { color: #475569; line-height: 1.6; }
        a { display: inline-block; margin-top: 1rem; color: #fff; background: linear-gradient(115deg, #c2410c 0%, #a16207 20%, #15803d 42%, #0e7490 64%, #1d4ed8 84%, #6d28d9 100%); padding: .7rem 1.2rem; border-radius: .6rem; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
<main>
    <img src="/brand/mrcp-world-mark.trim.png" alt="{{ config('app.name') }}">
    <h1>Reminders stopped</h1>
    <p>We will not send you any more reminders about choosing a Qbank. Your account stays open, and you can subscribe whenever you are ready.</p>
    <a href="{{ url('/') }}">Go to {{ config('app.name') }}</a>
</main>
</body>
</html>
