/**
 * RuteNusantara - Skrip Animasi & Interaktif Frontend
 * Pembuat: An Nisaa Nurrahman (241002)
 */
document.addEventListener('DOMContentLoaded', function () {
    let isRed = false;
    let pos = 10;
    const bus = document.getElementById('bus');
    const posText = document.getElementById('bus-pos-text');
    const bulbRed = document.getElementById('bulb-red');
    const bulbGreen = document.getElementById('bulb-green');
    const statusText = document.getElementById('traffic-status');
    const tujuanInput = document.getElementById('input-tujuan');
    const targetLabel = document.getElementById('target-label');
    const busTujuanText = document.getElementById('bus-tujuan-text');

    function setDestinationMessage(before, destination, after) {
        if (!posText) return;
        const bold = document.createElement('b');
        bold.textContent = destination;
        posText.replaceChildren(document.createTextNode(before), bold, document.createTextNode(after));
    }

    window.toggleTrafficLight = function() {
        isRed = !isRed;
        const tujuanVal = tujuanInput ? tujuanInput.value : "Jakarta";
        if (isRed) {
            if (bulbRed) bulbRed.classList.add('active');
            if (bulbGreen) bulbGreen.classList.remove('active');
            if (statusText) {
                statusText.textContent = 'Lampu Merah: Berhenti!';
                statusText.className = 'text-xs font-bold text-rose-600 bg-rose-100 px-3 py-1 rounded-full';
            }
            setDestinationMessage('Bus imut berhenti sejenak di lampu merah menuju ', tujuanVal, '... 🛑');
        } else {
            if (bulbRed) bulbRed.classList.remove('active');
            if (bulbGreen) bulbGreen.classList.add('active');
            if (statusText) {
                statusText.textContent = 'Lampu Hijau: Bus Jalan!';
                statusText.className = 'text-xs font-bold text-emerald-600 bg-emerald-100 px-3 py-1 rounded-full';
            }
            setDestinationMessage('Bus imut kembali melaju ceria menuju ', tujuanVal, '! 🚐✨');
        }
    };

    setInterval(() => {
        if (!isRed && bus) {
            pos += 10;
            if (pos > window.innerWidth - 200) pos = 10;
            bus.style.left = pos + 'px';
        }
    }, 400);

    if (tujuanInput) {
        tujuanInput.addEventListener('input', function() {
            if (targetLabel) targetLabel.textContent = this.value;
            if (busTujuanText) busTujuanText.textContent = this.value;
        });
    }
});