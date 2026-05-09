<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>For My Special One ❤️</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600&family=Poppins:wght@300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #fff5f5; }
        .romantic-font { font-family: 'Dancing Script', cursive; }
        .parallax {
            background-attachment: fixed;
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
        }
    </style>
</head>
<body>

    <section class="h-screen flex items-center justify-center relative overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="{{ asset('images/photo1.jpg') }}" class="w-full h-full object-cover opacity-60" alt="Cover">
        </div>
        <div class="z-10 text-center animate__animated animate__fadeInDown">
            <h1 class="text-6xl text-pink-600 romantic-font mb-4">Happy Moments With You</h1>
            <p class="text-gray-700 italic text-xl">"Every love story is beautiful, but ours is my favorite."</p>
        </div>
    </section>

    <section class="py-20 px-5 max-w-6xl mx-auto">
        <h2 class="text-4xl text-center romantic-font text-red-500 mb-12">Our Memories</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="rounded-lg overflow-hidden shadow-lg transform hover:scale-105 transition duration-500">
                <img src="{{ asset('images/photo2.jpg') }}" class="w-full h-64 object-cover">
            </div>
            <div class="rounded-lg overflow-hidden shadow-lg transform hover:scale-105 transition duration-500">
                <img src="{{ asset('images/photo3.jpg') }}" class="w-full h-64 object-cover">
            </div>
            <div class="rounded-lg overflow-hidden shadow-lg transform hover:scale-105 transition duration-500 md:mt-10">
                <img src="{{ asset('images/photo4.jpg') }}" class="w-full h-64 object-cover">
            </div>
            <div class="rounded-lg overflow-hidden shadow-lg transform hover:scale-105 transition duration-500">
                <img src="{{ asset('images/photo5.jpg') }}" class="w-full h-64 object-cover">
            </div>
            <div class="rounded-lg overflow-hidden shadow-lg transform hover:scale-105 transition duration-500 md:mt-10">
                <img src="{{ asset('images/photo6.jpg') }}" class="w-full h-64 object-cover">
            </div>
        </div>
    </section>

    <section class="py-20 bg-pink-100 text-center">
        <div class="animate__animated animate__pulse animate__infinite">
            <span class="text-5xl text-red-500">❤️</span>
        </div>
        <h3 class="romantic-font text-4xl mt-5 text-gray-800">I Love You More Than Words Can Say</h3>
        <p class="mt-4 text-gray-600 italic">Always & Forever</p>
    </section>

</body>
</html>