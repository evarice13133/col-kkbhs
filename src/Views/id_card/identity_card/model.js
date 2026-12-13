const printButton = document.getElementById('printCard');

if (printButton) {
    printButton.addEventListener('click', () => {
        window.print();
    });
}
