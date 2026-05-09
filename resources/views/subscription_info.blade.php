<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Status | AK TECH</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white shadow-xl rounded-2xl p-6 w-full max-w-md border-t-8 border-teal-600">
        <h2 class="text-2xl font-bold text-slate-800 text-center mb-4">AK TECH VPN</h2>
        
        <div class="space-y-4">
            <div class="flex justify-between border-b pb-2">
                <span class="text-slate-500">Username:</span>
                <span class="font-bold text-slate-800">{{ $user->username }}</span>
            </div>

            <div class="flex justify-between border-b pb-2">
                <span class="text-slate-500">Status:</span>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase 
                    {{ $user->status == 'active' ? 'bg-green-100 text-green-600' : 'bg-orange-100 text-orange-600' }}">
                    {{ $user->status }}
                </span>
            </div>

            <div class="border-b pb-2">
                <div class="flex justify-between mb-1">
                    <span class="text-slate-500">Data Usage:</span>
                    <span class="font-bold text-slate-800">{{ $usedGB }} / {{ $limitGB }} GB</span>
                </div>
                @php $percent = $user->data_limit > 0 ? ($user->used_traffic / $user->data_limit) * 100 : 0; @endphp
                <div class="w-full bg-slate-200 rounded-full h-2">
                    <div class="bg-teal-500 h-2 rounded-full" style="width: {{ $percent > 100 ? 100 : $percent }}%"></div>
                </div>
            </div>

            <div class="flex justify-between border-b pb-2">
                <span class="text-slate-500">Expired Date:</span>
                <span class="font-bold text-slate-800">{{ $expiry }}</span>
            </div>

            <div class="text-center p-3 bg-teal-50 rounded-lg border border-teal-100">
                <p class="text-[11px] text-teal-700 font-semibold mb-1 uppercase tracking-tighter">Supported Applications</p>
                <p class="text-xs text-slate-600">Hiddify, V2box, V2rayTUN, Karing, Happ</p>
            </div>

            <div class="grid grid-cols-2 gap-3 mt-4">
                <a href="https://t.me/aktech_Admin" target="_blank" class="flex items-center justify-center gap-2 bg-sky-500 text-white py-2 px-4 rounded-xl text-sm font-bold hover:bg-sky-600 transition">
                    <i class="fab fa-telegram text-lg"></i> Telegram
                </a>
                <a href="viber://contact?number=%2B959251525047" class="flex items-center justify-center gap-2 bg-purple-600 text-white py-2 px-4 rounded-xl text-sm font-bold hover:bg-purple-700 transition">
                    <i class="fab fa-viber text-lg"></i> Viber
                </a>
            </div>

            <a href="tel:09251525047" class="flex items-center justify-center gap-2 bg-slate-800 text-white py-2 px-4 rounded-xl text-sm font-bold w-full mt-2">
                <i class="fa fa-phone"></i> Contact Support: 09-251525047
            </a>
        </div>

        <div class="relative mt-6">
            <textarea id="configText" class="hidden">{{ $configs }}</textarea>
            <button onclick="copyConfigs()" id="copyBtn" class="w-full bg-teal-600 text-white py-3 rounded-xl font-bold hover:bg-teal-700 transition flex items-center justify-center gap-2">
                <i class="fa fa-copy"></i> Copy V2Ray Configs
            </button>
        </div>
    </div>

    <script>
        function copyConfigs() {
            const configText = document.getElementById('configText').value;
            
            // Backup Copy Method for all browsers
            const el = document.createElement('textarea');
            el.value = configText;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);

            // Change button UI to show success
            const btn = document.getElementById('copyBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fa fa-check"></i> Copied Successfully!';
            btn.classList.replace('bg-teal-600', 'bg-green-600');

            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.classList.replace('bg-green-600', 'bg-teal-600');
            }, 2000);
        }
    </script>
</body>
</html>

{{-- <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Status | AK TECH</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white shadow-xl rounded-2xl p-6 w-full max-w-md border-t-8 border-teal-600">
        <h2 class="text-2xl font-bold text-slate-800 text-center mb-4">AK TECH VPN</h2>
        
        <div class="space-y-4">
            <div class="flex justify-between border-b pb-2">
                <span class="text-slate-500">Username:</span>
                <span class="font-bold text-slate-800">{{ $user->username }}</span>
            </div>

            <div class="flex justify-between border-b pb-2">
                <span class="text-slate-500">Status:</span>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase 
                    {{ $user->status == 'active' ? 'bg-green-100 text-green-600' : 'bg-orange-100 text-orange-600' }}">
                    {{ $user->status }}
                </span>
            </div>

            <div class="border-b pb-2">
                <div class="flex justify-between mb-1">
                    <span class="text-slate-500">Data Usage:</span>
                    <span class="font-bold text-slate-800">{{ $usedGB }} / {{ $limitGB }} GB</span>
                </div>
                @php $percent = $user->data_limit > 0 ? ($user->used_traffic / $user->data_limit) * 100 : 0; @endphp
                <div class="w-full bg-slate-200 rounded-full h-2">
                    <div class="bg-teal-500 h-2 rounded-full" style="width: {{ $percent > 100 ? 100 : $percent }}%"></div>
                </div>
            </div>

            <div class="flex justify-between border-b pb-2">
                <span class="text-slate-500">Expired Date:</span>
                <span class="font-bold text-slate-800">{{ $expiry }}</span>
            </div>

            <div class="text-center p-3 bg-teal-50 rounded-lg border border-teal-100">
                <p class="text-[11px] text-teal-700 font-semibold mb-1 uppercase tracking-tighter">Supported Applications</p>
                <p class="text-xs text-slate-600">Hiddify, V2box, V2rayTUN, Karing, Happ</p>
            </div>

            <div class="grid grid-cols-2 gap-3 mt-4">
                <a href="https://t.me/aktech_Admin" target="_blank" class="flex items-center justify-center gap-2 bg-sky-500 text-white py-2 px-4 rounded-xl text-sm font-bold hover:bg-sky-600 transition">
                    <i class="fab fa-telegram text-lg"></i> Telegram
                </a>
                <a href="viber://contact?number=%2B959251525047" class="flex items-center justify-center gap-2 bg-purple-600 text-white py-2 px-4 rounded-xl text-sm font-bold hover:bg-purple-700 transition">
                    <i class="fab fa-viber text-lg"></i> Viber
                </a>
            </div>

            <a href="tel:09251525047" class="flex items-center justify-center gap-2 bg-slate-800 text-white py-2 px-4 rounded-xl text-sm font-bold w-full mt-2">
                <i class="fa fa-phone"></i> Contact Support: 09-251525047
            </a>
        </div>

        <div class="relative mt-6">
            <button onclick="copyCurrentLink()" id="copyBtn" class="w-full bg-teal-600 text-white py-3 rounded-xl font-bold hover:bg-teal-700 transition flex items-center justify-center gap-2">
                <i class="fa fa-link"></i> Copy Link
            </button>
        </div>
    </div>

    <script>
        function copyCurrentLink() {
            // လက်ရှိ Browser မှာ ဝင်ထားတဲ့ URL ကို ယူပါမယ်
            const currentUrl = window.location.href;
            
            // Backup Copy Method for all browsers
            const el = document.createElement('textarea');
            el.value = currentUrl;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);

            // Change button UI to show success
            const btn = document.getElementById('copyBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fa fa-check"></i> Link Copied!';
            btn.classList.replace('bg-teal-600', 'bg-green-600');

            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.classList.replace('bg-green-600', 'bg-teal-600');
            }, 2000);
        }
    </script>
</body>
</html> --}}