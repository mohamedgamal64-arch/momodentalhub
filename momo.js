const container = document.querySelector('.container');

const cloneContainer = container.cloneNode(true);
cloneContainer.id = 'dark-container';
document.body.appendChild(cloneContainer);
cloneContainer.classList.remove('active');

const toggleIcons = document.querySelectorAll('.toggle-icon');
const icons = document.querySelectorAll('.toggle-icon i');
const darkContainer = document.querySelector('#dark-container');

toggleIcons.forEach(toggle => {
    toggle.addEventListener('click', () => {
        icons.forEach(icon => {
            icon.classList.toggle('bxs-sun');
        });

        container.classList.toggle('active');
        darkContainer.classList.toggle('active');
    });
});