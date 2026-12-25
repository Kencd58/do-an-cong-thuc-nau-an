const picker = document.querySelector('#meal-picker');

if (picker) {
    const spin = picker.querySelector('#meal-spin');
    const result = picker.querySelector('[role=status]');
    const link = picker.querySelector('a');
    const wheel = picker.querySelector('.meal-wheel');
    const plate = wheel.parentElement;
    const colors = ['#365442', '#f5cf88', '#963f28', '#ffe6bc', '#59402f', '#edb568'];
    let request;
    let animation;
    let rotation = 0;

    function draw(choices, step) {
        wheel.replaceChildren();
        const slices = choices.map(({ title }, i) => {
            const label = document.createElement('span');
            label.textContent = title;
            label.style.transform = 'rotate(' + (i * step - 90) + 'deg)';
            label.style.color = i % 2 ? '#392619' : '#fffaf0';
            wheel.append(label);
            return colors[i] + ' ' + i * step + 'deg ' + (i + 1) * step + 'deg';
        });
        wheel.style.background = choices.length === 1 ? colors[0]
            : 'conic-gradient(from ' + (-step / 2) + 'deg,' + slices.join(',') + ')';
        plate.hidden = false;
    }

    async function choose() {
        request?.abort();
        animation?.cancel();
        const controller = new AbortController();
        request = controller;
        spin.disabled = true;
        link.hidden = true;
        result.textContent = 'Đang tìm món…';
        spin.textContent = 'Thử lại';
        try {
            const response = await fetch(picker.dataset.source, { signal: controller.signal });
            if (!response.ok) throw new Error();
            const choices = await response.json();
            if (controller.signal.aborted) return;
            if (!choices.length) {
                result.textContent = 'Chưa có công thức công khai. Bạn thử lại sau nhé.';
                return;
            }

            const index = Math.floor(Math.random() * choices.length);
            const step = 360 / choices.length;
            draw(choices, step);
            result.textContent = 'Đang quay…';
            spin.textContent = 'Quay lại';
            const start = rotation;
            const target = (360 - index * step) % 360;
            const angle = start + 1440 + (target - start % 360 + 360) % 360;
            animation = wheel.animate([
                { transform: 'rotate(' + start + 'deg)' },
                { transform: 'rotate(' + angle + 'deg)' },
            ], {
                duration: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 3200,
                easing: 'cubic-bezier(.12,.62,.16,1)',
                fill: 'forwards',
            });
            await animation.finished;
            if (controller.signal.aborted) return;
            rotation = angle % 360;
            wheel.style.transform = 'rotate(' + rotation + 'deg)';
            animation.cancel();
            animation = null;
            result.textContent = choices[index].title;
            link.href = choices[index].url;
            link.hidden = false;
        } catch {
            if (!controller.signal.aborted) result.textContent = 'Không thể quay chọn món. Bạn thử lại nhé.';
        } finally {
            if (!controller.signal.aborted) spin.disabled = false;
        }
    }

    document.querySelector('#meal-open').addEventListener('click', () => {
        picker.showModal();
        choose();
    });
    spin.addEventListener('click', choose);
    picker.addEventListener('close', () => {
        request?.abort();
        animation?.cancel();
    });
}
