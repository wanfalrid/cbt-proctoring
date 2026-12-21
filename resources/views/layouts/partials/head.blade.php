<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) && $title ? $title.' | ' : '' }}{{ config('app.name', 'LMS Proctoring') }}</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cpath d='M16 2.5 4.5 7v8.2c0 6.8 4.9 12.5 11.5 14.3 6.6-1.8 11.5-7.5 11.5-14.3V7z' fill='%231F4E8C'/%3E%3C/svg%3E">
