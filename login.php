<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Union Enterprises | Seamless Access</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        union: { blue: '#0B1F3A', dark: '#061121', gold: '#D4AF37', goldHover: '#F3E5AB' }
                    },
                    animation: {
                        'fade-in': 'fadeIn 1s ease-out forwards',
                        'slide-up': 'slideUp 0.8s ease-out forwards',
                        'float': 'float 6s ease-in-out infinite',
                    },
                    keyframes: {
                        fadeIn: { '0%': { opacity: 0 }, '100%': { opacity: 1 } },
                        slideUp: { '0%': { opacity: 0, transform: 'translateY(30px)' }, '100%': { opacity: 1, transform: 'translateY(0)' } },
                        float: { '0%, 100%': { transform: 'translateY(0)' }, '50%': { transform: 'translateY(-15px)' } }
                    }
                }
            }
        }
    </script>

    <style>
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active{
            -webkit-box-shadow: 0 0 0 30px #0f294d inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }
        
        .glass-panel {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .form-view {
            transition: opacity 0.4s ease, transform 0.4s ease;
        }
        .form-hidden {
            opacity: 0;
            pointer-events: none;
            position: absolute;
            transform: translateY(10px);
            visibility: hidden;
        }
        .form-active {
            opacity: 1;
            pointer-events: auto;
            position: relative;
            transform: translateY(0);
            visibility: visible;
        }
        
        /* Seamless video background container */
        .video-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            overflow: hidden;
        }
        .video-container video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: opacity 1.5s ease-in-out;
        }
        .video-fade {
            opacity: 1;
        }
        .video-hidden {
            opacity: 0;
        }
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.65);
            z-index: -1;
        }
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(8px);
            padding: 12px 20px;
            border-radius: 40px;
            border-left: 4px solid #D4AF37;
            z-index: 1000;
            font-size: 0.875rem;
            pointer-events: none;
            transition: opacity 0.3s;
        }
    </style>
</head>
<body class="bg-union-dark text-white font-sans min-h-screen flex flex-col overflow-x-hidden">

    <!-- Seamless looping video background -->
    <div class="video-container">
        <video id="video1" autoplay muted playsinline class="video-fade">
            <source src="https://d8j0ntlcm91z4.cloudfront.net/user_38xzZboKViGWJOttwIXH07lWA1P/hf_20260324_024928_1efd0b0d-6c02-45a8-8847-1030900c4f63.mp4" type="video/mp4">
        </video>
        <video id="video2" muted playsinline class="video-hidden">
            <source src="https://d8j0ntlcm91z4.cloudfront.net/user_38xzZboKViGWJOttwIXH07lWA1P/hf_20260324_024928_1efd0b0d-6c02-45a8-8847-1030900c4f63.mp4" type="video/mp4">
        </video>
    </div>
    <div class="overlay"></div>

    <main class="flex-1 flex flex-col lg:flex-row w-full min-h-screen z-10 relative">
        
        <!-- Left Side: Branding -->
        <div class="w-full lg:w-1/2 flex flex-col justify-center p-10 lg:p-20 relative opacity-0 animate-fade-in" style="animation-delay: 0.2s;">
            <div class="flex items-center gap-3 mb-16">
                <div class="w-10 h-10 rounded bg-gradient-to-br from-union-gold to-yellow-600 flex items-center justify-center shadow-lg shadow-union-gold/20">
                    <i class="fa-solid fa-ship text-union-blue text-xl"></i>
                </div>
                <h1 class="text-2xl font-bold tracking-wide">Union<span class="text-union-gold">Enterprises</span></h1>
            </div>
            <div class="max-w-md">
                <h2 class="text-5xl font-light mb-4 leading-tight">Global <span class="font-bold text-union-gold">Trade</span></h2>
                <p class="text-gray-400 text-lg mb-12">Access your secure dashboard to manage global shipments, track trade compliance, and analyze logistics flows.</p>
                
                <div class="relative w-full aspect-video glass-panel rounded-2xl p-6 flex items-center justify-center animate-float group">
                    <div class="grid grid-cols-3 gap-6 w-full relative z-10">
                        <div class="flex flex-col items-center gap-3">
                            <div class="w-14 h-14 rounded-full border border-union-gold/30 flex items-center justify-center bg-union-blue/50 shadow-[0_0_15px_rgba(212,175,55,0.15)]">
                                <i class="fa-solid fa-globe text-union-gold text-2xl"></i>
                            </div>
                            <span class="text-xs text-gray-400 uppercase tracking-widest">Global</span>
                        </div>
                        <div class="flex flex-col items-center gap-3 transform -translate-y-4">
                            <div class="w-16 h-16 rounded-full border border-union-gold/50 flex items-center justify-center bg-union-gold/10 shadow-[0_0_20px_rgba(212,175,55,0.3)] relative">
                                <i class="fa-solid fa-truck-fast text-union-gold text-3xl"></i>
                                <span class="absolute -top-1 -right-1 w-3 h-3 bg-green-500 rounded-full animate-pulse"></span>
                            </div>
                            <span class="text-xs text-union-gold uppercase tracking-widest font-semibold">Active</span>
                        </div>
                        <div class="flex flex-col items-center gap-3">
                            <div class="w-14 h-14 rounded-full border border-white/10 flex items-center justify-center bg-white/5">
                                <i class="fa-solid fa-box text-white/70 text-2xl"></i>
                            </div>
                            <span class="text-xs text-gray-400 uppercase tracking-widest">Freight</span>
                        </div>
                    </div>
                    <div class="absolute top-1/2 left-1/4 right-1/4 h-[1px] bg-gradient-to-r from-transparent via-union-gold/30 to-transparent -translate-y-1/2 -z-10"></div>
                </div>
            </div>
        </div>

        <!-- Right Side: Login/Register Card -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-6 lg:p-20 relative opacity-0 animate-slide-up" style="animation-delay: 0.4s;">
            <div class="w-full max-w-md glass-panel rounded-3xl p-8 lg:p-10 shadow-2xl relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-union-gold opacity-10 blur-3xl rounded-full"></div>

                <!-- Login Form -->
                <div id="login-section" class="form-view form-active">
                    <div class="mb-10 text-center">
                        <h3 class="text-3xl font-semibold mb-2">Client Login</h3>
                        <p class="text-sm text-gray-400">Welcome back, please enter your details.</p>
                    </div>
                    <form id="login-form" class="space-y-6">
                        <div class="space-y-2">
                            <label for="login-email" class="text-sm font-medium text-gray-300 ml-1">Email Address</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-gray-400 group-focus-within:text-union-gold">
                                    <i class="fa-regular fa-envelope"></i>
                                </div>
                                <input type="email" id="login-email" class="w-full bg-white/5 border border-white/10 rounded-xl py-3.5 pl-11 pr-4 text-white placeholder-gray-500 focus:outline-none focus:border-union-gold/50 focus:ring-1 focus:ring-union-gold/50" placeholder="admin@union-enterprises.com" required>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label for="login-password" class="text-sm font-medium text-gray-300 ml-1">Password</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-gray-400">
                                    <i class="fa-solid fa-lock"></i>
                                </div>
                                <input type="password" id="login-password" class="w-full bg-white/5 border border-white/10 rounded-xl py-3.5 pl-11 pr-12 text-white placeholder-gray-500 focus:outline-none focus:border-union-gold/50 focus:ring-1 focus:ring-union-gold/50" required>
                                <button type="button" class="toggle-password absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 hover:text-white" data-target="login-password">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-2">
                            <div class="flex items-center">
                                <input id="remember-me" type="checkbox" class="w-4 h-4 rounded border-gray-600 bg-gray-700 text-union-gold accent-union-gold">
                                <label for="remember-me" class="ml-2 block text-sm text-gray-400 cursor-pointer">Remember me</label>
                            </div>
                            <div class="text-sm">
                                <a href="#" class="font-medium text-union-gold hover:text-union-goldHover hover:underline">Forgot Password?</a>
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-union-gold to-[#e8c65f] text-union-dark font-semibold rounded-xl py-3.5 px-4 transform transition-all duration-300 hover:scale-[1.02] hover:shadow-[0_0_20px_rgba(212,175,55,0.4)]">
                            Sign In <i class="fa-solid fa-arrow-right ml-2"></i>
                        </button>
                    </form>
                    <p class="mt-8 text-center text-sm text-gray-400">
                        Don't have an account? 
                        <button id="show-register" class="font-semibold text-white hover:text-union-gold transition-colors focus:outline-none">Register now</button>
                    </p>
                </div>

                <!-- Registration Form -->
                <div id="register-section" class="form-view form-hidden">
                    <div class="mb-8 text-center">
                        <h3 class="text-3xl font-semibold mb-2">Create Account</h3>
                        <p class="text-sm text-gray-400">Join our global trade network.</p>
                    </div>
                    <form id="register-form" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <div class="space-y-2">
                                <label class="text-xs font-medium text-gray-300 ml-1">Full Name</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                        <i class="fa-regular fa-user text-sm"></i>
                                    </div>
                                    <input type="text" id="fullname" class="w-full bg-white/5 border border-white/10 rounded-xl py-3 pl-9 pr-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-union-gold/50" placeholder="John Doe" required>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-medium text-gray-300 ml-1">Company Name</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                        <i class="fa-regular fa-building text-sm"></i>
                                    </div>
                                    <input type="text" id="company" class="w-full bg-white/5 border border-white/10 rounded-xl py-3 pl-9 pr-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-union-gold/50" placeholder="Logistics Ltd">
                                </div>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-medium text-gray-300 ml-1">Business Email</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                    <i class="fa-regular fa-envelope text-sm"></i>
                                </div>
                                <input type="email" id="reg-email" class="w-full bg-white/5 border border-white/10 rounded-xl py-3 pl-9 pr-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-union-gold/50" placeholder="admin@company.com" required>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-medium text-gray-300 ml-1">Password</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                    <i class="fa-solid fa-lock text-sm"></i>
                                </div>
                                <input type="password" id="reg-password" class="w-full bg-white/5 border border-white/10 rounded-xl py-3 pl-9 pr-10 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-union-gold/50" required>
                                <button type="button" class="toggle-password absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-white" data-target="reg-password">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center py-2">
                            <input id="terms" type="checkbox" class="w-4 h-4 rounded border-gray-600 bg-gray-700 text-union-gold accent-union-gold" required>
                            <label class="ml-2 block text-xs text-gray-400">
                                I agree to the <a href="#" class="text-union-gold hover:underline">Terms</a> & <a href="#" class="text-union-gold hover:underline">Privacy</a>
                            </label>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-union-gold to-[#e8c65f] text-union-dark font-semibold rounded-xl py-3.5 px-4 mt-2 transform transition-all duration-300 hover:scale-[1.02] hover:shadow-[0_0_20px_rgba(212,175,55,0.4)]">
                            Create Account <i class="fa-solid fa-user-plus ml-2"></i>
                        </button>
                    </form>
                    <p class="mt-6 text-center text-sm text-gray-400">
                        Already have an account? 
                        <button id="show-login" class="font-semibold text-white hover:text-union-gold transition-colors focus:outline-none">Sign in</button>
                    </p>
                </div>
            </div>
        </div>
    </main>

    <footer class="w-full py-6 text-center text-xs text-gray-500 relative z-10 opacity-0 animate-fade-in" style="animation-delay: 0.8s;">
        <p>&copy; 2026 Union Enterprises – Digital Trade System. All rights reserved.</p>
    </footer>

    <div id="toast" class="toast" style="display: none;"></div>

    <script>
        // --- Seamless video looping with crossfade ---
        (function() {
            const video1 = document.getElementById('video1');
            const video2 = document.getElementById('video2');
            let activeVideo = video1;
            let standbyVideo = video2;
            
            // Preload both videos
            video1.load();
            video2.load();
            
            // Function to switch with fade
            function switchVideo() {
                // Swap roles: active becomes standby, standby becomes active
                [activeVideo, standbyVideo] = [standbyVideo, activeVideo];
                
                // Prepare the new active video: seek to 0 and play
                activeVideo.currentTime = 0;
                activeVideo.play().catch(e => console.log('Playback prevented', e));
                
                // Fade in the new active video, fade out the old standby
                activeVideo.classList.remove('video-hidden');
                activeVideo.classList.add('video-fade');
                standbyVideo.classList.remove('video-fade');
                standbyVideo.classList.add('video-hidden');
            }
            
            // When active video ends, trigger crossfade
            video1.addEventListener('ended', () => {
                if (activeVideo === video1) switchVideo();
            });
            video2.addEventListener('ended', () => {
                if (activeVideo === video2) switchVideo();
            });
            
            // Start playback (handle autoplay policy)
            const startVideos = () => {
                video1.play().catch(e => console.log('Autoplay prevented, user interaction needed'));
                video2.play().catch(e => console.log('Autoplay prevented'));
            };
            
            // Try to start automatically, but if not allowed, wait for any user click
            startVideos();
            document.body.addEventListener('click', startVideos, { once: true });
        })();

        // --- Authentication & UI (unchanged from previous working version) ---
        document.addEventListener('DOMContentLoaded', () => {
            // Password visibility toggle
            document.querySelectorAll('.toggle-password').forEach(btn => {
                btn.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    const icon = this.querySelector('i');
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });

            // Form switching
            const loginSection = document.getElementById('login-section');
            const registerSection = document.getElementById('register-section');
            const showRegister = document.getElementById('show-register');
            const showLogin = document.getElementById('show-login');

            showRegister.addEventListener('click', () => {
                loginSection.classList.remove('form-active');
                loginSection.classList.add('form-hidden');
                setTimeout(() => {
                    registerSection.classList.remove('form-hidden');
                    registerSection.classList.add('form-active');
                }, 200);
            });
            showLogin.addEventListener('click', () => {
                registerSection.classList.remove('form-active');
                registerSection.classList.add('form-hidden');
                setTimeout(() => {
                    loginSection.classList.remove('form-hidden');
                    loginSection.classList.add('form-active');
                }, 200);
            });

            function showToast(message, isError = false) {
                const toast = document.getElementById('toast');
                toast.textContent = message;
                toast.style.display = 'block';
                toast.style.borderLeftColor = isError ? '#ef4444' : '#D4AF37';
                setTimeout(() => {
                    toast.style.display = 'none';
                }, 4000);
            }

            // Login
            const loginForm = document.getElementById('login-form');
            loginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const email = document.getElementById('login-email').value.trim();
                const password = document.getElementById('login-password').value;
                if (!email || !password) { showToast('Please fill all fields', true); return; }
                const formData = new URLSearchParams();
                formData.append('action', 'login');
                formData.append('email', email);
                formData.append('password', password);
                try {
                    const response = await fetch('auth.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: formData
                    });
                    const data = await response.json();
                    if (data.success) {
                        showToast('Login successful! Redirecting...');
                        setTimeout(() => { window.location.href = data.redirect || 'dashboard.html'; }, 1000);
                    } else { showToast(data.message, true); }
                } catch (err) { showToast('Server error. Try again.', true); }
            });

            // Registration
            const registerForm = document.getElementById('register-form');
            registerForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fullname = document.getElementById('fullname').value.trim();
                const company = document.getElementById('company').value.trim();
                const email = document.getElementById('reg-email').value.trim();
                const password = document.getElementById('reg-password').value;
                const terms = document.getElementById('terms').checked;
                if (!fullname || !email || !password) { showToast('Please fill all required fields', true); return; }
                if (!terms) { showToast('You must agree to the Terms', true); return; }
                if (password.length < 6) { showToast('Password must be at least 6 characters', true); return; }
                const formData = new URLSearchParams();
                formData.append('action', 'register');
                formData.append('fullname', fullname);
                formData.append('company', company);
                formData.append('email', email);
                formData.append('password', password);
                try {
                    const response = await fetch('auth.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: formData
                    });
                    const data = await response.json();
                    if (data.success) {
                        showToast('Registration successful! Please login.');
                        registerSection.classList.remove('form-active');
                        registerSection.classList.add('form-hidden');
                        setTimeout(() => {
                            loginSection.classList.remove('form-hidden');
                            loginSection.classList.add('form-active');
                            document.getElementById('login-email').value = email;
                        }, 200);
                    } else { showToast(data.message, true); }
                } catch (err) { showToast('Server error. Try again.', true); }
            });
        });
    </script>
</body>
</html>