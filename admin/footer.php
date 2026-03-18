        </main>
    </div>
</div>

<script>
// Theme
const html = document.documentElement;
if (localStorage.getItem('theme')==='dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme:dark)').matches)) html.classList.add('dark');
document.getElementById('themeToggle').addEventListener('click',()=>{
    html.classList.toggle('dark');
    localStorage.setItem('theme',html.classList.contains('dark')?'dark':'light');
});

// Sidebar
function toggleSidebar() {
    const s = document.getElementById('sidebar');
    const o = document.getElementById('sidebarOverlay');
    s.classList.toggle('-translate-x-full');
    o.classList.toggle('hidden');
}

// Logout
function doLogout() {
    $.post('../auth/process.php', {action:'logout'}, function(res) {
        window.location.href = (res && res.data && res.data.redirect) ? res.data.redirect : '../index.php';
    }).fail(function() { window.location.href='../index.php'; });
}

// Toast — supports showToast(msg, type) OR showToast(title, msg, type)
function showToast(a, b, c) {
    let title, msg, type;
    if (c !== undefined) { title = a; msg = b; type = c; }
    else if (b !== undefined) { title = ''; msg = a; type = b; }
    else { title = ''; msg = a; type = 'success'; }

    const icons  = { success:'mdi:check-circle', error:'mdi:close-circle', warning:'mdi:alert-circle', info:'mdi:information' };
    const colors = { success:'text-green-500',   error:'text-red-500',     warning:'text-yellow-500',  info:'text-blue-500' };
    type = icons[type] ? type : 'info';
    $('#toastIcon').attr('icon', icons[type]).removeClass('text-green-500 text-red-500 text-yellow-500 text-blue-500').addClass(colors[type]);
    $('#toastTitle').html(title);
    $('#toastMsg').html(msg);
    $('#toast').addClass('show');
    setTimeout(() => $('#toast').removeClass('show'), 3500);
}

// Confirm delete helper
function confirmAction(msg, callback) {
    if (confirm(msg)) callback();
}
</script>
</body>
</html>
