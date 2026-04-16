// Простой JavaScript для интерактивности
document.addEventListener('DOMContentLoaded', function() {
    // Поиск
    const searchInput = document.querySelector('.search-box input');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            console.log('Поиск:', e.target.value);
            // Здесь можно добавить AJAX поиск
        });
    }

    // Анимация чисел при загрузке
    animateNumbers();
});

function animateNumbers() {
    const statNumbers = document.querySelectorAll('.stat-content h3');
    
    statNumbers.forEach(stat => {
        const target = parseInt(stat.textContent);
        const duration = 1000;
        const step = target / (duration / 16);
        let current = 0;
        
        const timer = setInterval(() => {
            current += step;
            if (current >= target) {
                stat.textContent = target;
                clearInterval(timer);
            } else {
                stat.textContent = Math.floor(current);
            }
        }, 16);
    });
}