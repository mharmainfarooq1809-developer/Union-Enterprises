<?php
// index.php - Modern Login/Register Portal (connected to existing database)
session_start();
require_once 'includes/db.php'; // your database connection

$error_message = '';
$success_message = '';

// Handle AJAX requests for login/register
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Please fill all fields']);
            exit;
        }
        
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            // Determine redirect based on role
            $redirect = ($user['role'] === 'admin') ? 'admin/dashboard.php' : 'my_orders.php';
            echo json_encode(['success' => true, 'redirect' => $redirect]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        }
        $stmt->close();
        exit;
    }
    
    if ($action === 'register') {
        $fullname = trim($_POST['fullname'] ?? '');
        $company = trim($_POST['company'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? 'client'; // default role
        
        // Validation
        if (empty($fullname) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Please fill all required fields']);
            exit;
        }
        if ($password !== $confirm_password) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
            exit;
        }
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
            exit;
        }
        
        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Email already registered']);
            $check->close();
            exit;
        }
        $check->close();
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, company, phone) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $fullname, $email, $hashed_password, $role, $company, $phone);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Registration successful! Please login.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Global Trade & Shipment Management System | Union Enterprises</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}
:root{
    --black:#0F0F0F;
    --dark:#161616;
    --card:#1D1D1D;
    --border:#2F2F2F;
    --white:#FFFFFF;
    --text:#B5B5B5;
}
body{
    background:#0F0F0F;
    min-height:100vh;
    overflow-x:hidden;
}
.container{
    display:flex;
    min-height:100vh;
    align-items:stretch;
}
.left{
    width:50%;
    padding:60px;
    background:linear-gradient(135deg, #0F0F0F, #161616, #222);
    color:white;
    position:relative;
    display:flex;
    flex-direction:column;
    overflow-y:auto;
}
.left::before{
    content:'';
    position:absolute;
    inset:0;
    background:radial-gradient(circle at top right, rgba(255,255,255,.05), transparent 40%);
    pointer-events: none;
}
.logo{
    font-size:22px;
    font-weight:800;
    margin-bottom:70px;
}
.badge{
    display:inline-block;
    padding:10px 18px;
    border-radius:30px;
    background:rgba(255,255,255,.06);
    border:1px solid rgba(255,255,255,.08);
    margin-bottom:30px;
    font-size:13px;
    width:fit-content;
}
h1{
    font-size:52px;
    line-height:1.15;
    margin-bottom:20px;
}
.description{
    color:#cfcfcf;
    max-width:600px;
    line-height:1.7;
    margin-bottom:35px;
}
.features{
    list-style:none;
}
.features li{
    margin-bottom:15px;
    color:white;
}
.stats{
    display:flex;
    gap:20px;
    margin-top:50px;
}
.stat-box{
    background:rgba(255,255,255,.05);
    border:1px solid rgba(255,255,255,.08);
    backdrop-filter:blur(10px);
    border-radius:18px;
    padding:20px;
    flex:1;
}
.stat-box h2{
    font-size:28px;
}
.stat-box p{
    color:#b8b8b8;
    margin-top:5px;
}
.global-trade-map{
    margin-top:50px;
    background:rgba(255,255,255,.02);
    border:1px solid rgba(255,255,255,.06);
    border-radius:24px;
    padding:25px;
    position:relative;
    z-index:2;
}
.map-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}
.map-title{
    font-size:13px;
    font-weight:700;
    letter-spacing:1px;
    display:flex;
    align-items:center;
    gap:10px;
}
.map-status-dot{
    width:8px;
    height:8px;
    background:#00FF66;
    border-radius:50%;
    box-shadow:0 0 12px #00FF66;
    animation:mapPulse 2s infinite ease-in-out;
}
.map-legend{
    font-size:11px;
    color:#888;
}
@keyframes mapPulse{
    0%{transform:scale(0.9); opacity:0.5;}
    50%{transform:scale(1.1); opacity:1;}
    100%{transform:scale(0.9); opacity:0.5;}
}
@keyframes dash{
    to{stroke-dashoffset:-40;}
}
.trade-route{
    stroke-dasharray:6,4;
    animation:dash 5s linear infinite;
}
.right{
    width:50%;
    display:flex;
    align-items:flex-start;
    justify-content:center;
    padding:20px;
    min-height:100vh;
}
.auth-card{
    width:500px;
    max-width:100%;
    background:rgba(255,255,255,.05);
    backdrop-filter:blur(20px);
    border:1px solid rgba(255,255,255,.08);
    border-radius:28px;
    padding:40px;
    position:relative;
    overflow:hidden;
    margin-top:80px;  /* pushes card up from top */
}
.auth-card::before{
    content:'';
    position:absolute;
    width:250px;
    height:250px;
    border-radius:50%;
    background:rgba(255,255,255,.03);
    top:-120px;
    right:-120px;
}
.tabs{
    display:flex;
    background:#1B1B1B;
    border-radius:14px;
    padding:5px;
    margin-bottom:30px;
}
.tabs button{
    flex:1;
    border:none;
    background:transparent;
    color:#999;
    padding:14px;
    border-radius:10px;
    cursor:pointer;
    transition:.3s;
}
.tabs button.active{
    background:white;
    color:black;
    font-weight:600;
}
.heading{
    margin-bottom:25px;
}
.heading h2{
    color:white;
    margin-bottom:8px;
}
.heading p{
    color:#B5B5B5;
}
.input-group{
    margin-bottom:18px;
}
.input-group label{
    display:block;
    color:white;
    margin-bottom:8px;
}
.input-group input{
    width:100%;
    height:56px;
    background:transparent;
    border:1px solid #3A3A3A;
    border-radius:12px;
    padding:0 16px;
    color:white;
    font-size:14px;
}
.input-group input:focus{
    outline:none;
    border-color:white;
    box-shadow:0 0 20px rgba(255,255,255,.12);
}
.roles{
    display:flex;
    gap:12px;
    margin-bottom:20px;
}
.role-card{
    flex:1;
    border:1px solid #2A2A2A;
    background:#161616;
    border-radius:16px;
    padding:12px;
    text-align:center;
    color:white;
    cursor:pointer;
    transition:.3s;
}
.role-card:hover{
    border-color:white;
    transform:translateY(-2px);
}
.role-card.active{
    background:white;
    color:black;
}
.btn{
    width:100%;
    height:56px;
    border:none;
    border-radius:12px;
    background:linear-gradient(135deg, #000, #222);
    color:white;
    font-weight:600;
    cursor:pointer;
    transition:.3s;
}
.btn:hover{
    transform:translateY(-3px);
    box-shadow:0 10px 30px rgba(255,255,255,.15);
}
.hidden{
    display:none;
}
.toast{
    position:fixed;
    bottom:30px;
    right:30px;
    background:rgba(0,0,0,0.8);
    backdrop-filter:blur(8px);
    padding:12px 20px;
    border-radius:40px;
    border-left:4px solid #D4AF37;
    z-index:1000;
    font-size:0.875rem;
    color:white;
    pointer-events:none;
    transition:opacity 0.3s;
}
@media(max-width:1000px){
    .container{flex-direction:column;}
    .left,.right{width:100%; min-height:auto;}
    h1{font-size:38px;}
    .right{padding:40px;}
}
</style>
</head>
<body>
<div class="container">
    <div class="left">
        <div class="logo">🚢 LOGISTICS ERP</div>
        <div class="badge">ENTERPRISE LOGISTICS PLATFORM</div>
        <h1>Global Trade & Shipment<br>Management System</h1>
        <p class="description">Secure platform for customs clearance, shipment tracking, and import/export operations across global trade networks.</p>
        <ul class="features">
            <li>✓ Enterprise Security</li>
            <li>✓ Multi-Role Access</li>
            <li>✓ Real-Time Tracking</li>
            <li>✓ Secure Documentation</li>
        </ul>
        <div class="stats">
            <div class="stat-box"><h2>150+</h2><p>Ports</p></div>
            <div class="stat-box"><h2>25K+</h2><p>Shipments</p></div>
            <div class="stat-box"><h2>99.9%</h2><p>Uptime</p></div>
        </div>
      
        <div class="global-trade-map">
            <div class="map-header"><div class="map-title"><span class="map-status-dot"></span> LIVE GLOBAL TRADE CORRIDORS</div><div class="map-legend">Global Nodes Connected</div></div>
            <div class="map-svg-container">
                <svg viewBox="0 0 1000 450" width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
                    <path d="M70,140 L120,120 L160,70 L260,60 L290,110 L250,150 L280,180 L230,220 L190,200 L160,230 L130,200 L90,200 Z" fill="rgba(255,255,255,0.04)" stroke="rgba(255,255,255,0.15)" stroke-width="1" />
                    <path d="M230,230 L260,230 L310,270 L330,320 L290,410 L260,430 L240,380 L210,310 L210,260 Z" fill="rgba(255,255,255,0.04)" stroke="rgba(255,255,255,0.15)" stroke-width="1" />
                    <path d="M440,130 L490,90 L560,90 L580,120 L550,160 L500,180 L440,160 Z" fill="rgba(255,255,255,0.04)" stroke="rgba(255,255,255,0.15)" stroke-width="1" />
                    <path d="M430,190 L500,180 L560,200 L590,260 L560,330 L520,380 L490,380 L450,290 L410,230 Z" fill="rgba(255,255,255,0.04)" stroke="rgba(255,255,255,0.15)" stroke-width="1" />
                    <path d="M560,90 L680,60 L850,70 L910,130 L850,230 L800,270 L730,280 L650,250 L580,170 Z" fill="rgba(255,255,255,0.04)" stroke="rgba(255,255,255,0.15)" stroke-width="1" />
                    <path d="M780,330 L840,320 L880,350 L860,400 L800,390 L760,360 Z" fill="rgba(255,255,255,0.04)" stroke="rgba(255,255,255,0.15)" stroke-width="1" />
                    <circle cx="180" cy="130" r="5" fill="#FFFFFF" /><circle cx="180" cy="130" r="12" stroke="rgba(255,255,255,0.3)" stroke-width="1" />
                    <circle cx="270" cy="300" r="4" fill="#FFFFFF" opacity="0.9"/><circle cx="270" cy="300" r="9" stroke="rgba(255,255,255,0.2)" stroke-width="1" />
                    <circle cx="490" cy="130" r="5" fill="#FFFFFF" /><circle cx="490" cy="130" r="12" stroke="rgba(255,255,255,0.3)" stroke-width="1" />
                    <circle cx="580" cy="200" r="5" fill="#FFFFFF" /><circle cx="580" cy="200" r="14" stroke="rgba(255,255,255,0.4)" stroke-width="1" />
                    <circle cx="760" cy="180" r="5" fill="#FFFFFF" /><circle cx="760" cy="180" r="12" stroke="rgba(255,255,255,0.3)" stroke-width="1" />
                    <circle cx="820" cy="360" r="4" fill="#FFFFFF" opacity="0.9"/><circle cx="820" cy="360" r="9" stroke="rgba(255,255,255,0.2)" stroke-width="1" />
                    <path class="trade-route" d="M 180 130 Q 335 100 490 130" stroke="rgba(255,255,255,0.5)" stroke-width="1.5" fill="none"/>
                    <path class="trade-route" d="M 490 130 Q 535 165 580 200" stroke="rgba(255,255,255,0.5)" stroke-width="1.5" fill="none"/>
                    <path class="trade-route" d="M 580 200 Q 670 200 760 180" stroke="rgba(255,255,255,0.5)" stroke-width="1.5" fill="none"/>
                    <path class="trade-route" d="M 180 130 Q 225 215 270 300" stroke="rgba(255,255,255,0.3)" stroke-width="1" fill="none"/>
                    <path class="trade-route" d="M 760 180 Q 790 270 820 360" stroke="rgba(255,255,255,0.3)" stroke-width="1" fill="none"/>
                </svg>
            </div>
        </div>
    </div>
    <div class="right">
        <div class="auth-card">
            <div class="tabs">
                <button id="loginTab" class="active">Login</button>
                <button id="registerTab">Register</button>
            </div>
            <div class="heading" id="formHeading">
                <h2>Welcome Back</h2>
                <p>Access your logistics management portal.</p>
            </div>
            <form id="authForm" method="POST">
                <!-- Login fields (always visible) -->
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <!-- Registration extra fields (hidden by default) -->
                <div id="registerFields" style="display:none;">
                    <div class="input-group">
                        <label>Full Name</label>
                        <input type="text" id="fullname" name="fullname">
                    </div>
                    <div class="input-group">
                        <label>Company Name</label>
                        <input type="text" id="company" name="company">
                    </div>
                    <div class="input-group">
                        <label>Phone Number</label>
                        <input type="text" id="phone" name="phone">
                    </div>
                    <div class="input-group">
                        <label>Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password">
                    </div>
                    <div class="roles">
                        <div class="role-card" data-role="client">👤 Client</div>
                        <div class="role-card" data-role="clearing_agent">📄 Clearing Agent</div>
                        <div class="role-card" data-role="shipping_agent">🚢 Shipping Line Agent</div>
                    </div>
                    <input type="hidden" id="selectedRole" name="role" value="client">
                </div>
                <button type="submit" class="btn" id="submitBtn">Secure Login →</button>
            </form>
        </div>
    </div>
</div>
<div id="toast" class="toast" style="display:none;"></div>

<script>
const loginTab = document.getElementById('loginTab');
const registerTab = document.getElementById('registerTab');
const registerFields = document.getElementById('registerFields');
const formHeading = document.getElementById('formHeading');
const submitBtn = document.getElementById('submitBtn');
const authForm = document.getElementById('authForm');
const roleCards = document.querySelectorAll('.role-card');
const selectedRoleInput = document.getElementById('selectedRole');

function showToast(message, isError = false) {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.style.display = 'block';
    toast.style.borderLeftColor = isError ? '#ef4444' : '#D4AF37';
    setTimeout(() => { toast.style.display = 'none'; }, 4000);
}

loginTab.addEventListener('click', () => {
    loginTab.classList.add('active');
    registerTab.classList.remove('active');
    registerFields.style.display = 'none';
    formHeading.innerHTML = '<h2>Welcome Back</h2><p>Access your logistics management portal.</p>';
    submitBtn.innerHTML = 'Secure Login →';
    // Remove required attributes from registration fields
    document.getElementById('fullname').required = false;
    document.getElementById('company').required = false;
    document.getElementById('phone').required = false;
    document.getElementById('confirm_password').required = false;
    document.getElementById('email').required = true;
    document.getElementById('password').required = true;
});

registerTab.addEventListener('click', () => {
    registerTab.classList.add('active');
    loginTab.classList.remove('active');
    registerFields.style.display = 'block';
    formHeading.innerHTML = '<h2>Create Account</h2><p>Join our global trade network.</p>';
    submitBtn.innerHTML = 'Create Account →';
    // Set required attributes for registration fields
    document.getElementById('fullname').required = true;
    document.getElementById('email').required = true;
    document.getElementById('password').required = true;
    document.getElementById('confirm_password').required = true;
    // Company and phone are optional
});

roleCards.forEach(card => {
    card.addEventListener('click', () => {
        roleCards.forEach(c => c.classList.remove('active'));
        card.classList.add('active');
        const role = card.getAttribute('data-role');
        selectedRoleInput.value = role;
    });
});

authForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const isLogin = loginTab.classList.contains('active');
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    
    if (!email || !password) {
        showToast('Please fill email and password', true);
        return;
    }
    
    if (!isLogin) {
        const fullname = document.getElementById('fullname').value.trim();
        const confirmPassword = document.getElementById('confirm_password').value;
        if (!fullname) {
            showToast('Please enter your full name', true);
            return;
        }
        if (password !== confirmPassword) {
            showToast('Passwords do not match', true);
            return;
        }
        if (password.length < 6) {
            showToast('Password must be at least 6 characters', true);
            return;
        }
    }
    
    const formData = new URLSearchParams();
    if (isLogin) {
        formData.append('action', 'login');
        formData.append('email', email);
        formData.append('password', password);
    } else {
        formData.append('action', 'register');
        formData.append('fullname', document.getElementById('fullname').value.trim());
        formData.append('company', document.getElementById('company').value.trim());
        formData.append('phone', document.getElementById('phone').value.trim());
        formData.append('email', email);
        formData.append('password', password);
        formData.append('confirm_password', document.getElementById('confirm_password').value);
        formData.append('role', selectedRoleInput.value);
    }
    
    try {
        const response = await fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            showToast(data.message || (isLogin ? 'Login successful!' : 'Registration successful!'));
            if (isLogin && data.redirect) {
                setTimeout(() => { window.location.href = data.redirect; }, 1000);
            } else if (!isLogin) {
                // Switch to login tab after registration
                setTimeout(() => {
                    loginTab.click();
                    document.getElementById('email').value = email;
                    showToast('Please login with your new account');
                }, 1500);
            }
        } else {
            showToast(data.message || 'An error occurred', true);
        }
    } catch (err) {
        showToast('Server error. Please try again.', true);
    }
});
</script>
</body>
</html>