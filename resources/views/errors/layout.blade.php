<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="flex min-h-full items-center justify-center px-4">
    <div class="max-w-md text-center">
        <p class="num text-6xl font-medium text-turq-500">{{ $code }}</p>
        <h1 class="mt-4 text-2xl font-bold text-navy-900">{{ $title }}</h1>
        <p class="mt-2 text-slate-500">{{ $message }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary mt-8">Volver al inicio</a>
    </div>
</body>
</html>
