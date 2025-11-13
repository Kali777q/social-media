    </main>
    </div>
    <footer class="py-10 text-center text-neutral-500 text-sm">
        <p>Private space for friends. Keep it kind.</p>
    </footer>
<script>
// theme toggle with localStorage
(function(){
    try {
        const key = 'cc_theme';
        const root = document.documentElement;
        const saved = localStorage.getItem(key);
        if (saved === 'light') root.classList.add('light');
        document.getElementById('themeToggle')?.addEventListener('click', function(){
            root.classList.toggle('light');
            localStorage.setItem(key, root.classList.contains('light') ? 'light' : 'dark');
        });
    } catch(e) {}
})();
</script>
</body>
</html>

