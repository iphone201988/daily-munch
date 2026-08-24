<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Munch-e-grams' }}</title>

    <!-- Google Fonts: Noto Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">

    <!-- Custom Styles -->
    <style>
        :root {
            /* Color Palette */
            --color-magnolia: #EDE6EC;
            --color-languid-lavender: #DDCAD9;
            --color-pink-lavender: #D1B1CB;
            --color-mauve-taupe: #8C6474;

            /* Typography */
            --font-primary: 'Noto Sans', sans-serif;
            
            /* General Variables */
            --border-radius: 12px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-primary);
            background-color: var(--color-magnolia);
            color: #333;
            line-height: 1.6;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .btn {
            display: inline-block;
            background-color: var(--color-mauve-taupe);
            color: #fff !important;
            padding: 10px 24px;
            border-radius: var(--border-radius);
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn:hover {
            background-color: var(--color-pink-lavender);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(140, 100, 116, 0.2);
        }

        {{ $styles ?? '' }}
    </style>
</head>
<body>
    {{ $slot }}
</body>
</html>
