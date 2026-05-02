// =================================================================
// Authentication and Session Management (PHP Sessions)
// =================================================================

// Check session via PHP
async function checkSession() {
    try {
        const response = await fetch('check_session.php');
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Session check failed:', error);
        return { logged_in: false, username: null };
    }
}

// Logout via PHP
async function logout() {
    try {
        await fetch('logout.php');
        window.location.reload();
    } catch (error) {
        console.error('Logout failed:', error);
        window.location.reload();
    }
}

// Create profile dropdown menu HTML
function createProfileDropdown(username) {
    const initial = username.charAt(0).toUpperCase();
    const avatarColor = stringToHexColor(username);
    
    return `
        <div class="profile-widget-container">
            <button class="profile-trigger" aria-label="User profile menu" aria-expanded="false">
                <div class="profile-avatar" style="background: linear-gradient(135deg, ${avatarColor}, ${adjustBrightness(avatarColor, 30)});">
                    <span>${initial}</span>
                </div>
            </button>
            <div class="profile-dropdown" style="display: none;">
                <div class="dropdown-header">
                    <div class="dropdown-avatar" style="background: linear-gradient(135deg, ${avatarColor}, ${adjustBrightness(avatarColor, 30)});">
                        <span>${initial}</span>
                    </div>
                    <div class="dropdown-info">
                        <div class="dropdown-username">${username}</div>
                        <div class="dropdown-email">User Account</div>
                    </div>
                </div>
                <div class="dropdown-divider"></div>
                <a href="#profile" class="dropdown-item">
                    <i class="fas fa-user"></i>
                    <span>Edit Profile</span>
                </a>
                <a href="#settings" class="dropdown-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings & Privacy</span>
                </a>
                <a href="#help" class="dropdown-item">
                    <i class="fas fa-question-circle"></i>
                    <span>Help & Support</span>
                </a>
                <button type="button" class="dropdown-item upload-pic-btn">
                    <i class="fas fa-image"></i>
                    <span>Upload Profile Picture</span>
                </button>
                <input type="file" id="profilePicUpload" class="profile-upload-input" accept="image/*" style="display:none">
                <div class="dropdown-divider"></div>
                <button class="dropdown-item logout-btn" onclick="logout()">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </button>
            </div>
        </div>
    `;
}

// Convert string to hex color for avatar
function stringToHexColor(str) {
    let hash = 0;
    for (let i = 0; i < str.length; i++) {
        hash = str.charCodeAt(i) + ((hash << 5) - hash);
    }
    const hue = Math.abs(hash % 360);
    return `hsl(${hue}, 70%, 50%)`;
}

// Adjust brightness of color
function adjustBrightness(color, percent) {
    const num = parseInt(color.replace("#",""), 16);
    const amt = Math.round(2.55 * percent);
    const R = Math.min(255, (num >> 16) + amt);
    const G = Math.min(255, (num >> 8 & 0x00FF) + amt);
    const B = Math.min(255, (num & 0x0000FF) + amt);
    return "#" + (0x1000000 + R*0x10000 + G*0x100 + B).toString(16).slice(1);
}

function getProfilePictureKey(username) {
    return `profilePic_${username}`;
}

function loadProfilePicture(username, container) {
    if (!username || !container) return;
    const stored = localStorage.getItem(getProfilePictureKey(username));
    if (!stored) return;
    const avatar = container.querySelector('.profile-avatar');
    const dropdownAvatar = container.querySelector('.dropdown-avatar');
    if (avatar) {
        avatar.innerHTML = `<img src="${stored}" alt="${username} avatar">`;
        avatar.style.background = 'none';
    }
    if (dropdownAvatar) {
        dropdownAvatar.innerHTML = `<img src="${stored}" alt="${username} avatar">`;
        dropdownAvatar.style.background = 'none';
    }
}

function saveProfilePicture(username, dataUrl, container) {
    if (!username || !dataUrl) return;
    localStorage.setItem(getProfilePictureKey(username), dataUrl);
    loadProfilePicture(username, container);
}

function handleProfilePictureUpload(event, username, container) {
    const file = event.target.files && event.target.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = function() {
        saveProfilePicture(username, reader.result, container);
    };
    reader.readAsDataURL(file);
}

// Update navbar based on session
async function updateNavbar() {
    const session = await checkSession();
    const loginBtn = document.getElementById('loginLink');
    const signupBtn = document.getElementById('signupLink');
    const userInfo = document.getElementById('userInfo');

    if (session.logged_in) {
        if (loginBtn) loginBtn.style.display = 'none';
        if (signupBtn) signupBtn.style.display = 'none';
        if (userInfo) {
            userInfo.style.display = 'flex';
            userInfo.innerHTML = createProfileDropdown(session.username);
            
            // Setup profile dropdown interaction
            setupProfileDropdown(userInfo);
            loadProfilePicture(session.username, userInfo);
        }
    } else {
        if (loginBtn) loginBtn.style.display = 'inline';
        if (signupBtn) signupBtn.style.display = 'inline';
        if (userInfo) userInfo.style.display = 'none';
    }
}

// Setup profile dropdown interactions
function setupProfileDropdown(container) {
    const trigger = container.querySelector('.profile-trigger');
    const dropdown = container.querySelector('.profile-dropdown');
    
    if (!trigger || !dropdown) return;
    
    // Toggle dropdown on trigger click
    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        const isVisible = dropdown.style.display !== 'none';
        dropdown.style.display = isVisible ? 'none' : 'flex';
        trigger.setAttribute('aria-expanded', !isVisible);
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (!container.contains(e.target)) {
            dropdown.style.display = 'none';
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
    
    // Close dropdown when clicking menu items
    const items = dropdown.querySelectorAll('.dropdown-item');
    items.forEach(item => {
        item.addEventListener('click', () => {
            if (!item.classList.contains('logout-btn')) {
                dropdown.style.display = 'none';
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    });

    const uploadBtn = dropdown.querySelector('.upload-pic-btn');
    const uploadInput = dropdown.querySelector('.profile-upload-input');
    if (uploadBtn && uploadInput) {
        uploadBtn.addEventListener('click', () => {
            uploadInput.click();
        });
        uploadInput.addEventListener('change', (event) => {
            handleProfilePictureUpload(event, container.querySelector('.dropdown-username')?.textContent || '', container);
            uploadInput.value = '';
        });
    }
}

// Initialize auth on page load
document.addEventListener('DOMContentLoaded', updateNavbar);
